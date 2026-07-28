<?php
// ============================================================
//  api_generar_codigo.php  — EN CADA RASPBERRY
//  Ubicación: /var/www/html/api_generar_codigo.php
//  Solo responde si recibe la clave secreta correcta
//  NO tiene interfaz web — solo responde JSON
// ============================================================

date_default_timezone_set("America/Mexico_City");

// ✅ Headers de seguridad
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

// ✅ Clave secreta
define('CLAVE_SECRETA', 'LogisterramxMasterResidenza18857');

// ✅ Solo acepta POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit();
}

// ✅ Verificar clave secreta con hash_equals
// — previene timing attacks
$clave_recibida = trim($_POST['clave'] ?? '');
if (empty($clave_recibida) || !hash_equals(CLAVE_SECRETA, $clave_recibida)) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit();
}

// ✅ Conectar a BD local
include __DIR__ . '/config/dbsec.php';
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor.']);
    exit();
}

// ✅ Generar código
$codigo           = strtoupper(bin2hex(random_bytes(4)));
$fecha_expiracion = date('Y-m-d H:i:s', strtotime('+2 hours'));

$stmt = $conn->prepare("INSERT INTO codigoregistro (codigo, fecha_expiracion) VALUES (?, ?)");
if ($stmt === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor.']);
    exit();
}

$stmt->bind_param("ss", $codigo, $fecha_expiracion);

if ($stmt->execute()) {
    echo json_encode([
        'ok'               => true,
        'codigo'           => $codigo,
        'fecha_expiracion' => $fecha_expiracion,
    ]);
} else {
    // ✅ No exponer detalles del error de BD
    error_log('[api_generar_codigo] Error BD: ' . $stmt->error);
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor.']);
}

$stmt->close();
$conn->close();
