<?php
//message.php
session_start();
include 'config/dbsec.php';
require_once '/var/www/html/subdominios_a_url.php';
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
date_default_timezone_set("America/Mexico_City");

// ✅ Headers de seguridad
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

// ✅ Verificar sesión
if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

// ✅ Conexión usando constantes de config/dbsec.php
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Conexión fallida.");
}

// Obtener datos del administrador logueado
$user_id     = $_SESSION['Id'];
$sql_usuario = "SELECT nombre, subdominio, residencial FROM administrador WHERE Id = ?";
$stmt        = $conn->prepare($sql_usuario);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_usuario = $stmt->get_result();

if ($result_usuario->num_rows == 0) {
    die("Usuario no encontrado");
}

$row_usuario    = $result_usuario->fetch_assoc();
$nombre_usuario = $row_usuario['nombre'];
$subdominio     = $row_usuario['subdominio'];
$residencial    = $row_usuario['residencial'];

// ✅ Sanitizar nombre para mostrar en HTML
$nombre_display = htmlspecialchars($nombre_usuario, ENT_QUOTES, 'UTF-8');
$nombre_inicial = strtoupper(substr($nombre_display, 0, 1));

$_SESSION['nombre_usuario'] = $nombre_usuario;
$_SESSION['subdominio']     = $subdominio;
$_SESSION['residencial']    = $residencial;

// ══════════════════════════════════════════════
//  PROCESAR POST — patrón PRG
// ══════════════════════════════════════════════
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['enviar'])) {

    $tipo_envio = $_POST['tipo_envio'] ?? 'todos';

    // ✅ Límite de longitud del mensaje — máximo 1000 caracteres
    $mensaje = trim($_POST['mensaje'] ?? '');
    if (mb_strlen($mensaje) > 1000) {
        $mensaje = mb_substr($mensaje, 0, 1000);
    }

    $fecha_vencimiento = date('Y-m-d H:i:s', strtotime('+1 days'));
    $fecha             = date('Y-m-d H:i:s');

    $postData = [
        'mensaje'           => $mensaje,
        'tipo_envio'        => $tipo_envio,
        'fecha_vencimiento' => $fecha_vencimiento,
        'remitente'         => $nombre_usuario,
        'fecha'             => $fecha,
        'subdominio'        => $subdominio,
    ];

    if ($tipo_envio === 'individual') {
        $postData['usuario_id'] = $_POST['usuario_id'] ?? '';
    }

    $ch = curl_init("https://apinotificaciones{$subdominio}.logisterra.com.mx/enviar_mensaje");
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        $_SESSION['flash_msg']  = "Error al enviar mensaje.";
        $_SESSION['flash_type'] = "error";
    } else {
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($http_code == 200) {
            $_SESSION['flash_msg']  = "Mensaje enviado correctamente.";
            $_SESSION['flash_type'] = "success";
        } else {
            $_SESSION['flash_msg']  = "Error al enviar mensaje. Código: {$http_code}";
            $_SESSION['flash_type'] = "error";
        }
    }
    curl_close($ch);
    $conn->close();

    header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
    exit();
}

