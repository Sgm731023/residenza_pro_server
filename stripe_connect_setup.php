<?php
// ============================================================
// stripe_connect_setup.php
// Onboarding de residenciales — genera el enlace para que
// cada residencial conecte su cuenta bancaria a Stripe Connect.
//
// Este archivo lo usa el ADMINISTRADOR de tu plataforma,
// NO el residente. Acceso desde tu panel de control.
// ============================================================

require_once __DIR__ . '/vendor/autoload.php';

\Stripe\Stripe::setApiKey('sk_test_51SQ9RqCpdPnlfNW9Y6oG9YKqoWQSk6MvCjUfL4fRNEuGODD9D0g4dmRvSPEPEpl24CrcmrOzZycRWvVDRtABfq8100qHojviyo'); // ← reemplazar

// ── Configuración de BD ────────────────────────────────────
$db_host     = 'localhost';
$db_user     = 'sergio27_dsmd';
$db_password = '18857Logisterr@';
$db_name     = 'sergio27_registro';

/**
 * Guarda el stripe_account_id en la tabla pagos
 * ALTER TABLE pagos ADD COLUMN stripe_account_id VARCHAR(64) DEFAULT NULL;
 */
function guardarStripeAccount(string $residencial, string $stripe_account_id): bool {
    global $db_host, $db_user, $db_password, $db_name;
    $conn = new mysqli($db_host, $db_user, $db_password, $db_name);
    if ($conn->connect_error) return false;
    $s = $conn->prepare('UPDATE pagos SET stripe_account_id = ? WHERE residencial = ?');
    $s->bind_param('ss', $stripe_account_id, $residencial);
    $ok = $s->execute();
    $s->close(); $conn->close();
    return $ok;
}

$accion      = $_GET['accion']      ?? 'inicio';
$residencial = $_GET['residencial'] ?? '';

// ── PASO 1: Crear cuenta Connect y generar link de onboarding ──
if ($accion === 'conectar' && !empty($residencial)) {
    try {
        // Crear cuenta Express de Stripe (la más sencilla para terceros)
        $account = \Stripe\Account::create([
            'type'    => 'express',          // Express = Stripe maneja el KYC
            'country' => 'MX',
            'email'   => $_GET['correo_admin'] ?? null,
            'capabilities' => [
                'card_payments' => ['requested' => true],
                'transfers'     => ['requested' => true],
            ],
            'business_profile' => [
                'name' => $residencial,
                'mcc'  => '6513',            // Real Estate
            ],
            'metadata' => ['residencial' => $residencial],
        ]);

        // Guardar el account_id en tu BD
        guardarStripeAccount($residencial, $account->id);

        // Generar enlace de onboarding (el residencial llena sus datos bancarios aquí)
        $link = \Stripe\AccountLink::create([
            'account'     => $account->id,
            'refresh_url' => 'https://TU_DOMINIO.com/stripe_connect_setup.php?accion=conectar&residencial=' . urlencode($residencial),
            'return_url'  => 'https://TU_DOMINIO.com/stripe_connect_setup.php?accion=completado&residencial=' . urlencode($residencial),
            'type'        => 'account_onboarding',
        ]);

        // Redirigir al residencial a completar su perfil bancario en Stripe
        header('Location: ' . $link->url);
        exit();

    } catch (\Stripe\Exception\ApiErrorException $e) {
        die('Error Stripe: ' . $e->getMessage());
    }
}

// ── PASO 2: Callback cuando el residencial terminó el onboarding ──
if ($accion === 'completado') {
    echo "
    <html><body style='font-family:Arial;text-align:center;padding:60px;'>
        <h2 style='color:#635BFF'>✅ Cuenta bancaria conectada</h2>
        <p>El residencial <strong>" . htmlspecialchars($residencial) . "</strong>
           ya puede recibir pagos directamente en su cuenta bancaria.</p>
        <p style='color:#718096;font-size:13px;margin-top:20px;'>
           Puedes cerrar esta ventana.</p>
    </body></html>";
    exit();
}

// ── INICIO: Formulario para conectar un residencial ──────────
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conectar Residencial a Stripe</title>
    <style>
        body { font-family:Arial,sans-serif; background:#f5f4ff; min-height:100vh;
               display:flex; align-items:center; justify-content:center; }
        .box { background:#fff; border-radius:16px; padding:40px; max-width:400px;
               width:90%; box-shadow:0 8px 30px rgba(99,91,255,.15); }
        h2   { color:#635BFF; margin-bottom:6px; }
        p    { color:#718096; font-size:13px; margin-bottom:24px; }
        label { display:block; font-weight:700; color:#2d3748; font-size:13px; margin-bottom:6px; }
        input { width:100%; padding:12px; border:2px solid #e2e8f0; border-radius:8px;
                font-size:15px; margin-bottom:16px; box-sizing:border-box; }
        input:focus { border-color:#635BFF; outline:none; }
        button { width:100%; background:#635BFF; color:#fff; border:none; padding:14px;
                 border-radius:10px; font-size:16px; font-weight:700; cursor:pointer; }
        button:hover { opacity:.9; }
    </style>
</head>
<body>
<div class="box">
    <h2>🏠 Conectar Residencial</h2>
    <p>El administrador del residencial será redirigido a Stripe para registrar
       su cuenta bancaria. Este proceso solo se hace <strong>una vez</strong>.</p>

    <form method="GET">
        <input type="hidden" name="accion" value="conectar">
        <label>Nombre del Residencial</label>
        <input type="text" name="residencial" placeholder="Ej: Residencial Las Palmas" required>
        <label>Correo del Administrador</label>
        <input type="email" name="correo_admin" placeholder="admin@residencial.com" required>
        <button type="submit">Conectar cuenta bancaria con Stripe →</button>
    </form>
</div>
</body>
</html>
