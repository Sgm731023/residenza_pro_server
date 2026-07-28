<?php
//trash.php
session_start();
date_default_timezone_set("America/Mexico_City");
require_once '/var/www/html/subdominios_a_url.php';
include 'config/dbsec.php';

// ✅ Headers de seguridad
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

// ✅ Verificar sesión
if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

// ✅ Sanitizar nombre de sesión
$nombre_display = htmlspecialchars($_SESSION['nombre'] ?? 'U', ENT_QUOTES, 'UTF-8');
$nombre_inicial = strtoupper(substr($nombre_display, 0, 1));

$residencial_slug = preg_replace('/[^a-z0-9_]/', '', strtolower($_SESSION['subdominio'] ?? 'default'));
$config_file = '/var/www/data/config_basura.json';

// ── Configuración por defecto ──
$config = [
    'residencial'               => $_SESSION['residencial']   ?? '',
    'subdominio'                => $_SESSION['subdominio']    ?? '',
    'subdominio_ap'             => $_SESSION['subdominio_ap'] ?? '',
    'clave_basura'              => '085236',
    'dias_permitidos'           => ['Monday','Tuesday','Wednesday','Friday'],
    'hora_inicio'               => '09:00:00',
    'hora_fin'                  => '21:00:00',
    'enviar_acceso_principal'   => false,
    'soy_admin_acceso_principal'=> false,
    'updated_at'                => date('c'),
];

// ── Cargar configuración existente ──
if (file_exists($config_file)) {
    $raw    = file_get_contents($config_file);
    $loaded = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($loaded)) {
        $config = array_merge($config, $loaded);
    }
}

// ── Variables de respuesta flash ──
$flash_msg  = "";
$flash_type = "info";

// ✅ Lista de días válidos — para validar el POST
$dias_validos = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

// ══════════════════════════════════════════════
//  PROCESAR FORMULARIO
// ══════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $config['residencial']                = $_SESSION['residencial']   ?? '';
    $config['subdominio']                 = $_SESSION['subdominio']    ?? '';
    $config['subdominio_ap']              = $_SESSION['subdominio_ap'] ?? '';
    $config['clave_basura']               = trim($_POST['clave_basura']  ?? '');
    $config['hora_inicio']                = ($_POST['hora_inicio'] ?? '09:00') . ':00';
    $config['hora_fin']                   = ($_POST['hora_fin']    ?? '21:00') . ':00';
    $config['enviar_acceso_principal']    = !empty($_POST['enviar_acceso_principal']);
    $config['soy_admin_acceso_principal'] = !empty($_POST['soy_admin_acceso_principal']);
    $config['updated_at']                 = date('c');

    // ✅ Validar días contra lista permitida — filtra valores arbitrarios
    $dias_recibidos      = $_POST['dias_permitidos'] ?? [];
    $config['dias_permitidos'] = array_values(
        array_filter($dias_recibidos, fn($d) => in_array($d, $dias_validos))
    );

    // ✅ Guardar JSON
    if (!is_dir(__DIR__ . '/config')) mkdir(__DIR__ . '/config', 0755, true);
    $result = file_put_contents($config_file, json_encode($config, JSON_PRETTY_PRINT));

    if ($result !== false) {
        $ap_ok = true;
        if ($config['enviar_acceso_principal'] && !empty($config['subdominio_ap'])) {
            $ap_url   = "https://{$config['subdominio_ap']}.logisterra.com.mx/actualizar_basura_ap.php";
            $postData = [
                'residencial'     => $config['residencial'],
                'subdominio'      => $config['subdominio'],
                'subdominio_ap'   => $config['subdominio_ap'],
                'admin_correo'    => $_SESSION['correo'] ?? '',
                'clave_basura'    => $config['clave_basura'],
                'dias_permitidos' => json_encode($config['dias_permitidos']),
                'hora_inicio'     => $config['hora_inicio'],
                'hora_fin'        => $config['hora_fin'],
                'admin_ap'        => $config['soy_admin_acceso_principal'] ? 1 : 0,
            ];
            $ch = curl_init($ap_url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $postData,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
            ]);
            curl_exec($ch);
            $ap_ok = !curl_error($ch);
            curl_close($ch);
        }

        $_SESSION['flash_msg']  = $ap_ok
            ? "Configuración guardada correctamente."
            : "Configuración guardada, pero hubo un error al enviar al Acceso Principal.";
        $_SESSION['flash_type'] = $ap_ok ? "success" : "warning";

    } else {
        $_SESSION['flash_msg']  = "Error al guardar la configuración. Verifica los permisos del servidor.";
        $_SESSION['flash_type'] = "error";
    }

    header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
    exit();
}

