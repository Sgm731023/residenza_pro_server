<?php
// emergencia.php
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

// ✅ Credenciales desde archivo seguro
include __DIR__ . '/config/dbsec.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error de conexión a BD.']);
    exit();
}
$conn->set_charset("utf8mb4");
// ✅ Limpiar emergencias mayores a 3 días
$conn->query("DELETE FROM emergencias WHERE fecha < NOW() - INTERVAL 3 DAY");

// ✅ Recibir y validar parámetros
$nombre      = trim($_POST['nombre']      ?? '');
$correo      = trim($_POST['correo']      ?? '');
$direccion   = trim($_POST['direccion']   ?? '');
$residencial = trim($_POST['residencial'] ?? '');
$subdominio  = trim($_POST['subdominio']  ?? '');
$ip          = $_SERVER['REMOTE_ADDR']    ?? '';

if (empty($nombre) || empty($correo) || empty($subdominio)) {
    echo json_encode(['ok' => false, 'msg' => 'Faltan datos obligatorios.']);
    $conn->close();
    exit();
}

// ✅ Validar correo
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'msg' => 'Correo inválido.']);
    $conn->close();
    exit();
}

// ══════════════════════════════════════════════
// 1. GUARDAR EN TABLA EMERGENCIAS
// ══════════════════════════════════════════════
$stmt = $conn->prepare("INSERT INTO emergencias
    (nombre, correo, direccion, residencial, subdominio, ip)
    VALUES (?, ?, ?, ?, ?, ?)");

if (!$stmt) {
    error_log('[emergencia] Prepare INSERT falló: ' . $conn->error);
    echo json_encode(['ok' => false, 'msg' => 'Error interno del servidor.']);
    $conn->close();
    exit();
}

$stmt->bind_param("ssssss", $nombre, $correo, $direccion, $residencial, $subdominio, $ip);

if (!$stmt->execute()) {
    error_log('[emergencia] Execute INSERT falló: ' . $stmt->error);
    echo json_encode(['ok' => false, 'msg' => 'Error al registrar emergencia.']);
    $stmt->close();
    $conn->close();
    exit();
}
$stmt->close();

// ══════════════════════════════════════════════
// 2. OBTENER DEVICE_ID DE LOS ADMINISTRADORES
//    Busca en usuarios via JOIN con administrador
//    Un residencial puede tener 1, 2 o 3 admins
// ══════════════════════════════════════════════
$stmt_admin = $conn->prepare("
    SELECT u.device_id, u.nombre
    FROM usuarios u
    INNER JOIN administrador a ON u.correo = a.correo
    WHERE a.subdominio = ?
      AND u.device_id IS NOT NULL
      AND u.device_id != ''
");

if (!$stmt_admin) {
    error_log('[emergencia] Prepare admins falló: ' . $conn->error);
    $conn->close();
    echo json_encode([
        'ok'  => true,
        'msg' => 'Emergencia registrada pero no se pudo obtener admins.',
    ]);
    exit();
}

$stmt_admin->bind_param("s", $subdominio);
$stmt_admin->execute();
$result_admin = $stmt_admin->get_result();
$admins       = $result_admin->fetch_all(MYSQLI_ASSOC);
$stmt_admin->close();

// ══════════════════════════════════════════════
// 3. ACTIVAR TODOS LOS RELÉS VIA FLASK LOCAL
// ══════════════════════════════════════════════
$reles_activados = false;
try {
    $ch = curl_init("http://localhost:8092/emergencia");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query(['accion' => 'abrir_todo']),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
    ]);
    curl_exec($ch);
    $reles_activados = !curl_error($ch);
    curl_close($ch);
} catch (Exception $e) {
    error_log('[emergencia] Error activando relés: ' . $e->getMessage());
}

// ══════════════════════════════════════════════
// 4. MANDAR FCM A TODOS LOS ADMINISTRADORES
// ══════════════════════════════════════════════
$fcm_enviados = 0;
$titulo       = "⚠️ EMERGENCIA ACTIVADA";
$cuerpo = "Activada por: $nombre\nDirección: $direccion\nCorreo: $correo\n⏱️ Las puertas se cerrarán automáticamente en 30 minutos.";

foreach ($admins as $admin) {
    $device_id = $admin['device_id'];
    try {
        $ch_fcm = curl_init("http://localhost:8092/enviar_notificacion_emergencia");
        curl_setopt_array($ch_fcm, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'device_id' => $device_id,
                'titulo'    => $titulo,
                'cuerpo'    => $cuerpo,
                'tipo'      => 'emergencia',
                'nombre'    => $nombre,
                'correo'    => $correo,
                'direccion' => $direccion,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        curl_exec($ch_fcm);
        if (!curl_error($ch_fcm)) $fcm_enviados++;
        curl_close($ch_fcm);
    } catch (Exception $e) {
        error_log('[emergencia] Error FCM a ' . $admin['nombre'] . ': ' . $e->getMessage());
    }
}

$conn->close();

// ══════════════════════════════════════════════
// 5. RESPUESTA
// ══════════════════════════════════════════════
echo json_encode([
    'ok'              => true,
    'msg'             => 'Emergencia registrada y puertas abiertas.',
    'reles_activados' => $reles_activados,
    'admins_notificados' => $fcm_enviados,
    'total_admins'    => count($admins),
]);
