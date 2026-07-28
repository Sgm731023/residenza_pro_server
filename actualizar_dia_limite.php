<?php
session_start();
// ✅ Ahora
//require_once 'config/session.php';
if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['dia'])) {
    $dia_limite = intval($_POST['dia']);
    
    if ($dia_limite >= 1 && $dia_limite <= 31) {
        $sql = "UPDATE pagos SET dia_limite = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $dia_limite);
        
        if ($stmt->execute()) {
            echo "<script>
                    alert('✅ Día límite actualizado a $dia_limite correctamente.\\n\\nEste cambio afectará:\\n• API de login (restricciones de acceso)\\n• Verificación de pagos\\n• Todas las propiedades del sistema');
                    window.location.href = 'payment.php';
                  </script>";
        } else {
            echo "<script>
                    alert('❌ Error al actualizar el día límite: " . $conn->error . "');
                    window.location.href = 'payment.php';
                  </script>";
        }
        $stmt->close();
    } else {
        echo "<script>
                alert('❌ Día inválido. Debe ser entre 1 y 31.');
                window.location.href = 'payment.php';
              </script>";
    }
}

$conn->close();
?>
