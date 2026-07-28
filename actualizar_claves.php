<?php
ini_set("include_path", '/home4/sergio27/php:' . ini_get("include_path") );

$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

// Conexi贸n segura a la base de datos
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexi贸n
if ($conn->connect_error) {
    die("Conexi贸n fallida: " . $conn->connect_error);
}


$query = "UPDATE usuarios SET peatonal = FLOOR(10000 + (RAND() * 89999))";
$result = mysqli_query($conn, $query);

if ($result) {
    echo "Claves actualizadas correctamente.";
} else {
    echo "Error al actualizar las claves: " . mysqli_error($conn);
}
//Probar el script actualizar_claves (programador de tareas)
//Xampp\php\php.exe C:\Xampp\htdocs\web\actualizar_claves.php
?>
