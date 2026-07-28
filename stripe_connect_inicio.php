<?php
// stripe_connect_inicio.php
// ✅ Página intermedia con aviso legal antes de redirigir a Stripe
session_start();
date_default_timezone_set("America/Mexico_City");

// Verificar sesión
if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

include 'config/dbsec.php';
include 'config/stripesec.php';
require_once '/var/www/html/vendor/autoload.php';

\Stripe\Stripe::setApiKey(STRIPE_SK);

// ── Verificar si ya tiene cuenta conectada ──
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) die("Conexión fallida.");

$stmt = $conn->prepare("SELECT stripe_account_id, nombre, residencial, correo FROM administrador WHERE Id = ?");
$stmt->bind_param("i", $_SESSION['Id']);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

// Si ya tiene cuenta conectada, redirigir al dashboard
if (!empty($row['stripe_account_id'])) {
    $_SESSION['flash_msg']  = "Tu cuenta de cobro ya está conectada.";
    $_SESSION['flash_type'] = "info";
    header("Location: dashboard.php");
    exit();
}

// ── Si ya aceptó el aviso, proceder a Stripe ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acepto_aviso'])) {
    try {
        $account = \Stripe\Account::create([
            'type'    => 'express',
            'country' => 'MX',
            'email'   => $row['correo'] ?? '',
            'capabilities' => [
                'card_payments' => ['requested' => true],
                'transfers'     => ['requested' => true],
            ],
            'business_profile' => [
                'name' => $row['residencial'] ?? '',
            ],
            'metadata' => [
                'admin_id'    => $_SESSION['Id'],
                'residencial' => $row['residencial'] ?? '',
                'nombre'      => $row['nombre'] ?? '',
            ],
        ]);

        $_SESSION['stripe_account_id_pendiente'] = $account->id;

        $accountLink = \Stripe\AccountLink::create([
            'account'     => $account->id,
            'refresh_url' => STRIPE_REFRESH_URL,
            'return_url'  => STRIPE_RETURN_URL,
            'type'        => 'account_onboarding',
        ]);

        header("Location: " . $accountLink->url);
        exit();

    } catch (\Stripe\Exception\ApiErrorException $e) {
        $_SESSION['flash_msg']  = "Error al conectar con Stripe: " . $e->getMessage();
        $_SESSION['flash_type'] = "error";
        header("Location: dashboard.php");
        exit();
    }
}

