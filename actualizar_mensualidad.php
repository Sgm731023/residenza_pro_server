<?php
// Conexión a la base de datos
$conn = new mysqli("localhost", "sergio27_dsmd", "18857Logisterr@", "sergio27_registro");

// Verifica la conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Verifica si se envió la cantidad correctamente
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["mensualidad"])) {
    $mensualidad = floatval($_POST["mensualidad"]); // Convertir a número flotante

    // Validar que la cantidad sea mayor a 0
    if ($mensualidad > 0) {
        // Usar una consulta preparada para mayor seguridad
        $stmt = $conn->prepare("UPDATE pagos SET mensualidad = ?");
        $stmt->bind_param("d", $mensualidad); // "d" indica que es un número decimal

        if ($stmt->execute()) {
            // Redirigir de vuelta a payment.php después de actualizar
            header("Location: payment.php");
            exit();
        } else {
            echo "Error al actualizar: " . $stmt->error;
        }

        $stmt->close();
    } else {
        echo "Error: La mensualidad debe ser mayor a 0.";
    }
} else {
    echo "Error: No se recibió un valor válido.";
}

$conn->close();
?>
