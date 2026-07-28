<!DOCTYPE html>
<?php
include 'config/dbsec.php';

?>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Login</title>
    <link rel="stylesheet" href="estilos.css"> <!-- Archivo CSS para estilos -->
<style>
    h1 {
	text-align: center;
}

form {
	width: 50%;
	margin: 0 auto;
}

label {
	display: block;
	margin-top: 10px;
}

input[type="text"], input[type="email"], input[type="password"] {
	width: 100%;
	padding: 10px;
	border: 1px solid #ccc;
	border-radius: 4px;
	margin-top: 5px;
	margin-bottom: 10px;
}

input[type="submit"] {
	background-color: #4CAF50;
	color: white;
	padding: 10px 20px;
	border: none;
	border-radius: 4px;
	cursor: pointer;
}

input[type="submit"]:hover {
	background-color: #45a049;
}

</style>
<?php
    // Conexión a la base de datos
    $servername = "localhost";
    $username = "dsmd";
    $password = "18857azul";
    $dbname = "registro";

    $conn = mysqli_connect($servername, $username, $password, $dbname);

    // Verificar conexión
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
	   // $sql = "SELECT * FROM administrador WHERE correo='$correo' AND password='$password'";
            $sql = "SELECT * FROM administrador WHERE correo='$correo',direccion='$direccion', password='$password' AND celular='$celular'";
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
    
    // Procesamiento del formulario de registro
    if(isset($_POST['Registro2'])) {
        $nombre = $_POST['nombre'];
        $direccion = $_POST['direccion'];
        $correo = $_POST['correo'];
        $celular = $_POST['celular'];
        $password = $_POST['password'];
        $codigo_ingresado = isset($_POST['codigo']) ? $_POST['codigo'] : null; // Corrección aquí

        if ($codigo_ingresado === null) {
            echo "<script>alert('Debe ingresar un código de autorización.')</script>";
        } else {
            // Verificar si el usuario ya está registrado como administrador
            $sql_check_admin = "SELECT * FROM administrador WHERE correo='$correo'";
            $result_check_admin = mysqli_query($conn, $sql_check_admin);

            if(mysqli_num_rows($result_check_admin) > 0) {
                echo "<script>alert('Este usuario ya está registrado como administrador.')</script>";
            } else {
                // Verificar si el código ingresado es válido
                $sql_check_codigo = "SELECT * FROM codigoregistro WHERE codigo='$codigo_ingresado' AND NOW() <= fecha_expiracion";
                $result_check_codigo = mysqli_query($conn, $sql_check_codigo);

                if(mysqli_num_rows($result_check_codigo) > 0) {
                    // Código válido, registrar administrador
                    $sql_insert_admin = "INSERT INTO administrador (nombre, direccion, correo, celular, password) VALUES ('$nombre', '$direccion', '$correo', '$celular', '$password')";
                    
                    if(mysqli_query($conn, $sql_insert_admin)) {
                        // Eliminar el código usado
                        $sql_delete_codigo = "DELETE FROM codigoregistro WHERE codigo='$codigo_ingresado'";
                        mysqli_query($conn, $sql_delete_codigo);

                        header("Location: start.php");
                        exit();
                    } else {
                        echo "<script>alert('Error al registrar el administrador.')</script>";
                    }
                } else {
                    echo "<script>alert('Código inválido o expirado. Solicite un nuevo código al proveedor de servicios.')</script>";
                }
            }
        }
    }

    mysqli_close($conn);
?>



	<h1>Registro de Administrador</h1>
        <!--form action="login.php" method="post"-->
	<form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
      
                       <input type="text" name="nombre" placeholder=" Nombre" autofocus="" required><br>
                       <input type="text" name="direccion" placeholder=" Direccion" autofocus="" required><br>
                       <input type="text" name="correo" placeholder="Correo" autofocus="" required><br>
                       <input type="text" name="celular" placeholder="Celular" autofocus="" required><br>
                        <input type="text" name="password" placeholder=" Password" autofocus="" required><br>                  
                      <input type="text" name="codigo" placeholder="Código de acceso" required>
                        <input type="submit" name="Registro2" value="Registrarse">
                      <input type="submit" name="buscar" class="btn btn-primary btn-block" value="Salir" onclick="window.open('start.php');"/>             
</form>
</body>
</html>
