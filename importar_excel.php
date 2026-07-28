<?php
//importar_excel.php
// ══════════════════════════════════════════════
//  PHP DEFENSIVO
// ══════════════════════════════════════════════
session_start();
ini_set('display_errors', 0);
error_reporting(0);

if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

// ✅ Credenciales en archivo externo
$db_ok = false;
$conn  = null;
if (file_exists('config/dbsec.php')) {
    include 'config/dbsec.php';
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) {
        $conn->set_charset("utf8mb4");
        $db_ok = true;
    }
}

// ── Variables de resultado ──
$resultado   = 'error';
$mensaje     = '';
$total_filas = 0;
$errores     = [];

// ── Funciones ──
function generarTarjeta($conn) {
    do {
        $tarjeta = substr(strtoupper(bin2hex(random_bytes(4))), 0, 7);
        $stmt = $conn->prepare("SELECT Id FROM usuarios WHERE tarjeta = ?");
        $stmt->bind_param("s", $tarjeta);
        $stmt->execute();
        $existe = $stmt->get_result()->num_rows > 0;
        $stmt->close();
    } while ($existe);
    return $tarjeta;
}

function generarToken() {
    return bin2hex(random_bytes(16));
}

if (!$db_ok) {
    $mensaje = "Sin conexión a base de datos. Configura config/dbsec.php";
} elseif (!isset($_FILES['archivo_excel']) || $_FILES['archivo_excel']['error'] !== 0) {
    $mensaje = "No se recibió ningún archivo o hubo un error al subirlo.";
} else {

    // ── Obtener datos del admin ──
    $admin_id   = $_SESSION['Id'];
    $stmt_admin = $conn->prepare("SELECT residencial, subdominio FROM administrador WHERE Id = ?");
    $stmt_admin->bind_param("i", $admin_id);
    $stmt_admin->execute();
    $admin       = $stmt_admin->get_result()->fetch_assoc();
    $residencial = $admin['residencial'] ?? '';
    $subdominio  = $admin['subdominio']  ?? '';
    $stmt_admin->close();

    try {
        $spreadsheet = IOFactory::load($_FILES['archivo_excel']['tmp_name']);
        $hoja        = $spreadsheet->getActiveSheet();

        $conn->begin_transaction();

        foreach ($hoja->getRowIterator(2) as $fila) {
            $celdas = $fila->getCellIterator();
            $celdas->setIterateOnlyExistingCells(false);

            $filaDatos = [];
            foreach ($celdas as $celda) {
                $filaDatos[] = $celda->getValue();
            }

            $nombre    = trim($filaDatos[0] ?? '');
            $direccion = trim($filaDatos[1] ?? '');
            $correo    = trim($filaDatos[2] ?? '');
            $celular   = trim($filaDatos[3] ?? '');
            $rfid      = empty($filaDatos[4]) ? null : trim($filaDatos[4]);
            $status    = 'activo';

            if (empty($nombre)) continue;

            $tarjeta    = generarTarjeta($conn);
            $token_user = generarToken();
            $peatonal   = rand(10000, 99999);
            $es_admin   = 0;

$tieneDuplicados = !empty($errores);

            // 🔍 Validar si el correo ya existe
$stmt_check = $conn->prepare("SELECT Id, nombre, correo FROM usuarios WHERE correo = ?");
$stmt_check->bind_param("s", $correo);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows > 0) {
    $usuario_existente = $result_check->fetch_assoc();

    // guardar duplicado
    $errores[] = [
        'nombre_excel' => $nombre,
        'correo' => $correo,
        'nombre_bd' => $usuario_existente['nombre']
    ];

    $stmt_check->close();
    continue; // 👈 IMPORTANTE: no insertar
}

$stmt_check->close();


            // ✅ INSERT usuarios
            $stmt = $conn->prepare("INSERT INTO usuarios
                (nombre, direccion, correo, celular, tarjeta, peatonal,
                 residencial, subdominio, status, rfid, es_admin, token_user)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssissssis",
                $nombre, $direccion, $correo, $celular, $tarjeta, $peatonal,
                $residencial, $subdominio, $status, $rfid, $es_admin, $token_user
            );
            $stmt->execute();
            $usuario_id = $stmt->insert_id;
            $stmt->close();

            // ✅ INSERT pagos
            $stmt2 = $conn->prepare("INSERT INTO pagos
                (Id, nombre, direccion, correo, residencial, subdominio,
                 token_user, dia_limite, mensualidad,
                 Ene,Feb,Mar,Abr,May,Jun,Jul,Ago,Sep,Oct,Nov,Dic)
                VALUES (?, ?, ?, ?, ?, ?, ?, 10, '0.00',
                        0,0,0,0,0,0,0,0,0,0,0,0)");
            $stmt2->bind_param("issssss",
                $usuario_id, $nombre, $direccion, $correo,
                $residencial, $subdominio, $token_user
            );
            $stmt2->execute();
            $stmt2->close();

            $total_filas++;
        }

        $conn->commit();
        $resultado = 'success';
        $mensaje   = "Se importaron <strong>$total_filas</strong> usuario(s) correctamente.";

    } catch (Exception $e) {
        $conn->rollback();
        $resultado = 'error';
        $mensaje   = "Error durante la importación: " . htmlspecialchars($e->getMessage());
    }
}

