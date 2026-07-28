<?php
//con_acceso_puertas.php
date_default_timezone_set("America/Mexico_City");
ini_set('display_errors', 0);
error_reporting(0);

header("Content-Type: application/json");
header("X-Content-Type-Options: nosniff");

// ✅ Token secreto compartido con puertas.py
// El mismo valor debe estar en puertas.py
define('TOKEN_SECRETO', 'LogisterramxMasterResidenza18857');

$token_recibido = trim($_GET['token'] ?? '');
if (empty($token_recibido) || !hash_equals(TOKEN_SECRETO, $token_recibido)) {
    http_response_code(403);
    echo json_encode(["message" => "No autorizado."]);
    exit();
}

// ✅ Credenciales desde archivo seguro
if (!file_exists(__DIR__ . '/config/dbsec.php')) {
    http_response_code(500);
    echo json_encode(["message" => "Error de configuración del servidor."]);
    exit();
}
include __DIR__ . '/config/dbsec.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    error_log('[con_acceso_puertas] Conexión BD falló: ' . $conn->connect_error);
    http_response_code(500);
    echo json_encode(["message" => "Error de conexión."]);
    exit();
}
$conn->set_charset("utf8mb4");

// ===============================
// 🔹 VALIDAR PARÁMETROS
// ===============================
if (empty($_GET["valor_clave"])) {
    echo json_encode(["message" => "El parámetro 'valor_clave' es obligatorio."]);
    $conn->close();
    exit();
}
if (empty($_GET["lector"])) {
    echo json_encode(["message" => "El parámetro 'lector' es obligatorio."]);
    $conn->close();
    exit();
}

$valor_clave = trim($_GET["valor_clave"]);
$lector      = trim($_GET["lector"]);

// ===============================
// 🔥 DETECTAR TIPO DE ACCESO
// ===============================
if (!ctype_digit($valor_clave)) {
    echo json_encode(["message" => "Clave inválida — solo se aceptan dígitos."]);
    $conn->close();
    exit();
}

$longitud = strlen($valor_clave);

if ($longitud == 5) {
    $tipo_acceso = "peatonal";
} elseif (in_array($longitud, [6, 8])) {
    $tipo_acceso = "rfid";
} else {
    echo json_encode(["message" => "Formato de clave no válido."]);
    $conn->close();
    exit();
}

$lector_final = $lector . "_" . $tipo_acceso;

// ===============================
// 🔥 BUSCAR USUARIO
// ===============================
$campo_busqueda = ($tipo_acceso == "peatonal") ? "peatonal" : "rfid";
$sql_buscar     = "SELECT Id, nombre, direccion, correo, celular, tarjeta, residencial, subdominio
                   FROM usuarios WHERE $campo_busqueda = ? LIMIT 1";

$stmt = $conn->prepare($sql_buscar);
if (!$stmt) {
    error_log('[con_acceso_puertas] Prepare buscar falló: ' . $conn->error);
    echo json_encode(["message" => "Error interno del servidor."]);
    $conn->close();
    exit();
}

$stmt->bind_param("s", $valor_clave);
$stmt->execute();
$result = $stmt->get_result();

// ===============================
// 🔥 PROCESAR RESULTADO
// ===============================
if ($result->num_rows > 0) {

    $row        = $result->fetch_assoc();
    $usuario_id = $row["Id"];

    // ── Actualizar lector ──
    $stmt_upd = $conn->prepare("UPDATE usuarios SET lector = ? WHERE Id = ?");
    $stmt_upd->bind_param("si", $lector_final, $usuario_id);
    $stmt_upd->execute();
    $stmt_upd->close();

    // ── Anti-duplicados ──
    $check_sql = "
        SELECT id FROM historial
        WHERE usuario_id = ?
        AND lector = ?
        AND fecha = CURDATE()
        AND TIME_TO_SEC(TIMEDIFF(NOW(), CONCAT(fecha,' ',hora_llegada))) <= 3
        LIMIT 1
    ";

    $stmt_check = $conn->prepare($check_sql);
    $stmt_check->bind_param("is", $usuario_id, $lector_final);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        error_log("🚫 DUPLICADO BLOQUEADO (rebote de lector)");
        $stmt_check->close();
        $stmt->close();
        $conn->close();
        exit();
    }
    $stmt_check->close();

    // ── INSERT historial ──
    $fecha_actual = date("Y-m-d");
    $hora_actual  = date("H:i:s");

    $stmt_hist = $conn->prepare(
        "INSERT INTO historial
            (usuario_id, nombre, direccion, correo, celular, tarjeta,
             lector, residencial, subdominio, fecha, hora_llegada, tipo_evento)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    if (!$stmt_hist) {
        error_log('[con_acceso_puertas] Prepare historial falló: ' . $conn->error);
        echo json_encode(["message" => "Error interno del servidor."]);
        $stmt->close();
        $conn->close();
        exit();
    }

    $tipo_evento = $lector_final;

    $stmt_hist->bind_param(
        "isssssssssss",
        $usuario_id,
        $row["nombre"],
        $row["direccion"],
        $row["correo"],
        $row["celular"],
        $row["tarjeta"],
        $lector_final,
        $row["residencial"],
        $row["subdominio"],
        $fecha_actual,
        $hora_actual,
        $tipo_evento
    );

    if ($stmt_hist->execute()) {
        echo json_encode([
            "message"     => "Acceso permitido",
            "tipo_acceso" => $tipo_acceso,
            "lector"      => $lector_final,
            "usuario"     => $row["nombre"]
        ]);
    } else {
        error_log('[con_acceso_puertas] Execute historial falló: ' . $stmt_hist->error);
        echo json_encode(["message" => "Error al guardar en historial."]);
    }

    $stmt_hist->close();

} else {
    echo json_encode(["message" => "Clave no válida."]);
}

$stmt->close();
$conn->close();
?>
