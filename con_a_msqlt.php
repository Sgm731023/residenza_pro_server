<?php
//con_a_msqlt.php
$solicitud_id = uniqid();
error_log("🎯 SOLICITUD PHP [$solicitud_id] INICIADA - Clave: " . ($_GET['valor_clave'] ?? 'N/A'));

// ✅ Errores al log — no al usuario
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
ini_set('log_errors', 1);
ini_set('error_log', '/var/log/php_logisterra.log');
date_default_timezone_set("America/Mexico_City");

header("Content-Type: application/json");
header("X-Content-Type-Options: nosniff");

// ✅ Token secreto compartido con acceso_wiegand.py
define('TOKEN_SECRETO', 'LogisterramxMasterResidenza18857');

// ✅ Validar token solo en peticiones GET (desde acceso_wiegand.py)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token_recibido = trim($_GET['token'] ?? '');
    if (empty($token_recibido) || !hash_equals(TOKEN_SECRETO, $token_recibido)) {
        http_response_code(403);
        echo json_encode(["error" => "No autorizado."]);
        exit();
    }
}

// CONFIGURACIÓN FIREBASE
define('FIREBASE_CREDENTIALS', '/var/www/apis/key.json');

// ✅ Credenciales desde archivo seguro
if (!file_exists(__DIR__ . '/config/dbsec.php')) {
    http_response_code(500);
    echo json_encode(["message" => "Error de configuración del servidor."]);
    exit();
}
include __DIR__ . '/config/dbsec.php';

// CONFIGURACIÓN BASURA
$config_file = '/var/www/data/config_basura.json';
if (file_exists($config_file)) {
    $config_basura   = json_decode(file_get_contents($config_file), true);
    $claveRecolector = $config_basura['clave_basura'];
    $diasPermitidos  = $config_basura['dias_permitidos'];
    $horaInicio      = $config_basura['hora_inicio'];
    $horaFin         = $config_basura['hora_fin'];
} else {
    $claveRecolector = "0852";
    $diasPermitidos  = ["Monday", "Tuesday", "Wednesday", "Friday"];
    $horaInicio      = "09:00:00";
    $horaFin         = "21:00:00";
}

// ══════════════════════════════════════════════
// ANTI-DUPLICADOS
// ══════════════════════════════════════════════
$solicitudes_file        = '/tmp/ultimas_solicitudes.json';
$TIEMPO_BLOQUEO_DUPLICADOS = 10;

function esSolicitudDuplicada($clave, $lector) {
    global $solicitudes_file, $TIEMPO_BLOQUEO_DUPLICADOS;

    $ahora      = time();
    $solicitudes = [];

    if (file_exists($solicitudes_file)) {
        $solicitudes = json_decode(file_get_contents($solicitudes_file), true) ?: [];
    }

    $solicitudes = array_filter($solicitudes, function($s) use ($ahora, $TIEMPO_BLOQUEO_DUPLICADOS) {
        return ($ahora - $s['timestamp']) < $TIEMPO_BLOQUEO_DUPLICADOS;
    });

    foreach ($solicitudes as $s) {
        if ($s['clave'] === $clave && $s['lector'] === $lector) {
            error_log("🚫 SOLICITUD DUPLICADA - Clave: $clave, Lector: $lector");
            return true;
        }
    }

    $solicitudes[] = ['clave' => $clave, 'lector' => $lector, 'timestamp' => $ahora];
    file_put_contents($solicitudes_file, json_encode(array_values($solicitudes)));
    return false;
}

// ══════════════════════════════════════════════
// ROUTING
// ══════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['valor_clave'])) {
    procesarTecladoWiegand();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    procesarNotificacionFCM();
} else {
    echo json_encode(["error" => "Método no soportado"]);
    exit();
}

