<?php
date_default_timezone_set('America/Chihuahua');
header('Content-Type: application/json');

if (php_sapi_name() !== 'cli' && empty($_SERVER['HTTP_USER_AGENT'])) {
    http_response_code(403);
    echo json_encode(["status" => false, "error" => "Acceso no permitido"]);
    exit;
}

// Conexión a la base de datos
$conexion = new mysqli("localhost", "sergio27_dsmd", "18857Logisterr@", "sergio27_registro");

if ($conexion->connect_error) {
    echo json_encode(["success" => false, "message" => "Error de conexión: " . $conexion->connect_error]);
    exit;
}

require_once '/var/www/html/subdominios_a_url.php';

// ================================
// OBTENER PARAMETROS HEADERS / GET
// ================================
$headers = getallheaders();

$correo      = $headers['Correo']      ?? $_GET['correo']      ?? '';
$direccion   = $headers['Direccion']   ?? $_GET['direccion']   ?? '';
$residencial = $headers['Residencial'] ?? $_GET['residencial'] ?? '';
$subdominio  = $headers['Subdominio']  ?? $_GET['subdominio']  ?? '';
$nombre      = $headers['Nombre']      ?? $_GET['nombre']      ?? '';

// VALIDACIÓN
if (empty($correo) || empty($direccion) || empty($residencial) || empty($subdominio) || empty($nombre)) {
    echo json_encode([
        "success" => false,
        "message" => "Faltan parámetros requeridos"
    ]);
    exit;
}

// ===============================
// OBTENER DIA LIMITE DESDE BD
// ===============================
$query_dia_limite = "SELECT dia_limite FROM pagos LIMIT 1";
$result_dia_limite = $conexion->query($query_dia_limite);
$DIA_LIMITE = 5;

if ($result_dia_limite && $result_dia_limite->num_rows > 0) {
    $row_dia = $result_dia_limite->fetch_assoc();
    $DIA_LIMITE = intval($row_dia['dia_limite']);
}

// FECHAS
$añoActual = date('Y');
$mesActual = date('n');
$diaActual = date('j');

// TABLA ACTUAL
$tabla = "pagos";

$mesesColumnas = ["Ene","Feb","Mar","Abr","May","Jun","Jul","Ago","Sep","Oct","Nov","Dic"];
$mesesHastaActual = array_slice($mesesColumnas, 0, $mesActual);

// ==========================
// CONSULTAR AÑO ACTUAL
// ==========================
$query = "SELECT mensualidad, ".implode(", ", $mesesColumnas)." 
          FROM $tabla 
          WHERE nombre=? AND residencial=? AND correo=? AND direccion=? AND subdominio=?";

$stmt = $conexion->prepare($query);
$stmt->bind_param("sssss", $nombre, $residencial, $correo, $direccion, $subdominio);
$stmt->execute();
$result = $stmt->get_result();

$mesesImpagos = [];
$mensualidad = 120.00;

$tieneAñoActual = ($result->num_rows > 0);

if ($tieneAñoActual) {
    $fila = $result->fetch_assoc();
    $mensualidad = floatval($fila['mensualidad']);
    if ($mensualidad <= 0) $mensualidad = 119.00;

    foreach ($mesesHastaActual as $i => $mes) {
        $esMesActual = ($i + 1 == $mesActual);
        if (!$esMesActual) {
            if ($fila[$mes] == 0) $mesesImpagos[] = "$mes-$añoActual";
        } else {
            if ($diaActual > $DIA_LIMITE && $fila[$mes] == 0) {
                $mesesImpagos[] = "$mes-$añoActual";
            }
        }
    }
}

// ================================================
// 🔥 BUSCAR ADEUDOS DE AÑOS ANTERIORES (AUTOMÁTICO)
// ================================================
$añosRevisar = range($añoActual - 3, $añoActual - 1); // últimos 3 años

foreach ($añosRevisar as $año) {
    $tablaAño = "pagos" . $año;

    // Si la tabla no existe, saltar
    $check = $conexion->query("SHOW TABLES LIKE '$tablaAño'");
    if ($check->num_rows == 0) continue;

    $q2 = "SELECT ".implode(", ", $mesesColumnas)." FROM $tablaAño
           WHERE nombre=? AND residencial=? AND correo=? AND direccion=? AND subdominio=?";

    $stmt2 = $conexion->prepare($q2);
    $stmt2->bind_param("sssss", $nombre, $residencial, $correo, $direccion, $subdominio);
    $stmt2->execute();
    $r2 = $stmt2->get_result();

    if ($r2->num_rows > 0) {
        $f2 = $r2->fetch_assoc();
        foreach ($mesesColumnas as $mes) {
            if ($f2[$mes] == 0) {
                $mesesImpagos[] = "$mes-$año"; // ejemplo: Sep-2024
            }
        }
    }
}

// =====================================================
// RESPUESTA FINAL
// =====================================================
if (empty($mesesImpagos)) {
    echo json_encode([
        "success" => true,
        "message" => "No tiene pagos pendientes",
        "Año" => $añoActual,
        "Mensualidad" => $mensualidad
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Tiene adeudos pendientes",
        "meses_impagos" => $mesesImpagos,
        "Mensualidad" => $mensualidad
    ]);
}

$stmt->close();
$conexion->close();
?>
