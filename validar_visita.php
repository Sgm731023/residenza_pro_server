<?php
header('Content-Type: application/json');
// --- CONFIG BD LOCAL ---
$host = "localhost";
$user = "sergio27_dsmd";
$pass = "18857Logisterr@";
$db   = "sergio27_registro";

// Recibir token/clave por GET
$clave = $_GET['clave'] ?? '';

if ($clave == '') {
    echo json_encode(["status" => false, "error" => "Clave vacía"]);
    exit;
}

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["status" => false, "error" => "Error BD"]);
    exit;
}

// BUSCAR EN LA TABLA USUARIOS (Id = PK, clave = token_visita)
$sql = "SELECT Id FROM usuarios WHERE clave = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $clave);
$stmt->execute();
$stmt->store_result();

$response = [
    "status" => ($stmt->num_rows > 0)
];

echo json_encode($response);

// Cerrar recursos
$stmt->close();
$conn->close();
