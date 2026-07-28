<?php
// procesar_pago_stripe_intent.php

ob_start();

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'error'=>'Error interno del servidor.']);
    exit();
});

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR])) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success'=>false,'error'=>'Error interno del servidor.']);
    }
});

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// ✅ CORS restringido — solo tu dominio
$allowed_origins = [
    'https://logisterra.com.mx',
    'https://www.logisterra.com.mx',
];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed_origins)) {
    header("Access-Control-Allow-Origin: $origin");
}
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

// ✅ Solo aceptar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    http_response_code(405);
    echo json_encode(['success'=>false,'error'=>'Método no permitido.']);
    exit();
}

require_once '/var/www/html/vendor/autoload.php';

// ✅ Credenciales desde archivos seguros
include __DIR__ . '/config/dbsec.php';
include __DIR__ . '/config/stripesec.php';

\Stripe\Stripe::setApiKey(STRIPE_SK);

// ── Leer body ──
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Cuerpo de solicitud inválido.']);
    exit();
}

$meses_pagar = trim($data['mes_a_pagar'] ?? '');
$ud          = $data['user_data']        ?? [];
$nombre      = trim($ud['nombre']      ?? '');
$correo      = trim($ud['correo']      ?? '');
$residencial = trim($ud['residencial'] ?? '');
$year        = trim($ud['year']        ?? date('Y'));

// ── Validar campos obligatorios ──
if (empty($nombre) || empty($correo) || empty($residencial) || empty($meses_pagar)) {
    $faltantes = [];
    if (empty($nombre))      $faltantes[] = 'nombre';
    if (empty($correo))      $faltantes[] = 'correo';
    if (empty($residencial)) $faltantes[] = 'residencial';
    if (empty($meses_pagar)) $faltantes[] = 'mes_a_pagar';
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Faltan datos: '.implode(', ', $faltantes)]);
    exit();
}

// ✅ Validar formato de correo
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Correo inválido.']);
    exit();
}

// ✅ Validar que los meses sean válidos
$meses_validos = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
$meses_array   = array_filter(array_map('trim', explode(',', $meses_pagar)));
foreach ($meses_array as $mes) {
    if (!in_array($mes, $meses_validos)) {
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>"Mes inválido: $mes"]);
        exit();
    }
}
$cantidad_meses = count($meses_array);

// ── Obtener mensualidad y stripe_account_id desde BD ──
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) throw new Exception('Error de conexión a BD.');

    $s = $conn->prepare('SELECT mensualidad FROM pagos WHERE residencial=? LIMIT 1');
    $s->bind_param('s', $residencial);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $s->close();

    $s2 = $conn->prepare('SELECT stripe_account_id FROM administrador WHERE residencial=? LIMIT 1');
    $s2->bind_param('s', $residencial);
    $s2->execute();
    $row_admin = $s2->get_result()->fetch_assoc();
    $s2->close();
    $conn->close();

    $mensualidad       = floatval($row['mensualidad'] ?? 0);
    $stripe_account_id = $row_admin['stripe_account_id'] ?? '';

    if ($mensualidad <= 0) {
        throw new Exception("Residencial sin mensualidad configurada.");
    }

    if (empty($stripe_account_id)) {
        throw new Exception("El residencial no tiene cuenta de cobro conectada. El administrador debe conectarla desde el dashboard.");
    }

} catch (Exception $e) {
    error_log('[intent] Error BD: ' . $e->getMessage());
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
    exit();
}

// ── Calcular monto ──
$monto_centavos = intval(round($mensualidad * $cantidad_meses * 100));

// ── Crear PaymentIntent con transfer_data → va directo al residencial ──
try {
    $intent = \Stripe\PaymentIntent::create([
        'amount'               => $monto_centavos,
        'currency'             => 'mxn',
        'payment_method_types' => ['card'],
        'description'          => "Mantenimiento $year · $meses_pagar · $residencial",

        // ✅ STRIPE CONNECT — dinero va directo a la cuenta del residencial
        'transfer_data' => [
            'destination' => $stripe_account_id,
        ],

        'metadata' => [
            'nombre'      => $nombre,
            'correo'      => $correo,
            'residencial' => $residencial,
            'meses'       => $meses_pagar,
            'year'        => $year,
        ],
    ]);

    ob_end_clean();
    echo json_encode([
        'success'       => true,
        'client_secret' => $intent->client_secret,
        'intent_id'     => $intent->id,
        'monto_total'   => $monto_centavos / 100,
    ]);

} catch (\Stripe\Exception\ApiErrorException $e) {
    error_log('[intent] Stripe error: ' . $e->getMessage());
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Error al procesar el pago. Intenta de nuevo.']);
}
