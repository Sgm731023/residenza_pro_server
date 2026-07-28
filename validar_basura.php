<?php
header('Content-Type: application/json');

$json_path = "/home/digitallcuu/config_basura.json";

if (!file_exists($json_path)) {
    echo json_encode(["status" => false, "error" => "No existe config_basura.json"]);
    exit;
}

$data = json_decode(file_get_contents($json_path), true);

// LEER LA CLAVE CORRECTA
$clave = $_GET['clave_basura'] ?? '';

if ($clave == '') {
    echo json_encode(["status" => false, "error" => "Clave vacía"]);
    exit;
}

// VALIDAR CLAVE DE BASURA
if (!isset($data['clave_basura']) || $data['clave_basura'] != $clave) {
    echo json_encode(["status" => false, "error" => "Clave incorrecta"]);
    exit;
}

// VALIDAR DÍA
$hoy = date("l"); // Monday, Tuesday...
if (!in_array($hoy, $data['dias_permitidos'])) {
    echo json_encode(["status" => false, "error" => "Día no permitido"]);
    exit;
}

// VALIDAR HORARIO
$hora_actual = date("H:i:s");
if ($hora_actual < $data['hora_inicio'] || $hora_actual > $data['hora_fin']) {
    echo json_encode(["status" => false, "error" => "Fuera de horario"]);
    exit;
}

// SI TODO ES CORRECTO
echo json_encode(["status" => true]);
?>
