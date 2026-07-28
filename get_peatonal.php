<?php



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
    die("Conexión fallida: " . $conn->connect_error);
}

header('Content-Type: application/json');

// ✅ OBTENER PARÁMETROS DE HEADERS EN LUGAR DE $_GET
$headers = getallheaders();

// ✅ VERIFICAR HEADERS REQUERIDOS
if (!isset($headers['Token-User']) || !isset($headers['Direccion']) || 
    !isset($headers['Correo']) || !isset($headers['Residencial']) || 
    !isset($headers['Subdominio'])) {
    echo json_encode([
        "success" => false,
        "message" => "Faltan headers de seguridad requeridos: Token-User, Direccion, Correo, Residencial, Subdominio"
    ]);
    $conn->close();
    exit;
}

$token_user = $headers['Token-User'];
$direccion = $headers['Direccion'];
$correo = $headers['Correo'];
$residencial = $headers['Residencial'];
$subdominio = $headers['Subdominio'];

// ✅ CONSULTA SEGURA CON VALIDACIÓN COMPLETA
$query = "SELECT peatonal, residencial, subdominio, direccion, correo 
          FROM usuarios 
          WHERE direccion = ? AND token_user = ? AND correo = ? AND residencial = ? AND subdominio = ?";
$stmt = $conn->prepare($query);

if ($stmt) {
    $stmt->bind_param("sssss", $direccion, $token_user, $correo, $residencial, $subdominio);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        // ✅ ÉXITO - Devolver datos seguros
        echo json_encode([
            'success' => true,
            'peatonal' => $row['peatonal'],
            'residencial' => $row['residencial'],
            'subdominio' => $row['subdominio'],
            'direccion' => $row['direccion'],
            'correo' => $row['correo']
        ]);
    } else {
        // Usuario no encontrado o credenciales incorrectas
        echo json_encode([
            'success' => false,
            'message' => 'Usuario no encontrado o credenciales incorrectas'
        ]);
    }

    $stmt->close();
} else {
    // Error en la preparación de la consulta
    echo json_encode([
        'success' => false,
        'message' => 'Error al preparar la consulta'
    ]);
}

$conn->close();
?>
