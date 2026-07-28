<?php
ob_start(); // Inicia el buffer de salida (debe ser la primera instrucci車n, sin espacios antes)
session_start(); // Necesario para usar $_SESSION

ini_set("include_path", '/home4/sergio27/php:' . ini_get("include_path"));
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

// Conexi車n a la base de datos
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexi車n
if ($conn->connect_error) {
    die("Conexi車n fallida: " . $conn->connect_error);
}

if (isset($_GET['Id'])) {
    $id = intval($_GET['Id']); // Limpieza b芍sica del valor recibido

    // Borrar en orden
    $query_usuarios  = "DELETE FROM usuarios WHERE Id = $id";
    $query_clientes  = "DELETE FROM clientes WHERE Id = $id";
    $query_pagos     = "DELETE FROM pagos WHERE Id = $id";
    $query_sesiones_app     = "DELETE FROM sesiones_app WHERE Id = $id";  

    $ok1 = mysqli_query($conn, $query_usuarios);
    $ok2 = mysqli_query($conn, $query_clientes);
    $ok3 = mysqli_query($conn, $query_pagos);
    $ok3 = mysqli_query($conn, $query_sesiones_app);


    if ($ok1 && $ok2 && $ok3) {
        $_SESSION['message'] = 'Usuario eliminado correctamente';
        $_SESSION['message_type'] = 'danger';
    } else {
        $_SESSION['message'] = 'Ocurri車 un error al eliminar el usuario';
        $_SESSION['message_type'] = 'warning';
    }

    header('Location: add.php');
    exit();
} else {
    $_SESSION['message'] = 'ID no recibido';
    $_SESSION['message_type'] = 'warning';
    header('Location: add.php');
    exit();
}

ob_end_flush(); // Cierra el buffer de salida
?>