if ($conn) $conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Importar Excel – Logisterra</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="img/escsinfon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg:        #f2f4f8;
            --card:      rgba(255,255,255,0.93);
            --border:    rgba(0,0,0,0.08);
            --blue:      #1987C2;
            --blue-lt:   #1572a8;
            --blue-glow: rgba(25,135,194,0.22);
            --green:     #18b814;
            --danger:    #e53e3e;
            --amber:     #d97706;
            --t1:        #0d1117;
            --t2:        #4a5568;
            --tm:        #9aa3b0;
            --r:         22px;
            --rs:        12px;
        }
        *,*::before,*::after { margin:0; padding:0; box-sizing:border-box }
        body {
            font-family:'DM Sans',sans-serif;
            background:var(--bg); color:var(--t1);
            min-height:100vh;
            display:flex; align-items:center; justify-content:center;
            padding:24px 16px;
        }
        body::before {
            content:''; position:fixed; top:-150px; left:-150px;
            width:500px; height:500px;
            background:radial-gradient(circle,rgba(25,135,194,0.11) 0%,transparent 65%);
            border-radius:50%; pointer-events:none; z-index:0;
            animation:b1 18s ease-in-out infinite alternate;
        }
        body::after {
            content:''; position:fixed; bottom:-120px; right:-100px;
            width:400px; height:400px;
            background:radial-gradient(circle,rgba(24,184,20,0.08) 0%,transparent 65%);
            border-radius:50%; pointer-events:none; z-index:0;
            animation:b2 22s ease-in-out infinite alternate;
        }
        @keyframes b1 { from{transform:translate(0,0)} to{transform:translate(40px,30px)} }
        @keyframes b2 { from{transform:translate(0,0)} to{transform:translate(-30px,-20px)} }

        .wrapper {
            width:100%; max-width:440px;
            position:relative; z-index:1;
            animation:fadeUp 0.45s ease both;
        }
        @keyframes fadeUp {
            from{opacity:0;transform:translateY(20px)}
            to{opacity:1;transform:translateY(0)}
        }

        .card {
            background:var(--card); border:1px solid var(--border);
            border-radius:var(--r); box-shadow:0 10px 48px rgba(0,0,0,0.10);
            backdrop-filter:blur(16px); overflow:hidden;
        }

        /* Header */
        .card-header {
            padding:26px 36px 20px; border-bottom:1px solid var(--border);
            display:flex; align-items:center; justify-content:space-between;
        }
        .header-left { display:flex; align-items:center; gap:14px }
        .header-icon {
            width:46px; height:46px; border-radius:13px; flex-shrink:0;
            display:flex; align-items:center; justify-content:center;
            font-size:20px; color:#fff;
            box-shadow:0 4px 16px var(--blue-glow);
        }
        .icon-success { background:linear-gradient(135deg,var(--green),#0d9e0a); }
        .icon-error   { background:linear-gradient(135deg,var(--danger),#b91c1c); }
        .icon-warning { background:linear-gradient(135deg,var(--amber),#b45309); }
        .header-title { font-family:'Sora',sans-serif; font-size:17px; font-weight:700; }
        .header-title.success { color:var(--green) }
        .header-title.error   { color:var(--danger) }
        .header-title.warning { color:var(--amber) }
        .header-sub { font-size:12px; color:var(--tm); margin-top:2px }
        .header-logo img { height:36px; width:auto; object-fit:contain }

        /* Body */
        .card-body { padding:30px 36px }

        /* Resultado box */
        .result-box {
            border-radius:14px; padding:20px 18px;
            margin-bottom:24px; display:flex; align-items:flex-start; gap:14px;
        }
        .result-box.success {
            background:rgba(24,184,20,0.08); border:1px solid rgba(24,184,20,0.22);
        }
        .result-box.error {
            background:rgba(229,62,62,0.08); border:1px solid rgba(229,62,62,0.20);
        }
        .result-box.warning {
            background:rgba(217,119,6,0.09); border:1px solid rgba(217,119,6,0.22);
        }
        .result-icon { font-size:22px; flex-shrink:0; margin-top:2px }
        .result-box.success .result-icon { color:var(--green) }
        .result-box.error   .result-icon { color:var(--danger) }
        .result-box.warning .result-icon { color:var(--amber) }
        .result-msg { font-size:14px; color:var(--t2); line-height:1.6 }
        .result-msg strong { color:var(--t1) }

        /* Estadística */
        .stat-row {
            display:flex; gap:12px; margin-bottom:24px; flex-wrap:wrap;
        }
        .stat-item {
            flex:1; min-width:100px;
            background:rgba(25,135,194,0.07); border:1px solid rgba(25,135,194,0.15);
            border-radius:var(--rs); padding:14px 16px; text-align:center;
        }
        .stat-num {
            font-family:'Sora',sans-serif; font-size:28px; font-weight:700;
            background:linear-gradient(90deg,var(--blue),var(--green));
            -webkit-background-clip:text; -webkit-text-fill-color:transparent;
            background-clip:text;
        }
        .stat-lbl { font-size:11px; color:var(--tm); margin-top:4px; font-weight:600; letter-spacing:0.5px }

        /* Countdown */
        .countdown-wrap {
            margin-bottom:20px;
        }
        .countdown-label {
            font-size:12px; color:var(--tm); margin-bottom:8px; text-align:center;
        }
        .progress-bar-wrap {
            background:rgba(0,0,0,0.07); border-radius:50px; height:6px; overflow:hidden;
        }
        .progress-bar-fill {
            height:100%; border-radius:50px;
            background:linear-gradient(90deg,var(--blue),var(--green));
            width:100%;
            transition:width 0.1s linear;
        }
        .countdown-num {
            text-align:center; margin-top:8px;
            font-family:'Sora',sans-serif; font-size:13px;
            font-weight:600; color:var(--blue);
        }

        /* Botón manual */
        .btn-manual {
            width:100%; padding:13px;
            background:linear-gradient(135deg,var(--blue),var(--blue-lt));
            color:#fff; border:none; border-radius:var(--rs);
            font-family:'DM Sans',sans-serif; font-size:14px; font-weight:700;
            cursor:pointer; transition:all 0.25s;
            box-shadow:0 4px 18px var(--blue-glow);
            display:flex; align-items:center; justify-content:center; gap:9px;
            text-decoration:none;
        }
        .btn-manual:hover { transform:translateY(-2px); box-shadow:0 8px 26px var(--blue-glow); color:#fff }

        /* Logos */
        .logos-row {
            display:flex; align-items:center; justify-content:center;
            gap:16px; padding:14px 36px; border-top:1px solid var(--border);
        }
        .logos-row img { height:22px; width:auto; object-fit:contain; opacity:0.55 }

        @media(max-width:480px) {
            .card-header,.card-body { padding-left:20px; padding-right:20px }
            .logos-row { padding:12px 20px }
        }
        
        .modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0; top: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.6);
    justify-content: center;
    align-items: center;
}

.modal-content {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    max-width: 400px;
    width: 90%;
    text-align: left;
}

.modal-content h3 {
    margin-bottom: 15px;
    color: #e53e3e;
}

.modal-body {
    max-height: 200px;
    overflow-y: auto;
    font-size: 14px;
    margin-bottom: 20px;
}

.btn-volver {
    width: 100%;
    padding: 10px;
    border: none;
    background: #1987C2;
    color: #fff;
    border-radius: 6px;
    cursor: pointer;
}
    </style>
</head>
<body>

<div class="wrapper">
    <div class="card">

        <!-- Header -->
        <div class="card-header">
            <div class="header-left">
                <?php if ($resultado === 'success'): ?>
                <div class="header-icon icon-success"><i class="fas fa-file-excel"></i></div>
                <div>
                    <div class="header-title success">Importación exitosa</div>
                    <div class="header-sub">Excel procesado correctamente</div>
                </div>
                <?php else: ?>
                <div class="header-icon icon-error"><i class="fas fa-triangle-exclamation"></i></div>
                <div>
                    <div class="header-title error">Error en importación</div>
                    <div class="header-sub">No se pudo procesar el archivo</div>
                </div>
                <?php endif; ?>
            </div>
            <div class="header-logo">
                <img src="LgMaP/img/logisterra1.png" alt="Logisterra">
            </div>
        </div>

<?php if (!empty($errores)): ?>
<div class="result-box warning">
    <div class="result-icon">
        <i class="fas fa-triangle-exclamation"></i>
    </div>
    <div class="result-msg">
        <strong>Usuarios duplicados encontrados:</strong><br><br>

        <?php foreach ($errores as $e): ?>
            • <?php echo htmlspecialchars($e['nombre_excel']) ?> 
            (<?php echo htmlspecialchars($e['correo']) ?>) 
            ya existe como 
            <strong><?php echo htmlspecialchars($e['nombre_bd']) ?></strong><br>
        <?php endforeach; ?>

    </div>
</div>
<?php endif; ?>

        <!-- Body -->
        <div class="card-body">

            <!-- Resultado -->
            <div class="result-box <?php echo $resultado ?>">
                <div class="result-icon">
                    <?php if ($resultado === 'success'): ?>
                        <i class="fas fa-circle-check"></i>
                    <?php else: ?>
                        <i class="fas fa-circle-xmark"></i>
                    <?php endif; ?>
                </div>
                <div class="result-msg"><?php echo $mensaje ?: 'Sin información disponible.' ?></div>
            </div>

            <!-- Estadística solo si fue exitoso -->
            <?php if ($resultado === 'success'): ?>
            <div class="stat-row">
                <div class="stat-item">
                    <div class="stat-num"><?php echo $total_filas ?></div>
                    <div class="stat-lbl">Usuarios importados</div>
                </div>
                <div class="stat-item">
                    <div class="stat-num"><?php echo $total_filas * 2 ?></div>
                    <div class="stat-lbl">Registros creados</div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Countdown -->
            <div class="countdown-wrap">
                <div class="countdown-label">Regresando a la lista de usuarios en...</div>
                <div class="progress-bar-wrap">
                    <div class="progress-bar-fill" id="progressBar"></div>
                </div>
                <div class="countdown-num" id="countdownNum">3s</div>
            </div>

            <!-- Botón manual -->
            <a href="add.php" class="btn-manual">
                <i class="fas fa-arrow-left"></i> Volver a Usuarios
            </a>

        </div>

        <footer class="footer" style="
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 32px;
    border-top: 1px solid var(--border);
    gap: 16px;
    flex-wrap: wrap;
">
    <!-- Logo izquierda -->
    <div>
        <img src="img/LT1.png" alt="Logo Logisterra" style="height: 30px; width: auto;">
    </div>


    <!-- Logo derecha -->
    <div>
        <img src="img/TL1.png" alt="Logo Digitall" style="height: 30px; width: auto;">
    </div>
</footer>

    </div>
</div>

<script>

    
  
    var tieneDuplicados = <?php echo $tieneDuplicados ? 'true' : 'false'; ?>;

if (tieneDuplicados) {
    // mostrar modal y NO redirigir
    document.getElementById("modalDuplicados").style.display = "flex";
} else {
    // comportamiento normal
    var total    = 3000;
    var interval = 50;
    var elapsed  = 0;
    var bar      = document.getElementById('progressBar');
    var num      = document.getElementById('countdownNum');

    var timer = setInterval(function() {
        elapsed += interval;
        var pct = Math.max(0, 100 - (elapsed / total * 100));
        bar.style.width = pct + '%';

        var secsLeft = Math.ceil((total - elapsed) / 1000);
        num.textContent = secsLeft + 's';

        if (elapsed >= total) {
            clearInterval(timer);
            window.location.href = 'add.php';
        }
    }, interval);
}
    
    
</script>
<div id="modalDuplicados" class="modal">
    <div class="modal-content">
        <h3>Usuarios duplicados detectados</h3>

        <div class="modal-body">
            <?php foreach ($errores as $e): ?>
                <p>
                    • <?php echo htmlspecialchars($e['nombre_excel']) ?> 
                    (<?php echo htmlspecialchars($e['correo']) ?>)
                    ya existe como 
                    <strong><?php echo htmlspecialchars($e['nombre_bd']) ?></strong>
                </p>
            <?php endforeach; ?>
        </div>

        <button onclick="window.location.href='add.php'" class="btn-volver">
            Volver
        </button>
    </div>
</div>
</body>
</html>
