<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

// Conexión a la base de datos local de la Raspberry Pi
$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Obtener el correo del GET request
$correo = $_GET['correo'];

if (empty($correo)) {
    echo json_encode(["existe" => false, "message" => "Correo no proporcionado"]);
    exit;
}

// Buscar el correo en la tabla usuarios (para registro)
$sql = "SELECT Id, correo, subdominio FROM usuarios WHERE correo = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $correo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(["existe" => true]);
} else {
    echo json_encode(["existe" => false]);
}

$conn->close();
?>
