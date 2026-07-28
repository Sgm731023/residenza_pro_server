<?php
// /var/www/html/subdominios_a_url.php
function generar_url($pagina) {
    // Verificar si la sesión está activa
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    // Si hay un subdominio en la sesión, usarlo, de lo contrario usar el dominio general
    if (isset($_SESSION['subdominio']) && !empty($_SESSION['subdominio'])) {
        return "https://" . $_SESSION['subdominio'] . ".logisterra.com.mx/" . $pagina;
    } else {
        // Si no hay subdominio, usar el dominio general (fallback)
        return "https://logisterra.com.mx/" . $pagina;
    }
}
?>
