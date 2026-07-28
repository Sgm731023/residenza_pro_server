<?php
//registroadmin.php
date_default_timezone_set("America/Mexico_City");
ini_set('display_errors', 0);
error_reporting(0);

// ✅ Credenciales en archivo externo
$db_ok = false;
$conn  = null;
if (file_exists('config/dbsec.php')) {
    include 'config/dbsec.php';
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) $db_ok = true;
}

// ── Variables de respuesta ──
$flash_msg  = "";
$flash_type = "info";

// ══════════════════════════════════════════════
//  FUNCIONES AUXILIARES
// ══════════════════════════════════════════════
function generarSubdominio($residencial) {
    $sub = strtolower($residencial);
    $sub = iconv('UTF-8', 'ASCII//TRANSLIT', $sub);
    $sub = preg_replace('/[^a-z0-9]/', '', $sub);
    $sub = substr($sub, 0, 30);
    if (empty($sub)) $sub = 'residencial' . date('YmdHis');
    return $sub;
}

function generarSubdominioAP($sub) { return $sub . "_ap"; }

function obtenerSubdominioExistente($conn, $residencial) {
    $stmt = $conn->prepare("SELECT subdominio FROM administrador WHERE residencial = ? LIMIT 1");
    $stmt->bind_param("s", $residencial);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) return $res->fetch_assoc()['subdominio'];
    return null;
}

function subdominioEsUnico($conn, $sub) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM administrador WHERE subdominio = ?");
    $stmt->bind_param("s", $sub);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row['total'] == 0;
}

