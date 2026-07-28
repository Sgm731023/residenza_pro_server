<?php
date_default_timezone_set("America/Mexico_City");
// ══════════════════════════════════════════════
//  PHP DEFENSIVO
// ══════════════════════════════════════════════
require_once __DIR__ . '/config/session.php';
ini_set('display_errors', 0);
error_reporting(0);

if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

// ✅ Credenciales en archivo externo
$db_ok = false;
$conn  = null;
if (file_exists('config/dbsec.php')) {
    include 'config/dbsec.php';
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) $db_ok = true;
}

// ── Variables ──
$usuario  = null;
$pagos    = null;
$vinculados = [];
$userId   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($db_ok && $userId > 0) {

    // ✅ Datos del usuario — prepared statement
    $stmt = $conn->prepare("SELECT Id, nombre, direccion, correo, celular, tarjeta FROM usuarios WHERE Id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) $usuario = $res->fetch_assoc();

    // ✅ Pagos del usuario — prepared statement
    if ($usuario) {
        $stmt2 = $conn->prepare("SELECT Ene,Feb,Mar,Abr,May,Jun,Jul,Ago,Sep,Oct,Nov,Dic FROM pagos WHERE Id = ?");
        $stmt2->bind_param("i", $userId);
        $stmt2->execute();
        $res2 = $stmt2->get_result();
        if ($res2->num_rows > 0) $pagos = $res2->fetch_assoc();

        // ✅ Usuarios vinculados (misma dirección) — prepared statement
        $stmt3 = $conn->prepare("SELECT Id, nombre, direccion, correo, celular, tarjeta FROM usuarios WHERE direccion = ? AND Id != ?");
        $stmt3->bind_param("si", $usuario['direccion'], $userId);
        $stmt3->execute();
        $res3 = $stmt3->get_result();
        while ($row = $res3->fetch_assoc()) $vinculados[] = $row;
    }
}

if ($conn) $conn->close();

// Meses para la tabla de pagos
$meses = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Logisterra Resumen</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="img/escsinfon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --bg:        #f2f4f8;
            --card:      rgba(255,255,255,0.88);
            --border:    rgba(0,0,0,0.08);
            --bfocus:    rgba(25,135,194,0.45);
            --blue:      #1987C2;
            --blue-lt:   #1572a8;
            --blue-glow: rgba(25,135,194,0.18);
            --green:     #18b814;
            --danger:    #e53e3e;
            --amber:     #d97706;
            --t1:        #0d1117;
            --t2:        #4a5568;
            --tm:        #9aa3b0;
            --r:         18px;
            --rs:        10px;
            --sw:        72px;
            --so:        240px;
            --th:        62px;
            --tr:        0.38s cubic-bezier(0.4,0,0.2,1);
        }
        *,*::before,*::after { margin:0; padding:0; box-sizing:border-box }
        html { scroll-behavior:smooth }
        body { font-family:'DM Sans',sans-serif; background:var(--bg); color:var(--t1); min-height:100vh }
        body::before {
            content:''; position:fixed; top:-200px; left:-200px;
            width:600px; height:600px;
            background:radial-gradient(circle,rgba(25,135,194,0.09) 0%,transparent 65%);
            border-radius:50%; pointer-events:none; z-index:0;
            animation:blob 20s ease-in-out infinite alternate;
        }
        @keyframes blob { from{transform:translate(0,0)} to{transform:translate(40px,30px)} }

        /* ── Sidebar ── */
        .sidebar {
            position:fixed; top:0; left:0; width:var(--sw); height:100vh;
            background:rgba(255,255,255,0.93); backdrop-filter:blur(24px);
            border-right:1px solid var(--border); box-shadow:2px 0 20px rgba(0,0,0,0.07);
            display:flex; flex-direction:column; align-items:center;
            padding:18px 0 24px; z-index:200; transition:width var(--tr); overflow:hidden;
        }
        .sidebar.expanded { width:var(--so) }
        .sb-toggle {
            width:36px; height:36px; background:rgba(25,135,194,0.10);
            border:1px solid rgba(25,135,194,0.20); border-radius:10px;
            display:flex; align-items:center; justify-content:center;
            cursor:pointer; color:var(--blue); font-size:13px;
            margin-bottom:18px; flex-shrink:0; transition:all 0.2s;
        }
        .sb-toggle:hover { background:rgba(25,135,194,0.18) }
        .sb-toggle i { transition:transform var(--tr) }
        .sidebar.expanded .sb-toggle i { transform:rotate(180deg) }
        .sb-logo {
            display:flex; align-items:center; gap:10px; padding:0 14px;
            margin-bottom:20px; flex-shrink:0; overflow:hidden; width:100%;
        }
        .sb-logo img { width:38px; height:38px; object-fit:contain; flex-shrink:0; border-radius:8px }
        .sb-logo-txt {
            font-family:'Sora',sans-serif; font-size:13px; font-weight:700;
            white-space:nowrap; opacity:0; transition:opacity 0.25s 0.1s;
            background:linear-gradient(90deg,var(--blue),var(--green));
            -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
        }
        .sidebar.expanded .sb-logo-txt { opacity:1 }
        .nav-links { width:100%; flex:1 }
        .nav-link {
            display:flex; align-items:center; gap:14px; padding:11px 14px;
            color:var(--t2); text-decoration:none; font-size:13px; font-weight:500;
            white-space:nowrap; border-left:3px solid transparent; transition:all 0.2s; margin:1px 0;
        }
        .nav-link i { width:22px; text-align:center; font-size:14px; color:var(--blue); flex-shrink:0 }
        .nav-link span { opacity:0; transition:opacity 0.2s; pointer-events:none }
        .sidebar.expanded .nav-link span { opacity:1 }
        .nav-link:hover { color:var(--blue); background:rgba(25,135,194,0.07); border-left-color:var(--blue) }
        .sb-bottom { margin-top:auto; width:100% }
        .nav-link.danger i { color:var(--danger) }
        .nav-link.danger:hover { color:var(--danger); background:rgba(229,62,62,0.06); border-left-color:var(--danger) }

        /* ── Topbar ── */
        .topbar {
            position:fixed; top:0; left:var(--sw); right:0; height:var(--th);
            background:rgba(255,255,255,0.82); backdrop-filter:blur(20px);
            border-bottom:1px solid var(--border); box-shadow:0 1px 16px rgba(0,0,0,0.06);
            display:flex; align-items:center; padding:0 32px; gap:12px;
            z-index:100; transition:left var(--tr);
        }
        .topbar.shifted { left:var(--so) }
        .tb-brand { display:flex; align-items:center; gap:10px }
        .tb-brand img { height:32px; width:auto; object-fit:contain }
        .tb-brand-txt { font-family:'Sora',sans-serif; font-size:14px; font-weight:600; color:var(--t2) }
        .tb-div { width:1px; height:20px; background:var(--border) }
        .tb-page { font-size:13px; color:var(--tm) }
        .tb-right { margin-left:auto; display:flex; align-items:center; gap:12px }
        .tb-avatar {
            width:34px; height:34px; border-radius:50%;
            background:linear-gradient(135deg,var(--blue),var(--green));
            display:flex; align-items:center; justify-content:center;
            font-size:13px; color:#fff; font-weight:600;
        }
        .btn-logout {
            display:inline-flex; align-items:center; gap:7px;
            background:rgba(229,62,62,0.08); color:var(--danger);
            border:1px solid rgba(229,62,62,0.2); border-radius:10px;
            padding:7px 16px; font-size:12.5px; font-weight:600;
            text-decoration:none; transition:all 0.2s;
        }
        .btn-logout:hover { background:rgba(229,62,62,0.15); color:var(--danger); transform:translateY(-1px) }

        /* ── Main ── */
        .main { margin-left:var(--sw); padding-top:var(--th); position:relative; z-index:1; min-height:100vh }
        .page-content { padding:32px 36px }

        /* Page header */
        .page-label { font-size:11px; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:var(--blue); margin-bottom:6px }
        .page-title { font-family:'Sora',sans-serif; font-size:24px; font-weight:700; margin-bottom:28px }

        /* DB warn */
        .db-warn {
            display:flex; align-items:center; gap:10px;
            background:rgba(217,119,6,0.10); border:1px solid rgba(217,119,6,0.25);
            border-radius:var(--rs); padding:14px 18px; font-size:13px;
            color:#92400e; margin-bottom:20px;
        }
        .db-warn i { color:var(--amber); font-size:16px; flex-shrink:0 }

        /* User profile card */
        .profile-card {
            background:var(--card); border:1px solid var(--border);
            border-radius:var(--r); padding:28px 32px;
            backdrop-filter:blur(12px); box-shadow:0 2px 16px rgba(0,0,0,0.06);
            display:flex; align-items:center; gap:24px;
            margin-bottom:24px; position:relative; overflow:hidden;
        }
        .profile-card::after {
            content:''; position:absolute; top:0; right:0;
            width:200px; height:200px;
            background:radial-gradient(circle,var(--blue-glow) 0%,transparent 70%);
            pointer-events:none;
        }
        .profile-avatar {
            width:72px; height:72px; border-radius:50%; flex-shrink:0;
            background:linear-gradient(135deg,var(--blue),var(--green));
            display:flex; align-items:center; justify-content:center;
            font-family:'Sora',sans-serif; font-size:28px; font-weight:700; color:#fff;
            box-shadow:0 4px 18px var(--blue-glow);
        }
        .profile-info h2 { font-family:'Sora',sans-serif; font-size:20px; font-weight:700; margin-bottom:4px }
        .profile-info .meta { display:flex; flex-wrap:wrap; gap:16px; margin-top:8px }
        .meta-item { display:flex; align-items:center; gap:6px; font-size:13px; color:var(--t2) }
        .meta-item i { color:var(--blue); font-size:13px }
        .id-badge {
            margin-left:auto; flex-shrink:0;
            display:inline-flex; align-items:center; gap:8px;
            background:rgba(25,135,194,0.09); border:1px solid rgba(25,135,194,0.20);
            border-radius:50px; padding:6px 16px;
            font-size:13px; font-weight:600; color:var(--blue);
        }

        /* Cards */
        .card {
            background:var(--card); border:1px solid var(--border); border-radius:var(--r);
            backdrop-filter:blur(12px); box-shadow:0 2px 16px rgba(0,0,0,0.06);
            margin-bottom:24px; overflow:hidden;
        }
        .card-head {
            padding:18px 24px; border-bottom:1px solid var(--border);
            display:flex; align-items:center; gap:12px;
        }
        .ch-icon { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:16px }
        .ic-blue  { background:rgba(25,135,194,0.12); color:var(--blue) }
        .ic-green { background:rgba(24,184,20,0.11);  color:var(--green) }
        .ic-amber { background:rgba(217,119,6,0.11);  color:var(--amber) }
        .card-head h3 { font-family:'Sora',sans-serif; font-size:15px; font-weight:600 }

        /* Tables */
        .tbl-wrap { overflow-x:auto }
        table { width:100%; border-collapse:collapse }
        thead th {
            background:rgba(242,244,248,0.97);
            font-family:'Sora',sans-serif; font-size:10.5px; font-weight:700;
            letter-spacing:0.8px; text-transform:uppercase; color:var(--blue);
            padding:12px 14px; text-align:center;
            border-bottom:2px solid rgba(25,135,194,0.15); white-space:nowrap;
        }
        tbody tr { border-bottom:1px solid rgba(0,0,0,0.05); transition:background 0.15s }
        tbody tr:hover { background:rgba(25,135,194,0.05) }
        tbody td { padding:11px 14px; text-align:center; font-size:13px; color:var(--t2); white-space:nowrap }
        tbody td.muted { color:var(--tm); font-size:12px }

        /* Badge pago */
        .badge-pagado    { display:inline-block; padding:3px 10px; border-radius:50px; font-size:11px; font-weight:600; background:rgba(24,184,20,0.12); color:#166e13 }
        .badge-nopagado  { display:inline-block; padding:3px 10px; border-radius:50px; font-size:11px; font-weight:600; background:rgba(229,62,62,0.10); color:#9b2020 }

        /* Avatar mini vinculados */
        .user-cell { display:flex; align-items:center; gap:8px }
        .user-av-sm { width:26px; height:26px; border-radius:50%; background:linear-gradient(135deg,var(--blue),var(--green)); display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; color:#fff; flex-shrink:0 }

        /* Empty state */
        .empty { text-align:center; padding:36px 20px; color:var(--tm) }
        .empty i { font-size:36px; opacity:0.35; display:block; margin-bottom:10px }
        .empty p { font-size:13px }

        /* Back to top */
        .btt { position:fixed; bottom:26px; right:26px; width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,var(--blue),var(--green)); display:flex; align-items:center; justify-content:center; color:#fff; font-size:15px; text-decoration:none; box-shadow:0 4px 18px var(--blue-glow); z-index:300; opacity:0; pointer-events:none; transition:all 0.3s }
        .btt.show { opacity:1; pointer-events:all }
        .btt:hover { transform:translateY(-3px); color:#fff }

        ::-webkit-scrollbar { width:5px; height:5px }
        ::-webkit-scrollbar-track { background:#eef0f5 }
        ::-webkit-scrollbar-thumb { background:#c8d0dc; border-radius:10px }

        @media(max-width:768px) {
            .sidebar { display:none } .topbar { left:0 }
            .main { margin-left:0 } .page-content { padding:20px 16px }
            .profile-card { flex-wrap:wrap }
            .id-badge { margin-left:0 }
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
        <a href="dashboard.php"   class="nav-link"><i class="fa fa-house"></i><span>Inicio</span></a>
		<a href="payment.php"   class="nav-link"><i class="fa fa-credit-card"></i><span>Pagos</span></a>
        <a href="history.php"   class="nav-link"><i class="fa fa-clock-rotate-left"></i><span>Historial</span></a>
        <a href="customers.php" class="nav-link"><i class="fa fa-users"></i>      <span>Usuarios</span></a>
		<a href="registroadmin.php" class="nav-item nav-link" ><i class="fa fa-user-plus me-2" ></i><span>Registro</span></a>
        <a href="trash.php" class="nav-item nav-link" ><i class="fas fa-truck me-2"></i><span>Servicios</span></a>
        <a href="message.php"   class="nav-link"><i class="fa fa-comment-dots"></i><span>Enviar Msg</span></a>
        <a href="#" onclick="volver(event)" class="nav-link"><i class="fa fa-arrow-left"></i><span>Volver</span></a>
    </nav>
    
</aside>

<!-- ── Topbar ── -->
<header class="topbar" id="topbar">
    <div class="tb-brand">
        <img src="img/escsinfon.png" alt="Logo">
        <span class="tb-brand-txt">Seguridad Inteligente</span>
    </div>
    <div class="tb-div"></div>
    <span class="tb-page">Resumen de usuario</span>
    <div class="tb-right">
        <div class="tb-avatar">
            <?php echo isset($_SESSION['nombre_usuario']) ? strtoupper(substr($_SESSION['nombre_usuario'],0,1)) : 'A'; ?>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fas fa-arrow-right-from-bracket"></i> Salir</a>
    </div>
</header>

<!-- ── Main ── -->
<main class="main" id="main">
<div class="page-content">

    <div class="page-label">Detalle</div>
    <div class="page-title">Resumen de usuario</div>

    <?php if (!$db_ok): ?>
    <div class="db-warn">
        <i class="fas fa-triangle-exclamation"></i>
        <div><strong>Sin conexion a base de datos.</strong> Configura <code>config/dbsec.php</code>.</div>
    </div>
    <?php endif; ?>

    <?php if ($usuario): ?>

    <!-- ── Perfil ── -->
    <div class="profile-card">
        <div class="profile-avatar">
            <?php echo strtoupper(substr(htmlspecialchars($usuario['nombre']), 0, 1)); ?>
        </div>
        <div class="profile-info">
            <h2><?php echo htmlspecialchars($usuario['nombre']); ?></h2>
            <div class="meta">
                <?php if ($usuario['direccion']): ?>
                <div class="meta-item"><i class="fas fa-location-dot"></i><?php echo htmlspecialchars($usuario['direccion']); ?></div>
                <?php endif; ?>
                <?php if ($usuario['correo']): ?>
                <div class="meta-item"><i class="fas fa-envelope"></i><?php echo htmlspecialchars($usuario['correo']); ?></div>
                <?php endif; ?>
                <?php if ($usuario['celular']): ?>
                <div class="meta-item"><i class="fas fa-phone"></i><?php echo htmlspecialchars($usuario['celular']); ?></div>
                <?php endif; ?>
                <?php if ($usuario['tarjeta']): ?>
                <div class="meta-item"><i class="fas fa-id-card"></i><?php echo htmlspecialchars($usuario['tarjeta']); ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="id-badge"><i class="fas fa-fingerprint"></i> ID <?php echo htmlspecialchars($usuario['Id']); ?></div>
    </div>

    <!-- ── Tabla de datos completos ── -->
    <div class="card">
        <div class="card-head">
            <div class="ch-icon ic-blue"><i class="fas fa-user"></i></div>
            <h3>Datos del usuario</h3>
        </div>
        <div class="tbl-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Id</th><th>Nombre</th><th>Direccion</th>
                        <th>Correo</th><th>Celular</th><th>Tarjeta</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="muted"><?php echo htmlspecialchars($usuario['Id']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['direccion']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['correo']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['celular']); ?></td>
                        <td class="muted"><?php echo htmlspecialchars($usuario['tarjeta']); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── Relacion de pagos ── -->
    <div class="card">
        <div class="card-head">
            <div class="ch-icon ic-green"><i class="fas fa-credit-card"></i></div>
            <h3>Relacion de pagos</h3>
        </div>
        <?php if ($pagos): ?>
        <div class="tbl-wrap">
            <table>
                <thead>
                    <tr>
                        <?php foreach ($meses as $m): ?>
                            <th><?php echo $m; ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <?php foreach ($meses as $m): ?>
                            <td>
                                <?php if ($pagos[$m] == 1): ?>
                                    <span class="badge-pagado">Pagado</span>
                                <?php else: ?>
                                    <span class="badge-nopagado">No pagado</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty"><i class="fas fa-credit-card"></i><p>No se encontraron pagos para este usuario.</p></div>
        <?php endif; ?>
    </div>

    <!-- ── Usuarios vinculados ── -->
    <div class="card">
        <div class="card-head">
            <div class="ch-icon ic-amber"><i class="fas fa-house-user"></i></div>
            <h3>Usuarios vinculados <span style="font-size:12px;color:var(--tm);font-weight:400;margin-left:6px">(misma direccion)</span></h3>
        </div>
        <?php if (!empty($vinculados)): ?>
        <div class="tbl-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Id</th><th>Nombre</th><th>Direccion</th>
                        <th>Correo</th><th>Celular</th><th>Tarjeta</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vinculados as $v): ?>
                    <tr>
                        <td class="muted"><?php echo htmlspecialchars($v['Id']); ?></td>
                        <td>
                            <div class="user-cell">
                                <div class="user-av-sm"><?php echo strtoupper(substr(htmlspecialchars($v['nombre']),0,1)); ?></div>
                                <?php echo htmlspecialchars($v['nombre']); ?>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($v['direccion']); ?></td>
                        <td><?php echo htmlspecialchars($v['correo']); ?></td>
                        <td><?php echo htmlspecialchars($v['celular']); ?></td>
                        <td class="muted"><?php echo htmlspecialchars($v['tarjeta']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty"><i class="fas fa-house-user"></i><p>No se encontraron usuarios vinculados a esta direccion.</p></div>
        <?php endif; ?>
    </div>

    <?php else: ?>
    <!-- Usuario no encontrado -->
    <div class="card">
        <div class="empty" style="padding:60px 20px">
            <i class="fas fa-user-slash" style="font-size:48px"></i>
            <p style="font-size:15px;margin-top:8px">Usuario no encontrado o ID invalido.</p>
            <a href="customers.php" style="display:inline-block;margin-top:16px;color:var(--blue);font-weight:600;text-decoration:none">
                <i class="fas fa-arrow-left" style="margin-right:6px"></i>Volver al listado
            </a>
        </div>
    </div>
    <?php endif; ?>

</div>
    <!-- ── Footer ── -->
    
    <footer class="footer" style="
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 32px;
    border-top: 1px solid var(--border);
    gap: 16px;
    flex-wrap: wrap;
">
    <!-- Logo izquierda -->
    <div>
        <img src="img/LT1.png" alt="Logo Logisterra" style="height: 30px; width: auto;">
    </div>

    <!-- Texto centro -->
    <div style="text-align: center; flex: 1;">
        <p style="font-size: 13px; color: var(--text-muted); margin: 0;">
            © <?php echo date('Y'); ?> Logisterra · Todos los derechos reservados
        </p>
    </div>

    <!-- Logo derecha -->
    <div>
        <img src="img/TL1.png" alt="Logo Digitall" style="height: 30px; width: auto;">
    </div>

</main>

<a href="#" class="btt" id="btt"><i class="fas fa-arrow-up"></i></a>

<!-- ✅ Solo Bootstrap 5 + jQuery una vez -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>

    
    function volver(e) {
    e.preventDefault(); // evita que el link haga algo raro

    if (document.referrer !== "") {
        window.history.back();
    } else {
        window.location.href = "add.php"; // fallback
    }
}
    
    var sidebar   = document.getElementById('sidebar');
    var topbar    = document.getElementById('topbar');
    var mainEl    = document.getElementById('main');
    var sbToggle  = document.getElementById('sbToggle');

    sbToggle.onclick = function() {
        var exp = sidebar.classList.toggle('expanded');
        topbar.classList.toggle('shifted', exp);
        mainEl.style.marginLeft = exp ? 'var(--so)' : 'var(--sw)';
    };

    var btt = document.getElementById('btt');
    window.onscroll = function() {
        btt.classList.toggle('show', window.scrollY > 200);
    };
</script>

</body>
</html>