// ── Leer mensajes flash ──
if (isset($_SESSION['flash_msg'])) {
    $flash_msg  = addslashes($_SESSION['flash_msg']);
    $flash_type = $_SESSION['flash_type'] ?? 'info';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

$dias_semana = [
    'Monday'    => 'Lunes',
    'Tuesday'   => 'Martes',
    'Wednesday' => 'Miércoles',
    'Thursday'  => 'Jueves',
    'Friday'    => 'Viernes',
    'Saturday'  => 'Sábado',
    'Sunday'    => 'Domingo',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Logisterra - Servicios</title>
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
        .page-content{padding:32px 36px;max-width:100%;width:100%}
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
        .ic-amber{background:rgba(217,119,6,0.11); color:var(--amber)}
        .card-head h3{font-family:'Sora',sans-serif;font-size:15px;font-weight:600}
        .card-body{padding:24px 26px}

        /* Form */
        .form-group{margin-bottom:18px}
        .form-label{display:block;font-size:12px;font-weight:600;color:var(--t2);margin-bottom:6px;letter-spacing:0.2px}
        .form-control{padding:11px 14px;background:rgba(255,255,255,0.75);
            border:1px solid var(--border);border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;font-size:14px;color:var(--t1);
            outline:none;transition:all 0.2s;width:100%;max-width:280px}
        .form-control:focus{border-color:var(--bfocus);box-shadow:0 0 0 3px rgba(25,135,194,0.12);background:#fff}
        .form-control::placeholder{color:var(--tm)}
        input[type="time"].form-control{max-width:160px}

        .time-row{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
        .time-row span{font-size:13px;color:var(--tm)}

        /* Días chips */
        .days-grid{display:flex;flex-wrap:wrap;gap:10px;margin-top:4px}
        .day-chip{display:flex;align-items:center;gap:8px;
            background:rgba(255,255,255,0.8);border:1px solid var(--border);
            border-radius:50px;padding:8px 16px;cursor:pointer;
            transition:all 0.2s;user-select:none;font-size:13px;font-weight:500;color:var(--t2)}
        .day-chip:hover{border-color:rgba(25,135,194,0.35)}
        .day-chip input[type="checkbox"]{display:none}
        .day-chip.selected{background:rgba(25,135,194,0.12);border-color:rgba(25,135,194,0.40);color:var(--blue);font-weight:600}
        .day-chip .chip-dot{width:8px;height:8px;border-radius:50%;background:var(--tm);transition:background 0.2s}
        .day-chip.selected .chip-dot{background:var(--blue)}

        /* Toggles */
        .toggle-row{display:flex;align-items:flex-start;gap:14px;padding:16px 18px;
            background:rgba(25,135,194,0.05);border:1px solid rgba(25,135,194,0.14);
            border-radius:var(--rs);margin-bottom:12px}
        .toggle-switch{position:relative;width:44px;height:26px;flex-shrink:0;margin-top:1px}
        .toggle-switch input{opacity:0;width:0;height:0}
        .toggle-slider{position:absolute;inset:0;background:#d1d5db;border-radius:50px;cursor:pointer;transition:0.3s}
        .toggle-slider::before{content:'';position:absolute;width:20px;height:20px;
            left:3px;bottom:3px;background:#fff;border-radius:50%;transition:0.3s;box-shadow:0 1px 4px rgba(0,0,0,0.2)}
        .toggle-switch input:checked + .toggle-slider{background:var(--blue)}
        .toggle-switch input:checked + .toggle-slider::before{transform:translateX(18px)}
        .toggle-info h4{font-size:14px;font-weight:600;color:var(--t1);margin-bottom:3px}
        .toggle-info p{font-size:12.5px;color:var(--tm);line-height:1.5}

        /* Summary */
        .summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px}
        .summary-item{background:rgba(255,255,255,0.7);border:1px solid var(--border);border-radius:var(--rs);padding:14px 16px}
        .summary-item .s-label{font-size:11px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:var(--tm);margin-bottom:6px}
        .summary-item .s-val{font-size:14px;font-weight:600;color:var(--t1)}

        /* Submit */
        .btn-submit{display:inline-flex;align-items:center;gap:9px;
            background:linear-gradient(135deg,var(--blue),var(--blue-lt));
            color:#fff;border:none;border-radius:var(--rs);padding:13px 28px;
            font-family:'DM Sans',sans-serif;font-size:14px;font-weight:700;cursor:pointer;
            transition:all 0.25s;box-shadow:0 4px 18px var(--blue-glow)}
        .btn-submit:hover{transform:translateY(-2px);box-shadow:0 8px 26px var(--blue-glow)}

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
        <a href="message.php"   class="nav-link"><i class="fas fa-comment-dots"></i><span>Enviar Msg</span></a>
        <a href="trash.php"     class="nav-link active"><i class="fas fa-truck"></i><span>Servicios</span></a>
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
    <span class="tb-page">Configuración de Basura</span>
    <div class="tb-right">
        <!-- ✅ Nombre sanitizado -->
        <div class="tb-avatar"><?php echo $nombre_inicial; ?></div>
        <a href="logout.php" class="btn-logout"><i class="fas fa-arrow-right-from-bracket"></i> Salir</a>
    </div>
</header>

<!-- ── Main ── -->
<main class="main" id="main">
<div class="page-content">

    <div class="page-label">Configuración</div>
    <div class="page-title">Acceso a Servicios</div>

    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">

        <!-- Clave y horario -->
        <div class="card">
            <div class="card-head">
                <div class="ch-icon ic-blue"><i class="fas fa-key"></i></div>
                <h3>Clave y horario de acceso</h3>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Clave restringida</label>
                    <input type="text" name="clave_basura" class="form-control"
                           maxlength="6" required placeholder="Ej: 085236"
                           value="<?php echo htmlspecialchars($config['clave_basura']); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Horario permitido</label>
                    <div class="time-row">
                        <div>
                            <label class="form-label" style="font-size:11px;margin-bottom:4px">Hora inicio</label>
                            <input type="time" name="hora_inicio" class="form-control"
                                   required value="<?php echo htmlspecialchars(substr($config['hora_inicio'],0,5)); ?>">
                        </div>
                        <span>hasta</span>
                        <div>
                            <label class="form-label" style="font-size:11px;margin-bottom:4px">Hora fin</label>
                            <input type="time" name="hora_fin" class="form-control"
                                   required value="<?php echo htmlspecialchars(substr($config['hora_fin'],0,5)); ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Días -->
        <div class="card">
            <div class="card-head">
                <div class="ch-icon ic-green"><i class="fas fa-calendar-days"></i></div>
                <h3>Días permitidos</h3>
            </div>
            <div class="card-body">
                <label class="form-label">Selecciona los días permitidos</label>
                <div class="days-grid" id="daysGrid">
                    <?php foreach ($dias_semana as $key => $label):
                        $sel = in_array($key, $config['dias_permitidos']) ? 'selected' : '';
                    ?>
                    <label class="day-chip <?php echo $sel; ?>">
                        <input type="checkbox" name="dias_permitidos[]"
                               value="<?php echo $key; ?>"
                               <?php echo $sel ? 'checked' : ''; ?>
                               onchange="toggleDay(this)">
                        <span class="chip-dot"></span>
                        <?php echo $label; ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Acceso Principal -->
        <div class="card">
            <div class="card-head">
                <div class="ch-icon ic-amber"><i class="fas fa-door-open"></i></div>
                <h3>Opciones del Acceso Principal</h3>
            </div>
            <div class="card-body">
                <p style="font-size:13px;color:var(--tm);margin-bottom:18px">
                    Activa estas opciones <strong>solo si</strong> tu residencial es multi-residencial, cuenta con caseta de acceso principal, y eres su administrador.
                </p>
                <div class="toggle-row">
                    <label class="toggle-switch">
                        <input type="checkbox" name="enviar_acceso_principal" value="1"
                               <?php echo $config['enviar_acceso_principal'] ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                    <div class="toggle-info">
                        <h4>Enviar mi residencial al Acceso Principal</h4>
                        <p>Sincroniza la configuración con la Raspberry Pi del Acceso Principal (Rasp_AP).</p>
                    </div>
                </div>
                <div class="toggle-row">
                    <label class="toggle-switch">
                        <input type="checkbox" name="soy_admin_acceso_principal" value="1"
                               <?php echo $config['soy_admin_acceso_principal'] ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                    <div class="toggle-info">
                        <h4>Soy administrador del Acceso Principal</h4>
                        <p>Usa mi clave de basura en el AP. Solo activa si eres el admin principal del acceso compartido.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Campos ocultos -->
        <input type="hidden" name="residencial"  value="<?php echo htmlspecialchars($_SESSION['residencial'] ?? ''); ?>">
        <input type="hidden" name="subdominio"   value="<?php echo htmlspecialchars($_SESSION['subdominio']  ?? ''); ?>">
        <input type="hidden" name="admin_correo" value="<?php echo htmlspecialchars($_SESSION['correo']      ?? ''); ?>">

        <button type="submit" class="btn-submit">
            <i class="fas fa-floppy-disk"></i> Guardar configuración
        </button>

    </form>

    <!-- Resumen -->
    <div class="card" style="margin-top:28px">
        <div class="card-head">
            <div class="ch-icon ic-blue"><i class="fas fa-circle-info"></i></div>
            <h3>Configuración actual</h3>
        </div>
        <div class="card-body">
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="s-label">Clave</div>
                    <div class="s-val"><?php echo htmlspecialchars($config['clave_basura']); ?></div>
                </div>
                <div class="summary-item">
                    <div class="s-label">Horario</div>
                    <div class="s-val">
                        <?php echo htmlspecialchars(substr($config['hora_inicio'],0,5)); ?>
                        – <?php echo htmlspecialchars(substr($config['hora_fin'],0,5)); ?>
                    </div>
                </div>
                <div class="summary-item">
                    <div class="s-label">Días activos</div>
                    <div class="s-val">
                        <?php
                        $dias_activos = array_map(fn($d) => $dias_semana[$d] ?? $d, $config['dias_permitidos']);
                        echo htmlspecialchars(implode(', ', $dias_activos) ?: '—');
                        ?>
                    </div>
                </div>
                <div class="summary-item">
                    <div class="s-label">Residencial</div>
                    <div class="s-val"><?php echo htmlspecialchars($config['residencial'] ?: '—'); ?></div>
                </div>
                <div class="summary-item">
                    <div class="s-label">Última actualización</div>
                    <div class="s-val" style="font-size:12px">
                        <?php echo $config['updated_at'] ? date('d/m/Y H:i', strtotime($config['updated_at'])) : '—'; ?>
                    </div>
                </div>
                <div class="summary-item">
                    <div class="s-label">Acceso Principal</div>
                    <div class="s-val" style="font-size:13px;color:<?php echo $config['enviar_acceso_principal'] ? 'var(--green)' : 'var(--tm)'; ?>">
                        <?php echo $config['enviar_acceso_principal'] ? '✓ Activo' : '— Inactivo'; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer style="display:flex;align-items:center;justify-content:space-between;padding:16px 32px;border-top:1px solid var(--border);gap:16px;flex-wrap:wrap;margin-top:20px">
        <img src="img/LT1.png" alt="Logo Logisterra" style="height:30px;width:auto;">
        <p style="font-size:13px;color:var(--tm);margin:0;flex:1;text-align:center;">
            © <?php echo date('Y'); ?> Logisterra · Panel de administración
        </p>
        <img src="img/ResidenzaMovilApp.png" alt="ResidenzaMovilApp" style="height:35px;width:auto;">
    </footer>

</div>
</main>

<a href="#" class="btt" id="btt"><i class="fas fa-arrow-up"></i></a>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
const sidebar = document.getElementById('sidebar');
const topbar  = document.getElementById('topbar');
const mainEl  = document.getElementById('main');
document.getElementById('sbToggle').addEventListener('click', () => {
    const exp = sidebar.classList.toggle('expanded');
    topbar.classList.toggle('shifted', exp);
    mainEl.style.marginLeft = exp ? 'var(--so)' : 'var(--sw)';
});

function toggleDay(checkbox) {
    const chip = checkbox.closest('.day-chip');
    if (checkbox.checked) chip.classList.add('selected');
    else chip.classList.remove('selected');
}

<?php if (!empty($flash_msg)): ?>
document.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
        icon: '<?php echo $flash_type; ?>',
        title: '<?php echo $flash_type === "success" ? "¡Guardado!" : ($flash_type === "warning" ? "Atención" : "Error"); ?>',
        text: '<?php echo $flash_msg; ?>',
        confirmButtonColor: 'var(--blue)',
        timer: 4000, timerProgressBar: true
    });
});
<?php endif; ?>

window.addEventListener('scroll', () =>
    document.getElementById('btt').classList.toggle('show', scrollY > 200)
);
</script>

</body>
</html>
