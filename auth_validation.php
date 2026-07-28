<?php
// auth_validation.php
header('Content-Type: application/json');

function validarSessionToken() {
    global $pdo;
    
    $headers = getallheaders();
    $session_token = $headers['Session-Token'] ?? '';
    
    if (empty($session_token)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Token de sesión requerido']);
        exit;
    }
    
    // Obtener subdominio del host
    $host = $_SERVER['HTTP_HOST'];
    preg_match('/([^\.]+)\.logisterra\.com\.mx/', $host, $matches);
    $subdominio = $matches[1] ?? '';
    
    // Validar session_token
    $stmt = $pdo->prepare("SELECT 
        c.token_user, c.residencial, c.direccion, c.subdominio, c.correo
        FROM sesiones_app s 
        JOIN clientes c ON s.cliente_id = c.id 
        WHERE s.session_token = ? 
        AND c.subdominio = ?
        AND s.expiracion > UNIX_TIMESTAMP() 
        AND s.activo = 1");
    
    $stmt->execute([$session_token, $subdominio]);
    $sesion = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$sesion) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Sesión inválida o expirada']);
        exit;
    }
    
    return $sesion;
}
?>
