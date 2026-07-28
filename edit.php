<?php
//edit.php
session_start();
date_default_timezone_set("America/Mexico_City");
ini_set('display_errors', 0);
error_reporting(0);

// ✅ Headers de seguridad
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

// ✅ Verificar sesión
if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

// ✅ Credenciales en archivo externo
$db_ok = false;
$conn  = null;
if (file_exists('config/dbsec.php')) {
    include 'config/dbsec.php';
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) $db_ok = true;
}

// ── Variables por defecto ──
$Id          = '';
$Nombre      = '';
$Direccion   = '';
$Residencial = '';
$Tarjeta     = '';
$Correo      = '';
$Rfid        = '';
$Status      = '';

// ── Cargar datos del usuario a editar ──
if ($db_ok && isset($_GET['Id'])) {
    $Id   = (int)$_GET['Id'];
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE Id = ?");
    $stmt->bind_param("i", $Id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $row         = $result->fetch_assoc();
        $Nombre      = $row['nombre'];
        $Direccion   = $row['direccion'];
        $Residencial = $row['residencial'];
        $Tarjeta     = $row['tarjeta'];
        $Correo      = $row['correo'];
        $Rfid        = $row['rfid'];
        $Status      = $row['status'];
    }
}

// ── Procesar actualización — ✅ Una sola vez + PRG ──
if ($db_ok && isset($_POST['update'])) {
    $Id          = (int)$_POST['Id'];
    $Nombre      = trim($_POST['Nombre']      ?? '');
    $Direccion   = trim($_POST['Direccion']   ?? '');
    $Residencial = trim($_POST['Residencial'] ?? '');
    $Tarjeta     = trim($_POST['Tarjeta']     ?? '');
    $Correo      = trim($_POST['Correo']      ?? '');
    $Rfid        = trim($_POST['Rfid']        ?? '');
    $Status      = trim($_POST['Status']      ?? '');

    $ok = true;

    // ✅ UPDATE usuarios
    $s1 = $conn->prepare("UPDATE usuarios SET nombre=?, direccion=?, tarjeta=?, residencial=?, correo=?, rfid=?, status=? WHERE Id=?");
    if ($s1 === false) {
        error_log('[edit] Prepare UPDATE usuarios falló: ' . $conn->error);
        $ok = false;
    } else {
        $s1->bind_param("sssssssi", $Nombre, $Direccion, $Tarjeta, $Residencial, $Correo, $Rfid, $Status, $Id);
        if (!$s1->execute()) {
            error_log('[edit] Execute UPDATE usuarios falló: ' . $s1->error);
            $ok = false;
        }
        $s1->close();
    }

    // ✅ UPDATE clientes
    $s2 = $conn->prepare("UPDATE clientes SET nombre=?, direccion=?, residencial=?, correo=? WHERE Id=?");
    if ($s2 === false) {
        error_log('[edit] Prepare UPDATE clientes falló: ' . $conn->error);
    } else {
        $s2->bind_param("ssssi", $Nombre, $Direccion, $Residencial, $Correo, $Id);
        if (!$s2->execute()) {
            error_log('[edit] Execute UPDATE clientes falló: ' . $s2->error);
        }
        $s2->close();
    }

    // ✅ UPDATE pagos
    $s3 = $conn->prepare("UPDATE pagos SET nombre=?, direccion=?, residencial=? WHERE Id=?");
    if ($s3 === false) {
        error_log('[edit] Prepare UPDATE pagos falló: ' . $conn->error);
    } else {
        $s3->bind_param("sssi", $Nombre, $Direccion, $Residencial, $Id);
        if (!$s3->execute()) {
            error_log('[edit] Execute UPDATE pagos falló: ' . $s3->error);
        }
        $s3->close();
    }

    $conn->close();

    // ✅ PRG — redirigir después del POST para evitar reenvío al refrescar
    if ($ok) {
        $_SESSION['flash_msg']  = "Usuario actualizado correctamente.";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_msg']  = "Error al actualizar. Intenta nuevamente.";
        $_SESSION['flash_type'] = "error";
    }
    header("Location: edit.php?Id=" . $Id);
    exit();
}

if ($conn) $conn->close();

