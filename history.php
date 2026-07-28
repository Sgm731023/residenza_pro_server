<?php
//history.php
session_start();
date_default_timezone_set("America/Mexico_City");
ini_set('display_errors', 0);
error_reporting(0);

// ✅ Headers de seguridad
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

// ✅ Verificar sesión SIEMPRE — sin depender de la BD
if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

// ✅ Sanitizar nombre de sesión
$nombre_display = htmlspecialchars($_SESSION['nombre'] ?? 'U', ENT_QUOTES, 'UTF-8');
$nombre_inicial = strtoupper(substr($nombre_display, 0, 1));

// ✅ Credenciales en archivo externo
$db_ok = false;
$conn  = null;
if (file_exists('config/dbsec.php')) {
    include 'config/dbsec.php';
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) $db_ok = true;
}

// ══════════════════════════════════════════════
//  BÚSQUEDA CON PREPARED STATEMENTS
// ══════════════════════════════════════════════
$rows        = [];
$no_results  = false;
$query_error = false;

if ($db_ok && isset($_POST['enviar'])) {
    $nombre      = trim($_POST['nombre']      ?? '');
    $direccion   = trim($_POST['direccion']   ?? '');
    $tarjeta     = trim($_POST['tarjeta']     ?? '');
    $fechaInicio = trim($_POST['fechaInicio'] ?? '');
    $fechaFin    = trim($_POST['fechaFin']    ?? '');

    $where  = ["1=1"];
    $params = [];
    $types  = "";

    if (!empty($fechaInicio) && !empty($fechaFin)) {
        if (strpos($fechaInicio, ' ') === false) $fechaInicio .= ' 00:00';
        if (strpos($fechaFin,   ' ') === false)  $fechaFin    .= ' 23:59';
        $where[]  = "CONCAT(fecha,' ',hora_llegada) BETWEEN ? AND ?";
        $params[] = $fechaInicio;
        $params[] = $fechaFin;
        $types   .= "ss";
    }
    if (!empty($nombre)) {
        $where[]  = "nombre LIKE ?";
        $params[] = "%$nombre%";
        $types   .= "s";
    }
    if (!empty($direccion)) {
        $where[]  = "direccion LIKE ?";
        $params[] = "%$direccion%";
        $types   .= "s";
    }
    if (!empty($tarjeta)) {
        $where[]  = "tarjeta LIKE ?";
        $params[] = "%$tarjeta%";
        $types   .= "s";
    }

    $sql  = "SELECT * FROM historial WHERE " . implode(" AND ", $where);
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        $query_error = true;
    } else {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $no_results = true;
        } else {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Historial – Logisterra</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="img/escsinfon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <style>
        :root {
            --bg:#f2f4f8;--card:rgba(255,255,255,0.88);--border:rgba(0,0,0,0.08);
            --bfocus:rgba(25,135,194,0.45);--blue:#1987C2;--blue-lt:#1572a8;
            --blue-glow:rgba(25,135,194,0.18);--green:#18b814;--danger:#e53e3e;
            --amber:#d97706;--t1:#0d1117;--t2:#4a5568;--tm:#9aa3b0;
            --r:18px;--rs:10px;--sw:72px;--so:240px;--th:62px;
            --tr:0.38s cubic-bezier(0.4,0,0.2,1);
        }
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--t1);min-height:100vh}
        body::before{content:'';position:fixed;top:-200px;left:-200px;width:600px;height:600px;
            background:radial-gradient(circle,rgba(25,135,194,0.09) 0%,transparent 65%);
            border-radius:50%;pointer-events:none;z-index:0;animation:blob 20s ease-in-out infinite alternate}
        @keyframes blob{from{transform:translate(0,0)}to{transform:translate(40px,30px)}}

        /* Sidebar */
        .sidebar{position:fixed;top:0;left:0;width:var(--sw);height:100vh;
            background:rgba(255,255,255,0.93);backdrop-filter:blur(24px);
            border-right:1px solid var(--border);box-shadow:2px 0 20px rgba(0,0,0,0.07);
            display:flex;flex-direction:column;align-items:center;
            padding:18px 0 24px;z-index:200;transition:width var(--tr);overflow:hidden}
        .sidebar.expanded{width:var(--so)}
        .sb-toggle{width:36px;height:36px;background:rgba(25,135,194,0.10);
            border:1px solid rgba(25,135,194,0.20);border-radius:10px;
            display:flex;align-items:center;justify-content:center;
            cursor:pointer;color:var(--blue);font-size:13px;
            margin-bottom:18px;flex-shrink:0;transition:all 0.2s}
        .sb-toggle:hover{background:rgba(25,135,194,0.18)}
        .sb-toggle i{transition:transform var(--tr)}
        .sidebar.expanded .sb-toggle i{transform:rotate(180deg)}
        .sb-logo{display:flex;align-items:center;gap:10px;padding:0 14px;
            margin-bottom:20px;flex-shrink:0;overflow:hidden;width:100%}
        .sb-logo img{width:38px;height:38px;object-fit:contain;flex-shrink:0;border-radius:8px}
        .sb-logo-txt{font-family:'Sora',sans-serif;font-size:13px;font-weight:700;
            white-space:nowrap;opacity:0;transition:opacity 0.25s 0.1s;
            background:linear-gradient(90deg,var(--blue),var(--green));
            -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
        .sidebar.expanded .sb-logo-txt{opacity:1}
        .nav-links{width:100%;flex:1;overflow-y:auto;overflow-x:hidden}
        .nav-link{display:flex;align-items:center;gap:14px;padding:11px 14px;
            color:var(--t2);text-decoration:none;font-size:13px;font-weight:500;
            white-space:nowrap;border-left:3px solid transparent;transition:all 0.2s;margin:1px 0}
        .nav-link i{width:22px;text-align:center;font-size:14px;color:var(--blue);flex-shrink:0}
        .nav-link span{opacity:0;transition:opacity 0.2s;pointer-events:none}
        .sidebar.expanded .nav-link span{opacity:1}
        .nav-link:hover{color:var(--blue);background:rgba(25,135,194,0.07);border-left-color:var(--blue)}
        .nav-link.active{color:var(--blue);background:rgba(25,135,194,0.10);border-left-color:var(--blue);font-weight:600}
        .nav-link.danger i{color:var(--danger)}
        .nav-link.danger:hover{color:var(--danger);background:rgba(229,62,62,0.06);border-left-color:var(--danger)}
        .sb-bottom{margin-top:auto;width:100%}

        /* Formulario sidebar */
        .sb-form{width:100%;padding:0 12px;opacity:0;pointer-events:none;transition:opacity 0.2s}
        .sidebar.expanded .sb-form{opacity:1;pointer-events:all}
        .sb-sec-title{font-size:10px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;
            color:var(--tm);padding:14px 2px 10px;white-space:nowrap}
        .sb-input{width:100%;padding:9px 12px;background:rgba(255,255,255,0.8);
            border:1px solid var(--border);border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;font-size:13px;color:var(--t1);
            outline:none;transition:all 0.2s;margin-bottom:8px}
        .sb-input:focus{border-color:var(--bfocus);box-shadow:0 0 0 3px rgba(25,135,194,0.10)}
        .sb-input::placeholder{color:var(--tm)}
        .sb-btn{width:100%;padding:10px 12px;border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;font-size:12px;font-weight:600;
            cursor:pointer;border:none;transition:all 0.2s;
            display:flex;align-items:center;gap:7px;justify-content:center;margin-bottom:8px}
        .sb-blue{background:rgba(25,135,194,0.12);color:var(--blue);border:1px solid rgba(25,135,194,0.22)}
        .sb-blue:hover{background:rgba(25,135,194,0.22)}
        .sb-ghost{background:rgba(0,0,0,0.05);color:var(--t2);border:1px solid var(--border)}
        .sb-ghost:hover{background:rgba(0,0,0,0.09)}
        .sb-divider{height:1px;background:var(--border);margin:8px 0}

        /* Topbar */
        .topbar{position:fixed;top:0;left:var(--sw);right:0;height:var(--th);
            background:rgba(255,255,255,0.82);backdrop-filter:blur(20px);
            border-bottom:1px solid var(--border);box-shadow:0 1px 16px rgba(0,0,0,0.06);
            display:flex;align-items:center;padding:0 32px;gap:12px;
            z-index:100;transition:left var(--tr)}
        .topbar.shifted{left:var(--so)}
        .tb-brand{display:flex;align-items:center;gap:10px}
        .tb-brand img{height:32px;width:auto;object-fit:contain}
        .tb-div{width:1px;height:20px;background:var(--border)}
        .tb-page{font-size:13px;color:var(--tm)}
        .tb-right{margin-left:auto;display:flex;align-items:center;gap:12px}
        .tb-avatar{width:34px;height:34px;border-radius:50%;
            background:linear-gradient(135deg,var(--blue),var(--green));
            display:flex;align-items:center;justify-content:center;
            font-size:13px;color:#fff;font-weight:600}
        .btn-logout{display:inline-flex;align-items:center;gap:7px;
            background:rgba(229,62,62,0.08);color:var(--danger);
            border:1px solid rgba(229,62,62,0.2);border-radius:10px;
            padding:7px 16px;font-size:12.5px;font-weight:600;
            text-decoration:none;transition:all 0.2s}
        .btn-logout:hover{background:rgba(229,62,62,0.15);color:var(--danger);transform:translateY(-1px)}

        /* Main */
        .main{margin-left:var(--sw);padding-top:var(--th);position:relative;z-index:1;min-height:100vh}
        .page-content{padding:32px 36px}
        .page-label{font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--blue);margin-bottom:6px}
        .page-title{font-family:'Sora',sans-serif;font-size:24px;font-weight:700;margin-bottom:24px}

        .db-warn{display:flex;align-items:center;gap:10px;
            background:rgba(217,119,6,0.10);border:1px solid rgba(217,119,6,0.25);
            border-radius:var(--rs);padding:14px 18px;font-size:13px;color:#92400e;margin-bottom:20px}
        .db-warn i{color:var(--amber);flex-shrink:0;font-size:16px}

        .empty-state{text-align:center;padding:60px 20px;color:var(--tm)}
        .empty-state i{font-size:48px;margin-bottom:16px;opacity:0.4;display:block}
        .empty-state h4{font-family:'Sora',sans-serif;font-size:16px;font-weight:600;color:var(--t2);margin-bottom:8px}
        .empty-state p{font-size:13px}

        .card{background:var(--card);border:1px solid var(--border);border-radius:var(--r);
            backdrop-filter:blur(12px);box-shadow:0 2px 16px rgba(0,0,0,0.06);overflow:hidden}
        .card-head{padding:18px 24px;border-bottom:1px solid var(--border);
            display:flex;align-items:center;justify-content:space-between;gap:12px}
        .card-head-left{display:flex;align-items:center;gap:12px}
        .ch-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px}
        .ic-blue{background:rgba(25,135,194,0.12);color:var(--blue)}
        .card-head h3{font-family:'Sora',sans-serif;font-size:15px;font-weight:600}
        .result-badge{font-size:12px;font-weight:600;padding:4px 12px;border-radius:50px;
            background:rgba(25,135,194,0.12);color:var(--blue)}

        .tbl-scroll{overflow-x:auto;max-height:calc(100vh - 260px)}
        table{width:100%;border-collapse:collapse}
        thead{position:sticky;top:0;z-index:10}
        thead th{background:rgba(242,244,248,0.97);backdrop-filter:blur(8px);
            font-family:'Sora',sans-serif;font-size:10px;font-weight:700;
            letter-spacing:0.8px;text-transform:uppercase;color:var(--blue);
            padding:11px 12px;text-align:center;
            border-bottom:2px solid rgba(25,135,194,0.15);white-space:nowrap}
        tbody tr{border-bottom:1px solid rgba(0,0,0,0.05);transition:background 0.15s}
        tbody tr:hover{background:rgba(25,135,194,0.05)}
        tbody td{padding:10px 12px;text-align:center;font-size:12.5px;color:var(--t2);white-space:nowrap}
        tbody td.muted{color:var(--tm);font-size:11.5px}

        .ev-badge{display:inline-block;padding:3px 9px;border-radius:50px;font-size:11px;font-weight:600}
        .ev-in {background:rgba(24,184,20,0.12);color:#166e13}
        .ev-out{background:rgba(229,62,62,0.10);color:#9b2020}
        .ev-vis{background:rgba(25,135,194,0.12);color:var(--blue)}
        .ev-def{background:rgba(0,0,0,0.06);color:var(--tm)}

        .btt{position:fixed;bottom:26px;right:26px;width:42px;height:42px;border-radius:50%;
            background:linear-gradient(135deg,var(--blue),var(--green));
            display:flex;align-items:center;justify-content:center;
            color:#fff;font-size:15px;text-decoration:none;
            box-shadow:0 4px 18px var(--blue-glow);z-index:300;
            opacity:0;pointer-events:none;transition:all 0.3s}
        .btt.show{opacity:1;pointer-events:all}
        .btt:hover{transform:translateY(-3px);color:#fff}

        .flatpickr-input{background:#fff !important}

        ::-webkit-scrollbar{width:5px;height:5px}
        ::-webkit-scrollbar-track{background:#eef0f5}
        ::-webkit-scrollbar-thumb{background:#c8d0dc;border-radius:10px}

        @media(max-width:768px){
            .sidebar{display:none}.topbar{left:0}.main{margin-left:0}.page-content{padding:20px 16px}
        }
    </style>
</head>
<body>

<!-- ── Sidebar ── -->
<aside class="sidebar" id="sidebar">
    <button class="sb-toggle" id="sbToggle"><i class="fas fa-chevron-right"></i></button>
    <div class="sb-logo">
        <img src="img/escsinfon.png" alt="Logo">
        <span class="sb-logo-txt">Logisterra</span>
    </div>
    <nav class="nav-links">
        <a href="dashboard.php" class="nav-link"><i class="fas fa-house"></i><span>Inicio</span></a>
        <a href="add.php"       class="nav-link"><i class="fas fa-user-plus"></i><span>Agregar</span></a>
        <a href="payment.php"   class="nav-link"><i class="fas fa-credit-card"></i><span>Pagos</span></a>
        <a href="history.php"   class="nav-link active"><i class="fas fa-clock-rotate-left"></i><span>Historial</span></a>
        <a href="registroadmin.php" class="nav-link"><i class="fas fa-user-shield"></i><span>Registro</span></a>
        <a href="trash.php"     class="nav-link"><i class="fas fa-truck"></i><span>Servicios</span></a>
        <a href="message.php"   class="nav-link"><i class="fas fa-comment-dots"></i><span>Enviar Msg</span></a>
        <a href="monitor.php"   class="nav-link"><i class="fas fa-satellite-dish"></i><span>Monitor Live</span></a>
        <div class="sb-bottom">
            <a href="logout.php" class="nav-link danger">
                <i class="fas fa-arrow-right-from-bracket"></i><span>Cerrar sesión</span>
            </a>
        </div>

        <!-- Formulario búsqueda -->
        <div class="sb-form">
            <div class="sb-divider"></div>
            <div class="sb-sec-title">Buscar en historial</div>
            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
                <input type="text" name="nombre"    class="sb-input" placeholder="Nombre">
                <input type="text" name="direccion" class="sb-input" placeholder="Dirección">
                <input type="text" name="tarjeta"   class="sb-input" placeholder="Tarjeta">
                <input type="text" id="fechaInicio" name="fechaInicio" class="sb-input" placeholder="Fecha inicio">
                <input type="text" id="fechaFin"    name="fechaFin"   class="sb-input" placeholder="Fecha fin">
                <button type="submit" name="enviar" class="sb-btn sb-blue">
                    <i class="fas fa-magnifying-glass"></i> Buscar
                </button>
            </form>
            <form method="GET">
                <button type="submit" class="sb-btn sb-ghost">
                    <i class="fas fa-eraser"></i> Limpiar búsqueda
                </button>
            </form>
        </div>
    </nav>
</aside>

<!-- ── Topbar ── -->
<header class="topbar" id="topbar">
    <div class="tb-brand">
        <img src="img/LT1.png" alt="Logo">
    </div>
    <div class="tb-div"></div>
    <span class="tb-page">Historial de usuarios</span>
    <div class="tb-right">
        <!-- ✅ Nombre sanitizado -->
        <div class="tb-avatar"><?php echo $nombre_inicial; ?></div>
        <a href="logout.php" class="btn-logout"><i class="fas fa-arrow-right-from-bracket"></i> Salir</a>
    </div>
</header>

<!-- ── Main ── -->
<main class="main" id="main">
<div class="page-content">

    <div class="page-label">Registros</div>
    <div class="page-title">Historial de accesos</div>

    <?php if (!$db_ok): ?>
    <div class="db-warn">
        <i class="fas fa-triangle-exclamation"></i>
        <div><strong>Sin conexión a base de datos.</strong> Configura <code>config/dbsec.php</code>.</div>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-head">
            <div class="card-head-left">
                <div class="ch-icon ic-blue"><i class="fas fa-clock-rotate-left"></i></div>
                <h3>Registros de acceso</h3>
            </div>
            <?php if (!empty($rows)): ?>
                <span class="result-badge"><?php echo count($rows); ?> resultados</span>
            <?php endif; ?>
        </div>

        <?php if (empty($rows) && !$no_results && !$query_error): ?>
        <div class="empty-state">
            <i class="fas fa-clock-rotate-left"></i>
            <h4>Ingresa los filtros de búsqueda</h4>
            <p>Expande el menú lateral para buscar por nombre, dirección, tarjeta o rango de fechas.</p>
        </div>

        <?php elseif ($no_results): ?>
        <div class="empty-state">
            <i class="fas fa-magnifying-glass"></i>
            <h4>Sin resultados</h4>
            <p>No se encontraron registros con los filtros aplicados.</p>
        </div>

        <?php elseif ($query_error): ?>
        <div class="empty-state">
            <i class="fas fa-circle-xmark" style="color:var(--danger)"></i>
            <h4>Error en la consulta</h4>
            <p>Revisa los parámetros de búsqueda e intenta nuevamente.</p>
        </div>

        <?php else: ?>
        <div class="tbl-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Id</th>
                        <th>Usuario Id</th>
                        <th>Nombre</th>
                        <th>Dirección</th>
                        <th>Correo</th>
                        <th>Celular</th>
                        <th>Tarjeta</th>
                        <th>Zona</th>
                        <th>Residencial</th>
                        <th>Fecha</th>
                        <th>Nombre Visita</th>
                        <th>Hora llegada</th>
                        <th>Tipo Evento</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row):
                    $id            = htmlspecialchars($row['id']            ?? $row['Id']         ?? '', ENT_QUOTES, 'UTF-8');
                    $usuario_id    = htmlspecialchars($row['usuario_id']    ?? '', ENT_QUOTES, 'UTF-8');
                    $nombre        = htmlspecialchars($row['nombre']        ?? '', ENT_QUOTES, 'UTF-8');
                    $direccion     = htmlspecialchars($row['direccion']     ?? '', ENT_QUOTES, 'UTF-8');
                    $correo        = htmlspecialchars($row['correo']        ?? '', ENT_QUOTES, 'UTF-8');
                    $celular       = htmlspecialchars($row['celular']       ?? '', ENT_QUOTES, 'UTF-8');
                    $tarjeta       = htmlspecialchars($row['tarjeta']       ?? '', ENT_QUOTES, 'UTF-8');
                    $lector        = htmlspecialchars($row['lector']        ?? '', ENT_QUOTES, 'UTF-8');
                    $residencial   = htmlspecialchars($row['residencial']   ?? '', ENT_QUOTES, 'UTF-8');
                    $fecha         = htmlspecialchars($row['fecha']         ?? '', ENT_QUOTES, 'UTF-8');
                    $nombre_visita = htmlspecialchars($row['nombre_visita'] ?? '', ENT_QUOTES, 'UTF-8');
                    $hora_llegada  = htmlspecialchars($row['hora_llegada']  ?? '', ENT_QUOTES, 'UTF-8');
                    $tipo_evento   = htmlspecialchars($row['tipo_evento']   ?? '', ENT_QUOTES, 'UTF-8');

                    $evClass = 'ev-def';
                    $evLower = strtolower($tipo_evento);
                    if (str_contains($evLower,'entr') || str_contains($evLower,'in'))    $evClass = 'ev-in';
                    elseif (str_contains($evLower,'sal') || str_contains($evLower,'out')) $evClass = 'ev-out';
                    elseif (str_contains($evLower,'vis'))                                 $evClass = 'ev-vis';
                ?>
                <tr>
                    <td class="muted"><?php echo $id; ?></td>
                    <td class="muted"><?php echo $usuario_id; ?></td>
                    <td><?php echo $nombre; ?></td>
                    <td><?php echo $direccion; ?></td>
                    <td><?php echo $correo; ?></td>
                    <td><?php echo $celular; ?></td>
                    <td><?php echo $tarjeta; ?></td>
                    <td><?php echo $lector; ?></td>
                    <td><?php echo $residencial; ?></td>
                    <td><?php echo $fecha; ?></td>
                    <td><?php echo $nombre_visita; ?></td>
                    <td><?php echo $hora_llegada; ?></td>
                    <td><span class="ev-badge <?php echo $evClass; ?>"><?php echo $tipo_evento ?: '—'; ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>
</main>

<a href="#" class="btt" id="btt"><i class="fas fa-arrow-up"></i></a>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
const sidebar = document.getElementById('sidebar');
const topbar  = document.getElementById('topbar');
const mainEl  = document.getElementById('main');
document.getElementById('sbToggle').addEventListener('click', () => {
    const exp = sidebar.classList.toggle('expanded');
    topbar.classList.toggle('shifted', exp);
    mainEl.style.marginLeft = exp ? 'var(--so)' : 'var(--sw)';
});

flatpickr("#fechaInicio", { enableTime:true, dateFormat:"Y-m-d H:i", locale:{firstDayOfWeek:1} });
flatpickr("#fechaFin",    { enableTime:true, dateFormat:"Y-m-d H:i", locale:{firstDayOfWeek:1} });

window.addEventListener('scroll', () =>
    document.getElementById('btt').classList.toggle('show', scrollY > 200)
);

<?php if (isset($_POST['enviar'])): ?>
document.addEventListener('DOMContentLoaded', () => {
    sidebar.classList.add('expanded');
    topbar.classList.add('shifted');
    mainEl.style.marginLeft = 'var(--so)';
});
<?php endif; ?>
</script>

</body>
</html>
