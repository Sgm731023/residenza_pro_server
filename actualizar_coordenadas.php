<?php
// actualizar_coordenadas.php
// ✅ Endpoint en cada Raspberry
// Recibe coordenadas del servidor central y las guarda en administrador
date_default_timezone_set("America/Mexico_City");
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

// ✅ Solo acepta POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.']);
    exit();
}

// ✅ Clave secreta — la misma que usas en api_generar_codigo.php
define('CLAVE_SECRETA', 'LogisterramxMasterResidenza18857');

$clave_recibida = trim($_POST['clave'] ?? '');
if (empty($clave_recibida) || !hash_equals(CLAVE_SECRETA, $clave_recibida)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No autorizado.']);
    exit();
}

// ✅ Recibir y validar parámetros
$subdominio = trim($_POST['subdominio'] ?? '');
$latitud    = trim($_POST['latitud']    ?? '');
$longitud   = trim($_POST['longitud']   ?? '');

if (empty($subdominio) || empty($latitud) || empty($longitud)) {
    echo json_encode(['ok' => false, 'msg' => 'Faltan parámetros: subdominio, latitud, longitud.']);
    exit();
}

// ✅ Validar que latitud y longitud sean números
if (!is_numeric($latitud) || !is_numeric($longitud)) {
    echo json_encode(['ok' => false, 'msg' => 'Coordenadas inválidas.']);
    exit();
}

$latitud  = floatval($latitud);
$longitud = floatval($longitud);

// ✅ Validar rangos geográficos
if ($latitud < -90 || $latitud > 90 || $longitud < -180 || $longitud > 180) {
    echo json_encode(['ok' => false, 'msg' => 'Coordenadas fuera de rango.']);
    exit();
}

// ✅ Conectar a BD
include __DIR__ . '/config/dbsec.php';
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error de conexión a BD.']);
    exit();
}

// ✅ Actualizar coordenadas en administrador donde coincida el subdominio
$stmt = $conn->prepare("UPDATE administrador SET latitud = ?, longitud = ? WHERE subdominio = ?");
if (!$stmt) {
    error_log('[coordenadas] Prepare falló: ' . $conn->error);
    echo json_encode(['ok' => false, 'msg' => 'Error interno del servidor.']);
    $conn->close();
    exit();
}

$stmt->bind_param("dds", $latitud, $longitud, $subdominio);

if (!$stmt->execute()) {
    error_log('[coordenadas] Execute falló: ' . $stmt->error);
    echo json_encode(['ok' => false, 'msg' => 'Error al actualizar coordenadas.']);
    $stmt->close();
    $conn->close();
    exit();
}

$filas = $stmt->affected_rows;
$stmt->close();
$conn->close();

if ($filas > 0) {
    echo json_encode([
        'ok'         => true,
        'msg'        => 'Coordenadas actualizadas correctamente.',
        'subdominio' => $subdominio,
        'latitud'    => $latitud,
        'longitud'   => $longitud,
        'filas'      => $filas
    ]);
} else {
    echo json_encode([
        'ok'  => false,
        'msg' => "No se encontró administrador con subdominio: $subdominio"
    ]);
}
