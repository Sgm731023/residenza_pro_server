<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Configuración de la base de datos
$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

// Parámetros de entrada
$residencial = $_GET['residencial'] ?? '';
$subdominio = $_GET['subdominio'] ?? '';
$direccion = $_GET['direccion'] ?? '';

// ✅ LOG: Ver parámetros recibidos
error_log("🔍 [get_mensualidad.php] Parámetros recibidos - residencial: '$residencial', subdominio: '$subdominio', direccion: '$direccion'");

// Validar parámetros
if (empty($residencial) || empty($subdominio)){
    error_log("❌ [get_mensualidad.php] Error: Parámetros residencial o subdominio vacíos");
    echo json_encode(['error' => 'Parámetros residencial y subdominio requeridos']);
    exit;
}

try {
    // Conexión a la base de datos
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ✅ LOG: Antes de ejecutar la consulta
    error_log("🔍 [get_mensualidad.php] Ejecutando consulta: SELECT mensualidad, residencial FROM pagos WHERE residencial = '$residencial'");

    // ✅ CONSULTA CORREGIDA: Seleccionar tanto mensualidad como residencial
    $sql = "SELECT mensualidad, residencial, direccion  FROM pagos WHERE residencial = :residencial LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':residencial', $residencial);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    // ✅ LOG: Resultado de la consulta
    error_log("🔍 [get_mensualidad.php] Resultado de la consulta: " . print_r($result, true));

    if ($result && isset($result['mensualidad'])) {
        // ✅ LOG: Antes de enviar respuesta exitosa
        error_log("✅ [get_mensualidad.php] Enviando respuesta EXITOSA - mensualidad: {$result['mensualidad']}, residencial: {$result['residencial']}, direccion: {$result['direccion']}");
        
        echo json_encode([
            'success' => true,
            'mensualidad' => $result['mensualidad'],
            'residencial' => $result['residencial'],  // ✅ Ahora viene de la base de datos
            'direccion' => $result['direccion']
        ]);
    } else {
        // ✅ LOG: No se encontraron resultados
        error_log("⚠️ [get_mensualidad.php] No se encontró mensualidad para residencial: '$residencial'");
        
        echo json_encode([
            'success' => false,
            'mensualidad' => 0,
            'residencial' => $residencial,  // Usamos el parámetro como fallback
            'direccion' => $direccion,
            'message' => 'No se encontró mensualidad configurada para el residencial: ' . $residencial
        ]);
    }

} catch(PDOException $e) {
    // ✅ LOG: Error de base de datos
    error_log("❌ [get_mensualidad.php] Error de BD: " . $e->getMessage() . " - residencial: '$residencial'");
    
    echo json_encode([
        'error' => 'Error de base de datos: ' . $e->getMessage(),
        'direccion' => $direccion,
        'residencial' => $residencial
    ]);
}

$conn = null;

// ✅ LOG: Finalización del script
error_log("🔚 [get_mensualidad.php] Script finalizado para residencial: '$residencial'");
?>
