<?php
date_default_timezone_set("America/Mexico_City");
$fecha = date("Y-m-d"); // Formato "Año-Mes-Día"
header('Content-Type: application/json');

// Configura la conexión a la base de datos
$host = 'localhost';
$db = 'sergio27_registro';
$user = 'sergio27_dsmd';
$pass = '18857Logisterr@';

// Conexión a la base de datos
$conexion = new mysqli($host, $user, $pass, $db);

if ($conexion->connect_error) {
    echo json_encode(['error' => 'Error de conexión a la base de datos']);
    exit();
}

// Obtén el nombre del usuario de la solicitud
$nombreUsuario = isset($_GET['nombre']) ? $conexion->real_escape_string($_GET['nombre']) : '';

if (empty($nombreUsuario)) {
    echo json_encode(['error' => 'Nombre del usuario no proporcionado']);
    exit();
}

// Obtén la dirección del usuario
$queryDireccion = "SELECT Direccion FROM pagos WHERE Nombre = '$nombreUsuario'";
$resultDireccion = $conexion->query($queryDireccion);

if (!$resultDireccion || $resultDireccion->num_rows == 0) {
    echo json_encode(['error' => 'No se encontró la dirección del usuario']);
    exit();
}

$filaDireccion = $resultDireccion->fetch_assoc();
$direccion = $filaDireccion['Direccion'];

// Ahora obtenemos la mensualidad y los pagos pendientes de todos los usuarios en la misma dirección
$queryPagos = "SELECT mensualidad, Ene, Feb, Mar, Abr, May, Jun, Jul, Ago, Sep, Oct, Nov, Dic 
               FROM pagos 
               WHERE Direccion = '$direccion' 
               LIMIT 1"; // Solo tomamos una fila, ya que los pagos se comparten por dirección

$resultPagos = $conexion->query($queryPagos);

if (!$resultPagos || $resultPagos->num_rows == 0) {
    echo json_encode(['error' => 'No se encontraron datos de pago para esta dirección']);
    exit();
}

$pagos = $resultPagos->fetch_assoc();

$meses = [
    'Ene' => 1, 'Feb' => 2, 'Mar' => 3, 'Abr' => 4, 'May' => 5, 
    'Jun' => 6, 'Jul' => 7, 'Ago' => 8, 'Sep' => 9, 'Oct' => 10, 
    'Nov' => 11, 'Dic' => 12
];

$mesActual = date('n');
$añoActual = date('Y');

$mesesEnDeuda = [];
$totalAdeudo = 0;
$mensualidad = floatval($pagos['mensualidad']); // Obtiene el valor de la mensualidad

foreach ($meses as $mesNombre => $mesNumero) {
    if ($pagos[$mesNombre] == 0 && $mesNumero <= $mesActual) {
        $mesesEnDeuda[] = $mesNombre;
    }
}

// Calculamos la deuda total (solo una vez por dirección)
$totalAdeudo = count($mesesEnDeuda) * $mensualidad;

// Generamos el mensaje de notificación
if (!empty($mesesEnDeuda)) {
    $mensaje = "Estimado usuario de la direccion '{$direccion}': Le recordamos que tiene pagos pendientes de los siguientes meses: " . implode(', ', $mesesEnDeuda) . " del {$añoActual}. ";
    $mensaje .= "El monto total a pagar es de $$totalAdeudo. por domicilio. Gracias!!";
    echo $mensaje;
} else {
    $mensaje = "No se encontraron pagos pendientes para la direccion '{$direccion}'.";
    echo $mensaje;
}

$conexion->close();
?>
