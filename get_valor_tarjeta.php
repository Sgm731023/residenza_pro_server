<?php
ini_set("include_path", '/home4/sergio27/php:' . ini_get("include_path") );

$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

// Conexion segura a la base de datos
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexion
if ($conn->connect_error) {
    die("Conexion fallida: " . $conn->connect_error);
}

header('Content-Type: application/json'); // Respuesta JSON

// ✅ Obtener todos los parámetros de los HEADERS
$headers = getallheaders();

// ✅ VERIFICAR LOS 4 PARÁMETROS REQUERIDOS + TOKEN
if (!isset($headers['Token-User']) || !isset($headers['Correo']) || 
    !isset($headers['Direccion']) || !isset($headers['Residencial']) || 
    !isset($headers['Subdominio'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Faltan headers de seguridad requeridos: Token-User, Correo, Direccion, Residencial, Subdominio"
    ]);
    $conn->close();
    exit;
}

$token_user = $headers['Token-User'];
$correo = $headers['Correo'];
$direccion = $headers['Direccion'];
$residencial_header = $headers['Residencial'];
$subdominio_header = $headers['Subdominio'];

// ✅ CONSULTA CON VALIDACIÓN COMPLETA
$sql = "SELECT tarjeta, residencial, subdominio, direccion, token_user FROM usuarios WHERE correo = ? AND direccion = ?";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("ss", $correo, $direccion);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // ✅ VALIDACIÓN EXTRA DE SEGURIDAD: Verificar que el token coincida
        if (!empty($token_user) && $row['token_user'] !== $token_user) {
            echo json_encode([
                "status" => "error",
                "message" => "Token de seguridad inválido"
            ]);
            $stmt->close();
            $conn->close();
            exit;
        }

        // ✅ VALIDACIÓN EXTRA: Verificar residencial si se envía
        if (!empty($residencial_header) && $row['residencial'] !== $residencial_header) {
            echo json_encode([
                "status" => "error", 
                "message" => "Datos de residencial no coinciden"
            ]);
            $stmt->close();
            $conn->close();
            exit;
        }

        // ✅ VALIDACIÓN EXTRA: Verificar subdominio si se envía
        if (!empty($subdominio_header) && $row['subdominio'] !== $subdominio_header) {
            echo json_encode([
                "status" => "error", 
                "message" => "Datos de subdominio no coinciden"
            ]);
            $stmt->close();
            $conn->close();
            exit;
        }

        // ✅ ÉXITO - Devolver todos los datos incluyendo dirección
        echo json_encode([
            "status" => "success",
            "valor_tarjeta" => $row["tarjeta"],
            "residencial" => $row["residencial"],
            "subdominio" => $row["subdominio"],
            "direccion" => $row["direccion"] // ← DIRECCIÓN INCLUIDA EN RESPUESTA
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Usuario no encontrado o dirección incorrecta"
        ]);
    }

    $stmt->close();
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Error en la preparación de la consulta"
    ]);
}

$conn->close();
?>