// ══════════════════════════════════════════════
// PROCESAR TECLADO WIEGAND
// ══════════════════════════════════════════════
function procesarTecladoWiegand() {
    global $claveRecolector, $diasPermitidos, $horaInicio, $horaFin;

    $valor_clave  = trim($_GET["valor_clave"] ?? '');
    $lector       = trim($_GET["lector"]      ?? 'desconocido');
    $fecha        = date("Y-m-d");
    $hora_actual  = date("H:i:s");
    $hora_llegada = date("H:i:s");

    error_log("🎯 PROCESANDO TECLADO - Clave: $valor_clave, Lector: $lector");

    // ✅ Validar que solo sean dígitos
    if (empty($valor_clave) || !ctype_digit($valor_clave)) {
        echo json_encode(["message" => "Clave inválida."]);
        exit();
    }

    if (esSolicitudDuplicada($valor_clave, $lector)) {
        echo json_encode(["message" => "Solicitud duplicada - ya procesada recientemente"]);
        exit();
    }

    // ✅ Conexión BD usando dbsec.php
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        error_log("❌ ERROR BD: " . $conn->connect_error);
        echo json_encode(["message" => "Error de conexión."]);
        exit();
    }
    $conn->set_charset("utf8mb4");

    // ── Recolector de basura ──
    if ($valor_clave === $claveRecolector) {
        $diaActual = date("l");
        if (in_array($diaActual, $diasPermitidos) && $hora_actual >= $horaInicio && $hora_actual <= $horaFin) {
            $sqlDeviceIDs    = "SELECT DISTINCT device_id FROM usuarios WHERE device_id IS NOT NULL AND device_id != ''";
            $resultDeviceIDs = $conn->query($sqlDeviceIDs);
            $notificacionesEnviadas = 0;

            if ($resultDeviceIDs && $resultDeviceIDs->num_rows > 0) {
                while ($row = $resultDeviceIDs->fetch_assoc()) {
                    $r = enviarNotificacionFCM(
                        $row["device_id"],
                        "Recoleccion de basura",
                        "El servicio de recolección de basura ingresó al residencial.",
                        "recolector",
                        "sistema"
                    );
                    if ($r !== false) $notificacionesEnviadas++;
                }
                echo json_encode(["message" => "Recolector autorizado. Notificaciones enviadas: $notificacionesEnviadas"]);
            } else {
                echo json_encode(["message" => "Recolector autorizado pero no hay dispositivos registrados."]);
            }
        } else {
            echo json_encode(["message" => "Acceso denegado: fuera de horario o día no permitido."]);
        }
        $conn->close();
        exit();
    }

    // ── Clave de visita ──
    $stmt = $conn->prepare(
        "SELECT Id, nombre, direccion, correo, celular, tarjeta,
                clave, nombre_visita, device_id, token_user
         FROM usuarios WHERE clave = ? LIMIT 1"
    );
    if (!$stmt) {
        error_log("❌ Prepare visita falló: " . $conn->error);
        echo json_encode(["message" => "Error interno del servidor."]);
        $conn->close();
        exit();
    }

    $stmt->bind_param("s", $valor_clave);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row        = $result->fetch_assoc();
        $usuario_id = $row["Id"];
        $nombre     = $row["nombre"];
        $direccion  = $row["direccion"];
        $correo     = $row["correo"];
        $celular    = $row["celular"];
        $tarjeta    = $row["tarjeta"];
        $nombre_visita = $row["nombre_visita"];
        $device_id  = $row["device_id"];
        $stmt->close();

        // ── Anti-duplicado en historial ──
        $stmt_dup = $conn->prepare(
            "SELECT id FROM historial
             WHERE usuario_id = ? AND nombre_visita = ? AND token_user = ?
             AND fecha >= NOW() - INTERVAL 1 MINUTE LIMIT 1"
        );
        if ($stmt_dup) {
            $stmt_dup->bind_param("iss", $usuario_id, $nombre_visita, $row["token_user"]);
            $stmt_dup->execute();
            if ($stmt_dup->get_result()->num_rows > 0) {
                error_log("🚫 DUPLICADO EN HISTORIAL - Usuario: $usuario_id");
                echo json_encode(["message" => "Visita ya registrada recientemente"]);
                $stmt_dup->close();
                $conn->close();
                exit();
            }
            $stmt_dup->close();
        }

        // ── Obtener residencial y subdominio ──
        $stmt2 = $conn->prepare(
            "SELECT residencial, subdominio, token_user FROM usuarios WHERE Id = ?"
        );
        $stmt2->bind_param("i", $usuario_id);
        $stmt2->execute();
        $row2        = $stmt2->get_result()->fetch_assoc();
        $residencial = $row2['residencial'] ?? '';
        $subdominio  = $row2['subdominio']  ?? '';
        $token_user  = $row2['token_user']  ?? '';
        $stmt2->close();

        // ── INSERT historial ──
        $stmt_ins = $conn->prepare(
            "INSERT INTO historial
                (usuario_id, nombre, direccion, correo, celular, tarjeta,
                 token_user, lector, residencial, subdominio,
                 fecha, nombre_visita, hora_llegada, tipo_evento)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if (!$stmt_ins) {
            error_log("❌ Prepare historial falló: " . $conn->error);
            echo json_encode(["message" => "Error interno del servidor."]);
            $conn->close();
            exit();
        }

        $tipo_evento = "visita";
        $stmt_ins->bind_param(
            "isssssssssssss",
            $usuario_id, $nombre, $direccion, $correo, $celular,
            $tarjeta, $token_user, $lector, $residencial, $subdominio,
            $fecha, $nombre_visita, $hora_llegada, $tipo_evento
        );

        if ($stmt_ins->execute()) {
            error_log("✅ HISTORIAL INSERTADO - ID: " . $conn->insert_id);
            $mensaje = "Visita registrada correctamente";

            if (!empty($device_id)) {
                $r = enviarNotificacionFCM(
                    $device_id,
                    "Tu visita ha ingresado al fraccionamiento",
                    "Estimado $nombre, tu visita $nombre_visita ha ingresado al fraccionamiento.",
                    "visita",
                    $correo
                );
                if ($r !== false) $mensaje .= " y notificación enviada";
            }
            echo json_encode(["message" => $mensaje]);
        } else {
            error_log("❌ Execute historial falló: " . $stmt_ins->error);
            echo json_encode(["message" => "Error al registrar en historial."]);
        }

        $stmt_ins->close();

    } else {
        $stmt->close();
        echo json_encode(["message" => "Clave no válida."]);
    }

    $conn->close();
}