// ── Si llega por GET — mostrar página con aviso legal ──
$nombre_admin    = $row['nombre']      ?? '';
$residencial     = $row['residencial'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Logisterra – Conectar cuenta de cobro</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="img/escsinfon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg:        #f2f4f8;
            --card:      rgba(255,255,255,0.93);
            --border:    rgba(0,0,0,0.08);
            --bfocus:    rgba(25,135,194,0.45);
            --blue:      #1987C2;
            --blue-lt:   #1572a8;
            --blue-glow: rgba(25,135,194,0.20);
            --green:     #18b814;
            --danger:    #e53e3e;
            --amber:     #d97706;
            --stripe:    #635BFF;
            --stripe-glow: rgba(99,91,255,0.22);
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
            background:radial-gradient(circle,rgba(99,91,255,0.08) 0%,transparent 65%);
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

        .wrapper {
            width:100%; max-width:620px;
            position:relative; z-index:1;
            animation:fadeUp 0.5s ease both;
        }
        @keyframes fadeUp {
            from{opacity:0;transform:translateY(20px)}
            to{opacity:1;transform:translateY(0)}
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

        /* ── Header ── */
        .card-header {
            padding:28px 36px 22px;
            border-bottom:1px solid var(--border);
            display:flex; align-items:center; justify-content:space-between;
        }
        .header-left { display:flex; align-items:center; gap:14px }
        .header-icon {
            width:46px; height:46px; border-radius:13px; flex-shrink:0;
            background:linear-gradient(135deg,var(--stripe),#4f46e5);
            display:flex; align-items:center; justify-content:center;
            font-size:19px; color:#fff;
            box-shadow:0 4px 16px var(--stripe-glow);
        }
        .header-title {
            font-family:'Sora',sans-serif;
            font-size:18px; font-weight:700; color:var(--stripe);
        }
        .header-sub { font-size:12px; color:var(--tm); margin-top:2px }
        .header-logo img { height:36px; width:auto; object-fit:contain }

        /* ── Body ── */
        .card-body { padding:28px 36px }

        /* ── Info del admin ── */
        .admin-info {
            display:flex; align-items:center; gap:12px;
            background:rgba(25,135,194,0.06);
            border:1px solid rgba(25,135,194,0.15);
            border-radius:var(--rs);
            padding:14px 16px;
            margin-bottom:24px;
        }
        .admin-avatar {
            width:38px; height:38px; border-radius:50%;
            background:linear-gradient(135deg,var(--blue),var(--green));
            display:flex; align-items:center; justify-content:center;
            font-size:15px; font-weight:700; color:#fff; flex-shrink:0;
        }
        .admin-name { font-size:14px; font-weight:600; color:var(--t1) }
        .admin-residencial { font-size:12px; color:var(--tm) }

        /* ── Aviso legal ── */
        .aviso-legal {
            background:rgba(99,91,255,0.05);
            border:1px solid rgba(99,91,255,0.20);
            border-radius:var(--rs);
            padding:20px 22px;
            margin-bottom:20px;
        }
        .aviso-header {
            display:flex; align-items:center; gap:10px;
            margin-bottom:14px;
        }
        .aviso-icon {
            width:36px; height:36px; border-radius:9px; flex-shrink:0;
            background:rgba(99,91,255,0.12); color:var(--stripe);
            display:flex; align-items:center; justify-content:center;
            font-size:15px;
        }
        .aviso-title {
            font-family:'Sora',sans-serif;
            font-size:14px; font-weight:700; color:var(--stripe);
        }
        .aviso-texto {
            font-size:13px; color:var(--t2);
            line-height:1.75; margin-bottom:18px;
        }
        .aviso-texto strong { color:var(--t1) }

        /* ── Checkbox de aceptación ── */
        .check-aviso {
            display:flex; align-items:flex-start; gap:12px;
            background:rgba(255,255,255,0.7);
            border:2px solid var(--border);
            border-radius:var(--rs);
            padding:14px 16px;
            cursor:pointer;
            transition:all 0.2s;
        }
        .check-aviso:hover { border-color:rgba(99,91,255,0.35) }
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

        /* Hint bloqueado */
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

        /* ── Info de Stripe ── */
        .stripe-info {
            display:flex; align-items:center; gap:10px;
            background:rgba(99,91,255,0.06);
            border:1px solid rgba(99,91,255,0.15);
            border-radius:var(--rs);
            padding:14px 16px;
            margin-top:20px;
            font-size:12.5px; color:var(--t2);
        }
        .stripe-info i { color:var(--stripe); flex-shrink:0; font-size:16px }

        /* ── Botones ── */
        .btn-row { display:flex; flex-direction:column; gap:10px; margin-top:24px }
        .btn-stripe {
            width:100%; padding:15px;
            background:linear-gradient(135deg,var(--stripe),#4f46e5);
            color:#fff; border:none; border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;
            font-size:15px; font-weight:700;
            cursor:pointer; transition:all 0.25s;
            box-shadow:0 4px 20px var(--stripe-glow);
            display:flex; align-items:center; justify-content:center; gap:10px;
        }
        .btn-stripe:hover { transform:translateY(-2px); box-shadow:0 8px 28px var(--stripe-glow) }
        .btn-stripe:disabled {
            background:#c8d0dc; cursor:not-allowed;
            box-shadow:none; transform:none;
        }
        .btn-cancel {
            width:100%; padding:13px;
            background:rgba(0,0,0,0.05); color:var(--t2);
            border:1px solid var(--border); border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;
            font-size:14px; font-weight:600;
            cursor:pointer; transition:all 0.2s;
            display:flex; align-items:center; justify-content:center; gap:9px;
            text-decoration:none;
        }
        .btn-cancel:hover { background:rgba(0,0,0,0.09); color:var(--t2) }

        ::-webkit-scrollbar { width:5px }
        ::-webkit-scrollbar-track { background:#eef0f5 }
        ::-webkit-scrollbar-thumb { background:#c8d0dc; border-radius:10px }

        @media(max-width:480px) {
            .card-header,.card-body { padding-left:22px; padding-right:22px }
        }
    </style>
</head>
<body>

<div class="wrapper">
    <div class="card">

        <!-- Header -->
        <div class="card-header">
            <div class="header-left">
                <div class="header-icon"><i class="fas fa-link"></i></div>
                <div>
                    <div class="header-title">Conectar cuenta de cobro</div>
                    <div class="header-sub">Powered by Stripe · PCI DSS Nivel 1</div>
                </div>
            </div>
            <div class="header-logo">
                <img src="img/LT1.png" alt="Logisterra">
            </div>
        </div>

        <!-- Body -->
        <div class="card-body">

            <!-- Info del admin -->
            <div class="admin-info">
                <div class="admin-avatar">
                    <?php echo strtoupper(substr($nombre_admin, 0, 1)); ?>
                </div>
                <div>
                    <div class="admin-name"><?php echo htmlspecialchars($nombre_admin); ?></div>
                    <div class="admin-residencial"><?php echo htmlspecialchars($residencial); ?></div>
                </div>
            </div>

            <!-- Aviso legal -->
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
                    bancarios o de tarjeta. Al continuar aceptas que el procesamiento de tus pagos
                    será gestionado directamente entre tu institución bancaria y Stripe Inc.,
                    <strong>sin intermediación de Logisterra</strong>.
                </p>

                <!-- Checkbox -->
                <div class="check-aviso" id="checkAvisoWrap">
                    <input type="checkbox" id="checkAviso" onchange="toggleBoton(this)">
                    <label for="checkAviso">
                        He leído y acepto el aviso de privacidad. Entiendo que
                        <strong>Logisterra no almacena ni tiene acceso</strong> a mis datos
                        bancarios y que el procesamiento es responsabilidad exclusiva de
                        <strong>Stripe Inc.</strong>
                    </label>
                </div>

                <!-- Hint -->
                <div class="bloqueo-hint" id="bloqueoHint">
                    <i class="fas fa-lock"></i>
                    Debes aceptar el aviso para continuar con la conexión.
                </div>
            </div>

            <!-- Info adicional -->
            <div class="stripe-info">
                <i class="fas fa-circle-info"></i>
                Stripe te pedirá tu correo, datos del negocio y CLABE interbancaria.
                El proceso toma aproximadamente 5 minutos y es completamente seguro.
            </div>

            <!-- Formulario que envía al POST -->
            <form method="POST" id="formStripe">
                <input type="hidden" name="acepto_aviso" value="1">
                <div class="btn-row">
                    <button type="submit" class="btn-stripe" id="btnContinuar" disabled>
                        <i class="fas fa-arrow-right"></i> Continuar a Stripe
                    </button>
                    <a href="dashboard.php" class="btn-cancel">
                        <i class="fas fa-arrow-left"></i> Cancelar, volver al inicio
                    </a>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
function toggleBoton(checkbox) {
    var btn      = document.getElementById('btnContinuar');
    var hint     = document.getElementById('bloqueoHint');
    var wrap     = document.getElementById('checkAvisoWrap');

    if (checkbox.checked) {
        btn.disabled = false;
        hint.classList.add('oculto');
        wrap.classList.add('aceptado');
    } else {
        btn.disabled = true;
        hint.classList.remove('oculto');
        wrap.classList.remove('aceptado');
    }
}
</script>

</body>
</html>
