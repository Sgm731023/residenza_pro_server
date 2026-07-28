<?php
$host = 'localhost';
$user = 'sergio27_dsmd';
$password = '18857Logisterr@';
$database = 'sergio27_registro';

// Conectar a la base de datos
$conn = new mysqli($host, $user, $password, $database);

// Verificar la conexi贸n
if ($conn->connect_error) {
    die("Error de conexi贸n: " . $conn->connect_error);
}

// Obtener los datos enviados desde Flutter
$user_id = $_POST['user_id'];
$device_id = $_POST['device_id'];

if ($user_id && $device_id) {
    // Actualizar el token del dispositivo para el usuario
    $query = "UPDATE usuarios SET device_id = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('si', $device_id, $user_id);

    if ($stmt->execute()) {
        echo "Token registrado exitosamente";
    } else {
        echo "Error al registrar el token";
    }

    $stmt->close();
} else {
    echo "Faltan datos: user_id o device_id";
}

$conn->close();
?>
