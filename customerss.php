<?php
session_start();
require_once '/var/www/html/subdominios_a_url.php';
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

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['Id'])) {
    // Si no ha iniciado sesión, redirigir a start.php
    header("Location: start.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Lista de usuarios</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="img/escsinfon.png"rel="icon">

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
    background-color: black;
    
    /* Set the height of the parallax container */
    height: 100vh;
    
    /* Create the parallax effect */
    background-attachment: fixed;
    background-position: center;
    background-repeat: no-repeat;
    background-size: cover;
}


    </style> 
    
   
<style>
        

        thead th {
 
    color: #1987C2; /* Color del texto del encabezado */
    font-size: 14px;
}

        tr {
            cursor: pointer; /* Cambiar el cursor a mano al pasar el mouse sobre las filas */
        }

        tr:hover {
            background-color: graytext; /* Cambiar el color de fondo al pasar el mouse sobre una fila */
            color: whitesmoke;
        }

        .text-center {
            text-align: center; /* Centrar el texto en las celdas */
        }
         .resaltado {
            background-color: gray;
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
        .custom-button {
    border: transparent; /* Sin borde inicialmente */
    padding: 8px 16px; /* Añade algo de relleno al botón */
    background-color: transparent; /* Cambia esto si quieres un color de fondo específico */
    transition: border-color 0.3s ease; /* Suave transición */
    /*width: 227px;  */
} 
.custom-button:hover {
    border-color: #1987C2; /* Color del borde cuando pasas el mouse (cambia a tu preferencia) */
    background-color: dark; /* Cambia el color de fondo también si lo deseas */
}

   
        .nav-item.nav-link:hover {
            color: #1987C2 !important; /* Cambia el color de las letras al pasar el mouse */
        }

        .nav-item.nav-link:hover i {
            color: #24da1e !important; /* Cambia el color del ícono al pasar el mouse */
        }
        tbody tr {
            color: #D6D6D6; 
            font-size: 14px;
        }
    </style>    
</head>
<body>
    <div class="container-fluid position-relative d-flex p-0"> 
        <div class="sidebar pe-4 pb-3 ">
            <nav class="navbar bg-secondary navbar-dark">
                <a href="" class="navbar-brand mx-4 mb-3">
                    <h3 class="custom-title"><i class="fa fa-users  me-2"></i>Listado de <br> usuarios</h3>
                </a>
                <div class="d-flex align-items-center ms-4 mb-5">
                    <div class="position-relative">                       
                    </div>
                    <div class="ms-3" >
                        <h6 class="mb-0"></h6>
                        <span></span>
                    </div>
                </div>
                <div class="navbar-nav w-100 d-flex justify-content-end">
                  <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group mb-3">               
     </div>
       <a href="<?php echo generar_url('dashboard.php'); ?>" class="nav-item nav-link custom-button"style="width: 228px; text-align: left; color: #D6D6D6;" value="Regresar"><i class="fas fa-home me-2"></i>Inicio</a> 
       <a href="<?php echo generar_url('logout.php'); ?>" class="nav-item nav-link " style="color: #D6D6D6;"><i class="fas fa-sign-out-alt me-2"></i>Cerrar sesión</a>                
      <!--button type="button" class="nav-item nav-link custom-button" style="color: #D6D6D6;" onclick="exportTableToExcel('tableData')">
    <i class="fas fa-file-excel me-2"></i> Descargar Excel
</button-->

                  </form>
                    
                    <div class="nav-item dropdown">      
                    </div>    
                </div>
            </nav>
        </div>
        <div class="content">
            <!-- Navbar Start -->
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">              
                <a href="#" class="sidebar-toggler flex-shrink-0 mb-2 mt-2"style="margin-top: 15px;">
                    <i class="fa fa-arrow-left"style="color: #24da1e;"></i>
                </a>
                 <form onsubmit="buscarYResaltar(); return false;">
        <input class="form-control bg-dark border-0 ms-3" type="search" placeholder="Buscar" name="buscarNombre" id="buscarNombre">      
    </form>      
                
                <div class="nav-item  ms-auto ">
                        <a href="cambiar_password.php" class="nav-link custom-text-color" style="color: #24da1e;"><i class="fa fa-lock me-2"></i>Cambiar password</a>
                        
                    </div>
            </nav>           
           <div class="container-fluid pt-4 px-4 parallax-section">
    <div class="row bg-secondary rounded align-items-top justify-content-center mx-0">
        <div class="col-md-12 text-center">
                      <div class="col-12">
                        <div class="bg-secondary rounded h-100 p-4">
                            <h6 class="mb-4">Usuarios</h6>
                            <div class="table-responsive">
                                <table class="table" id="tableData">
                                    <thead>
                                        <tr>
                                            <th scope="col"class="text-center">Id</th>
                                            <th scope="col"class="text-center">Nombre</th>
                                            <th scope="col"class="text-center">Dirección</th>
                                            <th scope="col"class="text-center">Correo</th>
                                            <th scope="col"class="text-center">Celular</th> 
                                            <th scope="col"class="text-center">Tarjeta</th>
                                            <th scope="col"class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                     <?php
    $sql = "SELECT * FROM usuarios";
    $result = mysqli_query($conn, $sql);
    if ($result) {
      while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr ondblclick=\"redirectToUserDetails('" . $row['Id'] . "')\">";  // Agrega el evento de doble clic
        echo "<td class='text-center'>" . $row['Id'] . "</td>";
        echo "<td class='text-center'>" . $row['nombre'] . "</td>";
        echo "<td class='text-center'>" . $row['direccion'] . "</td>";
        echo "<td class='text-center'>" . $row['correo'] . "</td>";
        echo "<td class='text-center'>" . $row['celular'] . "</td>";
        echo "<td class='text-center'>" . $row['tarjeta'] . "</td>";
        echo "<td class='text-center'>" . $row['status'] . "</td>";
        echo "</tr>";
      }
    } else {
      echo "Error al obtener datos: " . mysqli_error($conn);
    } 
  ?> 
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
        </div>
    </div>
</div>                    
                </div>
            </div>  
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded-top p-4">
                    <div class="row">
                        <div class="col-12 col-sm-6 text-center text-sm-start">
                             <a href="#">www.digitallcuu.com</a>
                        </div>                     
                    </div>
                </div>
            </div>             
        <a href="#" class="btn btn-lg btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a>   
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/chart/chart.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="lib/tempusdominus/js/moment.min.js"></script>
    <script src="lib/tempusdominus/js/moment-timezone.min.js"></script>
    <script src="lib/tempusdominus/js/tempusdominus-bootstrap-4.min.js"></script>
    <script src="js/main.js"></script>
    
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.1/xlsx.full.min.js"></script>

<script>
  function redirectToUserDetails(userId) {
    // Redirige a una página con el ID del usuario como parámetro en la URL
    window.location.href = "resumen_user.php?id=" + userId;
  }
  function exportTableToExcel(tableId) {
        var wb = XLSX.utils.table_to_book(document.getElementById(tableId), {sheet: "Sheet 1"});
        XLSX.writeFile(wb, "datos.xlsx");
    }
</script>
<script>
        function buscarYResaltar() {
            // Obtén el valor del campo de búsqueda
            var input = document.getElementById("buscarNombre").value.toLowerCase();
            
            // Obtén todas las filas de la tabla
            var filas = document.querySelectorAll("table tbody tr");

            // Recorre cada fila y busca el texto
            filas.forEach(function(fila) {
                // Obtén las celdas de la fila
                var celdas = fila.getElementsByTagName("td");
                var encontrado = false;

                // Recorre cada celda para buscar el texto
                for (var i = 0; i < celdas.length - 1; i++) { // Excluye la última celda (acciones)
                    var celdaTexto = celdas[i].textContent.toLowerCase();
                    
                    if (celdaTexto.includes(input) && input !== "") {
                        // Si encuentra una coincidencia, resalta la fila
                        fila.classList.add("resaltado");
                        encontrado = true;
                    }
                }

                // Si no encuentra ninguna coincidencia, quita el resaltado
                if (!encontrado) {
                    fila.classList.remove("resaltado");
                }
            });
        }
    </script>
</body>
