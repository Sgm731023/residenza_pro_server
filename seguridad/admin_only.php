<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* SOLO ADMINISTRADORES PUEDEN EXISTIR */
if (
    !isset($_SESSION['admin_login']) ||
    $_SESSION['admin_login'] !== true ||
    !isset($_SESSION['tipo']) ||
    $_SESSION['tipo'] !== 'admin'
) {
    session_destroy();
    header("Location: /start.php");
    exit();
}
?>
