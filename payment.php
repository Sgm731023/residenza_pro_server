<?php
//payment.php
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

// ✅ Validar $year — solo años razonables
$year  = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
if ($year < 2020 || $year > 2099) $year = date('Y');
$tabla = ($year == date('Y')) ? 'pagos' : "pagos$year";

// ✅ Sanitizar nombre de sesión
$nombre_display = htmlspecialchars($_SESSION['nombre'] ?? 'U', ENT_QUOTES, 'UTF-8');
$nombre_inicial = strtoupper(substr($nombre_display, 0, 1));

$db_ok = false;
$conn  = null;

if (file_exists('config/dbsec.php')) {
    include 'config/dbsec.php';
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) $db_ok = true;
}

// ══════════════════════════════════════════════
//  VARIABLES POR DEFECTO
// ══════════════════════════════════════════════
$mensualidad_actual = "";
$dia_limite_actual  = 10;
$flash_msg          = "";
$flash_type         = "info";
$msg_reporte        = "";
$meses_arr          = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];

// ══════════════════════════════════════════════
//  LÓGICA DE BASE DE DATOS
// ══════════════════════════════════════════════
if ($db_ok) {

    // Sincronizar usuarios → pagos
    $conn->query("INSERT INTO pagos (Id, nombre, direccion, dia_limite)
                  SELECT Id, nombre, direccion, 10 FROM usuarios
                  ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), direccion=VALUES(direccion)");

    // Leer mensualidad y día límite
    $r = $conn->query("SELECT mensualidad, dia_limite FROM pagos LIMIT 1");
    if ($r && $r->num_rows > 0) {
        $row = $r->fetch_assoc();
        $mensualidad_actual = $row['mensualidad'] ?? '';
        $dia_limite_actual  = $row['dia_limite']  ?? 10;
    }

    // ── Funciones auxiliares ──
    function mesesValidos() {
        return ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
    }

    function desmarcarMes($conn, $direccion, $mes) {
        if (!in_array($mes, mesesValidos())) return;
        $stmt = $conn->prepare("UPDATE pagos SET $mes = 0 WHERE direccion = ?");
        $stmt->bind_param("s", $direccion);
        $stmt->execute();
    }

    function marcarMes($conn, $direccion, $mes) {
        if (!in_array($mes, mesesValidos())) return;
        $stmt = $conn->prepare("UPDATE pagos SET $mes = 1 WHERE direccion = ?");
        $stmt->bind_param("s", $direccion);
        $stmt->execute();
    }

    function getDireccion($conn, $Id) {
        $stmt = $conn->prepare("SELECT direccion FROM usuarios WHERE Id = ?");
        $stmt->bind_param("s", $Id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) return $res->fetch_assoc()['direccion'];
        return null;
    }

    // ── Desmarcar checkbox ──
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['desmarcar_checkbox'])) {
        // ✅ Prepared statement — sin real_escape_string
        $Id  = trim($_POST['Id']  ?? '');
        $mes = trim($_POST['mes'] ?? '');
        if (!in_array($mes, mesesValidos())) {
            header("Location: " . strtok($_SERVER['REQUEST_URI'], '?')); exit();
        }
        $dir = getDireccion($conn, $Id);
        if ($dir) {
            desmarcarMes($conn, $dir, $mes);
            $_SESSION['flash_msg']  = "Mes $mes desmarcado para este domicilio.";
            $_SESSION['flash_type'] = "info";
        }
        header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
        exit();
    }

    // ── Marcar checkbox ──
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['marcar_checkbox'])) {
        $Id  = trim($_POST['Id']  ?? '');
        $mes = trim($_POST['mes'] ?? '');
        if (!in_array($mes, mesesValidos())) {
            header("Location: " . strtok($_SERVER['REQUEST_URI'], '?')); exit();
        }
        $dir = getDireccion($conn, $Id);
        if ($dir) {
            marcarMes($conn, $dir, $mes);
            $_SESSION['flash_msg']  = "Mes $mes marcado correctamente.";
            $_SESSION['flash_type'] = "success";
        }
        header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
        exit();
    }

    // ── Desmarcar por dirección ──
    if (isset($_POST['desmarcar'], $_POST['confirmar_desmarcar'])) {
        $dir = trim($_POST['direccion'] ?? '');
        $mes = trim($_POST['mes']       ?? '');
        if (!in_array($mes, mesesValidos())) {
            header("Location: " . strtok($_SERVER['REQUEST_URI'], '?')); exit();
        }
        desmarcarMes($conn, $dir, $mes);
        $_SESSION['flash_msg']  = "Mes $mes desmarcado para $dir.";
        $_SESSION['flash_type'] = "info";
        header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
        exit();
    }

    // ── Reporte morosos ──
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['descargar_reporte'])) {
        $dia_actual = (int)date('j');
        if ($dia_actual <= (int)$dia_limite_actual) {
            $msg_reporte = "El reporte estará disponible a partir del día " . ((int)$dia_limite_actual + 1) . " del mes.";
        } else {
            $mes_idx = (int)date('n');
            $col     = $meses_arr[$mes_idx - 1];
            $anio    = date('Y');
            $stmt    = $conn->prepare("SELECT Id, nombre, direccion FROM pagos WHERE $col = 0 ORDER BY direccion, nombre");
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $res->num_rows > 0) {
                header('Content-Type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename="morosos_' . $col . '_' . $anio . '.xls"');
                header('Pragma: no-cache'); header('Expires: 0');
                echo "<table border='1'><tr><th colspan='3'>MOROSOS " . strtoupper($col) . " $anio</th></tr>";
                echo "<tr><th>ID</th><th>NOMBRE</th><th>DIRECCIÓN</th></tr>";
                while ($row = $res->fetch_assoc()) {
                    echo "<tr><td>" . htmlspecialchars($row['Id'])        . "</td>"
                       . "<td>" . htmlspecialchars($row['nombre'])    . "</td>"
                       . "<td>" . htmlspecialchars($row['direccion']) . "</td></tr>";
                }
                echo "</table>";
                exit();
            } else {
                $msg_reporte = "No hay morosos para $col $anio.";
            }
        }
        if ($msg_reporte) {
            $_SESSION['flash_msg']  = $msg_reporte;
            $_SESSION['flash_type'] = "info";
            header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
            exit();
        }
    }

} // fin if($db_ok)

