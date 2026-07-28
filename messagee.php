<?php
// Iniciar sesión y configuración de errores
session_start();
require_once '/var/www/html/subdominios_a_url.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
date_default_timezone_set("America/Mexico_City");

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

// Configuración de la base de datos
$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Obtener ID y nombre del usuario logueado
$user_id = $_SESSION['Id'];
$sql_usuario = "SELECT nombre,subdominio FROM administrador WHERE Id = ?";
$stmt = $conn->prepare($sql_usuario);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_usuario = $stmt->get_result();

if ($result_usuario->num_rows == 0) {
    die("Usuario no encontrado");
}

$row_usuario = $result_usuario->fetch_assoc();
$nombre_usuario = $row_usuario['nombre'];
$subdominio = $row_usuario['subdominio'];
$_SESSION['nombre_usuario'] = $nombre_usuario; // Guardar en sesión
$_SESSION['subdominio'] = $subdominio;
// Consulta de usuarios para envío individual
$sql_usuarios = "SELECT Id, nombre FROM usuarios";
$result_usuarios = $conn->query($sql_usuarios);

?>
<!DOCTYPE html>

<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Enviar mensaje</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="img/escsinfon.png" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Roboto:wght@500;700&display=swap" rel="stylesheet"> 
    
    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="lib/tempusdominus/css/tempusdominus-bootstrap-4.min.css" rel="stylesheet" />

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
    
    <style>
     .parallax-section {
    /* Define the background image */
    background-color:black;
    
    /* Set the height of the parallax container */
    height: 100vh;
    
    /* Create the parallax effect */
    background-attachment: fixed;
    background-position: center;
    background-repeat: no-repeat;
    background-size: cover;
}
.custom-button:hover {
    border-color: #1987C2; /* Color del borde cuando pasas el mouse (cambia a tu preferencia) */
    background-color: #e0f7fa; /* Cambia el color de fondo también si lo deseas */
}

   
        .nav-item.nav-link:hover {
            color: #1987C2 !important; /* Cambia el color de las letras al pasar el mouse */
        }

        .nav-item.nav-link:hover i {
            color: #24da1e !important; /* Cambia el color del ícono al pasar el mouse */
            
        }
    
body {
        font-family: 'Roboto', sans-serif !important;
    }
 .custom-title  {
            font-family: 'Arial', sans-serif; /* Cambia la fuente */
            color: #1987C2; /* Cambia el color del texto */
            font-size: 24px; /* Cambia el tamaño de la fuente */
        }

        .custom-title i {
            color: #24da1e; /* Cambia el color del icono */
            margin-right: 10px; /* Añade espacio entre el icono y el texto */
        }
       tbody tr {
            color: #D6D6D6; 
        }
        label {
            color: #D6D6D6; 
        }
    </style> 
 
    <script>
        function toggleUsuarioSelection(value) {
            document.getElementById('usuarioSelect').style.display = (value === 'individual') ? 'block' : 'none';
        }
    </script>   
</head>

<body>
    <div class="container-fluid position-relative d-flex p-0">
        <!-- Spinner Start -->
        <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="sr-only">Loading...</span>
            </div>
        </div>
        <!-- Spinner End -->


        <!-- Sidebar Start -->
        <div class="sidebar pe-4 pb-3">
            <nav class="navbar bg-secondary navbar-dark">
                <a href="" class="navbar-brand mx-4 mb-3">
                    <h3 class="custom-title mt-4 ms-2 mb-5"><i class="fa fa-comment me-2"></i>Enviar<br>mensaje</h3>
                </a>
                <div class="d-flex align-items-center ms-4 mb-4 ">
                    <div class="position-relative">
                       
                    </div>
                    <div class="ms-3 mb-5">
    <h6 class="mb-0">Bienvenido, <?php echo htmlspecialchars($nombre_usuario); ?></h6>
</div>

                    <div class="ms-3 mb-5">
                        <h6 class="mb-0"></h6>
                        <span></span>
                    </div>
                </div>
                <div class="navbar-nav w-100">
                    <!--a href="index.html" class="nav-item nav-link active"><i class="fa fa-tachometer-alt me-2"></i>Dashboard</a-->
                    <div class="nav-item dropdown">
                        <!--a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown"><i class="fa fa-laptop me-2"></i>Elements</a-->
                       
                    </div>
                    <a href="<?php echo generar_url('dashboard.php'); ?>" class="nav-item nav-link" style="color: #D6D6D6;" value="Regresar"><i class="fas fa-home me-2"></i>Inicio</a>
                    <a href="<?php echo generar_url('logout.php'); ?>" class="nav-item nav-link" style="color: #D6D6D6;"><i class="fas fa-sign-out-alt me-2"></i>Cerrar sesión</a>
                   
                </div>
            </nav>
        </div>
        <!-- Sidebar End -->


        <!-- Content Start -->
        <div class="content">
            <!-- Navbar Start -->
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">
                <a href="#" class="sidebar-toggler flex-shrink-0 mb-3"style="margin-top: 7px;">
                    <i class="fa fa-arrow-left"style="color: #24da1e;"></i>
                </a>
                <p class="ms-3"style="margin-top: 7px">Pantalla completa</p>
            </nav>
            <!-- Navbar End -->
            
