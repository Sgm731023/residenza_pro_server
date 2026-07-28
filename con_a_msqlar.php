<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set("America/Mexico_City");
$fecha = date("Y-m-d");
$hora_actual = date("H:i:s");

header('Content-Type: application/json');

// ✅ CONFIGURACIÓN DE ERRORES (para producción)
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

date_default_timezone_set("America/Mexico_City");

// ✅ DATOS DE CONEXIÓN
$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

// ✅ CONEXIÓN CON MANEJO DE ERRORES
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Error de conexión a la base de datos"]);
    exit;
}

// ✅ OBTENER HEADERS
$headers = getallheaders();

// ✅ VERIFICAR HEADERS REQUERIDOS
$required_headers = ['Valor-Tarjeta', 'Lector', 'Direccion', 'Token-User', 'Correo', 'Residencial', 'Subdominio'];
$missing_headers = [];

foreach ($required_headers as $header) {
    if (!isset($headers[$header]) || empty($headers[$header])) {
        $missing_headers[] = $header;
    }
}

if (!empty($missing_headers)) {
    echo json_encode([
        "status" => "error", 
        "message" => "Faltan headers: " . implode(', ', $missing_headers)
    ]);
    $conn->close();
    exit;
}

// ✅ EXTRAER DATOS
$tarjeta = $headers['Valor-Tarjeta'];
$lector = $headers['Lector'];
$direccion = $headers['Direccion'];
$token_user = $headers['Token-User'];
$correo = $headers['Correo'];
$residencial = $headers['Residencial'];
$subdominio = $headers['Subdominio'];

// ✅ VALIDAR FORMATO DE TARJETA
if (!preg_match('/^[A-Fa-f0-9]{7}$/', $tarjeta)) {
    echo json_encode(["status" => "error", "message" => "Formato de tarjeta inválido"]);
    $conn->close();
    exit;
}

// ✅ VALIDAR USUARIO Y TOKEN
$sql_val = "SELECT id, status FROM usuarios WHERE token_user = ? AND correo = ? AND direccion = ? AND residencial = ? AND subdominio = ?";
$stmt_val = $conn->prepare($sql_val);

if (!$stmt_val) {
    echo json_encode(["status" => "error", "message" => "Error en validación de usuario"]);
    $conn->close();
    exit;
}

$stmt_val->bind_param("sssss", $token_user, $correo, $direccion, $residencial, $subdominio);
$stmt_val->execute();
$result_val = $stmt_val->get_result();

if ($result_val->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "Usuario no encontrado o token inválido"]);
    $stmt_val->close();
    $conn->close();
    exit;
}

$usuario_val = $result_val->fetch_assoc();
$stmt_val->close();

// ✅ ACTUALIZAR LECTOR
$update_sql = "UPDATE usuarios SET lector = ? WHERE tarjeta = ? AND token_user = ?";
$update_stmt = $conn->prepare($update_sql);

if (!$update_stmt) {
    echo json_encode(["status" => "error", "message" => "Error al preparar actualización"]);
    $conn->close();
    exit;
}

$update_stmt->bind_param("sss", $lector, $tarjeta, $token_user);
$update_result = $update_stmt->execute();

if (!$update_result) {
    echo json_encode(["status" => "error", "message" => "Error al actualizar lector en BD"]);
    $update_stmt->close();
    $conn->close();
    exit;
}

// ✅ VERIFICAR ACCESO
$sql = "SELECT * FROM usuarios WHERE tarjeta = ? AND token_user = ? AND status = 'activo'";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(["status" => "error", "message" => "Error al verificar acceso"]);
    $update_stmt->close();
    $conn->close();
    exit;
}

$stmt->bind_param("ss", $tarjeta, $token_user);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // ✅ ACCESO PERMITIDO - ENVIAR A RASPBERRY
    $raspberryUrl = "https://rpi-{$subdominio}.logisterra.com.mx/recibir_datos";
    
    $post_data = json_encode([
        "valor_tarjeta" => $tarjeta,
        "lector" => $lector,
        "direccion" => $direccion,
        "token_user" => $token_user
    ]);
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $raspberryUrl,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $post_data,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    
    $raspberry_response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($raspberry_response !== false && $http_code === 200) {
        $respuesta_decodificada = json_decode($raspberry_response, true);
        echo json_encode([
            "status" => "success",
            "message" => "Acceso permitido",
            "raspberry_response" => $respuesta_decodificada,
            "lector" => $lector
        ]);
    } else {
        echo json_encode([
            "status" => "success", 
            "message" => "Acceso permitido (Raspberry no disponible)",
            "lector" => $lector
        ]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Tarjeta no encontrada o inactiva"]);
}

// ✅ LIMPIAR RECURSOS
$update_stmt->close();
if (isset($stmt)) $stmt->close();
$conn->close();
?>
