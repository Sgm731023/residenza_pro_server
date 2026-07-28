<?php
// admin_basura.php - VERSIÓN COMPATIBLE CON ACCESO_PRINCIPAL
$config_file = '/home/digitallcuu/config_residencial.json';

// Cargar config existente si la hay
$config = [
    'clave_basura' => '0852',
    'dias_permitidos' => ['Monday', 'Tuesday', 'Wednesday', 'Friday'],
    'hora_inicio' => '09:00:00',
    'hora_fin' => '21:00:00',
    'enviar_acceso_principal' => false,
    'soy_admin_acceso_principal' => false
];

if (file_exists($config_file)) {
    $content = file_get_contents($config_file);
    $decoded = json_decode($content, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $config = array_merge($config, $decoded);
    }
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recibir valores del formulario (sin romper tu UI existente)
    $clave_basura = isset($_POST['clave_basura']) ? trim($_POST['clave_basura']) : $config['clave_basura'];
    $dias_permitidos = isset($_POST['dias_permitidos']) ? $_POST['dias_permitidos'] : $config['dias_permitidos'];
    $hora_inicio = isset($_POST['hora_inicio']) ? $_POST['hora_inicio'] . ':00' : $config['hora_inicio'];
    $hora_fin = isset($_POST['hora_fin']) ? $_POST['hora_fin'] . ':00' : $config['hora_fin'];
    $enviar_ap = isset($_POST['enviar_acceso_principal']) ? true : false;
    $soy_admin_ap = isset($_POST['soy_admin_acceso_principal']) ? true : false;

    // Guardar configuración local del residencial
    $new_config = [
        'residencial' => (isset($_POST['residencial']) ? $_POST['residencial'] : ($_SERVER['HTTP_HOST'] ?? '')),
        'subdominio' => (isset($_SERVER['HTTP_HOST']) ? preg_replace('/\\..*/','', $_SERVER['HTTP_HOST']) : ''),
        'clave_basura' => $clave_basura,
        'dias_permitidos' => $dias_permitidos,
        'hora_inicio' => $hora_inicio,
        'hora_fin' => $hora_fin,
        'enviar_acceso_principal' => $enviar_ap,
        'soy_admin_acceso_principal' => $soy_admin_ap,
        'updated_at' => date('c')
    ];

    $json_data = json_encode($new_config, JSON_PRETTY_PRINT);

    $saved = @file_put_contents($config_file, $json_data);

    if ($saved !== false) {
        $message = '<div style="color:green">✅ Configuración guardada correctamente en el residencial.</div>';

        // Si el admin marcó "enviar al acceso principal", enviamos los datos vía POST al AP
        if ($enviar_ap) {
            // Ajusta aquí el host del acceso principal (HTTP para evitar problemas TLS)
            $ap_host = 'portales_ap.logisterra.com.mx'; // <-- fijo como me pediste
            $ap_url = "http://{$ap_host}/recibir_admin_basura.php";

            $payload = json_encode($new_config);

            // Intento HTTP simple (file_get_contents) y fallback a cURL si está disponible
            $opts = [
                'http' => [
                    'method'  => 'POST',
                    'header'  => "Content-Type: application/json\r\n" .
                                 "Content-Length: " . strlen($payload) . "\r\n",
                    'content' => $payload,
                    'timeout' => 5
                ]
            ];
            $context  = stream_context_create($opts);
            $result = false;
            try {
                $resp = @file_get_contents($ap_url, false, $context);
                if ($resp !== false) {
                    $result = true;
                } else {
                    // try cURL as fallback
                    if (function_exists('curl_version')) {
                        $ch = curl_init($ap_url);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_POST, true);
                        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                        $resp = curl_exec($ch);
                        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        curl_close($ch);
                        if ($code >= 200 && $code < 300) $result = true;
                    }
                }
            } catch (Exception $e) {
                $result = false;
            }

            if ($result) {
                $message .= '<div style="color:green">✅ Datos enviados al Acceso Principal.</div>';
            } else {
                $message .= '<div style="color:orange">⚠️ No se pudo comunicar con Acceso Principal. Revisa conexión/Cloudflare.</div>';
            }
        }
    } else {
        $message = '<div style="color:red">❌ Error al guardar la configuración local. Verifica permisos.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Configuración Recolección de Basura</title>
<style>
/* deja tus estilos tal cual quieres (no los toqué mucho) */
body{font-family:Arial;margin:20px}
.container{max-width:800px;margin:0 auto}
.form-group{margin-bottom:12px}
label{display:block;margin-bottom:6px;font-weight:bold}
input[type=text], input[type=time]{padding:8px;width:220px;border:1px solid #ccc;border-radius:4px}
.checkbox-group{margin:8px 0}
button{background:#4CAF50;color:#fff;padding:10px 18px;border:none;border-radius:4px;cursor:pointer}
button:hover{background:#45a049}
.debug{background:#f8f8f8;padding:12px;margin:16px 0;border:1px solid #ddd;font-family:monospace;font-size:12px}
</style>
</head>
<body>
<div class="container">
    <h1>⚙️ Configuración Recolección de Basura</h1>

    <?php echo $message; ?>

    <form method="post">
        <div class="form-group">
            <label for="clave_basura">Clave de Basura (máx 6 dígitos):</label>
            <input type="text" id="clave_basura" name="clave_basura" maxlength="6"
                   value="<?php echo htmlspecialchars($config['clave_basura']); ?>" required>
        </div>

        <div class="form-group">
            <label>Días Permitidos:</label>
            <div class="checkbox-group">
                <?php
                $dias_semana = [
                    'Monday'=>'Lunes','Tuesday'=>'Martes','Wednesday'=>'Miércoles',
                    'Thursday'=>'Jueves','Friday'=>'Viernes','Saturday'=>'Sábado','Sunday'=>'Domingo'
                ];
                foreach ($dias_semana as $k=>$v) {
                    $checked = in_array($k, $config['dias_permitidos']) ? 'checked' : '';
                    echo "<label><input type='checkbox' name='dias_permitidos[]' value='{$k}' {$checked}> {$v}</label> ";
                }
                ?>
            </div>
        </div>

        <div class="form-group">
            <label for="hora_inicio">Hora Inicio:</label>
            <input type="time" id="hora_inicio" name="hora_inicio" value="<?php echo substr($config['hora_inicio'],0,5); ?>" required>
        </div>

        <div class="form-group">
            <label for="hora_fin">Hora Fin:</label>
            <input type="time" id="hora_fin" name="hora_fin" value="<?php echo substr($config['hora_fin'],0,5); ?>" required>
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" name="enviar_acceso_principal" <?php echo $config['enviar_acceso_principal'] ? 'checked' : ''; ?>>
                Enviar esta configuración al Acceso Principal
            </label>
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" name="soy_admin_acceso_principal" <?php echo $config['soy_admin_acceso_principal'] ? 'checked' : ''; ?>>
                Soy administrador del Acceso Principal (si marcando esto, mi clave será la clave oficial del AP)
            </label>
        </div>

        <button type="submit">💾 Guardar Configuración</button>
    </form>

    <div class="debug">
        <h4>Configuración actual (debug):</h4>
        <pre><?php echo htmlspecialchars(json_encode($config, JSON_PRETTY_PRINT)); ?></pre>
    </div>
</div>
</body>
</html>
