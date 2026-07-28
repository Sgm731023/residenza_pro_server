<?php
date_default_timezone_set("America/Mexico_City");
$fecha = date("Y-m-d");
$hora_actual = date("H:i:s");

ini_set("include_path", '/home4/sergio27/php:' . ini_get("include_path") );

header('Content-Type: application/json');

// ✅ CONFIGURACIÓN DE ERRORES (para producción)
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

date_default_timezone_set("America/Mexico_City");
$fecha = date("Y-m-d");
$hora_actual = date("H:i:s");

ini_set("include_path", '/home4/sergio27/php:' . ini_get("include_path") );

$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

// Conexión segura a la base de datos
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Conexión fallida"]);
    exit;
}

// ✅ OBTENER PARÁMETROS DE HEADERS EN LUGAR DE $_GET
$headers = getallheaders();

// ✅ VERIFICAR HEADERS REQUERIDOS
$required_headers = ['Valor-Clave', 'Lector', 'Direccion', 'Token-User', 'Correo', 'Residencial', 'Subdominio'];
$missing_headers = [];

foreach ($required_headers as $header) {
    if (!isset($headers[$header]) || empty($headers[$header])) {
        $missing_headers[] = $header;
    }
}

if (!empty($missing_headers)) {
    echo json_encode([
        "status" => "error", 
        "message" => "Faltan headers requeridos: " . implode(', ', $missing_headers)
    ]);
    $conn->close();
    exit;
}

// ✅ EXTRAER DATOS DE HEADERS
$valor_clave = $headers['Valor-Clave'];
$lector = $headers['Lector'];
$direccion = $headers['Direccion'];
$token_user = $headers['Token-User'];
$correo = $headers['Correo'];
$residencial = $headers['Residencial'];
$subdominio = $headers['Subdominio'];

// ✅ VALIDAR USUARIO Y TOKEN (SEGURIDAD EXTRA)
$sql_val = "SELECT id, status, subdominio, peatonal FROM usuarios WHERE token_user = ? AND correo = ? AND direccion = ? AND residencial = ? AND subdominio = ?";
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

// ✅ VERIFICAR QUE LA CLAVE COINCIDA
if ($usuario_val['peatonal'] !== $valor_clave) {
    echo json_encode(["status" => "error", "message" => "Clave peatonal incorrecta"]);
    $conn->close();
    exit;
}

// 1. ACTUALIZAR EL CAMPO LECTOR
$update_sql = "UPDATE usuarios SET lector = ? WHERE peatonal = ? AND token_user = ? AND direccion = ? AND correo = ? AND residencial = ? AND subdominio = ?";
$update_stmt = $conn->prepare($update_sql);

if (!$update_stmt) {
    echo json_encode(["status" => "error", "message" => "Error al preparar actualización"]);
    $conn->close();
    exit;
}

$update_stmt->bind_param("sssssss", $lector, $valor_clave, $token_user, $direccion, $correo, $residencial, $subdominio);
$update_result = $update_stmt->execute();

if (!$update_result) {
    echo json_encode(["status" => "error", "message" => "Error al actualizar lector"]);
    $update_stmt->close();
    $conn->close();
    exit;
}

// 2. VERIFICAR ESTADO DEL USUARIO
if (strtolower(trim($usuario_val["status"]))== "activo") {
    // ✅ ENVIAR A RASPBERRY PI - PUERTAS APP
    $raspberryUrl = "https://puertasapp-{$subdominio}.logisterra.com.mx/puertas_app";
    
    $datosParaRaspberry = json_encode([
        "valor_clave" => $valor_clave,
        "lector" => $lector,
        "direccion" => $direccion,
        "token_user" => $token_user,
        "correo" => $correo,
        "residencial" => $residencial,
        "subdominio" => $subdominio
    ]);

    // ✅ USAR cURL EN LUGAR DE file_get_contents (MÁS CONFIABLE)
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $raspberryUrl,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $datosParaRaspberry,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    
    $respuestaRaspberry = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($respuestaRaspberry === false || $http_code !== 200) {
        echo json_encode([
            "status" => "success",
            "message" => "Acceso permitido para $lector",
            "raspberry_response" => "false",
            "valor_clave" => $valor_clave,
            "lector" => $lector,
            "direccion" => $direccion,
            "token_user" => $token_user
        ]);
    } else {
        $respuestaDecodificada = json_decode($respuestaRaspberry, true);
        echo json_encode([
            "status" => "success",
            "message" => "Acceso permitido",
            "raspberry_response" => $respuestaDecodificada,
            "lector" => $lector
        ]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Clave inactiva"]);
}

// ✅ CERRAR CONEXIONES
$update_stmt->close();
$conn->close();
?>
