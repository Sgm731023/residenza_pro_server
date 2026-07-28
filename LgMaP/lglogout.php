<?php
session_start();  // Iniciar sesión

// Destruir todas las variables de sesión
session_unset();   // Eliminar las variables de sesión
session_destroy(); // Destruir la sesión actual

// Redirigir al usuario a la página de inicio (start.php o login.php según prefieras)
header("Location: lgstart.html");
exit();
?>
