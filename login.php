<?php
//login.php
session_start();
ini_set('display_errors', 0);
error_reporting(0);

// ✅ Headers de seguridad — previenen clickjacking y sniffing
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

if (isset($_SESSION['Id'])) {
    header("Location: dashboard.php");
    exit();
}
date_default_timezone_set("America/Mexico_City");

$db_ok = false;
$conn  = null;
if (file_exists('config/dbsec.php')) {
    include 'config/dbsec.php';
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) $db_ok = true;
}

$flash_msg  = "";
$flash_type = "error";

if ($db_ok && isset($_POST['login'])) {

    // ✅ Brute force protection
    $ip_key  = 'login_intentos_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $blk_key = 'login_bloqueado_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $intentos        = $_SESSION[$ip_key]  ?? 0;
    $bloqueado_hasta = $_SESSION[$blk_key] ?? 0;

    if ($bloqueado_hasta > time()) {
        $minutos = ceil(($bloqueado_hasta - time()) / 60);
        $_SESSION['flash_msg']  = "Acceso bloqueado. Espera $minutos minuto(s).";
        $_SESSION['flash_type'] = "error";
        header("Location: " . $_SERVER['PHP_SELF']); exit();
    }

    $correo   = trim($_POST['correo']   ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($correo) || empty($password)) {
        $_SESSION['flash_msg']  = "Por favor, complete todos los campos.";
        $_SESSION['flash_type'] = "warning";
        header("Location: " . $_SERVER['PHP_SELF']); exit();
    }

    // ✅ Validar formato de correo antes de consultar la BD
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash_msg']  = "Correo o contraseña incorrectos.";
        $_SESSION['flash_type'] = "error";
        header("Location: " . $_SERVER['PHP_SELF']); exit();
    }

    $stmt = $conn->prepare("SELECT Id, nombre, correo, password, subdominio, subdominio_ap, residencial FROM administrador WHERE correo = ?");
    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $result = $stmt->get_result();

    $login_ok = false;
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            $login_ok = true;
        }
    }

    if ($login_ok) {
        // ✅ Resetear intentos
        unset($_SESSION[$ip_key], $_SESSION[$blk_key]);

        // ✅ Regenerar session ID — previene Session Fixation
        session_regenerate_id(true);
        $_SESSION['_last_regen'] = time();
        $_SESSION['_ua']         = md5($_SERVER['HTTP_USER_AGENT'] ?? '');

        $_SESSION['Id']             = $row['Id'];
        $_SESSION['tipo']           = 'admin';
        $_SESSION['admin_id']       = $row['Id'];
        $_SESSION['admin_login']    = true;
        $_SESSION['correo']         = $row['correo'];
        $_SESSION['nombre_usuario'] = $row['nombre'];
        $_SESSION['subdominio']     = $row['subdominio'];
        $_SESSION['subdominio_ap']  = $row['subdominio_ap'];
        $_SESSION['residencial']    = $row['residencial'];
        $_SESSION['login_time']     = time();

        header("Location: dashboard.php");
        exit();

    } else {
        // ✅ Incrementar intentos fallidos
        $intentos++;
        $_SESSION[$ip_key] = $intentos;

        if ($intentos >= 5) {
            $_SESSION[$blk_key] = time() + (15 * 60);
            unset($_SESSION[$ip_key]);
            $_SESSION['flash_msg']  = "Demasiados intentos fallidos. Bloqueado por 15 minutos.";
            $_SESSION['flash_type'] = "error";
        } else {
            $restantes = 5 - $intentos;
            $_SESSION['flash_msg']  = "Correo o contraseña incorrectos. Te quedan $restantes intento(s).";
            $_SESSION['flash_type'] = "error";
        }
        header("Location: " . $_SERVER['PHP_SELF']); exit();
    }

    $stmt->close();
}

if ($conn) $conn->close();

