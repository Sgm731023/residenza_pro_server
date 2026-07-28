<?php
// procesar_pago_stripe_webview.php

ob_start();

// ✅ Error handler — no expone detalles internos
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("[confirmar] Warning [$errno]: $errstr en $errfile L$errline");
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'error'=>'Error interno del servidor.']);
    exit();
});

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR])) {
        error_log("[confirmar] Fatal: " . $error['message']);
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

$payment_intent_id = trim($data['payment_intent_id'] ?? '');
$meses_a_pagar     = trim($data['mes_a_pagar']        ?? '');
$ud                = $data['user_data']                ?? [];
$nombre            = trim($ud['nombre']      ?? '');
$correo            = trim($ud['correo']      ?? '');
$residencial       = trim($ud['residencial'] ?? '');
$direccion         = trim($ud['direccion']   ?? '');
$token_user        = trim($ud['token_user']  ?? '');
$subdominio        = trim($ud['subdominio']  ?? '');
$year              = trim($ud['year']        ?? date('Y'));

// ── Validar campos obligatorios ──
if (empty($payment_intent_id)) { ob_end_clean(); echo json_encode(['success'=>false,'error'=>'Falta payment_intent_id']); exit(); }
if (empty($nombre))            { ob_end_clean(); echo json_encode(['success'=>false,'error'=>'Falta nombre']);            exit(); }
if (empty($correo))            { ob_end_clean(); echo json_encode(['success'=>false,'error'=>'Falta correo']);            exit(); }
if (empty($residencial))       { ob_end_clean(); echo json_encode(['success'=>false,'error'=>'Falta residencial']);       exit(); }
if (empty($meses_a_pagar))     { ob_end_clean(); echo json_encode(['success'=>false,'error'=>'Falta mes_a_pagar']);       exit(); }

// ✅ Validar formato de correo
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Correo inválido.']);
    exit();
}

// ✅ Validar formato de payment_intent_id (debe empezar con "pi_")
if (!preg_match('/^pi_[a-zA-Z0-9]+$/', $payment_intent_id)) {
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'payment_intent_id inválido.']);
    exit();
}

// ✅ Validar meses contra lista permitida
$meses_validos = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
$meses_array   = array_filter(array_map('trim', explode(',', $meses_a_pagar)));
foreach ($meses_array as $mes) {
    if (!in_array($mes, $meses_validos)) {
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>"Mes inválido: $mes"]);
        exit();
    }
}

// ── Verificar pago en Stripe ──
try {
    $intent = \Stripe\PaymentIntent::retrieve($payment_intent_id);
    if ($intent->status !== 'succeeded') {
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Pago no completado.']);
        exit();
    }
} catch (\Stripe\Exception\ApiErrorException $e) {
    error_log('[confirmar] Stripe retrieve error: ' . $e->getMessage());
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Error al verificar el pago.']);
    exit();
}

$monto_real     = $intent->amount / 100;
$transaction_id = $intent->id;

// ── Actualizar BD mes por mes ──
$errores_bd = [];

foreach ($meses_array as $mes) {

    if (!in_array($mes, $meses_validos)) {
        $errores_bd[] = "Mes inválido: $mes";
        continue;
    }

    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) throw new Exception('Error de conexión a BD.');

        // Obtener mensualidad y dia_limite
        $s = $conn->prepare('SELECT mensualidad, dia_limite FROM pagos WHERE residencial=? LIMIT 1');
        $s->bind_param('s', $residencial);
        $s->execute();
        $cfg = $s->get_result()->fetch_assoc();
        $s->close();
        $mensualidad_base = floatval($cfg['mensualidad'] ?? $monto_real);
        $dia_limite       = intval($cfg['dia_limite']    ?? 5);

        // ¿Existe el registro?
        $s = $conn->prepare('SELECT Id FROM pagos WHERE nombre=? AND residencial=? AND direccion=?');
        $s->bind_param('sss', $nombre, $residencial, $direccion);
        $s->execute();
        $existe = $s->get_result()->num_rows > 0;
        $s->close();

        if ($existe) {
            $sql = "UPDATE pagos SET $mes=1, fecha_pago=NOW(),
                        transaction_id=?, monto_total=?, mensualidad=?, token_user=?
                    WHERE nombre=? AND residencial=? AND direccion=?";
            $s = $conn->prepare($sql);
            if (!$s) throw new Exception("Prepare UPDATE falló.");
            $s->bind_param('sdsssss',
                $transaction_id, $monto_real, $mensualidad_base,
                $token_user, $nombre, $residencial, $direccion);
            $ok = $s->execute();
            $s->close();
        } else {
            $sql = "INSERT INTO pagos
                        (nombre,direccion,correo,residencial,subdominio,
                         mensualidad,token_user,fecha_pago,transaction_id,
                         dia_limite,monto_total,
                         Ene,Feb,Mar,Abr,May,Jun,Jul,Ago,Sep,Oct,Nov,Dic)
                    VALUES (?,?,?,?,?,?,?,NOW(),?,?,?,0,0,0,0,0,0,0,0,0,0,0,0)";
            $s = $conn->prepare($sql);
            if (!$s) throw new Exception("Prepare INSERT falló.");
            $s->bind_param('sssssdssid',
                $nombre,$direccion,$correo,$residencial,$subdominio,
                $mensualidad_base,$token_user,$transaction_id,$dia_limite,$monto_real);
            $s->execute();
            $s->close();

            // Marcar el mes específico
            $sql2 = "UPDATE pagos SET $mes=1 WHERE nombre=? AND residencial=? AND direccion=?";
            $s2   = $conn->prepare($sql2);
            if (!$s2) throw new Exception("Prepare UPDATE mes falló.");
            $s2->bind_param('sss', $nombre, $residencial, $direccion);
            $ok = $s2->execute();
            $s2->close();
        }

        if (!$ok) $errores_bd[] = "Error al actualizar mes $mes.";
        $conn->close();

    } catch (Exception $e) {
        $errores_bd[] = "Error mes $mes.";
        error_log('[confirmar] Excepción mes ' . $mes . ': ' . $e->getMessage());
    }
}

// ── FCM silencioso ──
try {
    $conn2 = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $s2    = $conn2->prepare('SELECT device_id FROM usuarios WHERE correo=?');
    $s2->bind_param('s', $correo);
    $s2->execute();
    $s2->bind_result($device_id);
    $s2->fetch();
    $s2->close();
    $conn2->close();

    if (!empty($device_id)) {
        $ch = curl_init('http://localhost:8092/enviar_notificacion_pago');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'device_id'      => $device_id,
                'nombre'         => $nombre,
                'monto_total'    => $monto_real,
                'meses_pagados'  => $meses_a_pagar,
                'transaction_id' => $transaction_id,
                'residencial'    => $residencial,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        curl_exec($ch);
        curl_close($ch);
    }
} catch (Exception $e) {
    error_log('[confirmar] FCM error: ' . $e->getMessage());
}

// ── Respuesta final ──
ob_end_clean();

if (empty($errores_bd)) {
    echo json_encode([
        'success'        => true,
        'message'        => 'Pago registrado correctamente',
        'transaction_id' => $transaction_id,
        'meses_pagados'  => $meses_a_pagar,
        'amount'         => $monto_real,
        'fecha'          => date('Y-m-d H:i:s'),
    ]);
} else {
    error_log('[confirmar] Errores BD: ' . implode(' | ', $errores_bd));
    echo json_encode([
        'success'        => false,
        'error'          => 'Pago recibido pero error al registrar. Contacta a soporte.',
        'transaction_id' => $transaction_id,
    ]);
}
