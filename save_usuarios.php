<?php
// save_usuarios.php
session_start();
ini_set('display_errors', 0);
error_reporting(0);

// ✅ Verificar sesión primero
if (!isset($_SESSION['Id'])) {
    $_SESSION['message']      = "Error: No hay sesión activa.";
    $_SESSION['message_type'] = 'error';
    header('Location: add.php');
    exit();
}

// ✅ Solo acepta POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['save_usuarios'])) {
    header('Location: add.php');
    exit();
}

// ✅ Credenciales desde archivo seguro
if (!file_exists('config/dbsec.php')) {
    $_SESSION['message']      = "Error de configuración del servidor.";
    $_SESSION['message_type'] = 'error';
    header('Location: add.php');
    exit();
}
include 'config/dbsec.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    $_SESSION['message']      = "Error de conexión a la base de datos.";
    $_SESSION['message_type'] = 'error';
    header('Location: add.php');
    exit();
}
$conn->set_charset("utf8mb4");

/* ── Funciones auxiliares ── */
function generarTarjeta($conn) {
    do {
        $tarjeta = strtoupper(bin2hex(random_bytes(4)));
        $res = $conn->prepare("SELECT Id FROM usuarios WHERE tarjeta = ?");
        $res->bind_param("s", $tarjeta);
        $res->execute();
        $existe = $res->get_result()->num_rows > 0;
        $res->close();
    } while ($existe);
    return $tarjeta;
}

function generarToken() {
    return bin2hex(random_bytes(16));
}

/* ── Obtener residencial y subdominio del admin ── */
$admin_id   = $_SESSION['Id'];
$stmt_admin = $conn->prepare("SELECT residencial, subdominio FROM administrador WHERE Id = ?");
if (!$stmt_admin) {
    $_SESSION['message']      = "Error interno del servidor.";
    $_SESSION['message_type'] = 'error';
    header('Location: add.php');
    exit();
}
$stmt_admin->bind_param("i", $admin_id);
$stmt_admin->execute();
$result_admin = $stmt_admin->get_result();

if ($result_admin->num_rows == 0) {
    $_SESSION['message']      = "Error: Administrador no encontrado.";
    $_SESSION['message_type'] = 'error';
    header('Location: add.php');
    exit();
}
$row_admin   = $result_admin->fetch_assoc();
$residencial = $row_admin['residencial'];
$subdominio  = $row_admin['subdominio'];
$stmt_admin->close();

/* ── Sanitizar datos del formulario ── */
$nombre     = trim($_POST['nombre']     ?? '');
$direccion  = trim($_POST['direccion']  ?? '');
$correo     = trim($_POST['correo']     ?? '');
$celular    = trim($_POST['celular']    ?? '');
$tarjeta    = trim($_POST['tarjeta']    ?? '');
$status     = strtolower(trim($_POST['status']     ?? ''));
$token_user = trim($_POST['token_user'] ?? '');
$rfid       = trim($_POST['rfid']       ?? '');
$es_admin   = isset($_POST['es_admin']) ? 1 : 0;

// ✅ Validar correo
if (!empty($correo) && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['message']      = "El correo electrónico no tiene un formato válido.";
    $_SESSION['message_type'] = 'error';
    header('Location: add.php');
    exit();
}

// ✅ Generar tarjeta y token si vienen vacíos
if (empty($tarjeta))    $tarjeta    = generarTarjeta($conn);
if (empty($token_user)) $token_user = generarToken();

// ✅ Validar campos obligatorios
if (empty($nombre) || empty($status)) {
    $_SESSION['message']      = "Nombre y status son campos obligatorios.";
    $_SESSION['message_type'] = 'error';
    header('Location: add.php');
    exit();
}

// ✅ Generar clave peatonal aleatoria de 5 dígitos
$peatonal = rand(10000, 99999);

/* ── Transacción — insertar en usuarios y pagos ── */
$conn->begin_transaction();

try {
    // 1. INSERT en usuarios
    $stmt_u = $conn->prepare("INSERT INTO usuarios
        (nombre, direccion, correo, celular, tarjeta, peatonal,
         residencial, subdominio, status, rfid, es_admin, token_user)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    if (!$stmt_u) throw new Exception("Error preparando usuarios: " . $conn->error);

    $stmt_u->bind_param("sssssissssis",
        $nombre, $direccion, $correo, $celular, $tarjeta, $peatonal,
        $residencial, $subdominio, $status, $rfid, $es_admin, $token_user);

    if (!$stmt_u->execute()) throw new Exception("Error insertando usuario: " . $stmt_u->error);

    $usuario_id = $stmt_u->insert_id;
    $stmt_u->close();

    // 2. INSERT en pagos
    $stmt_p = $conn->prepare("INSERT INTO pagos
        (Id, nombre, direccion, correo, residencial, subdominio, token_user,
         dia_limite, mensualidad,
         Ene, Feb, Mar, Abr, May, Jun, Jul, Ago, Sep, Oct, Nov, Dic)
        VALUES (?, ?, ?, ?, ?, ?, ?, 10, '0.00', 0,0,0,0,0,0,0,0,0,0,0,0)");

    if (!$stmt_p) throw new Exception("Error preparando pagos: " . $conn->error);

    $stmt_p->bind_param("issssss",
        $usuario_id, $nombre, $direccion, $correo, $residencial, $subdominio, $token_user);

    if (!$stmt_p->execute()) throw new Exception("Error insertando en pagos: " . $stmt_p->error);

    $stmt_p->close();

    $conn->commit();

    $_SESSION['message']      = "✅ Usuario guardado correctamente en: " . htmlspecialchars($residencial);
    $_SESSION['message_type'] = 'success';

} catch (Exception $e) {
    $conn->rollback();
    error_log('[save_usuarios] ' . $e->getMessage());
    $_SESSION['message']      = "❌ Error al guardar el usuario. Intenta nuevamente.";
    $_SESSION['message_type'] = 'error';
}

$conn->close();
header('Location: add.php');
exit();