// ── Leer flash ──
$flash_msg  = "";
$flash_type = "info";
if (isset($_SESSION['flash_msg'])) {
    $flash_msg  = addslashes($_SESSION['flash_msg']);
    $flash_type = $_SESSION['flash_type'] ?? 'info';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Editar Usuario – Logisterra</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="img/escsinfon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        :root {
            --bg:#f2f4f8;--card:rgba(255,255,255,0.93);--border:rgba(0,0,0,0.08);
            --bfocus:rgba(25,135,194,0.45);--blue:#1987C2;--blue-lt:#1572a8;
            --blue-glow:rgba(25,135,194,0.22);--green:#18b814;--danger:#e53e3e;
            --amber:#d97706;--t1:#0d1117;--t2:#4a5568;--tm:#9aa3b0;
            --r:22px;--rs:12px;
        }
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--t1);
            min-height:100vh;display:flex;align-items:center;justify-content:center;padding:32px 16px}
        body::before{content:'';position:fixed;top:-150px;left:-150px;width:500px;height:500px;
            background:radial-gradient(circle,rgba(25,135,194,0.10) 0%,transparent 65%);
            border-radius:50%;pointer-events:none;z-index:0;animation:b1 18s ease-in-out infinite alternate}
        body::after{content:'';position:fixed;bottom:-120px;right:-100px;width:400px;height:400px;
            background:radial-gradient(circle,rgba(24,184,20,0.07) 0%,transparent 65%);
            border-radius:50%;pointer-events:none;z-index:0;animation:b2 22s ease-in-out infinite alternate}
        @keyframes b1{from{transform:translate(0,0)}to{transform:translate(40px,30px)}}
        @keyframes b2{from{transform:translate(0,0)}to{transform:translate(-30px,-20px)}}

        .wrapper{width:100%;max-width:520px;position:relative;z-index:1;animation:fadeUp 0.5s ease both}
        @keyframes fadeUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}

        .card{background:var(--card);border:1px solid var(--border);border-radius:var(--r);
            box-shadow:0 10px 48px rgba(0,0,0,0.10);backdrop-filter:blur(16px);overflow:hidden}

        .card-header{padding:28px 36px 22px;border-bottom:1px solid var(--border);
            display:flex;align-items:center;justify-content:space-between}
        .header-left{display:flex;align-items:center;gap:14px}
        .header-icon{width:46px;height:46px;border-radius:13px;flex-shrink:0;
            background:linear-gradient(135deg,var(--blue),var(--blue-lt));
            display:flex;align-items:center;justify-content:center;
            font-size:19px;color:#fff;box-shadow:0 4px 16px var(--blue-glow)}
        .header-title{font-family:'Sora',sans-serif;font-size:18px;font-weight:700;color:var(--blue)}
        .header-sub{font-size:12px;color:var(--tm);margin-top:2px}
        .header-logo img{height:36px;width:auto;object-fit:contain}

        .id-badge{display:inline-flex;align-items:center;gap:8px;
            background:rgba(25,135,194,0.09);border:1px solid rgba(25,135,194,0.20);
            border-radius:50px;padding:6px 14px;font-size:13px;font-weight:600;color:var(--blue);margin-bottom:22px}

        .db-warn{display:flex;align-items:center;gap:10px;
            background:rgba(217,119,6,0.10);border:1px solid rgba(217,119,6,0.25);
            border-radius:var(--rs);padding:12px 16px;font-size:13px;color:#92400e;margin-bottom:20px}
        .db-warn i{color:var(--amber);font-size:16px;flex-shrink:0}

        .card-body{padding:28px 36px}
        .sec-label{font-size:10px;font-weight:700;letter-spacing:1.8px;text-transform:uppercase;color:var(--blue);margin-bottom:14px}

        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px}
        .form-grid.full{grid-template-columns:1fr}
        .form-group{display:flex;flex-direction:column;gap:5px}
        .form-label{font-size:11.5px;font-weight:600;color:var(--t2);letter-spacing:0.2px}
        .input-wrap{position:relative}
        .input-icon{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--tm);font-size:13px;pointer-events:none}
        .form-control{width:100%;padding:11px 13px 11px 38px;background:rgba(255,255,255,0.80);
            border:1px solid var(--border);border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;font-size:13.5px;color:var(--t1);outline:none;transition:all 0.2s}
        .form-control:focus{border-color:var(--bfocus);box-shadow:0 0 0 3px rgba(25,135,194,0.12);background:#fff}
        .form-control::placeholder{color:var(--tm)}

        .form-select{width:100%;padding:11px 38px 11px 38px;background:rgba(255,255,255,0.80);
            border:1px solid var(--border);border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;font-size:13.5px;color:var(--t1);outline:none;transition:all 0.2s;appearance:none;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%239aa3b0' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14L2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat:no-repeat;background-position:right 14px center}
        .form-select:focus{border-color:var(--bfocus);box-shadow:0 0 0 3px rgba(25,135,194,0.12)}
        .select-active  {border-color:rgba(24,184,20,0.45)!important;color:var(--green)!important}
        .select-inactive{border-color:rgba(229,62,62,0.35)!important;color:var(--danger)!important}

        .divider{height:1px;background:var(--border);margin:20px 0}

        .btn-row{display:flex;flex-direction:column;gap:10px}
        .btn-submit{width:100%;padding:13px;
            background:linear-gradient(135deg,var(--blue),var(--blue-lt));
            color:#fff;border:none;border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;font-size:14px;font-weight:700;
            cursor:pointer;transition:all 0.25s;box-shadow:0 4px 18px var(--blue-glow);
            display:flex;align-items:center;justify-content:center;gap:9px}
        .btn-submit:hover{transform:translateY(-2px);box-shadow:0 8px 26px var(--blue-glow)}
        .btn-cancel{width:100%;padding:13px;background:rgba(0,0,0,0.05);color:var(--t2);
            border:1px solid var(--border);border-radius:var(--rs);
            font-family:'DM Sans',sans-serif;font-size:14px;font-weight:600;
            cursor:pointer;transition:all 0.2s;display:flex;align-items:center;justify-content:center;gap:9px;text-decoration:none}
        .btn-cancel:hover{background:rgba(0,0,0,0.09);color:var(--t2)}

        ::-webkit-scrollbar{width:5px}
        ::-webkit-scrollbar-track{background:#eef0f5}
        ::-webkit-scrollbar-thumb{background:#c8d0dc;border-radius:10px}

        @media(max-width:540px){
            .form-grid{grid-template-columns:1fr}
            .card-header,.card-body{padding-left:22px;padding-right:22px}
        }
    </style>
</head>
<body>

<div class="wrapper">
    <div class="card">

        <!-- Header -->
        <div class="card-header">
            <div class="header-left">
                <div class="header-icon"><i class="fas fa-user-pen"></i></div>
                <div>
                    <div class="header-title">Editar usuario</div>
                    <div class="header-sub">Modifica los datos del residente</div>
                </div>
            </div>
            <div class="header-logo">
                <img src="img/LT1.png" alt="Logisterra">
            </div>
        </div>

        <!-- Body -->
        <div class="card-body">

            <?php if (!$db_ok): ?>
            <div class="db-warn">
                <i class="fas fa-triangle-exclamation"></i>
                <div><strong>Sin conexión a base de datos.</strong> Configura <code>config/dbsec.php</code>.</div>
            </div>
            <?php endif; ?>

            <?php if ($Id): ?>
            <div class="id-badge">
                <i class="fas fa-fingerprint"></i>
                Editando usuario ID: <strong><?php echo htmlspecialchars($Id); ?></strong>
            </div>
            <?php endif; ?>

            <form action="edit.php?Id=<?php echo htmlspecialchars($Id); ?>" method="POST" id="editForm">
                <input type="hidden" name="Id"     value="<?php echo htmlspecialchars($Id); ?>">
                <input type="hidden" name="update" value="1">

                <div class="sec-label">Datos del residente</div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nombre</label>
                        <div class="input-wrap">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="Nombre" class="form-control"
                                   value="<?php echo htmlspecialchars($Nombre); ?>" required placeholder="Nombre completo">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Correo</label>
                        <div class="input-wrap">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="text" name="Correo" class="form-control"
                                   value="<?php echo htmlspecialchars($Correo); ?>" placeholder="correo@ejemplo.com">
                        </div>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Dirección</label>
                        <div class="input-wrap">
                            <i class="fas fa-location-dot input-icon"></i>
                            <input type="text" name="Direccion" class="form-control"
                                   value="<?php echo htmlspecialchars($Direccion); ?>" placeholder="Calle y número">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Residencial</label>
                        <div class="input-wrap">
                            <i class="fas fa-building input-icon"></i>
                            <input type="text" name="Residencial" class="form-control"
                                   value="<?php echo htmlspecialchars($Residencial); ?>" placeholder="Nombre del residencial">
                        </div>
                    </div>
                </div>

                <div class="form-grid full" style="margin-bottom:14px">
                    <div class="form-group">
                        <label class="form-label">Tarjeta virtual</label>
                        <div class="input-wrap">
                            <i class="fas fa-id-card input-icon"></i>
                            <input type="text" name="Tarjeta" class="form-control"
                                   value="<?php echo htmlspecialchars($Tarjeta); ?>" placeholder="Código de tarjeta">
                        </div>
                    </div>
                </div>

                <div class="form-grid full" style="margin-bottom:14px">
                    <div class="form-group">
                        <label class="form-label">Tarjeta RFID</label>
                        <div class="input-wrap">
                            <i class="fas fa-id-card input-icon"></i>
                            <input type="text" name="Rfid" class="form-control"
                                   value="<?php echo htmlspecialchars($Rfid); ?>" placeholder="Tarjeta RFID">
                        </div>
                    </div>
                </div>

                <div class="divider"></div>

                <div class="sec-label">Estado del usuario</div>
                <div class="form-group" style="margin-bottom:24px">
                    <label class="form-label">Status</label>
                    <div class="input-wrap">
                        <i class="fas fa-circle-dot input-icon"></i>
                        <select name="Status" id="statusSelect" class="form-select"
                                onchange="updateSelectStyle(this)">
                            <option value="">Seleccione un status</option>
                            <option value="activo"    <?php echo ($Status === 'activo')    ? 'selected' : ''; ?>>Activo</option>
                            <option value="No activo" <?php echo ($Status === 'No activo') ? 'selected' : ''; ?>>No activo</option>
                        </select>
                    </div>
                </div>

                <div class="btn-row">
                    <button type="submit" class="btn-submit" id="guardar-btn">
                        <i class="fas fa-floppy-disk"></i> Guardar cambios
                    </button>
                    <a href="add.php" class="btn-cancel">
                        <i class="fas fa-arrow-left"></i> Volver a agregar usuarios
                    </a>
                </div>

            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
function updateSelectStyle(sel) {
    sel.className = 'form-select';
    if (sel.value === 'activo')    sel.classList.add('select-active');
    if (sel.value === 'No activo') sel.classList.add('select-inactive');
}
updateSelectStyle(document.getElementById('statusSelect'));

document.getElementById('guardar-btn').addEventListener('click', function(e) {
    e.preventDefault();
    const status = document.getElementById('statusSelect').value;
    if (!status) {
        Swal.fire({ icon:'warning', title:'Selecciona un status',
            text:'Por favor selecciona Activo o No activo antes de guardar.',
            confirmButtonColor:'#1987C2' });
        return;
    }
    Swal.fire({
        icon:'question', title:'¿Guardar cambios?',
        html:`Se actualizará el status a <strong>${status}</strong>.`,
        showCancelButton:true,
        confirmButtonText:'<i class="fas fa-floppy-disk"></i> Guardar',
        cancelButtonText:'Cancelar',
        confirmButtonColor:'#1987C2', cancelButtonColor:'#e2e8f0',
    }).then(result => {
        if (result.isConfirmed) document.getElementById('editForm').submit();
    });
});

/* ── Flash messages ── */
<?php if (!empty($flash_msg)): ?>
document.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
        icon: '<?php echo $flash_type; ?>',
        title: '<?php echo $flash_type === "success" ? "¡Listo!" : "Error"; ?>',
        text: '<?php echo $flash_msg; ?>',
        confirmButtonColor: '#1987C2',
        timer: 3000, timerProgressBar: true
    });
});
<?php endif; ?>
</script>

</body>
</html>
