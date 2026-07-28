<?php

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
	if(isset($_POST['loginweb'])) {
	    //Obtener los valores del formulario
	    $correo = $_POST['correo'];
	    $password = $_POST['password'];
	    
	    //Consulta SQL para verificar si el usuario existe
	    $sql = "SELECT * FROM clientes WHERE correo='$correo' AND password='$password'";
	    $result = mysqli_query($conn, $sql);
	    
	    //Verificar si la consulta arrojó resultados
	    if(mysqli_num_rows($result) > 0) {
	        //Inicio de sesión exitoso
	        //Redirigir al usuario a la página de inicio
	        header("Location: index.php");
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
    $correo = $_POST['correo'];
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
        $sql = "INSERT INTO clientes (nombre, correo, password) VALUES ('$nombre', '$correo', '$password')";
        
        if(mysqli_query($conn, $sql)) {
            //Registro exitoso
            //Redirigir al usuario a la página de inicio
            header("Location: loginweb.php");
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

<!-- Formulario de inicio de sesión -->
<!--h2>Iniciar sesión</h2>
<form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
    <label>Email:</label>
    <input type="correo" name="correo" required><br><br>
    
    <label>Contraseña:</label>
    <input type="password" name="password" required><br><br>
    
    <input type="submit" name="login" value="Iniciar sesión">
</form-->

<!-- Formulario de registro -->
<h2>Registrarse</h2>



<div class="body"></div>
		<div class="grad"></div>
		<div class="header">
			<div>digitall<span>cuuu</span></div>
		</div>
		<br>
		<div class="login">
				
                   <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
    
                       <input type="text" name="nombre" placeholder=" Nombre" autofocus="" required><br><br>
    

                       <input type="text" name="correo" placeholder="Correo" autofocus="" ><br>
                       <input type="password" name="password" placeholder="Contraseña" autofocus=""><br>
                      <input type="submit" name="register" value="Registrarse">
                      <input type="submit" name="buscar" class="btn btn-primary btn-block" value="Salir" onclick="window.open('index2.php');"/>
                      
</form>
                  
                    <style>
                        body{
	margin: 0;
	padding: 0;
	background: #fff;

	color: #fff;
	font-family: Arial;
	font-size: 12px;
}

.body{
	position: absolute;
	top: -20px;
	left: -20px;
	right: -40px;
	bottom: -40px;
	width: auto;
	height: auto;
	/*background-image: url(http://ginva.com/wp-content/uploads/2012/07/city-skyline-wallpapers-008.jpg);*/
	background-size: cover;
	-webkit-filter: blur(5px);
	z-index: 0;
}

.grad{
	position: absolute;
	top: -20px;
	left: -20px;
	right: -40px;
	bottom: -40px;
	width: auto;
	height: auto;
	background: -webkit-gradient(linear, left top, left bottom, color-stop(0%,rgba(0,0,0,0)), color-stop(100%,rgba(0,0,0,0.65))); /* Chrome,Safari4+ */
	z-index: 1;
	opacity: 0.7;
}

.header{
	position: absolute;
	top: calc(50% - 35px);
	left: calc(50% - 255px);
	z-index: 2;
}

.header div{
	float: left;
	color: #fff;
	font-family: 'Exo', MOONHOUSE;
	font-size: 35px;
	font-weight: 200;
}

.header div span{
	color: #5379fa !important;
}

.login{
	position: absolute;
	top: calc(50% - 75px);
	left: calc(50% - 50px);
	height: 150px;
	width: 350px;
	padding: 10px;
	z-index: 2;
}

.login input[type=text]{
	width: 250px;
	height: 30px;
	background: transparent;
	border: 1px solid rgba(255,255,255,0.6);
	border-radius: 2px;
	color: #fff;
	font-family: 'Exo', sans-serif;
	font-size: 16px;
	font-weight: 400;
	padding: 4px;
}


.login input[type=password]{
	width: 250px;
	height: 30px;
	background: transparent;
	border: 1px solid rgba(255,255,255,0.6);
	border-radius: 2px;
	color: #fff;
	font-family: 'Exo', sans-serif;
	font-size: 16px;
	font-weight: 400;
	padding: 4px;
	margin-top: 10px;
}

.login input[type=submit]{
	width: 251px;
	height: 35px;
	background: #fff;
	border: 1px solid #fff;
	cursor: pointer;
	border-radius: 2px;
	color: #a18d6c;
	font-family: 'Exo', sans-serif;
	font-size: 16px;
	font-weight: 400;
	padding: 6px;
	margin-top: 10px;
}

.login input[type=button]:hover{
	opacity: 0.8;
}

.login input[type=button]:active{
	opacity: 0.6;
}

.login input[type=text]:focus{
	outline: none;
	border: 1px solid rgba(255,255,255,0.9);
}

.login input[type=password]:focus{
	outline: none;
	border: 1px solid rgba(255,255,255,0.9);
}

.login input[type=button]:focus{
	outline: none;
}

::-webkit-input-placeholder{
   color: rgba(255,255,255,0.6);
}

::-moz-input-placeholder{
   color: rgba(255,255,255,0.6);
}
                    </style>                    
                    
                    
                    
                    
                    
                    <!--input type="text" placeholder="username" name="user"><br>
				<input type="password" placeholder="password" name="password"><br>
				<input type="button" value="Login"-->
		</div>