if (isset($_SESSION['flash_msg'])) {
    $flash_msg  = addslashes($_SESSION['flash_msg']);
    $flash_type = $_SESSION['flash_type'] ?? 'error';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

$ip_key_d          = 'login_intentos_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$intentos_actuales = $_SESSION[$ip_key_d] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Logisterra – Inicio de sesión</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="img/escsinfon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        :root{--bg:#f2f4f8;--card:rgba(255,255,255,0.93);--border:rgba(0,0,0,0.08);--bfocus:rgba(25,135,194,0.45);--blue:#1987C2;--blue-lt:#1572a8;--blue-glow:rgba(25,135,194,0.22);--green:#18b814;--danger:#e53e3e;--amber:#d97706;--t1:#0d1117;--t2:#4a5568;--tm:#9aa3b0;--r:22px;--rs:12px;}
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--t1);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px 16px;}
        body::before{content:'';position:fixed;top:-150px;left:-150px;width:500px;height:500px;background:radial-gradient(circle,rgba(25,135,194,0.11) 0%,transparent 65%);border-radius:50%;pointer-events:none;z-index:0;animation:b1 18s ease-in-out infinite alternate;}
        body::after{content:'';position:fixed;bottom:-120px;right:-100px;width:400px;height:400px;background:radial-gradient(circle,rgba(24,184,20,0.08) 0%,transparent 65%);border-radius:50%;pointer-events:none;z-index:0;animation:b2 22s ease-in-out infinite alternate;}
        @keyframes b1{from{transform:translate(0,0)}to{transform:translate(40px,30px)}}
        @keyframes b2{from{transform:translate(0,0)}to{transform:translate(-30px,-20px)}}
        .wrapper{width:100%;max-width:420px;position:relative;z-index:1;animation:fadeUp 0.5s ease both;}
        @keyframes fadeUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
        .card{background:var(--card);border:1px solid var(--border);border-radius:var(--r);box-shadow:0 10px 48px rgba(0,0,0,0.10);backdrop-filter:blur(16px);overflow:hidden;}
        .card-header{padding:28px 36px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
        .header-left{display:flex;align-items:center;gap:14px}
        .header-icon{width:46px;height:46px;border-radius:13px;flex-shrink:0;background:linear-gradient(135deg,var(--blue),var(--blue-lt));display:flex;align-items:center;justify-content:center;font-size:19px;color:#fff;box-shadow:0 4px 16px var(--blue-glow);}
        .header-title{font-family:'Sora',sans-serif;font-size:18px;font-weight:700;color:var(--blue);}
        .header-sub{font-size:12px;color:var(--tm);margin-top:2px}
        .header-logo img{height:36px;width:auto;object-fit:contain}
        .card-body{padding:28px 36px}
        .intentos-warn{display:flex;align-items:center;gap:10px;background:rgba(217,119,6,0.10);border:1px solid rgba(217,119,6,0.25);border-radius:var(--rs);padding:11px 14px;font-size:12.5px;color:#92400e;margin-bottom:18px;}
        .intentos-warn i{color:var(--amber);flex-shrink:0}
        .db-warn{display:flex;align-items:center;gap:10px;background:rgba(217,119,6,0.10);border:1px solid rgba(217,119,6,0.25);border-radius:var(--rs);padding:12px 16px;font-size:13px;color:#92400e;margin-bottom:20px;}
        .db-warn i{color:var(--amber);font-size:16px;flex-shrink:0}
        .form-group{margin-bottom:16px}
        .form-label{display:block;font-size:12px;font-weight:600;color:var(--t2);margin-bottom:6px}
        .input-wrap{position:relative}
        .input-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--tm);font-size:14px;pointer-events:none;}
        .form-control{width:100%;padding:12px 14px 12px 42px;background:rgba(255,255,255,0.80);border:1px solid var(--border);border-radius:var(--rs);font-family:'DM Sans',sans-serif;font-size:14px;color:var(--t1);outline:none;transition:all 0.2s;}
        .form-control:focus{border-color:var(--bfocus);box-shadow:0 0 0 3px rgba(25,135,194,0.12);background:#fff;}
        .form-control::placeholder{color:var(--tm)}
        .pass-toggle{position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--tm);font-size:14px;transition:color 0.2s;}
        .pass-toggle:hover{color:var(--blue)}
        .btn-submit{width:100%;padding:14px;background:linear-gradient(135deg,var(--blue),var(--blue-lt));color:#fff;border:none;border-radius:var(--rs);font-family:'DM Sans',sans-serif;font-size:15px;font-weight:700;cursor:pointer;transition:all 0.25s;box-shadow:0 4px 20px var(--blue-glow);display:flex;align-items:center;justify-content:center;gap:10px;margin-top:8px;}
        .btn-submit:hover{transform:translateY(-2px);box-shadow:0 8px 28px var(--blue-glow)}
        .card-footer{padding:18px 36px;border-top:1px solid var(--border);text-align:center;}
        .card-footer p{font-size:13px;color:var(--t2);margin-bottom:6px}
        .card-footer a{color:var(--blue);text-decoration:none;font-weight:600}
        .exclusive-tag{display:inline-block;font-size:11px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--tm);background:rgba(0,0,0,0.05);border-radius:50px;padding:4px 12px;margin-top:6px;}
        .logos-row{display:flex;align-items:center;justify-content:center;gap:16px;padding:14px 36px;border-top:1px solid var(--border);}
        .logos-row img{height:26px;width:auto;object-fit:contain;opacity:0.65}
        @media(max-width:480px){.card-header,.card-body,.card-footer{padding-left:22px;padding-right:22px}.logos-row{padding:12px 22px}}
    </style>
</head>
<body>
<div class="wrapper">
    <div class="card">

        <div class="card-header">
            <div class="header-left">
                <div class="header-icon"><i class="fas fa-shield-halved"></i></div>
                <div>
                    <div class="header-title">Inicio de sesión</div>
                    <div class="header-sub">Panel de administración</div>
                </div>
            </div>
        </div>

        <div class="card-body">

            <?php if (!$db_ok): ?>
            <div class="db-warn">
                <i class="fas fa-triangle-exclamation"></i>
                <div><strong>Sin conexión a base de datos.</strong></div>
            </div>
            <?php endif; ?>

            <?php if ($intentos_actuales > 0 && $intentos_actuales < 5): ?>
            <div class="intentos-warn">
                <i class="fas fa-triangle-exclamation"></i>
                <div><strong>Atención:</strong> <?php echo (5 - $intentos_actuales); ?> intento(s) restante(s) antes de bloquear el acceso 15 minutos.</div>
            </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" autocomplete="off">
                <div class="form-group">
                    <label class="form-label">Correo electrónico</label>
                    <div class="input-wrap">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" name="correo" class="form-control"
                               placeholder="correo@ejemplo.com"
                               autocomplete="username" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Contraseña</label>
                    <div class="input-wrap">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="password" id="passInput"
                               class="form-control" placeholder="Tu contraseña"
                               autocomplete="current-password" required
                               style="padding-right:44px">
                        <button type="button" class="pass-toggle" onclick="togglePass()">
                            <i class="fas fa-eye" id="passIcon"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" name="login" class="btn-submit">
                    <i class="fas fa-arrow-right-to-bracket"></i> Iniciar sesión
                </button>
            </form>
        </div>

        <div class="card-footer">
            <p>¿No tienes cuenta? <a href="registroadmin.php">Regístrate</a></p>
            <span class="exclusive-tag">
                <i class="fas fa-lock" style="margin-right:4px;font-size:10px"></i>
                Exclusivo para administradores
            </span>
        </div>

        <div class="logos-row">
            <img src="img/LT1.png" alt="Logisterra">
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function togglePass() {
    var inp  = document.getElementById('passInput');
    var icon = document.getElementById('passIcon');
    var show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
}
<?php if (!empty($flash_msg)): ?>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        icon: '<?php echo $flash_type; ?>',
        title: '<?php echo $flash_type === "warning" ? "Atención" : "Acceso denegado"; ?>',
        text: '<?php echo $flash_msg; ?>',
        confirmButtonColor: '#1987C2',
        confirmButtonText: 'Entendido',
        timer: 5000,
        timerProgressBar: true
    });
});
<?php endif; ?>
</script>
</body>
</html>
