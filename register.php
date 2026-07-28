<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Registro de usuarios</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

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
    
    <?php
	//Conexión a la base de datos
	$servername = "localhost";
	$username = "sergio27_dsmd";
	$password = "18857Logisterr@";
	$dbname = "sergio27_registro";

	$conn = mysqli_connect($servername, $username, $password, $dbname);

	//Verificar conexión
	if (!$conn) {
	    die("Conexión fallida: " . mysqli_connect_error());
	}

	//Procesamiento del formulario de inicio de sesión
	if(isset($_POST['login'])) {
	    //Obtener los valores del formulario
            $direccion = $_POST['direccion'];
	    $correo = $_POST['correo'];
	    $password = $_POST['password'];
	    $celular = $_POST['celular'];
	    //Consulta SQL para verificar si el usuario existe
	   // $sql = "SELECT * FROM clientes WHERE correo='$correo' AND password='$password'";
            $sql = "SELECT * FROM clientes WHERE correo='$correo',direccion='$direccion', password='$password' AND celular='$celular'";
	    $result = mysqli_query($conn, $sql);
	    
	    //Verificar si la consulta arrojó resultados
	    if(mysqli_num_rows($result) > 0) {
	        //Inicio de sesión exitoso
	        //Redirigir al usuario a la página de inicio
	        header("Location: start.php");
	        exit();
	    } else {
	        //Inicio de sesión fallido
	        //Mostrar un mensaje de error
	        $login_error = "Credenciales incorrectas. Intente de nuevo.";
	    }
	}

//Procesamiento del formulario de registro
if(isset($_POST['register'])) {
    //Obtener los valores del formulario
    $nombre = $_POST['nombre'];
    $direccion = $_POST['direccion'];
    $correo = $_POST['residencial'];
    $celular = $_POST['celular'];
    //$cargo = $_POST['cargo'];
    $password = $_POST['password'];
    
    
    //Consulta SQL para verificar si el correo ya está registrado
      $sql = "SELECT * FROM clientes WHERE correo='$correo'";
    $result = mysqli_query($conn, $sql);
    //Comprobación de errores en la consulta
if (!$result) {
    printf("Error en la consulta: %s\n", mysqli_error($conn));
    exit();
}
    //Verificar si la consulta arrojó resultados
    if(mysqli_num_rows($result) > 0) {
        //El correo ya está registrado
        //Mostrar un mensaje de error
        $register_error = "Este correo electrónico ya está registrado. Intente con otro.";
        echo "<script>alert('Este correo electrónico ya está registrado. Intente con otro.')</script>";

    } else {
        //El correo no está registrado
        //Consulta SQL para insertar el nuevo registro en la base de datos
        //$sql = "INSERT INTO clientes (nombre, correo, password) VALUES ('$nombre', '$correo', '$password')";
        $sql = "INSERT INTO clientes (nombre, direccion, residencial, subdominio, correo, celular, password,token_user) VALUES ('$nombre', '$direccion','$residencial','$subdominio','$correo', '$celular', '$password','$token_user')";
        if(mysqli_query($conn, $sql)) {
            //Registro exitoso
            //Redirigir al usuario a la página de inicio
            header("Location: start.php");
            exit();
        } else {
            //Registro fallido
            //Mostrar un mensaje de error
            $register_error = "Error al registrar al usuario. Intente de nuevo.";
        }
    }
}

	mysqli_close($conn);
?>
    <style>
        
.custom-button:hover {
    border-color: #1987C2; /* Color del borde cuando pasas el mouse (cambia a tu preferencia) */
    background-color: #e0f7fa; /* Cambia el color de fondo también si lo deseas */
}

   
        .nav-item.nav-link:hover {
            color: #1987C2 !important; /* Cambia el color de las letras al pasar el mouse */
        }

        .nav-item.nav-link:hover i {
            color: #198754 !important; /* Cambia el color del ícono al pasar el mouse */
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
        #custom-bg {
    background-color: #515151!important; /* Cambia a tu color preferido */
}
    </style> 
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


        <!-- Sign Up Start -->
        <div class="container-fluid">
            <div class="row h-100 align-items-center justify-content-center" style="min-height: 100vh; color:#D6D6D6;">
                <div class="col-12 col-sm-8 col-md-6 col-lg-5 col-xl-4">
                    <div id="custom-bg"class="rounded p-4 p-sm-5 my-4 mx-3">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <a href="" class="">
                                <h3 class="custom-title mt-4 ms-2 mb-2"><i class="fa fa-user-plus me-2"></i>Registro de<br>usuario</h3>
                            </a>
                            <h3></h3>
                        </div>
                        <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                        <div class="form-floating mb-3">
                            <input type="text" name="nombre" class="form-control" id="floatingText" style="margin-top:25px;"required placeholder="">
                            <label for="floatingText">Nombre</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="text" name="direccion" class="form-control" id="floatingInput" required placeholder="">
                            <label for="floatingInput">Direccion</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="text" name="correo" class="form-control" id="floatingPassword" required placeholder="">
                            <label for="floatingPassword">Correo</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="text" name="celular" class="form-control" id="floatingPassword" required placeholder=""> 
                            <label for="floatingPassword">Celular</label>
                        </div>
                        <div class="form-floating mb-5">
                            <input type="password" name="password" class="form-control" id="floatingPassword"required placeholder="">
                            <label for="Password">Password</label>
                        </div>
                      
                        <button type="submit" name="register" value="Registrarse" class="btn btn-info py-3 w-100 mb-4">Registrarse</button>
                        <p class="text-center mb-0">Ya tiene cuenta? <a href="loginweb.php" style="color:#24da1e;">Inicia sesion</a></p>
                    </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- Sign Up End -->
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

</html>
