<?php
//add.php
session_start();
date_default_timezone_set("America/Mexico_City");
ini_set('display_errors', 0);
error_reporting(0);

// ✅ Headers de seguridad
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

// ✅ Verificar sesión PRIMERO — antes de conectar a BD
if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

// ✅ Credenciales en archivo externo — incluido UNA sola vez
include 'config/dbsec.php';

// ✅ Una sola conexión a la BD
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Conexión fallida.");
}
$db_ok = true;

// ✅ Sanitizar nombre de sesión
$nombre_display = htmlspecialchars($_SESSION['nombre'] ?? 'U', ENT_QUOTES, 'UTF-8');
$nombre_inicial = strtoupper(substr($nombre_display, 0, 1));

// ── Leer usuarios ──
$usuarios = [];
$result = $conn->query("SELECT * FROM usuarios ORDER BY nombre ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) $usuarios[] = $row;
}

$total     = count($usuarios);
$activos   = count(array_filter($usuarios, fn($r) => strtolower($r['status'] ?? '') === 'activo'));
$inactivos = $total - $activos;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Agregar Usuario – Logisterra</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="img/escsinfon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --bg-base:        #f2f4f8;
            --bg-card:        rgba(255,255,255,0.88);
            --bg-card-hover:  rgba(255,255,255,0.97);
            --border:         rgba(0,0,0,0.08);
            --border-focus:   rgba(25,135,194,0.50);
            --blue:           #1987C2;
            --blue-light:     #1572a8;
            --blue-glow:      rgba(25,135,194,0.18);
            --green:          #18b814;
            --danger:         #e53e3e;
            --amber:          #d97706;
            --text-primary:   #0d1117;
            --text-secondary: #4a5568;
            --text-muted:     #9aa3b0;
            --radius:         18px;
            --radius-sm:      10px;
            --sidebar-w:      72px;
            --sidebar-open:   240px;
            --topbar-h:       62px;
            --transition:     0.38s cubic-bezier(0.4,0,0.2,1);
        }

        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior: smooth; }
        body { font-family:'DM Sans',sans-serif; background:var(--bg-base); color:var(--text-primary); min-height:100vh; }

        body::before {
            content:''; position:fixed; top:-200px; left:-200px;
            width:600px; height:600px;
            background:radial-gradient(circle, rgba(25,135,194,0.09) 0%, transparent 65%);
            border-radius:50%; pointer-events:none; z-index:0;
            animation: blob 20s ease-in-out infinite alternate;
        }
        @keyframes blob { from{transform:translate(0,0)} to{transform:translate(40px,30px)} }

        /* ── Sidebar ── */
        .sidebar {
            position:fixed; top:0; left:0; width:var(--sidebar-w); height:100vh;
            background:rgba(255,255,255,0.92); backdrop-filter:blur(24px);
            border-right:1px solid var(--border); box-shadow:2px 0 20px rgba(0,0,0,0.07);
            display:flex; flex-direction:column; align-items:center;
            padding:18px 0 24px; z-index:200;
            transition:width var(--transition); overflow:hidden;
        }
        .sidebar.expanded { width:var(--sidebar-open); }
        .sidebar-toggle {
            width:36px; height:36px; background:rgba(25,135,194,0.10);
            border:1px solid rgba(25,135,194,0.20); border-radius:10px;
            display:flex; align-items:center; justify-content:center;
            cursor:pointer; color:var(--blue); font-size:13px;
            margin-bottom:18px; flex-shrink:0; transition:all 0.2s;
        }
        .sidebar-toggle:hover { background:rgba(25,135,194,0.18); }
        .sidebar-toggle i { transition:transform var(--transition); }
        .sidebar.expanded .sidebar-toggle i { transform:rotate(180deg); }
        .sidebar-logo {
            display:flex; align-items:center; gap:10px; padding:0 14px;
            margin-bottom:22px; flex-shrink:0; overflow:hidden; width:100%;
        }
        .sidebar-logo img { width:38px; height:38px; object-fit:contain; flex-shrink:0; border-radius:8px; }
        .sidebar-logo-text {
            font-family:'Sora',sans-serif; font-size:13px; font-weight:700;
            white-space:nowrap; opacity:0; transition:opacity 0.25s 0.1s;
            background:linear-gradient(90deg,var(--blue),var(--green));
            -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
        }
        .sidebar.expanded .sidebar-logo-text { opacity:1; }
        .nav-links { width:100%; flex:1; }
        .nav-link {
            display:flex; align-items:center; gap:14px; padding:12px 14px;
            color:var(--text-secondary); text-decoration:none; font-size:13.5px;
            font-weight:500; white-space:nowrap; border-left:3px solid transparent;
            transition:all 0.2s; margin:1px 0;
        }
        .nav-link i { width:22px; text-align:center; font-size:15px; color:var(--blue); flex-shrink:0; }
        .nav-link span { opacity:0; transition:opacity 0.2s; pointer-events:none; }
        .sidebar.expanded .nav-link span { opacity:1; }
        .nav-link:hover { color:var(--blue); background:rgba(25,135,194,0.07); border-left-color:var(--blue); }
        .nav-link.active { color:var(--blue); background:rgba(25,135,194,0.10); border-left-color:var(--blue); font-weight:600; }
        .nav-link.danger i { color:var(--danger); }
        .nav-link.danger:hover { color:var(--danger); background:rgba(229,62,62,0.06); border-left-color:var(--danger); }
        .sidebar-bottom { margin-top:auto; width:100%; }

        /* ── Topbar ── */
        .topbar {
            position:fixed; top:0; left:var(--sidebar-w); right:0; height:var(--topbar-h);
            background:rgba(255,255,255,0.82); backdrop-filter:blur(20px);
            border-bottom:1px solid var(--border); box-shadow:0 1px 16px rgba(0,0,0,0.06);
            display:flex; align-items:center; padding:0 32px; gap:12px;
            z-index:100; transition:left var(--transition);
        }
        .topbar.shifted { left:var(--sidebar-open); }
        .topbar-brand { display:flex; align-items:center; gap:10px; }
        .topbar-brand img { height:32px; width:auto; object-fit:contain; }
        .topbar-divider { width:1px; height:20px; background:var(--border); }
        .topbar-page { font-size:13px; color:var(--text-muted); }
        .topbar-right { margin-left:auto; display:flex; align-items:center; gap:12px; }
        .topbar-avatar {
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
        .btn-logout:hover { background:rgba(229,62,62,0.15); color:var(--danger); transform:translateY(-1px); }

        /* ── Main ── */
        .main { margin-left:var(--sidebar-w); padding-top:var(--topbar-h); position:relative; z-index:1; min-height:100vh; }
        .page-content { padding:36px 40px; }
        .page-header { margin-bottom:32px; }
        .page-label { font-size:11px; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:var(--blue); margin-bottom:8px; }
        .page-title { font-family:'Sora',sans-serif; font-size:26px; font-weight:700; }

        /* ── Layout ── */
        .layout-grid { display:grid; grid-template-columns:340px 1fr; gap:24px; align-items:start; }

        /* ── Cards ── */
        .card { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); backdrop-filter:blur(12px); box-shadow:0 2px 16px rgba(0,0,0,0.06); overflow:hidden; }
        .card-header { padding:22px 28px 18px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
        .card-header-icon { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0; }
        .icon-blue  { background:rgba(25,135,194,0.12); color:var(--blue); }
        .icon-green { background:rgba(24,184,20,0.11);  color:var(--green); }
        .card-header h3 { font-family:'Sora',sans-serif; font-size:15px; font-weight:600; }
        .card-body { padding:24px 28px; }

        /* ── Forms ── */
        .form-group { margin-bottom:16px; }
        .form-label { display:block; font-size:12px; font-weight:600; color:var(--text-secondary); margin-bottom:6px; letter-spacing:0.3px; }
        .form-control {
            width:100%; padding:11px 14px; background:rgba(255,255,255,0.7);
            border:1px solid var(--border); border-radius:var(--radius-sm);
            font-family:'DM Sans',sans-serif; font-size:14px; color:var(--text-primary);
            outline:none; transition:all 0.2s;
        }
        .form-control:focus { border-color:var(--border-focus); box-shadow:0 0 0 3px rgba(25,135,194,0.12); background:#fff; }
        .form-control::placeholder { color:var(--text-muted); }

        /* ── Buttons ── */
        .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:12px 22px; border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:14px; font-weight:600; cursor:pointer; border:none; transition:all 0.22s; text-decoration:none; }
        .btn-primary { background:linear-gradient(135deg,var(--blue),var(--blue-light)); color:#fff; box-shadow:0 4px 16px var(--blue-glow); width:100%; }
        .btn-primary:hover { transform:translateY(-2px); box-shadow:0 8px 24px var(--blue-glow); }
        .btn-secondary { background:rgba(0,0,0,0.05); color:var(--text-secondary); border:1px solid var(--border); width:100%; }
        .btn-secondary:hover { background:rgba(0,0,0,0.09); }
        .btn-excel { background:rgba(24,184,20,0.10); color:var(--green); border:1px solid rgba(24,184,20,0.25); width:100%; }
        .btn-excel:hover { background:rgba(24,184,20,0.18); }
        .btn-divider { height:1px; background:var(--border); margin:16px 0; }

        /* ── File input ── */
        .file-wrap { position:relative; background:rgba(255,255,255,0.6); border:1px dashed rgba(25,135,194,0.3); border-radius:var(--radius-sm); padding:16px; text-align:center; transition:all 0.2s; cursor:pointer; }
        .file-wrap:hover { border-color:var(--blue); background:rgba(25,135,194,0.04); }
        .file-wrap input[type="file"] { position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; }
        .file-wrap i { font-size:22px; color:var(--blue); margin-bottom:6px; display:block; }
        .file-wrap p { font-size:12px; color:var(--text-muted); margin:0; }
        .file-wrap strong { font-size:13px; color:var(--text-secondary); display:block; margin-bottom:4px; }

        /* ── Alerts ── */
        .alert { padding:12px 18px; border-radius:var(--radius-sm); font-size:13px; font-weight:500; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
        .alert-success { background:rgba(24,184,20,0.10); color:#1a6e17; border:1px solid rgba(24,184,20,0.25); }
        .alert-danger  { background:rgba(229,62,62,0.09); color:#9b2020; border:1px solid rgba(229,62,62,0.25); }

        /* ── Table ── */
        .table-wrap { overflow-x:auto; }
        .search-bar { position:relative; margin-bottom:20px; }
        .search-bar input { width:100%; padding:11px 14px 11px 42px; background:rgba(255,255,255,0.7); border:1px solid var(--border); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:14px; outline:none; transition:all 0.2s; }
        .search-bar input:focus { border-color:var(--border-focus); box-shadow:0 0 0 3px rgba(25,135,194,0.10); }
        .search-bar i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:14px; pointer-events:none; }

        table { width:100%; border-collapse:collapse; }
        thead th { font-family:'Sora',sans-serif; font-size:11px; font-weight:700; letter-spacing:0.8px; text-transform:uppercase; color:var(--blue); padding:12px 14px; text-align:center; border-bottom:2px solid rgba(25,135,194,0.15); white-space:nowrap; }
        tbody tr { border-bottom:1px solid rgba(0,0,0,0.05); transition:background 0.15s; cursor:pointer; }
        tbody tr:hover { background:rgba(25,135,194,0.05); }
        tbody tr.resaltado { background:rgba(25,135,194,0.12); font-weight:600; }
        tbody td { padding:12px 14px; text-align:center; font-size:13px; color:var(--text-secondary); white-space:nowrap; }
        .action-btns { display:flex; align-items:center; justify-content:center; gap:10px; }
        .action-btns a { width:30px; height:30px; border-radius:8px; display:flex; align-items:center; justify-content:center; text-decoration:none; font-size:13px; transition:all 0.2s; }
        .btn-edit { background:rgba(24,184,20,0.12); color:var(--green); }
        .btn-del  { background:rgba(229,62,62,0.10); color:var(--danger); }
        .btn-edit:hover { background:rgba(24,184,20,0.22); }
        .btn-del:hover  { background:rgba(229,62,62,0.20); }

        .badge { display:inline-block; padding:3px 10px; border-radius:50px; font-size:11px; font-weight:600; }
        .badge-active   { background:rgba(24,184,20,0.12); color:#1a7518; }
        .badge-inactive { background:rgba(229,62,62,0.10); color:#9b2020; }
        .badge-default  { background:rgba(0,0,0,0.06); color:var(--text-muted); }

        /* ── Stats ── */
        .stats-row { display:flex; gap:16px; flex-wrap:wrap; }
        .stat-card { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); padding:16px 20px; flex:1; min-width:120px; display:flex; align-items:center; gap:14px; }
        .stat-icon { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0; }
        .ic-blue  { background:rgba(25,135,194,0.12); color:var(--blue); }
        .ic-green { background:rgba(24,184,20,0.11);  color:var(--green); }
        .ic-red   { background:rgba(229,62,62,0.10);  color:var(--danger); }
        .stat-info .num { font-family:'Sora',sans-serif; font-size:22px; font-weight:700; }
        .stat-info .lbl { font-size:12px; color:var(--text-muted); margin-top:2px; }

        .help-icon { display:inline-flex; align-items:center; justify-content:center; width:20px; height:20px; background:#007bff; color:white; border-radius:50%; font-size:14px; cursor:pointer; }

        /* ── Back to top ── */
        .back-top { position:fixed; bottom:26px; right:26px; width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,var(--blue),var(--green)); display:flex; align-items:center; justify-content:center; color:#fff; font-size:15px; text-decoration:none; box-shadow:0 4px 18px var(--blue-glow); z-index:300; opacity:0; pointer-events:none; transition:all 0.3s; }
        .back-top.show { opacity:1; pointer-events:all; }
        .back-top:hover { transform:translateY(-3px); color:#fff; }

        ::-webkit-scrollbar { width:5px; height:5px; }
        ::-webkit-scrollbar-track { background:#eef0f5; }
        ::-webkit-scrollbar-thumb { background:#c8d0dc; border-radius:10px; }

        @media (max-width:1100px) { .layout-grid { grid-template-columns:1fr; } }
        @media (max-width:768px) { .sidebar{display:none;} .topbar{left:0;} .main{margin-left:0;} .page-content{padding:20px 16px;} }
    </style>
</head>
<body>

<!-- ── Sidebar ── -->
<aside class="sidebar" id="sidebar">
    <button class="sidebar-toggle" id="sidebarToggle" title="Expandir/Colapsar menú">
        <i class="fas fa-chevron-right"></i>
    </button>
    <div class="sidebar-logo">
        <img src="img/escsinfon.png" alt="Logo">
        <span class="sidebar-logo-text">Logisterra</span>
    </div>
    <nav class="nav-links">
        <a href="dashboard.php" class="nav-link"><i class="fas fa-house"></i><span>Inicio</span></a>
        <a href="add.php"       class="nav-link active"><i class="fas fa-user-plus"></i><span>Agregar</span></a>
        <a href="payment.php"   class="nav-link"><i class="fas fa-credit-card"></i><span>Pagos</span></a>
        <a href="history.php"   class="nav-link"><i class="fas fa-clock-rotate-left"></i><span>Historial</span></a>
        <a href="registroadmin.php" class="nav-link"><i class="fas fa-user-shield"></i><span>Registro</span></a>
        <a href="trash.php"     class="nav-link"><i class="fas fa-truck"></i><span>Servicios</span></a>
        <a href="message.php"   class="nav-link"><i class="fas fa-comment-dots"></i><span>Enviar Msg</span></a>
        <a href="monitor.php"   class="nav-link"><i class="fas fa-satellite-dish"></i><span>Monitor Live</span></a>
        <div class="sidebar-bottom">
            <a href="logout.php" class="nav-link danger">
                <i class="fas fa-arrow-right-from-bracket"></i><span>Cerrar sesión</span>
            </a>
        </div>
    </nav>
</aside>

<!-- ── Topbar ── -->
<header class="topbar" id="topbar">
    <div class="topbar-brand">
        <img src="img/LT1.png" alt="Logo">
    </div>
    <div class="topbar-divider"></div>
    <span class="topbar-page">Agregar Usuario</span>
    <div class="topbar-right">
        <!-- ✅ Nombre sanitizado -->
        <div class="topbar-avatar"><?php echo $nombre_inicial; ?></div>
        <a href="logout.php" class="btn-logout"><i class="fas fa-arrow-right-from-bracket"></i> Salir</a>
    </div>
</header>

<!-- ── Main ── -->
<main class="main" id="main">
<div class="page-content">

    <div class="page-header">
        <div class="page-label">Gestión de usuarios</div>
        <div class="page-title">Agregar Usuario</div>
    </div>

    <!-- ✅ Alertas de importación sanitizadas -->
    <?php if (isset($_GET['importacion'])): ?>
        <?php if ($_GET['importacion'] === 'exito'): ?>
            <div class="alert alert-success"><i class="fas fa-circle-check"></i> Usuarios importados correctamente.</div>
        <?php elseif ($_GET['importacion'] === 'error'): ?>
            <div class="alert alert-danger">
                <i class="fas fa-circle-xmark"></i>
                Error al importar:
                <?php echo htmlspecialchars(substr($_GET['mensaje'] ?? 'Error desconocido', 0, 200), ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="layout-grid">

        <!-- ── Columna izquierda ── -->
        <div>
            <!-- Formulario nuevo usuario -->
            <div class="card" style="margin-bottom:20px;">
                <div class="card-header">
                    <div class="card-header-icon icon-blue"><i class="fas fa-user-plus"></i></div>
                    <h3>Nuevo usuario</h3>
                </div>
                <div class="card-body">
                    <form action="save_usuarios.php" method="post" onsubmit="return prepararDatos();">
                        <div class="form-group">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="nombre" class="form-control" placeholder="Ana Perez" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Dirección</label>
                            <input type="text" name="direccion" class="form-control" placeholder="Primavera 12345" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Correo electrónico</label>
                            <input type="email" name="correo" class="form-control" placeholder="correo@ejemplo.com" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Celular</label>
                            <input type="tel" name="celular" class="form-control" placeholder="614 000 0000" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <input type="text" name="status" class="form-control" placeholder="activo / inactivo">
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                Tarjeta RFID
                                <span style="font-size:11px;color:#888;font-weight:normal;">(opcional)</span>
                            </label>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <input type="text" name="rfid" id="rfid_visible" class="form-control" placeholder="Número de tarjeta o déjelo vacío">
                                <button type="button"
                                    onclick="document.getElementById('rfid_visible').value='';"
                                    style="padding:8px 12px;background:#e74c3c;color:white;border:none;border-radius:8px;cursor:pointer;">✕</button>
                            </div>
                            <small style="color:#888;">Si el residente no tiene tarjeta RFID déjelo vacío</small>
                        </div>

                        <input type="hidden" name="tarjeta"    id="tarjeta">
                        <input type="hidden" name="token_user" id="token_user">

                        <button type="submit" class="btn btn-primary" name="save_usuarios">
                            <i class="fas fa-floppy-disk"></i> Guardar usuario
                        </button>
                    </form>
                </div>
            </div>

            <!-- Excel -->
            <div class="card">
                <div class="card-header">
                    <div class="card-header-icon icon-green"><i class="fas fa-file-excel"></i></div>
                    <div style="display:flex;gap:100px;align-items:center;">
                        <h3 style="margin:0;">Excel</h3>
                    </div>
                   
                </div>
                <div class="card-body">
                    <form action="importar_excel.php" method="post" enctype="multipart/form-data">
                        <div class="form-group">
                            <label class="form-label">Importar desde archivo</label>
                            <div class="file-wrap">
                                <input type="file" name="archivo_excel" accept=".xlsx,.xls,.csv" required id="fileInput">
                                <i class="fas fa-cloud-arrow-up"></i>
                                <strong id="fileName">Selecciona un archivo</strong>
                                <p>.xlsx · .xls · .csv</p>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-excel">
                            <i class="fas fa-file-import"></i> Importar Excel
                        </button>
                    </form>
                    <div class="btn-divider"></div>
                    <button type="button" class="btn btn-secondary" onclick="descargarExcel()">
                        <i class="fas fa-download"></i> Descargar tabla en Excel
                    </button>
                    <div class="btn-divider"></div>
                    <a href="/plantilla_residentes.xlsx?v=<?php echo filemtime('/var/www/html/plantilla_residentes.xlsx'); ?>" download class="btn btn-excel" style="text-decoration:none;display:block;text-align:center;">
                        <i class="fas fa-file-excel"></i> Descargar plantilla
                    </a>
                </div>
            </div>
        </div>

        <!-- ── Columna derecha: tabla ── -->
        <div class="card">
            <div class="card-header">
                <div class="card-header-icon icon-blue"><i class="fas fa-table"></i></div>
                <h3>Usuarios registrados</h3>
                <div class="stats-row">
                    <div class="stat-card">
                        <div class="stat-icon ic-blue"><i class="fas fa-users"></i></div>
                        <div class="stat-info">
                            <div class="num"><?php echo $total; ?></div>
                            <div class="lbl">Total</div>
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
            </div>
            <div class="card-body">
                <div class="search-bar">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="text" id="buscarNombre" placeholder="Buscar por nombre…"
                           oninput="buscarYResaltar()"
                           onkeydown="if(event.key==='Enter'){ limpiarBusqueda(); }">
                </div>
                <div class="table-wrap">
                    <table id="tabla-datos">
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
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $query  = "SELECT * FROM usuarios";
                        $result = mysqli_query($conn, $query);
                        while ($row = mysqli_fetch_assoc($result)):
                            $id          = htmlspecialchars($row['Id'],          ENT_QUOTES, 'UTF-8');
                            $nombre      = htmlspecialchars($row['nombre'],      ENT_QUOTES, 'UTF-8');
                            $direccion   = htmlspecialchars($row['direccion'],   ENT_QUOTES, 'UTF-8');
                            $correo      = htmlspecialchars($row['correo'],      ENT_QUOTES, 'UTF-8');
                            $celular     = htmlspecialchars($row['celular'],     ENT_QUOTES, 'UTF-8');
                            $tarjeta     = htmlspecialchars($row['tarjeta'],     ENT_QUOTES, 'UTF-8');
                            $residencial = htmlspecialchars($row['residencial'], ENT_QUOTES, 'UTF-8');
                            $status      = htmlspecialchars($row['status'],      ENT_QUOTES, 'UTF-8');
                            $rfid        = htmlspecialchars($row['rfid'],        ENT_QUOTES, 'UTF-8');
                            $badgeClass  = 'badge-default';
                            if (strtolower($status) === 'activo')   $badgeClass = 'badge-active';
                            if (strtolower($status) === 'inactivo') $badgeClass = 'badge-inactive';
                        ?>
                        <tr ondblclick="redirectToUserDetails('<?php echo $id; ?>')">
                            <td><?php echo $id; ?></td>
                            <td><?php echo $nombre; ?></td>
                            <td><?php echo $direccion; ?></td>
                            <td><?php echo $correo; ?></td>
                            <td><?php echo $celular; ?></td>
                            <td><?php echo $tarjeta; ?></td>
                            <td><?php echo $residencial; ?></td>
                            <td><?php echo $rfid; ?></td>
                            <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $status; ?></span></td>
                            <td>
                                <div class="action-btns">
                                    <a href="edit.php?Id=<?php echo $id; ?>" class="btn-edit" title="Editar"><i class="fas fa-pen"></i></a>
                                    <a href="delete_task.php?Id=<?php echo $id; ?>" class="btn-del" title="Eliminar" onclick="return confirmdelete(this.href)"><i class="fas fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<footer style="display:flex;align-items:center;justify-content:space-between;padding:16px 32px;border-top:1px solid var(--border);gap:16px;flex-wrap:wrap;">
    <img src="img/LT1.png" alt="Logo Logisterra" style="height:30px;width:auto;">
    <p style="font-size:13px;color:var(--text-muted);margin:0;flex:1;text-align:center;">
        © <?php echo date('Y'); ?> Logisterra · Panel de administración
    </p>
    <img src="img/ResidenzaMovilApp.png" alt="ResidenzaMovilApp" style="height:35px;width:auto;">
</footer>
</main>

<a href="#" class="back-top" id="backTop"><i class="fas fa-arrow-up"></i></a>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
function limpiarBusqueda() {
    setTimeout(() => { document.getElementById("buscarNombre").value = ""; }, 200);
}

const sidebar   = document.getElementById('sidebar');
const topbar    = document.getElementById('topbar');
const mainEl    = document.getElementById('main');
const toggleBtn = document.getElementById('sidebarToggle');
toggleBtn.addEventListener('click', () => {
    const expanded = sidebar.classList.toggle('expanded');
    topbar.classList.toggle('shifted', expanded);
    mainEl.style.marginLeft = expanded ? 'var(--sidebar-open)' : 'var(--sidebar-w)';
});

function confirmdelete(url) {
    if (confirm("¿Estás seguro de que deseas eliminar este usuario?")) { window.location.href = url; }
    return false;
}

function generarClave() {
    document.getElementById('tarjeta').value = [...Array(7)]
        .map(() => Math.floor(Math.random() * 16).toString(16).toUpperCase()).join('');
}
function generarToken() {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    document.getElementById('token_user').value = [...Array(32)]
        .map(() => chars[Math.floor(Math.random() * chars.length)]).join('');
}
function prepararDatos() { generarClave(); generarToken(); return true; }
window.onload = prepararDatos;

function redirectToUserDetails(id) { window.location.href = "resumen_user.php?id=" + id; }

function buscarYResaltar() {
    const q = document.getElementById('buscarNombre').value.toLowerCase();
    document.querySelectorAll('tbody tr').forEach(fila => {
        const nombre = fila.querySelector('td:nth-child(2)')?.textContent.toLowerCase() || '';
        fila.classList.toggle('resaltado', q.length > 0 && nombre.includes(q));
    });
}

document.getElementById('fileInput').addEventListener('change', function() {
    document.getElementById('fileName').textContent = this.files[0]?.name || 'Selecciona un archivo';
});

function descargarExcel() {
    const tabla = document.getElementById("tabla-datos");
    const filas = tabla.querySelectorAll("tr");
    const datos = [];
    filas.forEach(fila => {
        const celdas = fila.querySelectorAll("td, th");
        const fila_datos = [];
        celdas.forEach((celda, i) => { if (i !== 9) fila_datos.push(celda.innerText); });
        datos.push(fila_datos);
    });
    const wb = XLSX.utils.book_new();
    const ws = XLSX.utils.aoa_to_sheet(datos);
    XLSX.utils.book_append_sheet(wb, ws, "Usuarios");
    XLSX.writeFile(wb, "usuarios.xlsx");
}

const backTop = document.getElementById('backTop');
window.addEventListener('scroll', () => { backTop.classList.toggle('show', window.scrollY > 200); });
</script>
</body>
</html>
