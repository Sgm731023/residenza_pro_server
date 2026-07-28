<?php
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['Id'])) {
    // Si no ha iniciado sesión, redirigir a start.php
    header("Location: start.php");
    exit();
}

ini_set("include_path", '/home4/sergio27/php:' . ini_get("include_path") );

$servername = "localhost";
$username = "sergio27_dsmd";
$password = "18857Logisterr@";
$dbname = "sergio27_registro";

// Conexión segura a la base de datos
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

?>
<!DOCTYPE html>
<html lang="es">
  
<head>
    <script src="blog/consulta_app.js"></script>
    <meta charset="UTF-8">
    <style>
.switchBtn {
    position: relative;
    display: inline-block;
    width: 31px;
    height: 17px;
    
    
}
.switchBtn input {display:none;}
.slide {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #8CE196;
    -webkit-transition: .4s;
    transition: .4s;
    padding: 8px;
    color: #fff;
    content: "";
}
.slide:before {
    position: absolute;
    content: "";
    height: 13px;
    width: 13px;
    left: 15px;
    bottom: 2px;
    background-color: whitesmoke; 
    -webkit-transition: .4s;
    transition: .4s;
}
input:checked + .slide {
    background-color: #ccc;
    padding-left: 20px;
    
}
input:focus + .slide {
    box-shadow: 0 0 1px #01aeed;
    
}
input:checked + .slide:before {
    -webkit-transform: translateX(26px);
    -ms-transform: translateX(26px);
    transform: translateX(23px);
    left: -20px;
   
}
.slide.round {
    border-radius: 34px;
   
}
.slide.round:before {
    border-radius: 50%;
     
}

     /* define un tamaño de fuente menor para toda la tabla */
    table {
        font-size: 0.8rem;
    }
    
    /* define un tamaño de fuente menor solo para el encabezado de la tabla */
    thead {
        font-size: 0.8rem;
    }
    
    /* define un tamaño de fuente menor solo para el cuerpo de la tabla */
    tbody {
        font-size: 0.8rem;
    }
    
    /* define un tamaño de fuente menor para todas las filas */
    tr {
        font-size: 0.8rem;
    }
    
    /* define un tamaño de fuente menor para todas las celdas */
    td {
        font-size: 0.8rem;
    }
    table {
  margin: auto;
  text-align: center;
}
thead {
  background-color: #E99002; /* Define el color de fondo del encabezado */
  color: #000; /* Define el color de texto del encabezado */
}
</style>
<meta charset="UTF-8">
  <title></title>
  <meta name="viewport" content="width=device-width,user-scalable=no,initial-scale=1.0,minimum-scale=1.0">
   
</head>
<body>

 <?php
 
 
 include('includes/header.php'); ?>
    <!--?php include('includes/header.php'); ?-->
 <style>
    #scroll{
        border:1px solid;
        height:100px;
        width:300px;
        overflow-y:scroll;
        overflow-x:hidden;
    }
    </style>
    
 <script type="text/javascript"> 
function confirmdelete()
{
    var respuesta=confirm("Esta seguro de borrar este usuario?");
    if (respuesta == true)
        {
        return true;
    }
    else
        {
        return false;
    }
}

