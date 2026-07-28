<?php
date_default_timezone_set("America/Mexico_City");
header("Content-Type: application/json");

// Configuración de la base de datos
$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

// Verificar parámetros
if (!isset($_GET["valor_clave"]) || empty($_GET["valor_clave"])) {
    die(json_encode(["message" => "El parámetro 'valor_clave' es obligatorio."]));
}

if (!isset($_GET["lector"]) || empty($_GET["lector"])) {
    die(json_encode(["message" => "El parámetro 'lector' es obligatorio."]));
}

$valor_clave = $_GET["valor_clave"];
$lector = $_GET["lector"];

// Conexión a la base de datos
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(["message" => "Error de conexión a la base de datos: " . $conn->connect_error]));
}

// Proteger contra inyecciones SQL
$valor_clave = $conn->real_escape_string($valor_clave);

// Validar si la clave es del recolector
if ($valor_clave === "0879") {
    echo json_encode(["message" => "Salida permitida para recolector."]);
} else {
    // Procesar como clave de visita
    $sql = "SELECT Id FROM usuarios WHERE clave = '$valor_clave'";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        echo json_encode(["message" => "Error al preparar la consulta SQL."]);
        $conn->close();
        exit();
    }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(["message" => "Salida permitida para visita."]);
    } else {
        echo json_encode(["message" => "Clave no válida."]);
    }

    $stmt->close();
}

$conn->close();
?>
