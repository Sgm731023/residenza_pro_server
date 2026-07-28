<?php
// get_usuarios.php
// ✅ Solo responde si el usuario tiene sesión activa
// ✅ Solo devuelve JSON — nunca HTML
session_start();

// ✅ Headers de seguridad
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

if (!isset($_SESSION['Id'])) {
    http_response_code(403);
    echo json_encode([]);
    exit();
}

include 'config/dbsec.php';
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([]);
    exit();
}

$result   = $conn->query("SELECT Id, nombre FROM usuarios ORDER BY nombre ASC");
$usuarios = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = [
            'Id'     => $row['Id'],
            'nombre' => htmlspecialchars($row['nombre']),
        ];
    }
}

$conn->close();
echo json_encode($usuarios);
