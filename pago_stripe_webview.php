<?php
// pago_stripe_webview.php

// ✅ Headers de seguridad
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN'); // SAMEORIGIN porque Flutter WebView lo necesita

// ✅ Llave pública desde archivo seguro
include __DIR__ . '/config/stripesec.php';

if (empty($_GET['nombre']) || empty($_GET['correo']) || empty($_GET['residencial'])) {
    http_response_code(400);
    die('<h2>Acceso no autorizado — faltan parámetros.</h2>');
}

// ✅ Sanitizar todos los GET
$nombre                 = htmlspecialchars(trim($_GET['nombre']      ?? ''), ENT_QUOTES, 'UTF-8');
$correo                 = htmlspecialchars(trim($_GET['correo']      ?? ''), ENT_QUOTES, 'UTF-8');
$residencial            = htmlspecialchars(trim($_GET['residencial'] ?? ''), ENT_QUOTES, 'UTF-8');
$year                   = htmlspecialchars(trim($_GET['year']        ?? date('Y')), ENT_QUOTES, 'UTF-8');
$mes                    = htmlspecialchars(trim($_GET['mes']         ?? ''), ENT_QUOTES, 'UTF-8');
$direccion              = htmlspecialchars(trim($_GET['direccion']   ?? ''), ENT_QUOTES, 'UTF-8');
$token_user             = htmlspecialchars(trim($_GET['token_user']  ?? ''), ENT_QUOTES, 'UTF-8');
$subdominio             = htmlspecialchars(trim($_GET['subdominio']  ?? ''), ENT_QUOTES, 'UTF-8');

// ✅ Sanitizar valores numéricos
$monto_total            = round(floatval($_GET['monto_total'] ?? 0), 2);
$mensualidad_individual = round(floatval($_GET['mensualidad'] ?? 0), 2);

