<?php
// stripe_connect_retorno.php
// ✅ Stripe redirige aquí al admin después de conectar su cuenta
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

// ── Recuperar el account_id que guardamos al inicio ──
$stripe_account_id = $_SESSION['stripe_account_id_pendiente'] ?? '';

if (empty($stripe_account_id)) {
    $_SESSION['flash_msg']  = "Error: no se encontró la cuenta de Stripe pendiente.";
    $_SESSION['flash_type'] = "error";
    header("Location: dashboard.php");
    exit();
}

// ── Verificar con Stripe que la cuenta está activa ──
try {
    $account = \Stripe\Account::retrieve($stripe_account_id);

    // Verificar que completó el onboarding
    $charges_enabled  = $account->charges_enabled;
    $details_complete = $account->details_submitted;

    if (!$details_complete) {
        // El admin no completó el proceso — mandarlo a intentar de nuevo
        $_SESSION['flash_msg']  = "No completaste el proceso de registro en Stripe. Intenta de nuevo.";
        $_SESSION['flash_type'] = "warning";
        unset($_SESSION['stripe_account_id_pendiente']);
        header("Location: stripe_connect_inicio.php");
        exit();
    }

    // ── Guardar el stripe_account_id en la BD ──
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) die("Conexión fallida.");

    $stmt = $conn->prepare("UPDATE administrador SET stripe_account_id = ? WHERE Id = ?");
    $stmt->bind_param("si", $stripe_account_id, $_SESSION['Id']);
    $ok = $stmt->execute();
    $stmt->close();
    $conn->close();

    // Limpiar sesión temporal
    unset($_SESSION['stripe_account_id_pendiente']);

    if ($ok) {
        $_SESSION['flash_msg']  = $charges_enabled
            ? "¡Cuenta de cobro conectada exitosamente! Ya puedes recibir pagos."
            : "Cuenta conectada. Stripe puede tardar unas horas en activar los cobros.";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_msg']  = "Cuenta conectada en Stripe pero error al guardar. Contacta a soporte.";
        $_SESSION['flash_type'] = "warning";
    }

    header("Location: dashboard.php");
    exit();

} catch (\Stripe\Exception\ApiErrorException $e) {
    $_SESSION['flash_msg']  = "Error al verificar cuenta Stripe: " . $e->getMessage();
    $_SESSION['flash_type'] = "error";
    header("Location: dashboard.php");
    exit();
}
