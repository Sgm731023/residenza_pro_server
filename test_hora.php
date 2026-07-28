<?php
date_default_timezone_set('America/Chihuahua');
echo "<h2>🔍 Verificación de Hora - Chihuahua</h2>";
echo "Zona horaria: " . date_default_timezone_get() . "<br>";
echo "Hora actual: " . date('Y-m-d H:i:s') . "<br>";
echo "Día: " . date('d/m/Y') . "<br>";
echo "Compara esta hora con la hora real de tu reloj/localidad<br>";

// Comparar con otras zonas
echo "<h3>Comparación con otras zonas:</h3>";
$zonas = [
    'America/Chihuahua' => 'Chihuahua',
    'America/Mexico_City' => 'Ciudad de México',
    'America/Tijuana' => 'Tijuana',
    'UTC' => 'UTC'
];

foreach ($zonas as $tz => $nombre) {
    date_default_timezone_set($tz);
    echo "$nombre: " . date('Y-m-d H:i:s') . "<br>";
}
?>
