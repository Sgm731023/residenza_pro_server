<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: POST');

// Leer JSON recibido
$input = json_decode(file_get_contents("php://input"), true);

if (!$input || !isset($input['token'])) {
    echo json_encode([
        "valido" => false,
        "message" => "Token no recibido"
    ]);
    exit;
}

$token = $input['token'];

// =====================================
// CONEXIÓN A BD REAL
// =====================================
$servidor = "localhost";
$usuario = "sergio27_dsmd";           // Ajustar si en la Raspberry es diferente
$password = "18857Logisterr@";     // Ajustar si es diferente
$bd = "sergio27_registro";            // ✔ Tu BD REAL

$conexion = new mysqli($servidor, $usuario, $password, $bd);

if ($conexion->connect_error) {
    echo json_encode([
        "valido" => false,
        "message" => "Error de conexión con la base de datos"
    ]);
    exit;
}

// =====================================
// BUSCAR EL TOKEN EN TABLA "usuarios"
// =====================================
$stmt = $conexion->prepare("
    SELECT clave, vigencia, nombre_visita 
    FROM usuarios 
    WHERE clave = ? LIMIT 1
");

$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

// TOKEN NO EXISTE
if ($result->num_rows === 0) {
    echo json_encode([
        "valido" => false,
        "message" => "Token no encontrado"
    ]);
    exit;
}

$row = $result->fetch_assoc();

// =====================================
// VALIDAR VIGENCIA
// =====================================
$vigenciaTimestamp = strtotime($row['vigencia']);
$now = time();

if ($vigenciaTimestamp < $now) {
    echo json_encode([
        "valido" => false,
        "message" => "Token expirado"
    ]);
    exit;
}

// =====================================
// TOKEN VÁLIDO
// =====================================
echo json_encode([
    "valido" => true,
    "message": "Token válido",
    "nombre_visita": $row['nombre_visita'],
    "vigencia": $row['vigencia']
]);

?>
