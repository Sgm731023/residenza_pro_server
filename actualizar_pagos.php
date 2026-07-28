<?php
ini_set("include_path", '/home4/sergio27/php:' . ini_get("include_path") );

$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

// Conexión segura a la base de datos
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}


// Verifica si se ha enviado el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Define los meses
    $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

    foreach ($meses as $mes) {
        // Verifica si el mes tiene checkboxes seleccionados
        if (isset($_POST[$mes]) && is_array($_POST[$mes])) {
            // Almacena las direcciones que deben marcarse
            $direccionesAMarcar = [];
            $idsSeleccionados = $_POST[$mes];

            foreach ($idsSeleccionados as $Id) {
                $Id = mysqli_real_escape_string($conn, $Id);

                // Obt茅n la direcci贸n del usuario
                $sqlDireccion = "SELECT direccion FROM usuarios WHERE Id = '$Id'";
                $resultDireccion = mysqli_query($conn, $sqlDireccion);
                if ($resultDireccion && mysqli_num_rows($resultDireccion) > 0) {
                    $rowDireccion = mysqli_fetch_assoc($resultDireccion);
                    $direccionesAMarcar[] = mysqli_real_escape_string($conn, $rowDireccion['direccion']);
                }
            }

            // Marca los usuarios con las direcciones seleccionadas
            if (!empty($direccionesAMarcar)) {
                $direccionesAMarcarStr = "'" . implode("','", $direccionesAMarcar) . "'";
                $sqlMarcar = "UPDATE pagos SET $mes = 1 WHERE direccion IN ($direccionesAMarcarStr)";
                if (!mysqli_query($conn, $sqlMarcar)) {
                    die("Error al marcar usuarios para el mes $mes: " . mysqli_error($conn));
                }

                // Desmarcar los registros de la direcci贸n no seleccionada
                $sqlDesmarcar = "UPDATE pagos SET $mes = 0 WHERE direccion IN (SELECT direccion FROM usuarios WHERE Id NOT IN ('" . implode("','", $idsSeleccionados) . "'))";
                if (!mysqli_query($conn, $sqlDesmarcar)) {
                    die("Error al desmarcar usuarios para el mes $mes: " . mysqli_error($conn));
                }
            } else {
                // Si no hay direcciones para marcar, desmarcar todos los usuarios para este mes
                $sqlDesmarcar = "UPDATE pagos SET $mes = 0";
                if (!mysqli_query($conn, $sqlDesmarcar)) {
                    die("Error al desmarcar usuarios para el mes $mes: " . mysqli_error($conn));
                }
            }
        } else {
            // Si no hay checkboxes seleccionados para el mes, desmarcar todos los usuarios para este mes
            $sqlDesmarcar = "UPDATE pagos SET $mes = 0";
            if (!mysqli_query($conn, $sqlDesmarcar)) {
                die("Error al desmarcar usuarios para el mes $mes: " . mysqli_error($conn));
            }
        }
    }
}
?>