// ── Leer mensaje flash ──
$flash_msg  = "";
$flash_type = "info";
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
    <title>Logisterra – Enviar Mensaje</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="img/escsinfon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        :root {
            --bg:#f2f4f8;--card:rgba(255,255,255,0.90);--border:rgba(0,0,0,0.08);
            --bfocus:rgba(25,135,194,0.45);--blue:#1987C2;--blue-lt:#1572a8;
            --blue-glow:rgba(25,135,194,0.18);--green:#18b814;--danger:#e53e3e;
            --amber:#d97706;--t1:#0d1117;--t2:#4a5568;--tm:#9aa3b0;
            --r:20px;--rs:12px;--sw:72px;--so:240px;--th:62px;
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
        .nav-links{width:100%;flex:1}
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
        .page-content{padding:32px 36px;max-width:100%}
        .page-label{font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--blue);margin-bottom:6px}
        .page-title{font-family:'Sora',sans-serif;font-size:24px;font-weight:700;margin-bottom:28px}

        /* Cards */
        .card{background:var(--card);border:1px solid var(--border);border-radius:var(--r);
            backdrop-filter:blur(12px);box-shadow:0 2px 16px rgba(0,0,0,0.06);
            margin-bottom:20px;overflow:hidden}
        .card-head{padding:18px 26px;border-bottom:1px solid var(--border);
            display:flex;align-items:center;gap:12px}
        .ch-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px}
        .ic-blue {background:rgba(25,135,194,0.12);color:var(--blue)}
        .ic-green{background:rgba(24,184,20,0.11); color:var(--green)}
        .card-head h3{font-family:'Sora',sans-serif;font-size:15px;font-weight:600}
        .card-body{padding:24px 26px}

        /* Form */
        .form-label{display:block;font-size:12px;font-weight:600;color:var(--t2);margin-bottom:6px;letter-spacing:0.2px}
        .form-textarea{width:100%;padding:13px 16px;
            background:rgba(255,255,255,0.75);border:1px solid var(--border);
            border-radius:var(--rs);font-family:'DM Sans',sans-serif;
            font-size:14px;color:var(--t1);outline:none;resize:vertical;
            min-height:140px;line-height:1.6;transition:all 0.2s}
        .form-textarea:focus{border-color:var(--bfocus);box-shadow:0 0 0 3px rgba(25,135,194,0.12);background:#fff}
        .form-textarea::placeholder{color:var(--tm)}

        /* Tipo envío */
        .tipo-envio-row{display:flex;gap:12px;margin-bottom:4px}
        .tipo-btn{flex:1;display:flex;align-items:center;justify-content:center;gap:12px;
            padding:16px 20px;border-radius:var(--rs);cursor:pointer;
            font-family:'DM Sans',sans-serif;border:2px solid var(--border);
            background:rgba(255,255,255,0.7);color:var(--t2);transition:all 0.22s;text-align:left}
        .tipo-btn:hover{border-color:rgba(25,135,194,0.35);background:rgba(25,135,194,0.05);color:var(--blue)}
        .tipo-btn i{font-size:22px;flex-shrink:0}
        .tipo-btn .btn-lbl{font-size:13px;font-weight:700;display:block}
        .tipo-btn .btn-sub{font-size:11px;font-weight:400;opacity:0.65;display:block;margin-top:2px}
        .tipo-btn.activo-grupal{border-color:var(--blue);background:rgba(25,135,194,0.09);color:var(--blue);box-shadow:0 4px 14px rgba(25,135,194,0.14)}
        .tipo-btn.activo-individual{border-color:var(--amber);background:rgba(217,119,6,0.08);color:var(--amber);box-shadow:0 4px 14px rgba(217,119,6,0.13)}

        /* Badges */
        .recipient-badge{display:inline-flex;align-items:center;gap:8px;
            background:rgba(24,184,20,0.10);border:1px solid rgba(24,184,20,0.25);
            border-radius:50px;padding:8px 16px 8px 12px;
            font-size:13px;font-weight:600;color:#166534}
        .badge-dot{width:8px;height:8px;border-radius:50%;background:var(--green);animation:pulse 2s infinite}
        .recipient-badge-ind{display:inline-flex;align-items:center;gap:8px;
            background:rgba(217,119,6,0.10);border:1px solid rgba(217,119,6,0.28);
            border-radius:50px;padding:8px 16px 8px 12px;
            font-size:13px;font-weight:600;color:#92400e}
        .badge-dot-ind{width:8px;height:8px;border-radius:50%;background:var(--amber);animation:pulse 2s infinite}
        @keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.5;transform:scale(.8)}}

        /* Info */
        .info-list{display:flex;flex-direction:column}
        .info-row{display:flex;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid var(--border)}
        .info-row:last-child{border-bottom:none}
        .info-icon{width:30px;height:30px;border-radius:8px;background:rgba(25,135,194,0.08);color:var(--blue);display:flex;align-items:center;justify-content:center;font-size:12px;flex-shrink:0}
        .info-label{font-size:13px;color:var(--tm);flex:1}
        .info-val{font-size:13px;font-weight:600;color:var(--t1)}

        /* Select */
        #usuarioSelect{margin-top:16px;display:none}
        .form-select{width:100%;padding:11px 14px;
            background:rgba(255,255,255,0.75);border:1px solid var(--border);
            border-radius:var(--rs);font-family:'DM Sans',sans-serif;
            font-size:14px;color:var(--t1);outline:none;transition:all 0.2s;appearance:none;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%239aa3b0' d='M1 1l5 5 5-5'/%3E%3C/svg%3E");
            background-repeat:no-repeat;background-position:right 14px center}
        .form-select:focus{border-color:var(--bfocus);box-shadow:0 0 0 3px rgba(25,135,194,0.12);background:#fff}

        /* Contador caracteres */
        .char-counter{font-size:11px;color:var(--tm);text-align:right;margin-top:4px}
        .char-counter.warning{color:var(--amber)}
        .char-counter.danger{color:var(--danger)}

        /* Submit */
        .btn-submit{display:inline-flex;align-items:center;gap:9px;
            background:linear-gradient(135deg,var(--blue),var(--blue-lt));
            color:#fff;border:none;border-radius:var(--rs);padding:14px 32px;
            font-family:'DM Sans',sans-serif;font-size:14px;font-weight:700;cursor:pointer;
            transition:all 0.25s;box-shadow:0 4px 18px var(--blue-glow);
            width:100%;justify-content:center}
        .btn-submit:hover{transform:translateY(-2px);box-shadow:0 8px 26px var(--blue-glow)}

        /* Footer */
        .footer{display:flex;align-items:center;justify-content:space-between;
            padding:16px 36px;border-top:1px solid var(--border);
            gap:16px;flex-wrap:wrap;margin-top:8px}
        .footer p{font-size:13px;color:var(--tm);margin:0;flex:1;text-align:center}

        .btt{position:fixed;bottom:26px;right:26px;width:42px;height:42px;border-radius:50%;
            background:linear-gradient(135deg,var(--blue),var(--green));
            display:flex;align-items:center;justify-content:center;
            color:#fff;font-size:15px;text-decoration:none;
            box-shadow:0 4px 18px var(--blue-glow);z-index:300;
            opacity:0;pointer-events:none;transition:all 0.3s}
        .btt.show{opacity:1;pointer-events:all}
        .btt:hover{transform:translateY(-3px);color:#fff}

        ::-webkit-scrollbar{width:5px}
        ::-webkit-scrollbar-track{background:#eef0f5}
        ::-webkit-scrollbar-thumb{background:#c8d0dc;border-radius:10px}

        @media(max-width:768px){
            .sidebar{display:none}.topbar{left:0}.main{margin-left:0}.page-content{padding:20px 16px}
            .tipo-envio-row{flex-direction:column}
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
        <a href="message.php"   class="nav-link active"><i class="fas fa-comment-dots"></i><span>Enviar Msg</span></a>
        <a href="monitor.php"   class="nav-link"><i class="fas fa-satellite-dish"></i><span>Monitor Live</span></a>
        <div class="sb-bottom">
            <a href="logout.php" class="nav-link danger">
                <i class="fas fa-arrow-right-from-bracket"></i><span>Cerrar sesión</span>
            </a>
        </div>
    </nav>
</aside>

<!-- ── Topbar ── -->
<header class="topbar" id="topbar">
    <div class="tb-brand">
        <img src="img/LT1.png" alt="Logo">
    </div>
    <div class="tb-div"></div>
    <span class="tb-page">Enviar Mensaje</span>
    <div class="tb-right">
        <!-- ✅ Nombre sanitizado -->
        <div class="tb-avatar"><?php echo $nombre_inicial; ?></div>
        <a href="<?php echo generar_url('logout.php'); ?>" class="btn-logout">
            <i class="fas fa-arrow-right-from-bracket"></i> Salir
        </a>
    </div>
</header>

<!-- ── Main ── -->
<main class="main" id="main">
<div class="page-content">

    <div class="page-label">Comunicaciones</div>
    <div class="page-title">Enviar Mensaje</div>

    <form method="POST" id="formMensaje">

        <!-- Tipo de envío -->
        <div class="card">
            <div class="card-head">
                <div class="ch-icon ic-blue"><i class="fas fa-paper-plane"></i></div>
                <h3>Tipo de envío</h3>
            </div>
            <div class="card-body">
                <label class="form-label" style="margin-bottom:14px">¿A quién quieres enviar el mensaje?</label>
                <div class="tipo-envio-row">
                    <button type="button" class="tipo-btn activo-grupal" id="btnGrupal"
                            onclick="seleccionarTipo('todos')">
                        <i class="fas fa-users"></i>
                        <div>
                            <span class="btn-lbl">Todos los residentes</span>
                            <span class="btn-sub">Mensaje grupal a todo el residencial</span>
                        </div>
                    </button>
                    <button type="button" class="tipo-btn" id="btnIndividual"
                            onclick="seleccionarTipo('individual')">
                        <i class="fas fa-user"></i>
                        <div>
                            <span class="btn-lbl">Residente individual</span>
                            <span class="btn-sub">Mensaje privado a un solo residente</span>
                        </div>
                    </button>
                </div>
                <input type="hidden" name="tipo_envio" id="tipo_envio" value="todos">
            </div>
        </div>

        <!-- Contenido -->
        <div class="card">
            <div class="card-head">
                <div class="ch-icon ic-blue"><i class="fas fa-pen-to-square"></i></div>
                <h3>Contenido del mensaje</h3>
            </div>
            <div class="card-body">
                <label class="form-label">Escribe el mensaje para los residentes</label>
                <!-- ✅ maxlength limitado a 1000 caracteres -->
                <textarea class="form-textarea" id="mensaje" name="mensaje"
                          rows="6" required maxlength="1000"
                          placeholder="Ej: Se informa a todos los residentes que mañana habrá corte de agua de 8:00 a 12:00 hrs…"
                          oninput="actualizarContador(this)"></textarea>
                <div class="char-counter" id="charCounter">0 / 1000</div>
            </div>
        </div>

        <!-- Destinatarios -->
        <div class="card">
            <div class="card-head">
                <div class="ch-icon ic-green"><i class="fas fa-users"></i></div>
                <h3>Destinatarios y detalles</h3>
            </div>
            <div class="card-body">
                <label class="form-label">Destinatarios</label>

                <div id="badgeGrupal">
                    <div class="recipient-badge">
                        <span class="badge-dot"></span>
                        Todos los residentes
                    </div>
                </div>
                <div id="badgeIndividual" style="display:none">
                    <div class="recipient-badge-ind">
                        <span class="badge-dot-ind"></span>
                        Residente individual
                    </div>
                </div>

                <div id="usuarioSelect" style="margin-top:16px;display:none">
                    <label class="form-label">Seleccionar residente:</label>
                    <select class="form-select" name="usuario_id" id="usuario_id">
                        <option value="">Cargando residentes…</option>
                    </select>
                </div>

                <div class="info-list" style="margin-top:20px">
                    <div class="info-row">
                        <div class="info-icon"><i class="fas fa-user"></i></div>
                        <span class="info-label">Remitente</span>
                        <span class="info-val"><?php echo $nombre_display; ?></span>
                    </div>
                    <div class="info-row">
                        <div class="info-icon"><i class="fas fa-globe"></i></div>
                        <span class="info-label">Residencial</span>
                        <span class="info-val"><?php echo htmlspecialchars($residencial, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="info-row">
                        <div class="info-icon"><i class="fas fa-clock"></i></div>
                        <span class="info-label">Vigencia</span>
                        <span class="info-val">24 horas</span>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" name="enviar" class="btn-submit">
            <i class="fas fa-paper-plane"></i> Enviar Mensaje
        </button>

    </form>

    <footer class="footer">
        <img src="img/LT1.png" alt="Logo Logisterra" style="height:28px;width:auto;">
        <p>© <?php echo date('Y'); ?> Logisterra · Panel de administración</p>
        <img src="img/ResidenzaMovilApp.png" alt="ResidenzaMovilApp" style="height:32px;width:auto;">
    </footer>

</div>
</main>

<a href="#" class="btt" id="btt"><i class="fas fa-arrow-up"></i></a>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

/* ── Contador de caracteres ── */
function actualizarContador(textarea) {
    const len     = textarea.value.length;
    const counter = document.getElementById('charCounter');
    counter.textContent = `${len} / 1000`;
    counter.className   = 'char-counter';
    if (len > 900) counter.classList.add('danger');
    else if (len > 700) counter.classList.add('warning');
}

/* ── Selección tipo de envío ── */
let usuariosCargados = false;

function seleccionarTipo(tipo) {
    const btnGrupal  = document.getElementById('btnGrupal');
    const btnInd     = document.getElementById('btnIndividual');
    const badgeGrupal= document.getElementById('badgeGrupal');
    const badgeInd   = document.getElementById('badgeIndividual');
    const selectWrap = document.getElementById('usuarioSelect');
    const inputTipo  = document.getElementById('tipo_envio');

    if (tipo === 'todos') {
        btnGrupal.classList.add('activo-grupal');
        btnGrupal.classList.remove('activo-individual');
        btnInd.classList.remove('activo-grupal','activo-individual');
        badgeGrupal.style.display = 'block';
        badgeInd.style.display    = 'none';
        selectWrap.style.display  = 'none';
        inputTipo.value           = 'todos';
    } else {
        btnInd.classList.add('activo-individual');
        btnInd.classList.remove('activo-grupal');
        btnGrupal.classList.remove('activo-grupal','activo-individual');
        badgeGrupal.style.display = 'none';
        badgeInd.style.display    = 'block';
        selectWrap.style.display  = 'block';
        inputTipo.value           = 'individual';

        if (!usuariosCargados) {
            const select = document.getElementById('usuario_id');
            select.innerHTML = '<option value="">Cargando…</option>';
            fetch('get_usuarios.php')
                .then(r => { if (!r.ok) throw new Error('Sin acceso'); return r.json(); })
                .then(data => {
                    select.innerHTML = '';
                    if (data.length === 0) {
                        select.innerHTML = '<option value="">No hay usuarios registrados</option>';
                    } else {
                        data.forEach(u => {
                            const opt = document.createElement('option');
                            opt.value = u.Id;
                            opt.textContent = u.nombre;
                            select.appendChild(opt);
                        });
                        usuariosCargados = true;
                    }
                })
                .catch(() => { select.innerHTML = '<option value="">Error al cargar usuarios</option>'; });
        }
    }
}

/* ── Flash messages ── */
<?php if (!empty($flash_msg)): ?>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        icon: '<?php echo $flash_type; ?>',
        title: '<?php echo $flash_type === "success" ? "¡Enviado!" : "Error"; ?>',
        text: '<?php echo $flash_msg; ?>',
        confirmButtonColor: '#1987C2',
        <?php if ($flash_type === 'success'): ?>
        timer: 3500, timerProgressBar: true,
        <?php endif; ?>
    });
});
<?php endif; ?>

/* ── Back to top ── */
window.addEventListener('scroll', () =>
    document.getElementById('btt').classList.toggle('show', scrollY > 200)
);
</script>

</body>
</html>
