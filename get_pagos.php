<?php

// Encabezado para JSON
header('Content-Type: application/json');

// Conexión a la base de datos
$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

// Crear la conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die(json_encode(['error' => 'Conexión fallida: ' . $conn->connect_error]));
}

// Obtener el nombre del usuario desde la solicitud
$nombre = isset($_GET['nombre']) ? $_GET['nombre'] : '';

if (empty($nombre)) {
    echo json_encode(['error' => 'Falta el parámetro "nombre"']);
    exit;
}

// Preparar la consulta SQL
$sql = "SELECT Ene, Feb, Mar, Abr, May, Jun, Jul, Ago, Sep, Oct, Nov, Dic FROM pagos WHERE Nombre = ?";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    echo json_encode(['error' => 'Error en la preparación de la consulta SQL: ' . $conn->error]);
    exit;
}

// Enlazar el parámetro y ejecutar la consulta
$stmt->bind_param("s", $nombre);
$stmt->execute();
$result = $stmt->get_result();

// Verificar si se encontraron resultados
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode($row);
} else {
    echo json_encode(['error' => 'No se encontraron pagos para este usuario']);
}

// Cerrar la conexión
$stmt->close();
$conn->close();

?>
