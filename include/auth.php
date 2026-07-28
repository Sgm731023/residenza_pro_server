<?php
// Inicia sesión solo si no existe
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si NO hay usuario logueado → fuera
if (!isset($_SESSION['Id'])) {
    header("Location: /start.php");
    exit();
}