// ✅ Validar correo
if (!filter_var($_GET['correo'] ?? '', FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    die('<h2>Parámetros inválidos.</h2>');
}

// ✅ Validar monto positivo
if ($monto_total <= 0) {
    http_response_code(400);
    die('<h2>Monto inválido.</h2>');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Seguro – Residenza</title>
    <script src="https://js.stripe.com/v3/"></script>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:Arial,sans-serif; background:linear-gradient(135deg,#635BFF,#3d35cc); min-height:100vh; padding:20px; }
        .container { max-width:480px; margin:0 auto; background:#fff; border-radius:20px; overflow:hidden; box-shadow:0 12px 40px rgba(0,0,0,.2); }
        .header { background:linear-gradient(135deg,#635BFF,#3d35cc); color:#fff; padding:24px 20px; text-align:center; }
        .header h1 { font-size:22px; margin-bottom:6px; }
        .header p  { opacity:.88; font-size:13px; }
        .body { padding:24px; }
        .resumen { background:#f5f4ff; border:1px solid #dddaff; border-radius:10px; padding:16px; margin-bottom:20px; font-size:13.5px; color:#2d3748; line-height:2; }
        .resumen strong { color:#635BFF; }
        .monto-total { font-size:22px; font-weight:700; color:#635BFF; display:block; text-align:center; margin-top:8px; }
        label { display:block; font-weight:700; color:#2d3748; font-size:13px; margin-bottom:8px; }
        #stripe-card-element { border:2px solid #e2e8f0; border-radius:10px; padding:14px; background:#fafbfc; transition:border-color .25s; margin-bottom:8px; }
        #stripe-card-element.StripeElement--focus { border-color:#635BFF; }
        #card-errors { color:#e53e3e; font-size:13px; min-height:18px; margin-bottom:16px; }
        .security-badge { background:#f0fff4; border:1px solid #c6f6d5; border-radius:10px; padding:12px 16px; margin:16px 0; text-align:center; font-size:12px; color:#276749; }
        .btn-pagar { width:100%; background:linear-gradient(135deg,#635BFF,#3d35cc); color:#fff; border:none; padding:16px; border-radius:12px; font-size:17px; font-weight:700; cursor:pointer; box-shadow:0 4px 16px rgba(99,91,255,.35); transition:all .25s; }
        .btn-pagar:disabled { background:#a0aec0; cursor:not-allowed; box-shadow:none; }
        .loading { display:none; text-align:center; padding:20px; color:#635BFF; font-size:15px; }
        .success-msg { display:none; background:#f0fff4; border:1px solid #c6f6d5; color:#276749; padding:28px 20px; border-radius:12px; text-align:center; font-size:16px; }
        .check { font-size:48px; display:block; margin-bottom:12px; }
        .footer { text-align:center; padding:14px; background:#f7fafc; border-top:1px solid #e2e8f0; font-size:11px; color:#718096; }

        /* ✅ debug-log oculto en producción */
        #debug-log { display:none; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>🔒 Pago Seguro</h1>
        <p><?= $residencial ?> · <?= $mes ?> <?= $year ?></p>
    </div>

    <div class="body">

        <div class="resumen">
            <div><strong>Residencial:</strong> <?= $residencial ?></div>
            <div><strong>Residente:</strong>   <?= $nombre ?></div>
            <div><strong>Mes(es):</strong>     <?= $mes ?> <?= $year ?></div>
            <div><strong>Mensualidad:</strong> $<?= number_format($mensualidad_individual, 2) ?> MXN</div>
            <span class="monto-total">Total: $<?= number_format($monto_total, 2) ?> MXN</span>
        </div>

        <div id="form-pago">
            <label>Datos de tarjeta</label>
            <div id="stripe-card-element"></div>
            <div id="card-errors"></div>

            <div class="security-badge">
                🔒 Datos cifrados directo a Stripe · PCI DSS Nivel 1
            </div>

            <button id="btn-pagar" class="btn-pagar" onclick="procesarPago()">
                💳 Pagar $<?= number_format($monto_total, 2) ?> MXN
            </button>
        </div>

        <div id="loading" class="loading">🔄 Procesando pago...</div>

        <div id="success-msg" class="success-msg">
            <span class="check">✅</span>
            <strong>¡Pago exitoso!</strong><br>
            <small style="color:#4a5568"></small>
        </div>

    </div>
    <div class="footer">🔐 SSL · Stripe · PCI DSS</div>
</div>

<script>
// ✅ Función log vacía — no expone datos en producción
function log(msg, data) {}

// ── Parámetros — saneados desde PHP ──
var params = {
    nombre:      '<?= addslashes(strip_tags($nombre)) ?>',
    correo:      '<?= addslashes(strip_tags($correo)) ?>',
    residencial: '<?= addslashes(strip_tags($residencial)) ?>',
    year:        '<?= addslashes(strip_tags($year)) ?>',
    mes:         '<?= addslashes(strip_tags($mes)) ?>',
    monto_total: <?= $monto_total ?>,
    mensualidad: <?= $mensualidad_individual ?>,
    direccion:   '<?= addslashes(strip_tags($direccion)) ?>',
    token_user:  '<?= addslashes(strip_tags($token_user)) ?>',
    subdominio:  '<?= addslashes(strip_tags($subdominio)) ?>'
};

// ── Inicializar Stripe con llave desde config ──
var stripe   = Stripe('<?= STRIPE_PK ?>');
var elements = stripe.elements();
var card     = elements.create('card', {
    style: {
        base: { fontSize:'16px', color:'#2d3748', '::placeholder':{ color:'#a0aec0' } },
        invalid: { color:'#e53e3e' }
    },
    hidePostalCode: true
});
card.mount('#stripe-card-element');

card.on('change', function(e) {
    document.getElementById('card-errors').textContent = e.error ? e.error.message : '';
});

// ── PASO 1: Crear PaymentIntent ──
function procesarPago() {
    var btn = document.getElementById('btn-pagar');
    btn.disabled = true;
    btn.textContent = '🔄 Procesando...';
    document.getElementById('loading').style.display = 'block';
    document.getElementById('card-errors').textContent = '';

    var bodyIntent = {
        mes_a_pagar: params.mes,
        user_data: {
            nombre:      params.nombre,
            correo:      params.correo,
            residencial: params.residencial,
            year:        params.year,
            direccion:   params.direccion,
            token_user:  params.token_user,
            subdominio:  params.subdominio,
            mensualidad: params.mensualidad
        }
    };

    fetch('procesar_pago_stripe_intent.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(bodyIntent)
    })
    .then(function(r) { return r.text(); })
    .then(function(rawText) {
        var d;
        try { d = JSON.parse(rawText); } catch(e) {
            throw new Error('Respuesta inválida del servidor.');
        }
        if (!d.client_secret) throw new Error(d.error || 'Error al iniciar el pago.');

        // ── PASO 2: Confirmar con Stripe.js ──
        return stripe.confirmCardPayment(d.client_secret, {
            payment_method: {
                card: card,
                billing_details: { name: params.nombre, email: params.correo }
            }
        });
    })
    .then(function(result) {
        if (result.error) throw new Error(result.error.message);
        if (result.paymentIntent.status !== 'succeeded') {
            throw new Error('Estado inesperado: ' + result.paymentIntent.status);
        }

        var pid = result.paymentIntent.id;

        // ── PASO 3: Confirmar en BD ──
        var bodyConfirm = {
            payment_intent_id: pid,
            mes_a_pagar:       params.mes,
            user_data: {
                nombre:      params.nombre,
                correo:      params.correo,
                residencial: params.residencial,
                year:        params.year,
                direccion:   params.direccion,
                token_user:  params.token_user,
                subdominio:  params.subdominio
            }
        };

        return fetch('procesar_pago_stripe_webview.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify(bodyConfirm)
        });
    })
    .then(function(r) { return r.text(); })
    .then(function(rawText) {
        var d;
        try { d = JSON.parse(rawText); } catch(e) {
            throw new Error('Respuesta inválida del servidor.');
        }
        if (d.success) {
            mostrarExito();
        } else {
            throw new Error(d.error || 'Error al registrar el pago.');
        }
    })
    .catch(function(err) {
        document.getElementById('card-errors').textContent = err.message;
        document.getElementById('loading').style.display = 'none';
        btn.disabled = false;
        btn.textContent = '💳 Pagar $<?= number_format($monto_total, 2) ?> MXN';
    });
}

function mostrarExito() {
    document.getElementById('form-pago').style.display   = 'none';
    document.getElementById('loading').style.display     = 'none';
    document.getElementById('success-msg').style.display = 'block';
    setTimeout(function() {
        window.history.go(-1);
    }, 3000);
}
</script>
</body>
</html>