// ══════════════════════════════════════════════
//  PROCESAR FORMULARIO
// ══════════════════════════════════════════════
if ($db_ok && isset($_POST['registroadmin'])) {

    $nombre           = trim($_POST['nombre']    ?? '');
    $direccion        = trim($_POST['direccion'] ?? '');
    $residencial      = trim($_POST['residencial'] ?? '');
    $correo           = trim($_POST['correo']    ?? '');
    $celular          = trim($_POST['celular']   ?? '');
    $password_raw     = trim($_POST['password']  ?? '');
    $codigo_ingresado = trim($_POST['codigo']    ?? '');
    $acceso_principal = isset($_POST['acceso_principal']) ? 1 : 0;

    // Validaciones básicas
    if (empty($codigo_ingresado)) {
        $_SESSION['flash_msg']  = "Debe ingresar un código de autorización.";
        $_SESSION['flash_type'] = "warning";
        header("Location: " . $_SERVER['PHP_SELF']); exit();
    }

    // Máximo de admins
    $count = $conn->query("SELECT COUNT(*) AS total FROM administrador")->fetch_assoc()['total'];
    if ($count >= 4) {
        $_SESSION['flash_msg']  = "El número máximo de administradores (3) ya ha sido alcanzado.";
        $_SESSION['flash_type'] = "error";
        header("Location: start.php"); exit();
    }

    // Verificar si el correo ya está registrado
    $stmt = $conn->prepare("SELECT Id FROM administrador WHERE correo = ?");
    $stmt->bind_param("s", $correo);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $_SESSION['flash_msg']  = "Este correo ya está registrado como administrador.";
        $_SESSION['flash_type'] = "warning";
        header("Location: " . $_SERVER['PHP_SELF']); exit();
    }

    // Verificar código de autorización
    $stmt = $conn->prepare("SELECT id FROM codigoregistro WHERE codigo = ? AND NOW() <= fecha_expiracion");
    $stmt->bind_param("s", $codigo_ingresado);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        $_SESSION['flash_msg']  = "Código inválido o expirado. Solicite un nuevo código al proveedor.";
        $_SESSION['flash_type'] = "error";
        header("Location: " . $_SERVER['PHP_SELF']); exit();
    }

    // Generar subdominio
    $sub_existente = obtenerSubdominioExistente($conn, $residencial);
    if ($sub_existente) {
        $subdominio_final = $sub_existente;
        $es_nuevo = false;
    } else {
        $sub_base = generarSubdominio($residencial);
        $subdominio_final = $sub_base;
        $contador = 1;
        while (!subdominioEsUnico($conn, $subdominio_final)) {
            $subdominio_final = $sub_base . $contador++;
            if ($contador > 100) { $subdominio_final = $sub_base . time(); break; }
        }
        $es_nuevo = true;
    }
    $subdominio_ap = generarSubdominioAP($subdominio_final);

    // Insertar administrador
    $pwd_hash = password_hash($password_raw, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("INSERT INTO administrador
        (nombre, direccion, residencial, subdominio, subdominio_ap, correo, celular, password, acceso_principal)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssi",
        $nombre, $direccion, $residencial, $subdominio_final,
        $subdominio_ap, $correo, $celular, $pwd_hash, $acceso_principal);

    if ($stmt->execute()) {
        // Eliminar código usado
        $del = $conn->prepare("DELETE FROM codigoregistro WHERE codigo = ?");
        $del->bind_param("s", $codigo_ingresado);
        $del->execute();

        if ($es_nuevo) {
            $_SESSION['flash_msg']  = "Administrador registrado. Residencial: $residencial · Subdominio: $subdominio_final.logisterra.com.mx";
        } else {
            $_SESSION['flash_msg']  = "Administrador registrado para el residencial existente: $residencial.";
        }
        $_SESSION['flash_type'] = "success";
        header("Location: start.php"); exit();
    } else {
        $_SESSION['flash_msg']  = "Error al registrar. Intente nuevamente.";
        $_SESSION['flash_type'] = "error";
        header("Location: " . $_SERVER['PHP_SELF']); exit();
    }
}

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
    <title>Logisterra - Registro administrador</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="img/escsinfon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        :root {
            --bg:        #f2f4f8;
            --card:      rgba(255,255,255,0.92);
            --border:    rgba(0,0,0,0.08);
            --bfocus:    rgba(25,135,194,0.45);
            --blue:      #1987C2;
            --blue-lt:   #1572a8;
            --blue-glow: rgba(25,135,194,0.20);
            --green:     #18b814;
            --danger:    #e53e3e;
            --amber:     #d97706;
            --t1:        #0d1117;
            --t2:        #4a5568;
            --tm:        #9aa3b0;
            --r:         20px;
            --rs:        12px;
        }
        *,*::before,*::after { margin:0; padding:0; box-sizing:border-box }
        html { scroll-behavior:smooth }

        body {
            font-family:'DM Sans',sans-serif;
            background:var(--bg); color:var(--t1);
            min-height:100vh;
            display:flex; align-items:center; justify-content:center;
            padding:32px 16px;
        }

        body::before {
            content:''; position:fixed; top:-150px; left:-150px;
            width:500px; height:500px;
            background:radial-gradient(circle,rgba(25,135,194,0.10) 0%,transparent 65%);
            border-radius:50%; pointer-events:none; z-index:0;
            animation:blob1 18s ease-in-out infinite alternate;
        }
        body::after {
            content:''; position:fixed; bottom:-150px; right:-100px;
            width:400px; height:400px;
            background:radial-gradient(circle,rgba(24,184,20,0.07) 0%,transparent 65%);
            border-radius:50%; pointer-events:none; z-index:0;
            animation:blob2 22s ease-in-out infinite alternate;
        }
        @keyframes blob1 { from{transform:translate(0,0)} to{transform:translate(40px,30px)} }
        @keyframes blob2 { from{transform:translate(0,0)} to{transform:translate(-30px,-20px)} }

        /* ── Wrapper ── */
        .wrapper {
            width:100%; max-width:760px;
            position:relative; z-index:1;
        }

        /* ── Card ── */
        .card {
            background:var(--card);
            border:1px solid var(--border);
            border-radius:var(--r);
            box-shadow:0 8px 40px rgba(0,0,0,0.09);
            backdrop-filter:blur(16px);
            overflow:hidden;
        }
        .card-header {
            padding:32px 40px 24px;
            border-bottom:1px solid var(--border);
            display:flex; align-items:center; justify-content:space-between;
        }
        .header-title {
            font-family:'Sora',sans-serif; font-size:22px; font-weight:700;
            color:var(--t1);
        }
        .header-title i { color:var(--blue); margin-right:8px }
        .card-body { padding:32px 40px }

        /* ── Aviso legal ── */
        .aviso-legal {
            background:rgba(25,135,194,0.05);
            border:1px solid rgba(25,135,194,0.20);
            border-radius:var(--rs);
            padding:20px 22px;
            margin-bottom:24px;
        }
        .aviso-header {
            display:flex; align-items:center; gap:10px;
            margin-bottom:14px;
        }
        .aviso-icon {
            width:36px; height:36px; border-radius:9px; flex-shrink:0;
            background:rgba(25,135,194,0.12); color:var(--blue);
            display:flex; align-items:center; justify-content:center;
            font-size:15px;
        }
        .aviso-title {
            font-family:'Sora',sans-serif; font-size:14px;
            font-weight:700; color:var(--blue);
        }
        .aviso-texto {
            font-size:13px; color:var(--t2);
            line-height:1.75; margin-bottom:18px;
        }
        .aviso-texto strong { color:var(--t1) }

        /* Checkbox de aceptación */
        .check-aviso {
            display:flex; align-items:flex-start; gap:12px;
            background:rgba(255,255,255,0.7);
            border:2px solid var(--border);
            border-radius:var(--rs);
            padding:14px 16px;
            cursor:pointer;
            transition:all 0.2s;
        }
        .check-aviso:hover {
            border-color:rgba(25,135,194,0.35);
        }
        .check-aviso.aceptado {
            border-color:var(--green);
            background:rgba(24,184,20,0.06);
        }
        .check-aviso input[type="checkbox"] {
            width:18px; height:18px;
            accent-color:var(--green);
            cursor:pointer; flex-shrink:0;
            margin-top:2px;
        }
        .check-aviso label {
            font-size:13px; color:var(--t2);
            cursor:pointer; line-height:1.5;
        }
        .check-aviso label strong { color:var(--t1) }

        /* Overlay de formulario deshabilitado */
        .form-bloqueado {
            opacity:0.45;
            pointer-events:none;
            user-select:none;
            transition:opacity 0.35s ease;
        }
        .form-desbloqueado {
            opacity:1;
            pointer-events:all;
            transition:opacity 0.35s ease;
        }

        /* Mensaje bloqueado */
        .bloqueo-hint {
            display:flex; align-items:center; gap:8px;
            background:rgba(217,119,6,0.08);
            border:1px solid rgba(217,119,6,0.22);
            border-radius:var(--rs);
            padding:12px 16px;
            font-size:12.5px; color:#92400e;
            margin-top:14px;
            transition:all 0.3s;
        }
        .bloqueo-hint i { color:var(--amber); flex-shrink:0 }
        .bloqueo-hint.oculto { display:none }

        /* DB warn */
        .db-warn {
            display:flex; align-items:center; gap:10px;
            background:rgba(217,119,6,0.10); border:1px solid rgba(217,119,6,0.25);
            border-radius:var(--rs); padding:12px 16px; font-size:13px;
            color:#92400e; margin-bottom:24px;
        }
        .db-warn i { color:var(--amber); font-size:16px; flex-shrink:0 }

        /* ── Section label ── */
        .sec-label {
            font-size:10px; font-weight:700; letter-spacing:1.8px;
            text-transform:uppercase; color:var(--blue);
            margin-bottom:12px; margin-top:8px;
        }

        /* ── Form grid ── */
        .form-row { display:grid; gap:14px; margin-bottom:14px; }
        .form-row.cols-2 { grid-template-columns:1fr 1fr }
        .form-row.cols-1 { grid-template-columns:1fr }

        /* ── Form group ── */
        .form-group { display:flex; flex-direction:column; gap:5px }
        .form-label { font-size:11.5px; font-weight:600; color:var(--t2); letter-spacing:0.2px; }
        .form-control {
            padding:11px 14px;
            background:rgba(255,255,255,0.75);
            border:1px solid var(--border);
            border-radius:var(--rs);
            font-family:'DM Sans',sans-serif; font-size:14px;
            color:var(--t1); outline:none; transition:all 0.2s;
        }
        .form-control:focus {
            border-color:var(--bfocus);
            box-shadow:0 0 0 3px rgba(25,135,194,0.12);
            background:#fff;
        }
        .form-control::placeholder { color:var(--tm) }

        /* Password toggle */
        .pass-wrap { position:relative }
        .pass-wrap .form-control { padding-right:44px }
        .pass-toggle {
            position:absolute; right:14px; top:50%; transform:translateY(-50%);
            background:none; border:none; cursor:pointer;
            color:var(--tm); font-size:14px; transition:color 0.2s;
        }
        .pass-toggle:hover { color:var(--blue) }

        /* Subdominio preview */
        .sub-preview {
            display:none; margin-top:8px; padding:10px 14px;
            background:rgba(25,135,194,0.08); border:1px solid rgba(25,135,194,0.20);
            border-radius:var(--rs); font-size:12.5px; color:var(--blue);
        }
        .sub-preview.show { display:flex; align-items:center; gap:8px }

        /* Checkbox acceso principal */
        .check-row {
            display:flex; align-items:center; gap:10px;
            padding:12px 14px;
            background:rgba(25,135,194,0.05);
            border:1px solid rgba(25,135,194,0.15);
            border-radius:var(--rs); margin-bottom:14px;
        }
        .check-row input[type="checkbox"] {
            width:17px; height:17px; accent-color:var(--blue); cursor:pointer; flex-shrink:0;
        }
        .check-row label { font-size:13px; color:var(--t2); cursor:pointer; line-height:1.4 }

        /* Divider */
        .divider { height:1px; background:var(--border); margin:20px 0 }

        /* Submit button */
        .btn-submit {
            width:100%; padding:14px;
            background:linear-gradient(135deg,var(--blue),var(--blue-lt));
            color:#fff; border:none; border-radius:var(--rs);
            font-family:'DM Sans',sans-serif; font-size:15px; font-weight:700;
            cursor:pointer; transition:all 0.25s;
            box-shadow:0 4px 20px var(--blue-glow);
            display:flex; align-items:center; justify-content:center; gap:10px;
        }
        .btn-submit:hover { transform:translateY(-2px); box-shadow:0 8px 28px var(--blue-glow) }
        .btn-submit:disabled {
            background:#c8d0dc; cursor:not-allowed;
            box-shadow:none; transform:none;
        }

        /* Footer link */
        .card-footer-txt {
            text-align:center; margin-top:22px;
            font-size:13.5px; color:var(--t2);
        }
        .card-footer-txt a { color:var(--blue); text-decoration:none; font-weight:600 }
        .card-footer-txt a:hover { text-decoration:underline }

        ::-webkit-scrollbar { width:5px }
        ::-webkit-scrollbar-track { background:#eef0f5 }
        ::-webkit-scrollbar-thumb { background:#c8d0dc; border-radius:10px }

        @media(max-width:640px) {
            .form-row.cols-2 { grid-template-columns:1fr }
            .card-header, .card-body { padding:24px 22px }
        }
    </style>
</head>
<body>

<div class="wrapper">
    <div class="card">

        <!-- Header -->
        <div class="card-header">
            <div>
                <div class="header-title">
                    <i class="fa fa-user-plus"></i>
                    Registro de administrador
                </div>
                <p style="font-size:13px;color:var(--tm);margin-top:4px">Completa el formulario para registrarte</p>
            </div>
            <img src="img/LT1.png" alt="Logo Logisterra" style="height:35px;width:auto;">
        </div>

        <!-- Body -->
        <div class="card-body">

            <?php if (!$db_ok): ?>
            <div class="db-warn">
                <i class="fas fa-triangle-exclamation"></i>
                <div><strong>Sin conexión a base de datos.</strong> Configura <code>config/dbsec.php</code>.</div>
            </div>
            <?php endif; ?>

            <!-- ══════════════════════════════════════════
                 AVISO LEGAL — se muestra siempre primero
                 ══════════════════════════════════════════ -->
            <div class="aviso-legal">
                <div class="aviso-header">
                    <div class="aviso-icon"><i class="fas fa-shield-halved"></i></div>
                    <div class="aviso-title">Aviso de privacidad y manejo de datos bancarios</div>
                </div>
                <p class="aviso-texto">
                    <strong>Logisterra</strong> no almacena datos bancarios, números de tarjeta ni
                    información financiera sensible. El procesamiento de pagos es realizado
                    exclusivamente por <strong>Stripe Inc.</strong>, una plataforma certificada
                    <strong>PCI DSS Nivel 1</strong>. Logisterra actúa únicamente como proveedor
                    de software y en ningún punto de las transacciones tiene acceso a tus datos
                    bancarios o de tarjeta. Al continuar con el registro aceptas que el
                    procesamiento de tus pagos será gestionado directamente entre tu institución
                    bancaria y Stripe Inc., <strong>sin intermediación de Logisterra</strong>.
                </p>

                <!-- Checkbox de aceptación -->
                <div class="check-aviso" id="checkAvisoWrap">
                    <input type="checkbox" id="checkAviso" onchange="toggleFormulario(this)">
                    <label for="checkAviso">
                        He leído y acepto el aviso de privacidad. Entiendo que
                        <strong>Logisterra no almacena ni tiene acceso</strong> a mis datos
                        bancarios y que el procesamiento de pagos es responsabilidad exclusiva
                        de <strong>Stripe Inc.</strong>
                    </label>
                </div>

                <!-- Hint visible mientras no se acepta -->
                <div class="bloqueo-hint" id="bloqueoHint">
                    <i class="fas fa-lock"></i>
                    Debes leer y aceptar el aviso para habilitar el formulario de registro.
                </div>
            </div>

            <!-- ══════════════════════════════════════════
                 FORMULARIO — deshabilitado por defecto
                 ══════════════════════════════════════════ -->
            <div id="formWrapper" class="form-bloqueado">

                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>"
                      id="formAdmin" autocomplete="off">

                    <!-- Datos personales -->
                    <div class="sec-label">Datos personales</div>
                    <div class="form-row cols-2">
                        <div class="form-group">
                            <label class="form-label">Nombre completo</label>
                            <input type="text" name="nombre" class="form-control"
                                   placeholder="Ej: Juan Pérez" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Dirección</label>
                            <input type="text" name="direccion" class="form-control"
                                   placeholder="Calle y número">
                        </div>
                    </div>
                    <div class="form-row cols-2">
                        <div class="form-group">
                            <label class="form-label">Correo electrónico</label>
                            <input type="email" name="correo" class="form-control"
                                   placeholder="correo@ejemplo.com" required autocomplete="off">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Celular</label>
                            <input type="tel" name="celular" class="form-control"
                                   placeholder="614 000 0000" autocomplete="off">
                        </div>
                    </div>
                    <div class="form-row cols-2">
                        <div class="form-group">
                            <label class="form-label">Contraseña</label>
                            <div class="pass-wrap">
                                <input type="password" name="password" id="passInput"
                                       class="form-control" placeholder="Mínimo 8 caracteres"
                                       required autocomplete="new-password">
                                <button type="button" class="pass-toggle" onclick="togglePass()">
                                    <i class="fas fa-eye" id="passIcon"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Código de autorización</label>
                            <input type="text" name="codigo" class="form-control"
                                   placeholder="Código del proveedor" required>
                        </div>
                    </div>

                    <div class="divider"></div>

                    <!-- Residencial -->
                    <div class="sec-label">Información del residencial</div>
                    <div class="form-row cols-1">
                        <div class="form-group">
                            <label class="form-label">Nombre del residencial</label>
                            <input type="text" name="residencial" id="residencialInput"
                                   class="form-control" placeholder="Ej: Villas del Sol"
                                   oninput="previsualizarSubdominio(this.value)">
                            <div class="sub-preview" id="subPreview">
                                <i class="fas fa-link"></i>
                                <span>Subdominio: <strong id="subText"></strong>.logisterra.com.mx</span>
                            </div>
                        </div>
                    </div>

                    <div class="check-row">
                        <input type="checkbox" name="acceso_principal"
                               id="accesoPrincipal" value="1">
                        <label for="accesoPrincipal">
                            ¿El residencial cuenta con acceso principal común?
                        </label>
                    </div>

                    <div class="divider"></div>

                    <button type="submit" name="registroadmin" class="btn-submit"
                            id="btnRegistrar" disabled>
                        <i class="fas fa-user-plus"></i> Registrar administrador
                    </button>

                </form>

                <a href="dashboard.php" style="text-decoration:none;display:block;margin-top:12px;">
                    <button type="button" class="btn-submit"
                            style="background:rgba(0,0,0,0.06);color:var(--t2);
                                   box-shadow:none;border:1px solid var(--border);">
                        <i class="fas fa-house"></i> Ir al inicio
                    </button>
                </a>

            </div>
            <!-- /formWrapper -->

            <p class="card-footer-txt">
                ¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>
            </p>

        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
/* ── Flash messages ── */
<?php if (!empty($flash_msg)): ?>
document.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
        icon: '<?php echo $flash_type; ?>',
        title: '<?php echo $flash_type === "success" ? "¡Registrado!" : ($flash_type === "warning" ? "Atención" : "Error"); ?>',
        text: '<?php echo $flash_msg; ?>',
        confirmButtonColor: '#1987C2',
        confirmButtonText: 'OK'
    });
});
<?php endif; ?>