<!-- Parallax -->
           <div class="container-fluid pt-4 px-4 parallax-section">
    <div class="row vh-100 bg-secondary rounded align-items-top justify-content-center mx-0">
        <div class="col-md-12 text-center">
           
            
            <div class="container mt-5">
                <h3 class="mb-5">Enviar Mensaje</h3>
<form method="POST">
    <div class="form-group mb-3">
        <textarea class="form-control" id="mensaje" name="mensaje" rows="4" required placeholder="Escriba el mensaje a enviar"></textarea>
    </div>

    <div class="container mt-4 d-flex justify-content-center">
        <div>
            <div class="form-group" style="width: 400px;">
                <label class="form-label mb-2">Este mensaje se enviará a todos los residentes</label>
                <!--select class="form-select mb-4" name="tipo_envio" id="tipo_envio" onchange="toggleUsuarioSelection(this.value)" required-->
                    <input type="hidden" name="tipo_envio" value="todos">

                    <!--option value="todos">A Todos</option>
                    <option value="individual">Individual</option>
                </select-->
            </div>

            <div class="form-group mb-5" style="width: 400px; display: none;" id="usuarioSelect">
                <label for="usuario_id" class="form-label">Seleccionar Usuario:</label>
                <select class="form-select" name="usuario_id" id="usuario_id">
                   <?php if ($result_usuarios && $result_usuarios->num_rows > 0): ?>
    <?php while ($row = $result_usuarios->fetch_assoc()) : ?>
        <option value="<?php echo $row['Id']; ?>"><?php echo $row['nombre']; ?></option>
    <?php endwhile; ?>
<?php else: ?>
    <option value="">No hay usuarios</option>
<?php endif; ?>echo "<pre>";
print_r($postData);
echo "</pre>";

                </select>
            </div>

            <button type="submit" name="enviar" class="btn btn-outline-info mt-2" style="width: 400px;">Enviar Mensaje</button>
        </div>
    </div>
</form>

<script>

function toggleUsuarioSelection(value) {
    var usuarioSelect = document.getElementById("usuarioSelect");
    usuarioSelect.style.display = value === "individual" ? "block" : "none";
}
</script>

<?php
$nombre_usuario = isset($_SESSION['nombre_usuario']) ? $_SESSION['nombre_usuario'] : '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['enviar'])) {
    $mensaje = $_POST['mensaje'];
    $tipo_envio = $_POST['tipo_envio'];
    $fecha_vencimiento = date('Y-m-d H:i:s', strtotime('+1 days'));
    $fecha = date('Y-m-d H:i:s');
    $subdominio = isset($_SESSION["subdominio"]) ? $_SESSION["subdominio"] : "";

    // Crear los datos para enviar al endpoint Flask
    $postData = [
        'mensaje' => $mensaje,
        'tipo_envio' => $tipo_envio,
        'fecha_vencimiento' => $fecha_vencimiento,
        'remitente' => $nombre_usuario,
        'fecha' => $fecha,
        'subdominio' => $subdominio,

    ];
echo $subdominio;
     //Imprimir los datos enviados para verificar
        echo "<pre>";
        print_r($postData);
        echo "</pre>";

    if ($tipo_envio === 'individual') {
        $postData['usuario_id'] = $_POST['usuario_id'];
    }

    // 281 Enviar solicitud POST a la API Flask
    $ch = curl_init("https://apinotificaciones$subdominio.logisterra.com.mx/enviar_mensaje"); 
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    
    if (curl_errno($ch)) {
        $error_msg = curl_error($ch);
        echo "<script>alert('Error al enviar mensaje: $error_msg');</script>";
    } else {
         // Validar respuesta
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($http_code == 200) {
            echo "<script>alert('Mensaje enviado correctamente.');</script>";
        } else {
            echo "<script>alert('Error al enviar mensaje. Código: $http_code');</script>";
            // Mostrar respuesta del servidor para debugging
            echo "<pre>Respuesta del servidor: " . htmlspecialchars($response) . "</pre>";
        }
    }
    curl_close($ch);
}

// Cerrar conexión
$conn->close();
?>

</div>
            
        </div>
    </div>
</div>

            <!-- Footer Start -->
             <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded-top p-4">
                    <div class="row">
                        <div class="col-12 col-md-12 text-center text-sm-start">
                            <a href="#"><center>www.logisterra.com.mx</center></a> 
                        </div>
                        <div class="col-12 col-sm-6 text-center text-sm-end">
                           
                        </div>
                    </div>
                </div>
            </div>
            <!-- Footer End -->
        </div>
        <!-- Content End -->


        <!-- Back to Top -->
        <a href="#" class="btn btn-lg btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/chart/chart.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="lib/tempusdominus/js/moment.min.js"></script>
    <script src="lib/tempusdominus/js/moment-timezone.min.js"></script>
    <script src="lib/tempusdominus/js/tempusdominus-bootstrap-4.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
    
    
    
</body>
<?php ob_end_flush(); ?>

</html>
