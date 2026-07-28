<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["nuevo_dia_corte"])) {
        $dia = intval($_POST["nuevo_dia_corte"]);
        if ($dia >= 1 && $dia <= 28) {
            file_put_contents("fecha_corte.txt", $dia);
            echo "<script>alert('✅ Fecha de corte actualizada a día $dia'); window.location.href='payment.php';</script>";
        } else {
            echo "<script>alert('⚠️ El día debe estar entre 1 y 28'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('⚠️ No se recibió el valor del nuevo día'); window.history.back();</script>";
    }
} else {
    echo "<script>alert('❌ Método no permitido');</script>";
}
?>
