<?php
require_once '/var/www/html/vendor/autoload.php';
\Stripe\Stripe::setApiKey('sk_test_51SQ9S0EK301AEGWcsn42uU7kRErlxwZewpx8Nk88XsFhmHda1FrHcjK1Nxx2bHdE0oQrq5j5XcYMxmiKPEcHpowB00JVPXrkne');

try {
    // Prueba mínima — crear un PaymentIntent simple
    $intent = \Stripe\PaymentIntent::create([
        'amount'               => 10000, // 100 MXN en centavos
        'currency'             => 'mxn',
        'payment_method_types' => ['card'],
        'description'          => 'Test de conexión',
    ]);

    echo json_encode([
        'success'        => true,
        'intent_id'      => $intent->id,
        'client_secret'  => $intent->client_secret,
        'status'         => $intent->status,
    ]);

} catch (\Stripe\Exception\ApiErrorException $e) {
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
        'codigo'  => $e->getStripeCode(),
        'http'    => $e->getHttpStatus(),
    ]);
}