</script>
 
        <main class="container-fluid">
            <br>
            <div class="row">
               
                    <div class="col-md-2">
                       
        
                        <div class="card card-body">
                      
                      
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        
        <!--div class="form-group">
            
            <input type="text" name="nombre" class="form-control" placeholder="Nombre" autofocus="Nombre">
    
        </div-->

         <!--div class="form-group">
      <input type="text" name="correo" class="form-control" placeholder="Correo">
       </div-->
 
      <!--button class="btn btn-primary btn-block"  type="submit" value="Consultar" name="enviar" >Buscar</button--> 
      <!--button class="btn btn-primary  btn-block"  type="submit" value="Nueva consulta" name="btn1" >Nueva busqueda</button-->
      <!--input type="submit" name="mostrar" class="btn btn-primary btn-block" value="Mostrar todo"--> 
     
       <a href="http://localhost:8000/web/dashboard.php" class="btn btn-warning  btn-block" value="Regresar" name="agregar">Inicio</a> 
                        
                        </form>
                        </div>
  
                    </div>
                
                
                <div class="col-md-10">
                    <table class="table table-bordered">
                        <thead>
                             <tr>
              <th><center>Id</center></th> 
              <th><center>Nombre</center></th>
              <th><center>Dirección</center></th>     
              <th><center>Correo</center></th>
              <th><center>Celular</center></th>
                     
                    
              
                
                    </tr>
                        </thead>
 
                        <tbody>      
         <?php



?>
                            
 <?php
            $sql = "";
            if(isset($_POST['enviar'])){
                //Mostrar la búsqueda
                $sql = "";
                if(empty($_POST['nombre']) && empty($_POST['correo'])){
                    echo"<script language='JavaScript'>
                            alert('Ingresa el nombre o dirección');
                            location.assign('buscar.php');
                            </script>";
                } 
                else {
                    if(empty($_POST['nombre'])){
                        $correo = $_POST['correo'];
                        $sql = "SELECT * FROM usuarios WHERE correo='".$correo."'";
                    }
                    if(empty($_POST['correo'])){
                        $nombre = $_POST['nombre'];
                        $sql = "SELECT * FROM usuarios WHERE nombre LIKE '%".$nombre."%'";
                    }
                    
                    
                    if(!empty($_POST['nombre']) && !empty($_POST['correo']) && !empty($_POST['tarjeta'])){
                        $nombre = $_POST['nombre'];
                        $dirección = $_POST['correo'];
                        $tarjeta = $_POST['tarjeta'];
                         
                         $sql = "SELECT * FROM usuarios WHERE nombre LIKE '%".$nombre."%' AND correo='".$correo."' AND tarjeta='".$tarjeta."'AND dirección='".$dirección."'";

                    }
                }
            }
            //Ejecutar la consulta en la base de datos
            if(!empty($sql)){
            $result = mysqli_query($conn, $sql); 
            $result = mysqli_query($conn, $sql);
            if($result){
            // Mostrar los resultados en la tabla
            while($row = mysqli_fetch_assoc($result)){
                echo "<tr>";
                echo "<td>".$row['Id']."</td>";
                echo "<td>".$row['nombre']."</td>";
                echo "<td>".$row['dirección']."</td>";
                echo "<td>".$row['correo']."</td>";
                echo "<td>".$row['celular']."</td>";
                echo "</tr>";
                
            }
                  
    }
            }
            
            

 //if(isset($_POST['mostrar'])) { // Verifica si se ha presionado el botón "Mostrar todo"
    // Consulta para obtener todos los registros de la tabla 
    $sql = "SELECT * FROM clientes";
    $result = mysqli_query($conn, $sql);

    if($result){
        // Mostrar los resultados en la tabla
        while($row = mysqli_fetch_assoc($result)){
            
            
            
                    echo "<tr>";
                    echo "<td>".$row['Id']."</td>";
                    echo "<td>".$row['nombre']."</td>";
                    echo "<td>".$row['direccion']."</td>";
                    echo "<td>".$row['correo']."</td>";
                    echo "<td>".$row['celular']."</td>";
                           
                    echo "</tr>";
      
        }
        
    } else {
        echo "Error al obtener datos: " . mysqli_error($conn); // Mensaje de error
    }
//}





          ?>

  <?php

  ?>

             </tbody>
              </table> 
                </div>
                 </div> 
                 </main>
                
<br>
<br>
<br>
<br>
<br>
<br>
<br>
<br>
<br>
<br>
<br>
<br>
<br>
<br>
<br>
<br>

</body>
                </html>           
                


