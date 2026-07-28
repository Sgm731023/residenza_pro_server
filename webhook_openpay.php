<?php
// webhook_openpay.php
$input = file_get_contents('php://input');
$webhook = json_decode($input, true);

// Guardar LOG
file_put_contents('webhook_log.txt', 
    date('Y-m-d H:i:s') . " - Webhook recibido:\n" . 
    print_r($webhook, true) . "\n\n", 
    FILE_APPEND
);

// SIMULAR ACTUALIZACIÓN DE BD (para pruebas)
if (isset($webhook['type']) && $webhook['type'] == 'charge.succeeded') {
    $desc = $webhook['transaction']['description'] ?? '';
    file_put_contents('webhook_log.txt', 
        "✅ PAGO EXITOSO - Descripción: $desc\n", 
        FILE_APPEND
    );
}

http_response_code(200);
echo 'OK';
?>