/* ── Toggle formulario según checkbox de aviso ── */
function toggleFormulario(checkbox) {
    var formWrapper  = document.getElementById('formWrapper');
    var btnRegistrar = document.getElementById('btnRegistrar');
    var hint         = document.getElementById('bloqueoHint');
    var checkWrap    = document.getElementById('checkAvisoWrap');

    if (checkbox.checked) {
        formWrapper.classList.remove('form-bloqueado');
        formWrapper.classList.add('form-desbloqueado');
        btnRegistrar.disabled = false;
        hint.classList.add('oculto');
        checkWrap.classList.add('aceptado');
    } else {
        formWrapper.classList.add('form-bloqueado');
        formWrapper.classList.remove('form-desbloqueado');
        btnRegistrar.disabled = true;
        hint.classList.remove('oculto');
        checkWrap.classList.remove('aceptado');
    }
}

/* ── Toggle contraseña ── */
function togglePass() {
    var inp  = document.getElementById('passInput');
    var icon = document.getElementById('passIcon');
    var show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
}

/* ── Preview subdominio ── */
function previsualizarSubdominio(val) {
    var preview = document.getElementById('subPreview');
    var text    = document.getElementById('subText');
    if (!val.trim()) { preview.classList.remove('show'); return; }
    var sub = val.toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]/g, '').substring(0, 30);
    text.textContent = sub || '…';
    preview.classList.add('show');
}
</script>

</body>
</html>