// ── Leer mensajes flash ──
if (isset($_SESSION['flash_msg'])) {
    $flash_msg  = addslashes($_SESSION['flash_msg']);
    $flash_type = $_SESSION['flash_type'] ?? 'info';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Pagos – Logisterra</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="img/escsinfon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        :root {
            --bg:#f2f4f8;--card:rgba(255,255,255,0.88);--border:rgba(0,0,0,0.08);
            --bfocus:rgba(25,135,194,0.45);--blue:#1987C2;--blue-lt:#1572a8;
            --blue-glow:rgba(25,135,194,0.18);--green:#18b814;--danger:#e53e3e;
            --amber:#d97706;--t1:#0d1117;--t2:#4a5568;--tm:#9aa3b0;
            --r:18px;--rs:10px;--sw:72px;--so:260px;--th:62px;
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

        /* Config sidebar */
        .sb-section{width:100%;padding:0 12px;opacity:0;pointer-events:none;transition:opacity 0.2s}
        .sidebar.expanded .sb-section{opacity:1;pointer-events:all}
        .sb-sec-title{font-size:10px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;
            color:var(--tm);padding:14px 2px 8px;white-space:nowrap}
        .sb-input{width:100%;padding:9px 12px;background:rgba(255,255,255,0.8);
            border:1px solid var(--border);border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;font-size:13px;color:var(--t1);
            outline:none;transition:all 0.2s;margin-bottom:8px}
        .sb-input:focus{border-color:var(--bfocus);box-shadow:0 0 0 3px rgba(25,135,194,0.10)}
        .sb-input::placeholder{color:var(--tm)}
        .sb-label{display:block;font-size:11px;font-weight:600;color:var(--t2);margin-bottom:5px;white-space:nowrap}
        .sb-btn{width:100%;padding:9px 12px;border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;font-size:12px;font-weight:600;
            cursor:pointer;border:none;transition:all 0.2s;
            display:flex;align-items:center;gap:7px;justify-content:center;margin-bottom:8px}
        .sb-blue{background:rgba(25,135,194,0.12);color:var(--blue);border:1px solid rgba(25,135,194,0.22)}
        .sb-blue:hover{background:rgba(25,135,194,0.22)}
        .sb-red{background:rgba(229,62,62,0.10);color:var(--danger);border:1px solid rgba(229,62,62,0.22)}
        .sb-red:hover{background:rgba(229,62,62,0.20)}
        .sb-green{background:rgba(24,184,20,0.10);color:var(--green);border:1px solid rgba(24,184,20,0.22)}
        .sb-green:hover{background:rgba(24,184,20,0.20)}
        .sb-prefix{display:flex;align-items:center;border:1px solid var(--border);
            border-radius:var(--rs);overflow:hidden;margin-bottom:8px;background:rgba(255,255,255,0.8)}
        .sb-prefix span{padding:9px 10px;font-size:13px;color:var(--tm);
            background:rgba(0,0,0,0.04);border-right:1px solid var(--border)}
        .sb-prefix input{flex:1;padding:9px 10px;border:none;outline:none;
            font-family:'DM Sans',sans-serif;font-size:13px;background:transparent;color:var(--t1)}
        .sb-divider{height:1px;background:var(--border);margin:10px 0}
        .sb-bottom{margin-top:auto;width:100%}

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

        /* Year dropdown */
        .yr-dd{position:relative}
        .yr-btn{display:inline-flex;align-items:center;gap:8px;
            background:rgba(25,135,194,0.10);color:var(--blue);
            border:1px solid rgba(25,135,194,0.25);border-radius:10px;
            padding:7px 14px;font-size:13px;font-weight:600;
            cursor:pointer;text-decoration:none;transition:all 0.2s}
        .yr-btn:hover{background:rgba(25,135,194,0.18);color:var(--blue)}
        .yr-menu{position:absolute;top:calc(100% + 8px);right:0;
            background:#fff;border:1px solid var(--border);border-radius:var(--rs);
            box-shadow:0 8px 30px rgba(0,0,0,0.12);min-width:140px;z-index:300;
            display:none;overflow:hidden}
        .yr-dd.open .yr-menu{display:block}
        .yr-menu a{display:block;padding:10px 16px;font-size:13px;color:var(--t2);text-decoration:none;transition:all 0.15s}
        .yr-menu a:hover{background:rgba(25,135,194,0.07);color:var(--blue)}

        /* Main */
        .main{margin-left:var(--sw);padding-top:var(--th);position:relative;z-index:1;min-height:100vh}
        .page-content{padding:32px 36px}
        .page-header{margin-bottom:24px;display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:12px}
        .page-label{font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--blue);margin-bottom:6px}
        .page-title{font-family:'Sora',sans-serif;font-size:24px;font-weight:700}

        /* Search */
        .search-bar{position:relative}
        .search-bar input{padding:9px 14px 9px 40px;background:rgba(255,255,255,0.9);
            border:1px solid var(--border);border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;font-size:13px;outline:none;transition:all 0.2s;width:220px}
        .search-bar input:focus{border-color:var(--bfocus);box-shadow:0 0 0 3px rgba(25,135,194,0.10);width:280px}
        .search-bar i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--tm);font-size:13px;pointer-events:none}

        /* Note & DB warn */
        .note{display:flex;align-items:center;gap:10px;
            background:rgba(25,135,194,0.07);border:1px solid rgba(25,135,194,0.18);
            border-radius:var(--rs);padding:12px 16px;font-size:12.5px;color:var(--t2);margin-bottom:20px}
        .note i{color:var(--blue);flex-shrink:0}
        .db-warn{display:flex;align-items:center;gap:10px;
            background:rgba(217,119,6,0.10);border:1px solid rgba(217,119,6,0.25);
            border-radius:var(--rs);padding:14px 18px;font-size:13px;color:#92400e;margin-bottom:20px}
        .db-warn i{color:var(--amber);flex-shrink:0;font-size:16px}

        /* Card */
        .card{background:var(--card);border:1px solid var(--border);border-radius:var(--r);
            backdrop-filter:blur(12px);box-shadow:0 2px 16px rgba(0,0,0,0.06);overflow:hidden}
        .card-head{padding:18px 24px;border-bottom:1px solid var(--border);
            display:flex;align-items:center;gap:12px}
        .ch-icon{width:38px;height:38px;border-radius:10px;
            display:flex;align-items:center;justify-content:center;font-size:16px}
        .ic-blue{background:rgba(25,135,194,0.12);color:var(--blue)}
        .card-head h3{font-family:'Sora',sans-serif;font-size:15px;font-weight:600}

        /* Table */
        .tbl-scroll{overflow-x:auto;max-height:calc(100vh - 290px)}
        table{width:100%;border-collapse:collapse}
        thead{position:sticky;top:0;z-index:10}
        thead th{background:rgba(242,244,248,0.97);backdrop-filter:blur(8px);
            font-family:'Sora',sans-serif;font-size:10.5px;font-weight:700;
            letter-spacing:0.8px;text-transform:uppercase;color:var(--blue);
            padding:12px 10px;text-align:center;
            border-bottom:2px solid rgba(25,135,194,0.15);white-space:nowrap}
        thead th.left{text-align:left}
        tbody tr{border-bottom:1px solid rgba(0,0,0,0.05);transition:background 0.15s;cursor:pointer}
        tbody tr:hover{background:rgba(25,135,194,0.05)}
        tbody tr.resaltado{background:rgba(25,135,194,0.12);font-weight:600}
        tbody td{padding:10px 10px;text-align:center;font-size:13px;color:var(--t2);white-space:nowrap}
        tbody td.left{text-align:left}
        tbody td.muted{color:var(--tm);font-size:12px}

        .pay-chk{appearance:none;-webkit-appearance:none;width:20px;height:20px;
            border:2px solid #dcdcdc;border-radius:4px;background-color:white;
            cursor:pointer;display:inline-block;vertical-align:middle;transition:all 0.2s}
        .pay-chk:checked{background-color:#4CAF50;border-color:#4CAF50;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' fill='white' viewBox='0 0 16 16'%3E%3Cpath d='M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0z'/%3E%3C/svg%3E");
            background-repeat:no-repeat;background-position:center}
        .pay-chk:hover:not(:checked){border-color:#1987C2}

        .btt{position:fixed;bottom:26px;right:26px;width:42px;height:42px;border-radius:50%;
            background:linear-gradient(135deg,var(--blue),var(--green));
            display:flex;align-items:center;justify-content:center;
            color:#fff;font-size:15px;text-decoration:none;
            box-shadow:0 4px 18px var(--blue-glow);z-index:300;
            opacity:0;pointer-events:none;transition:all 0.3s}
        .btt.show{opacity:1;pointer-events:all}
        .btt:hover{transform:translateY(-3px);color:#fff}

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
        <a href="payment.php"   class="nav-link active"><i class="fas fa-credit-card"></i><span>Pagos</span></a>
        <a href="history.php"   class="nav-link"><i class="fas fa-clock-rotate-left"></i><span>Historial</span></a>
        <a href="message.php"   class="nav-link"><i class="fas fa-comment-dots"></i><span>Enviar Msg</span></a>
        <a href="monitor.php"   class="nav-link"><i class="fas fa-satellite-dish"></i><span>Monitor Live</span></a>
        <div class="sb-bottom">
            <a href="logout.php" class="nav-link danger">
                <i class="fas fa-arrow-right-from-bracket"></i><span>Cerrar sesión</span>
            </a>
        </div>

        <!-- Config section -->
        <div class="sb-section">
            <div class="sb-divider"></div>
            <div class="sb-sec-title">Configuración</div>

            <!-- Mensualidad -->
            <form action="actualizar_mensualidad.php" method="POST"
                  onsubmit="return confirmarCambio()">
                <label class="sb-label"><i class="fas fa-dollar-sign" style="color:var(--green);margin-right:4px"></i>Costo mensual</label>
                <div class="sb-prefix">
                    <span>$</span>
                    <input type="text" name="mensualidad" id="mensualidad"
                           placeholder="Ej: 100.00"
                           value="<?php echo htmlspecialchars($mensualidad_actual); ?>">
                </div>
                <button type="submit" class="sb-btn sb-green">
                    <i class="fas fa-floppy-disk"></i> Actualizar mensualidad
                </button>
            </form>
            <div class="sb-divider"></div>

            <!-- Día límite -->
            <form action="actualizar_dia_limite.php" method="POST"
                  onsubmit="return confirmarDiaLimite()">
                <label class="sb-label"><i class="fas fa-calendar-day" style="color:var(--amber);margin-right:4px"></i>Día límite (1–31)</label>
                <input type="number" name="dia" id="dia" min="1" max="31"
                       class="sb-input" required
                       value="<?php echo htmlspecialchars($dia_limite_actual); ?>">
                <button type="submit" class="sb-btn sb-blue">
                    <i class="fas fa-floppy-disk"></i> Actualizar día límite
                </button>
            </form>
            <div class="sb-divider"></div>

            <!-- Recordatorio -->
            <form id="formRecordatorio" onsubmit="enviarRecordatorio(event)">
                <label class="sb-label"><i class="fas fa-bell" style="color:var(--amber);margin-right:4px"></i>Recordatorio automático</label>
                <input type="number" class="sb-input" id="dia_envio" name="dia_envio" min="1" max="31" required placeholder="Día (1–31)" value="3">
                <input type="time" class="sb-input" id="hora_envio" name="hora_envio" required value="09:00">
                <textarea class="sb-input" id="mensaje" name="mensaje" rows="2" required
                          style="resize:vertical">Recordatorio de pago mensual</textarea>
                <button type="submit" class="sb-btn sb-blue">
                    <i class="fas fa-clock"></i> Programar recordatorio
                </button>
            </form>
            <div id="listaRecordatorios" style="font-size:11px;color:var(--tm);padding:4px 0"></div>
            <div class="sb-divider"></div>

            <!-- Reporte morosos -->
            <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <button type="submit" name="descargar_reporte" class="sb-btn sb-red">
                    <i class="fas fa-file-arrow-down"></i> Reporte de morosos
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
    <span class="tb-page">Pagos <?php echo $year; ?></span>
    <div class="tb-right">
        <?php
        $tablas_historicas = [];
        if ($db_ok) {
            $result_tablas = $conn->query("SHOW TABLES LIKE 'pagos%'");
            while ($row_t = $result_tablas->fetch_array()) {
                $t = $row_t[0];
                if (preg_match('/^pagos(\d{4})$/', $t, $matches)) {
                    $tablas_historicas[] = $matches[1];
                }
            }
            sort($tablas_historicas);
        }
        ?>
        <div class="yr-dd" id="yrDd">
            <a href="#" class="yr-btn"
               onclick="document.getElementById('yrDd').classList.toggle('open');return false;">
                <i class="fas fa-calendar"></i> <?php echo $year; ?>
                <i class="fas fa-chevron-down" style="font-size:10px"></i>
            </a>
            <div class="yr-menu">
                <a href="payment.php" style="font-weight:bold"><?php echo date('Y'); ?> (actual)</a>
                <?php if (empty($tablas_historicas)): ?>
                    <a href="#" style="color:gray;pointer-events:none">Sin historial aún</a>
                <?php else: ?>
                    <?php foreach ($tablas_historicas as $anio): ?>
                        <a href="payment.php?year=<?php echo intval($anio); ?>"><?php echo intval($anio); ?></a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- ✅ Nombre sanitizado -->
        <div class="tb-avatar"><?php echo $nombre_inicial; ?></div>
        <a href="logout.php" class="btn-logout"><i class="fas fa-arrow-right-from-bracket"></i> Salir</a>
    </div>
</header>

<!-- ── Main ── -->
<main class="main" id="main">
<div class="page-content">

    <div class="page-header">
        <div>
            <div class="page-label">Control de pagos</div>
            <div class="page-title">Pagos de usuarios</div>
        </div>
        <div class="search-bar">
            <i class="fas fa-magnifying-glass"></i>
            <input type="text" id="buscarNombre" placeholder="Buscar por nombre…"
                   oninput="buscarYResaltar()"
                   onkeydown="if(event.key==='Enter'){ limpiarBusqueda(); }">
        </div>
    </div>

    <?php if (!$db_ok): ?>
    <div class="db-warn">
        <i class="fas fa-triangle-exclamation"></i>
        <div><strong>Sin conexión a base de datos.</strong> Configura <code>config/dbsec.php</code>.</div>
    </div>
    <?php endif; ?>

    <div class="note">
        <i class="fas fa-circle-info"></i>
        Al marcar/desmarcar un checkbox se aplica a <strong style="margin:0 4px">todos los usuarios</strong> con la misma dirección. Doble clic en una fila para ver el resumen del usuario.
    </div>

    <div class="card">
        <div class="card-head">
            <div class="ch-icon ic-blue"><i class="fas fa-credit-card"></i></div>
            <h3>Registro de pagos mensuales</h3>
        </div>
        <div class="tbl-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Id</th>
                        <th class="left">Nombre</th>
                        <th>Dirección</th>
                        <?php foreach ($meses_arr as $m): ?>
                            <th><?php echo $m; ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if ($db_ok):
                    $sql    = "SELECT * FROM usuarios";
                    $result = mysqli_query($conn, $sql);
                    if ($result):
                        while ($row = mysqli_fetch_assoc($result)):
                            $id  = htmlspecialchars($row['Id'],       ENT_QUOTES, 'UTF-8');
                            $nom = htmlspecialchars($row['nombre'],    ENT_QUOTES, 'UTF-8');
                            $dir = htmlspecialchars($row['direccion'] ?? '', ENT_QUOTES, 'UTF-8');
                ?>
                <tr ondblclick="redirectToUser('<?php echo $id; ?>')">
                    <td class="muted"><?php echo $id; ?></td>
                    <td class="left"><?php echo $nom; ?></td>
                    <td><?php echo $dir; ?></td>
                    <?php foreach ($meses_arr as $mes):
                        $stmtC = $conn->prepare("SELECT $mes FROM pagos WHERE Id = ?");
                        $stmtC->bind_param("s", $row['Id']);
                        $stmtC->execute();
                        $resC = $stmtC->get_result();
                        $rowC = $resC->fetch_assoc();
                        $chk  = (isset($rowC[$mes]) && $rowC[$mes] == 1) ? 'checked' : '';
                    ?>
                    <td>
                        <input type="checkbox" class="pay-chk"
                               value="<?php echo $id; ?>" <?php echo $chk; ?>
                               onclick="togglePago(this,'<?php echo $id; ?>','<?php echo $mes; ?>')">
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endwhile; endif; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</main>

<a href="#" class="btt" id="btt"><i class="fas fa-arrow-up"></i></a>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
function limpiarBusqueda() {
    setTimeout(() => { document.getElementById("buscarNombre").value = ""; }, 200);
}

const sidebar = document.getElementById('sidebar');
const topbar  = document.getElementById('topbar');
const mainEl  = document.getElementById('main');
document.getElementById('sbToggle').addEventListener('click', () => {
    const exp = sidebar.classList.toggle('expanded');
    topbar.classList.toggle('shifted', exp);
    mainEl.style.marginLeft = exp ? 'var(--so)' : 'var(--sw)';
});

function togglePago(cb, Id, mes) {
    const accion = cb.checked ? 'marcar' : 'desmarcar';
    if (!confirm(`¿${accion.charAt(0).toUpperCase()+accion.slice(1)} el mes ${mes} para todos los usuarios de esta dirección?`)) {
        cb.checked = !cb.checked; return;
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>';
    [['Id', Id], ['mes', mes], [`${accion}_checkbox`, '1']].forEach(([k,v]) => {
        const i = document.createElement('input');
        i.type = 'hidden'; i.name = k; i.value = v;
        form.appendChild(i);
    });
    document.body.appendChild(form);
    form.submit();
}

function redirectToUser(id) {
    document.querySelectorAll('tbody tr').forEach(f => f.classList.remove('resaltado'));
    window.location.href = "resumen_user.php?id=" + id;
}

function buscarYResaltar() {
    const q = document.getElementById('buscarNombre').value.toLowerCase();
    document.querySelectorAll('tbody tr').forEach(tr => {
        const txt = tr.querySelector('td:nth-child(2)')?.textContent.toLowerCase() || '';
        tr.classList.toggle('resaltado', q.length > 0 && txt.includes(q));
    });
}

function confirmarCambio() {
    const v = document.getElementById('mensualidad').value.trim();
    if (!v) { alert('Ingrese un monto válido.'); return false; }
    return confirm(`¿Cambiar mensualidad a $${v}?`);
}
function confirmarDiaLimite() {
    const d = document.getElementById('dia').value;
    if (d < 1 || d > 31) { alert('Ingrese un día válido (1–31).'); return false; }
    return confirm(`¿Cambiar día límite al día ${d}?`);
}

function enviarRecordatorio(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('dia_envio',  document.getElementById('dia_envio').value);
    fd.append('hora_envio', document.getElementById('hora_envio').value);
    fd.append('mensaje',    document.getElementById('mensaje').value);
    Swal.fire({ title:'Programando…', allowOutsideClick:false, didOpen:()=>Swal.showLoading() });
    fetch('procesar_recordatorio.php', { method:'POST', body:fd })
        .then(r=>r.json())
        .then(d => {
            if (d.message) Swal.fire({ icon:'success', title:'¡Programado!',
                text:`Día ${document.getElementById('dia_envio').value} · ${document.getElementById('hora_envio').value}`,
                confirmButtonColor:'var(--blue)' });
            else Swal.fire({ icon:'error', title:'Error', text:d.error||'Error desconocido', confirmButtonColor:'var(--danger)' });
        })
        .catch(()=>Swal.fire({ icon:'error', title:'Sin conexión', confirmButtonColor:'var(--danger)' }));
}

function cargarRecordatorios() {
    fetch('/obtener_recordatorios').then(r=>r.json())
        .then(d => {
            const el = document.getElementById('listaRecordatorios');
            el.innerHTML = d.recordatorios?.length
                ? d.recordatorios.map(r=>`<div style="padding:5px 0;border-bottom:1px solid var(--border)">
                    📅 Día ${r.dia_envio} · ${r.hora_envio}
                    <button onclick="eliminarRecordatorio(${r.id})"
                        style="background:none;border:none;color:var(--danger);cursor:pointer;font-size:11px">✕</button>
                    </div>`).join('')
                : '<span>Sin recordatorios</span>';
        }).catch(()=>{});
}
function eliminarRecordatorio(id) {
    if (!confirm('¿Eliminar?')) return;
    fetch('/eliminar_recordatorio',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`id=${id}`})
        .then(r=>r.json()).then(()=>cargarRecordatorios());
}
document.addEventListener('DOMContentLoaded', cargarRecordatorios);

<?php if (!empty($flash_msg)): ?>
document.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
        icon: '<?php echo $flash_type; ?>',
        title: '<?php echo $flash_type === "success" ? "¡Listo!" : "Aviso"; ?>',
        text: '<?php echo $flash_msg; ?>',
        confirmButtonColor: 'var(--blue)',
        timer: 3500, timerProgressBar: true, showConfirmButton: false
    });
});
<?php endif; ?>

window.addEventListener('scroll', () => document.getElementById('btt').classList.toggle('show', scrollY > 200));
document.addEventListener('click', e => { if (!document.getElementById('yrDd').contains(e.target)) document.getElementById('yrDd').classList.remove('open'); });
</script>

</body>
</html>
