<?php
// procesar_recordatorio.php - Colócalo en la MISMA carpeta que tu payment.php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Esta parte se ejecuta en tu servidor web (Apache/Nginx)
    $url = 'http://localhost:8092/programar_recordatorio';
    
    $data = array(
        'dia_envio' => $_POST['dia_envio'],
        'hora_envio' => $_POST['hora_envio'],
        'mensaje' => $_POST['mensaje']
    );
    
    $options = array(
        'http' => array(
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
            'method'  => 'POST',
            'content' => http_build_query($data)
        )
    );
    
    $context = stream_context_create($options);
    
    // ✅ Esto se comunica INTERNAMENTE con tu API Python
    $result = file_get_contents($url, false, $context);
    
    if ($result === FALSE) {
        echo json_encode(['error' => 'Error al conectar con la API interna']);
    } else {
        echo $result; // Retorna la respuesta de tu API Python
    }
} else {
    echo json_encode(['error' => 'Método no permitido']);
}
?>