// ══════════════════════════════════════════════
// PROCESAR NOTIFICACIÓN FCM
// ══════════════════════════════════════════════
function procesarNotificacionFCM() {
    if (isset($_GET['valor_clave'])) {
        error_log("🚫 EVITANDO FCM DUPLICADO");
        echo json_encode(["error" => "Solicitud duplicada"]);
        exit();
    }

    error_log("🎯 Procesando notificación FCM pura");

    $token       = $_POST['token']       ?? '';
    $titulo      = $_POST['titulo']      ?? '';
    $cuerpo      = $_POST['cuerpo']      ?? '';
    $tipo        = $_POST['tipo']        ?? '';
    $screen      = $_POST['screen']      ?? '';
    $tipo_acceso = $_POST['tipo_acceso'] ?? '';

    if (!empty($tipo_acceso)) {
        $tipo_real   = $tipo_acceso;
        $screen_real = ($tipo_acceso == 'visita') ? 'bitacora' : 'none';
        $titulo_real = ($tipo_acceso == 'visita') ? 'Visita Registrada' : 'Servicio de Recolección';
        $cuerpo_real = ($tipo_acceso == 'visita') ? 'Tiene una visita en la entrada' : 'El servicio de recolección ha ingresado';
    } else {
        $tipo_real   = $tipo;
        $screen_real = $screen;
        $titulo_real = $titulo;
        $cuerpo_real = $cuerpo;
    }

    if (empty($token)) {
        error_log("❌ Token vacío");
        echo json_encode(["error" => "Token vacío"]);
        exit();
    }

    $resultado = enviarNotificacionFCM($token, $titulo_real, $cuerpo_real, $tipo_real, "sistema");
    echo json_encode($resultado
        ? ["message" => "Notificación enviada"]
        : ["error"   => "No se pudo enviar notificación"]
    );
}

// ══════════════════════════════════════════════
// FCM
// ══════════════════════════════════════════════
function enviarNotificacionFCM($token, $titulo, $cuerpo, $tipo, $correo = "", $subdominio = "") {
    error_log("📤 FCM - Tipo: $tipo, Token: " . substr($token, 0, 20) . "...");

    $screen_real  = ($tipo == 'visita') ? 'bitacora' : (($tipo == 'recolector') ? 'none' : 'buzon');
    $accessToken  = obtenerTokenFirebase();

    if (!$accessToken) {
        error_log("❌ No se pudo obtener access token de Firebase");
        return false;
    }

    $payload = [
        "message" => [
            "token"        => $token,
            "notification" => ["title" => $titulo, "body" => $cuerpo],
            "data"         => [
                "type"      => $tipo,
                "screen"    => $screen_real,
                "correo"    => $correo,
                "subdominio"=> $subdominio
            ]
        ]
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://fcm.googleapis.com/v1/projects/logisterra-fa83d/messages:send",
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 10
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    error_log("📡 FCM HTTP Code: $httpCode");
    return $httpCode === 200;
}

// ══════════════════════════════════════════════
// TOKEN FIREBASE
// ══════════════════════════════════════════════
function obtenerTokenFirebase() {
    if (!defined('FIREBASE_CREDENTIALS') || !file_exists(FIREBASE_CREDENTIALS)) {
        error_log("❌ Credenciales Firebase no encontradas");
        return false;
    }

    $credentials = json_decode(file_get_contents(FIREBASE_CREDENTIALS), true);
    if (!$credentials) {
        error_log("❌ Error al leer credenciales Firebase");
        return false;
    }

    $jwtHeader  = base64_encode(json_encode(["alg" => "RS256", "typ" => "JWT"]));
    $jwtPayload = base64_encode(json_encode([
        "iss"   => $credentials["client_email"],
        "scope" => "https://www.googleapis.com/auth/firebase.messaging",
        "aud"   => "https://oauth2.googleapis.com/token",
        "exp"   => time() + 3600,
        "iat"   => time()
    ]));

    $jwtSignature = "";
    openssl_sign("$jwtHeader.$jwtPayload", $jwtSignature, $credentials["private_key"], "sha256");
    $jwt = "$jwtHeader.$jwtPayload." . base64_encode($jwtSignature);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://oauth2.googleapis.com/token",
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            "grant_type" => "urn:ietf:params:oauth:grant-type:jwt-bearer",
            "assertion"  => $jwt
        ]),
        CURLOPT_TIMEOUT => 10
    ]);

    $response = curl_exec($ch);
    if (curl_error($ch)) {
        error_log("❌ Error OAuth: " . curl_error($ch));
        curl_close($ch);
        return false;
    }
    curl_close($ch);

    $data = json_decode($response, true);
    return $data["access_token"] ?? false;
}
?>
