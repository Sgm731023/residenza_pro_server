<?php
// ══════════════════════════════════════════════
//  config/session.php
//  UN SOLO ARCHIVO — incluye sesión segura + CSRF
//  Usar en cada PHP: require_once __DIR__ . '/../config/session.php';
//  O si está en la raíz: require_once __DIR__ . '/config/session.php';
// ══════════════════════════════════════════════

// ✅ Flags de seguridad en la cookie de sesión
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure',   1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.gc_maxlifetime', 7200);

// Nombre personalizado de cookie
session_name('LGSID');

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Regenerar ID cada 30 minutos
if (!isset($_SESSION['_last_regen'])) {
    $_SESSION['_last_regen'] = time();
} elseif (time() - $_SESSION['_last_regen'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['_last_regen'] = time();
}

// Validar User-Agent
$_ua_check = md5($_SERVER['HTTP_USER_AGENT'] ?? '');
if (!isset($_SESSION['_ua'])) {
    $_SESSION['_ua'] = $_ua_check;
} elseif ($_SESSION['_ua'] !== $_ua_check) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

// ══════════════════════════════════════════════
//  FUNCIONES CSRF
// ══════════════════════════════════════════════
if (!function_exists('csrf_generar')) {

    function csrf_generar() {
        if (
            empty($_SESSION['csrf_token']) ||
            empty($_SESSION['csrf_token_time']) ||
            (time() - $_SESSION['csrf_token_time']) > 7200
        ) {
            $_SESSION['csrf_token']      = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }

    function csrf_field() {
        $token = csrf_generar();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }

    function csrf_validar($token_recibido) {
        $token_esperado = $_SESSION['csrf_token'] ?? '';
        if (
            empty($token_recibido) ||
            empty($token_esperado) ||
            !hash_equals($token_esperado, $token_recibido)
        ) {
            http_response_code(403);
            error_log("CSRF invalido desde IP " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') .
                      " URL: " . ($_SERVER['REQUEST_URI'] ?? 'unknown'));
            die('Solicitud invalida. Recarga la pagina e intenta de nuevo.');
        }
        // Rotar token tras uso exitoso
        $_SESSION['csrf_token']      = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }

    function verificar_sesion($redirect = 'start.php') {
        if (!isset($_SESSION['Id'])) {
            header("Location: $redirect");
            exit();
        }
    }
}
