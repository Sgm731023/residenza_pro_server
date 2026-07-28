<?php
require_once 'config/session.php';
ini_set('display_errors', 0);
error_reporting(0);

$db_ok = false;
$conn  = null;
if (file_exists('config/dbsec.php')) {
    include 'config/dbsec.php';
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) $db_ok = true;
}

// ✅ Sesión primero, conexión después
if ($db_ok && !isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

// ── Leer usuarios ──
$usuarios = [];
if ($db_ok) {
    $result = $conn->query("SELECT * FROM usuarios ORDER BY nombre ASC");
    if ($result) {
        while ($row = $result->fetch_assoc()) $usuarios[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Logisterra customers</title>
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
        .nav-link.active { color:var(--blue); background:rgba(25,135,194,0.10); border-left-color:var(--blue); font-weight:600 }
        .nav-link.danger i { color:var(--danger) }
        .nav-link.danger:hover { color:var(--danger); background:rgba(229,62,62,0.06); border-left-color:var(--danger) }
        .sb-bottom { margin-top:auto; width:100% }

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
        .btn-icon {
            display:inline-flex; align-items:center; gap:7px;
            border-radius:10px; padding:7px 16px;
            font-size:12.5px; font-weight:600; text-decoration:none; transition:all 0.2s;
        }
        .btn-logout {
            background:rgba(229,62,62,0.08); color:var(--danger);
            border:1px solid rgba(229,62,62,0.2);
        }
        .btn-logout:hover { background:rgba(229,62,62,0.15); color:var(--danger); transform:translateY(-1px) }
        .btn-password {
            background:rgba(25,135,194,0.10); color:var(--blue);
            border:1px solid rgba(25,135,194,0.22);
        }
        .btn-password:hover { background:rgba(25,135,194,0.18); color:var(--blue) }

        /* ── Main ── */
        .main { margin-left:var(--sw); padding-top:var(--th); position:relative; z-index:1; min-height:100vh }
        .page-content { padding:32px 36px }

        /* Page header */
        .page-header {
            display:flex; align-items:flex-end; justify-content:space-between;
            flex-wrap:wrap; gap:16px; margin-bottom:28px;
        }
        .page-label { font-size:11px; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:var(--blue); margin-bottom:6px }
        .page-title { font-family:'Sora',sans-serif; font-size:24px; font-weight:700 }

        /* Stats row */
        .stats-row { display:flex; gap:16px; margin-bottom:24px; flex-wrap:wrap }
        .stat-card {
            background:var(--card); border:1px solid var(--border); border-radius:var(--r);
            padding:20px 24px; flex:1; min-width:150px;
            backdrop-filter:blur(12px); box-shadow:0 2px 14px rgba(0,0,0,0.05);
            display:flex; align-items:center; gap:16px;
        }
        .stat-icon {
            width:44px; height:44px; border-radius:12px;
            display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0;
        }
        .ic-blue  { background:rgba(25,135,194,0.12); color:var(--blue) }
        .ic-green { background:rgba(24,184,20,0.11);  color:var(--green) }
        .ic-amber { background:rgba(217,119,6,0.11);  color:var(--amber) }
        .ic-red   { background:rgba(229,62,62,0.10);  color:var(--danger) }
        .stat-info .num { font-family:'Sora',sans-serif; font-size:26px; font-weight:700 }
        .stat-info .lbl { font-size:12px; color:var(--tm); margin-top:2px }

        /* Search + actions */
        .toolbar {
            display:flex; align-items:center; gap:12px; flex-wrap:wrap;
        }
        .search-bar { position:relative; flex:1; min-width:200px; max-width:340px }
        .search-bar input {
            width:100%; padding:9px 14px 9px 40px;
            background:rgba(255,255,255,0.9); border:1px solid var(--border);
            border-radius:var(--rs); font-family:'DM Sans',sans-serif;
            font-size:13px; outline:none; transition:all 0.2s;
        }
        .search-bar input:focus { border-color:var(--bfocus); box-shadow:0 0 0 3px rgba(25,135,194,0.10) }
        .search-bar i { position:absolute; left:13px; top:50%; transform:translateY(-50%); color:var(--tm); font-size:13px; pointer-events:none }

        .btn-excel {
            display:inline-flex; align-items:center; gap:8px;
            background:rgba(24,184,20,0.11); color:var(--green);
            border:1px solid rgba(24,184,20,0.25); border-radius:var(--rs);
            padding:9px 18px; font-size:13px; font-weight:600;
            cursor:pointer; text-decoration:none; transition:all 0.2s; white-space:nowrap;
        }
        .btn-excel:hover { background:rgba(24,184,20,0.20) }

        /* DB warn */
        .db-warn {
            display:flex; align-items:center; gap:10px;
            background:rgba(217,119,6,0.10); border:1px solid rgba(217,119,6,0.25);
            border-radius:var(--rs); padding:14px 18px; font-size:13px;
            color:#92400e; margin-bottom:20px;
        }
        .db-warn i { color:var(--amber); font-size:16px; flex-shrink:0 }

        /* Card tabla */
        .card {
            background:var(--card); border:1px solid var(--border); border-radius:var(--r);
            backdrop-filter:blur(12px); box-shadow:0 2px 16px rgba(0,0,0,0.06); overflow:hidden;
        }
        .card-head {
            padding:18px 24px; border-bottom:1px solid var(--border);
            display:flex; align-items:center; justify-content:space-between; gap:12px;
        }
        .card-head-left { display:flex; align-items:center; gap:12px }
        .ch-icon { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:16px }
        .card-head h3 { font-family:'Sora',sans-serif; font-size:15px; font-weight:600 }
        .count-badge {
            font-size:12px; font-weight:600; padding:4px 12px; border-radius:50px;
            background:rgba(25,135,194,0.12); color:var(--blue);
        }

        /* Tabla */
        .tbl-scroll { overflow-x:auto }
        table { width:100%; border-collapse:collapse }
        thead th {
            background:rgba(242,244,248,0.97); backdrop-filter:blur(8px);
            font-family:'Sora',sans-serif; font-size:10.5px; font-weight:700;
            letter-spacing:0.8px; text-transform:uppercase; color:var(--blue);
            padding:12px 14px; text-align:center;
            border-bottom:2px solid rgba(25,135,194,0.15); white-space:nowrap;
            position:sticky; top:0; z-index:10;
        }
        thead th.left { text-align:left }
        tbody tr { border-bottom:1px solid rgba(0,0,0,0.05); transition:background 0.15s; cursor:pointer }
        tbody tr:hover { background:rgba(25,135,194,0.05) }
        tbody tr.resaltado { background:rgba(25,135,194,0.13); font-weight:600 }
        tbody td { padding:12px 14px; text-align:center; font-size:13px; color:var(--t2); white-space:nowrap }
        tbody td.left { text-align:left }
        tbody td.muted { color:var(--tm); font-size:12px }

        /* Avatar inicial */
        .user-cell { display:flex; align-items:center; gap:10px }
        .user-av {
            width:30px; height:30px; border-radius:50%; flex-shrink:0;
            background:linear-gradient(135deg,var(--blue),var(--green));
            display:flex; align-items:center; justify-content:center;
            font-size:12px; font-weight:700; color:#fff;
        }

        /* Badge status */
        .badge {
            display:inline-block; padding:3px 10px; border-radius:50px;
            font-size:11px; font-weight:600;
        }
        .badge-active   { background:rgba(24,184,20,0.12);  color:#166e13 }
        .badge-inactive { background:rgba(229,62,62,0.10);  color:#9b2020 }
        .badge-default  { background:rgba(0,0,0,0.06);      color:var(--tm) }

        /* Empty state */
        .empty-state { text-align:center; padding:60px 20px; color:var(--tm) }
        .empty-state i { font-size:48px; margin-bottom:16px; opacity:0.35; display:block }
        .empty-state h4 { font-family:'Sora',sans-serif; font-size:16px; color:var(--t2); margin-bottom:8px }
        .empty-state p { font-size:13px }

        /* Footer */
        .footer {
            border-top:1px solid var(--border); margin:0 36px;
            padding:22px 0; display:flex; align-items:center;
            justify-content:space-between; flex-wrap:wrap; gap:12px;
        }
        .footer a { font-size:12px; color:var(--blue); text-decoration:none }
        .footer a:hover { text-decoration:underline }
        .footer p { font-size:12px; color:var(--tm) }

        /* Back to top */
        .btt {
            position:fixed; bottom:26px; right:26px; width:42px; height:42px; border-radius:50%;
            background:linear-gradient(135deg,var(--blue),var(--green));
            display:flex; align-items:center; justify-content:center;
            color:#fff; font-size:15px; text-decoration:none;
            box-shadow:0 4px 18px var(--blue-glow); z-index:300;
            opacity:0; pointer-events:none; transition:all 0.3s;
        }
        .btt.show { opacity:1; pointer-events:all }
        .btt:hover { transform:translateY(-3px); color:#fff }

        ::-webkit-scrollbar { width:5px; height:5px }
        ::-webkit-scrollbar-track { background:#eef0f5 }
        ::-webkit-scrollbar-thumb { background:#c8d0dc; border-radius:10px }

        @media(max-width:768px) {
            .sidebar { display:none } .topbar { left:0 }
            .main { margin-left:0 } .page-content { padding:20px 16px }
            .stats-row { flex-direction:column }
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
        <a href="history.php"   class="nav-link"><i class="fas fa-clock-rotate-left"></i><span>Historial</span></a>
		<a href="registroadmin.php" class="nav-item nav-link" ><i class="fa fa-user-plus me-2" ></i><span>Registro</span></a>
        <a href="trash.php" class="nav-item nav-link" ><i class="fas fa-truck me-2"></i><span>Servicios</span></a>
        <a href="message.php"   class="nav-link"><i class="fas fa-comment-dots"></i><span>Enviar Msg</span></a>
        <a href="dashboard.php"   class="nav-link"><i class="fas fa-arrow-left"></i><span>Volver</span></a>
    </nav>
</aside>

<!-- ── Topbar ── -->
<header class="topbar" id="topbar">
    <div class="tb-brand">
        <img src="img/LT1.png" alt="Logo">
       
    </div>
    <div class="tb-div"></div>
    <span class="tb-page">Lista de usuarios</span>
    <div class="tb-right">
        
        <div class="tb-avatar">
            <?php echo isset($_SESSION['nombre']) ? strtoupper(substr($_SESSION['nombre'],0,1)) : 'U'; ?>
        </div>
        <a href="logout.php" class="btn-icon btn-logout">
            <i class="fas fa-arrow-right-from-bracket"></i> Salir
        </a>
    </div>
</header>

<!-- ── Main ── -->
<main class="main" id="main">
<div class="page-content">

    <!-- Header -->
    <div class="page-header">
        <div>
            <div class="page-label">Gestión</div>
            <div class="page-title">Lista de usuarios</div>
        </div>
    </div>

    <?php if (!$db_ok): ?>
    <div class="db-warn">
        <i class="fas fa-triangle-exclamation"></i>
        <div><strong>Sin conexión a base de datos.</strong> Configura <code>config/dbsec.php</code> para ver los usuarios.</div>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <?php
    $total    = count($usuarios);
    $activos  = count(array_filter($usuarios, fn($r) => strtolower($r['status'] ?? '') === 'activo'));
    $inactivos = $total - $activos;
    ?>
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon ic-blue"><i class="fas fa-users"></i></div>
            <div class="stat-info">
                <div class="num"><?php echo $total; ?></div>
                <div class="lbl">Total usuarios</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-green"><i class="fas fa-circle-check"></i></div>
            <div class="stat-info">
                <div class="num"><?php echo $activos; ?></div>
                <div class="lbl">Activos</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-red"><i class="fas fa-circle-xmark"></i></div>
            <div class="stat-info">
                <div class="num"><?php echo $inactivos; ?></div>
                <div class="lbl">Inactivos</div>
            </div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="toolbar" style="margin-bottom:20px;">
        <div class="search-bar">
            <i class="fas fa-magnifying-glass"></i>
            <input type="text" id="buscarNombre" placeholder="Buscar por nombre, dirección…" oninput="buscarYResaltar()">
        </div>
        <button type="button" class="btn-excel" onclick="descargarExcel()">
            <i class="fas fa-file-excel"></i> Descargar Excel
        </button>
    </div>

    <!-- Tabla -->
    <div class="card">
        <div class="card-head">
            <div class="card-head-left">
                <div class="ch-icon ic-blue"><i class="fas fa-users"></i></div>
                <h3>Usuarios registrados</h3>
            </div>
            <span class="count-badge"><?php echo $total; ?> usuarios</span>
        </div>

        <?php if (empty($usuarios)): ?>
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <h4>Sin usuarios registrados</h4>
            <p>Agrega usuarios desde la sección <strong>Agregar</strong>.</p>
        </div>
        <?php else: ?>
        <div class="tbl-scroll">
            <table id="tableData">
                <thead>
                    <tr>
                        <th>Id</th>
                                <th>Nombre</th>
                                <th>Dirección</th>
                                <th>Correo</th>
                                <th>Celular</th>
                                <th>Tarjeta</th>
                                <th>Residencial</th>
                                <th>Rfid</th>
                                <th>Status</th>
                                
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($usuarios as $row):
                    // ✅ htmlspecialchars en todos los campos
                    $id        = htmlspecialchars($row['Id']        ?? '');
                    $nombre    = htmlspecialchars($row['nombre']    ?? '');
                    $direccion = htmlspecialchars($row['direccion'] ?? '');
                    $correo    = htmlspecialchars($row['correo']    ?? '');
                    $celular   = htmlspecialchars($row['celular']   ?? '');
                    $tarjeta   = htmlspecialchars($row['tarjeta']   ?? '');
                    $residencial= htmlspecialchars($row['residencial']   ?? '');
                    $rfid   = htmlspecialchars($row['rfid']   ?? '');
                    $status    = htmlspecialchars($row['status']    ?? '');
                    $inicial   = strtoupper(substr($nombre, 0, 1));

                    $badgeClass = 'badge-default';
                    if (strtolower($status) === 'activo')   $badgeClass = 'badge-active';
                    if (strtolower($status) === 'inactivo') $badgeClass = 'badge-inactive';
                ?>
                <tr ondblclick="redirectToUser('<?php echo $id; ?>')">
                    <td class="muted"><?php echo $id; ?></td>
                    <td class="left">
                        <div class="user-cell">
                            <div class="user-av"><?php echo $inicial; ?></div>
                            <?php echo $nombre; ?>
                        </div>
                    </td>
                    <td><?php echo $direccion; ?></td>
                    <td><?php echo $correo; ?></td>
                    <td><?php echo $celular; ?></td>
                    <td class="muted"><?php echo $tarjeta; ?></td>
                    <td><?php echo $residencial; ?></td>
                    <td><?php echo $rfid; ?></td>
                    <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $status ?: '—'; ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
<!-- Footer -->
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
            © <?php echo date('Y'); ?> Logisterra · Panel de administración
        </p>
    </div>

    <!-- Logo derecha -->
    <div>
        <img src="img/TL1.png" alt="Logo Digitall" style="height: 30px; width: auto;">
    </div>
</footer>
</main>

<a href="#" class="btt" id="btt"><i class="fas fa-arrow-up"></i></a>

<!-- ✅ Solo Bootstrap 5 + jQuery una vez -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
/* ── Toggle sidebar ── */
const sidebar = document.getElementById('sidebar');
const topbar  = document.getElementById('topbar');
const mainEl  = document.getElementById('main');
document.getElementById('sbToggle').addEventListener('click', () => {
    const exp = sidebar.classList.toggle('expanded');
    topbar.classList.toggle('shifted', exp);
    mainEl.style.marginLeft = exp ? 'var(--so)' : 'var(--sw)';
});

/* ── Redirigir al doble clic ── */
function redirectToUser(id) {
    window.location.href = "resumen_user.php?id=" + id;
}

/* ── Buscar y resaltar ── */
function buscarYResaltar() {
    const q = document.getElementById('buscarNombre').value.toLowerCase();
    document.querySelectorAll('tbody tr').forEach(tr => {
        const txt = [...tr.querySelectorAll('td')].map(td => td.textContent.toLowerCase()).join(' ');
        tr.classList.toggle('resaltado', q.length > 0 && txt.includes(q));
        tr.style.display = (q.length === 0 || txt.includes(q)) ? '' : 'none';
    });
}

/* ── Descargar Excel ── */
function descargarExcel() {
    const tabla = document.getElementById("tableData");
    const filas = tabla.querySelectorAll("tr");
    const datos = [];
    filas.forEach(fila => {
        const celdas = fila.querySelectorAll("td, th");
        const fila_datos = [];
        celdas.forEach((celda, i) => {
            if (i !== 8) fila_datos.push(celda.innerText); // excluir columna Acción
        });
        datos.push(fila_datos);
    });
    const wb = XLSX.utils.book_new();
    const ws = XLSX.utils.aoa_to_sheet(datos);
    XLSX.utils.book_append_sheet(wb, ws, "Usuarios");
    XLSX.writeFile(wb, "usuarios.xlsx");
}

/* ── Back to top ── */
window.addEventListener('scroll', () =>
    document.getElementById('btt').classList.toggle('show', scrollY > 200)
);
</script>

</body>
</html>
