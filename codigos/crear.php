<?php
    // Requerir el archivo de conexión a la base de datos
    require_once(__DIR__ . '/conexion.inc');

    
    session_start();

    // Comprueba que el usuario este autenticado
    if ($_SESSION["autenticado"] != "SI") {
        header("Location: index.php");
        exit();
    }
    
    // Obtenemos el ID de la carpeta padre actual desde la sesión (establecido en carpetas.php)
    $carpeta_padre_id = $_SESSION['carpeta_actual_id']; 
    
    $Accion_Formulario = $_SERVER['PHP_SELF'];
    
    if (isset($_POST["OC_Aceptar"]) && $_POST["OC_Aceptar"] == "frmCrearCarpeta" && isset($_POST['txtNombreCarpeta'])) {
        
        $nombre_carpeta = str_replace(' ','_',trim($_POST['txtNombreCarpeta'])); // Nombre de la carpeta, sin espacios
        $usuario_id     = $_SESSION["usuario"];

        // ----------------------------------------------------------------------
        // LÓGICA DE INSERCIÓN EN LA BASE DE DATOS (es_carpeta = TRUE)
        // ----------------------------------------------------------------------
        
        if ($carpeta_padre_id === NULL) {
             // Caso RAIZ: carpeta_padre_id es NULL
             $AuxSql = "
                 INSERT INTO archivos 
                 (usuario_id, nombre, comentario, mime_type, peso_bytes, es_carpeta, carpeta_padre_id, data) 
                 VALUES (?, ?, '', '', 0, TRUE, NULL, NULL)
             ";
             if ($stmt = mysqli_prepare($conx, $AuxSql)) {
                  // Tipos: s (usuario), s (nombre)
                  mysqli_stmt_bind_param($stmt, "ss", $usuario_id, $nombre_carpeta);
             } else {
                 die('Error al preparar la consulta con NULL: ' . mysqli_error($conx));
             }
        } else {
              // Caso subcarpeta: carpeta_padre_id es INT
              $AuxSql = "
                 INSERT INTO archivos 
                 (usuario_id, nombre, comentario, mime_type, peso_bytes, es_carpeta, carpeta_padre_id, data) 
                 VALUES (?, ?, '', '', 0, TRUE, ?, NULL)
             ";
             if ($stmt = mysqli_prepare($conx, $AuxSql)) {
                 // Tipos: s (usuario), s (nombre), i (carpeta_padre_id)
                 mysqli_stmt_bind_param($stmt, "ssi", $usuario_id, $nombre_carpeta, $carpeta_padre_id);
             } else {
                 die('Error al preparar la consulta con ID: ' . mysqli_error($conx));
             }
        }
        
        if (mysqli_stmt_execute($stmt)) {
            // Redirigir a la vista de carpetas actual
            header("Location:../carpetas.php" . ($carpeta_padre_id !== NULL ? "?id_padre=" . $carpeta_padre_id : ""));
            exit();
        } else {
            // Manejo de errores
            echo '<h4 style="color:red">Error al crear la carpeta en la base de datos: ' . mysqli_error($conx) . '</h4>';
        }
        mysqli_stmt_close($stmt);
    }
?>
<!doctype html>
<html>
<head>
    <?php include_once('../partes/encabe.inc'); ?>
    <title>Crear Carpeta</title>
</head>
<body class="container cuerpo">
    <header class="row">
        <div class="row">
            <div class="col-lg-6 col-sm-6">
                <img  src="imagenes/encabe.png" alt="logo institucional" width="100%">
            </div>
        </div>
        <div class="row">
            <?php include_once('../partes/menu.inc'); ?>
        </div>
        <br />
    </header>

    <main class="row">
        <div class="panel panel-primary datos1">
            <div class="panel-heading">
                <strong>Crear Carpeta</strong>
            </div>
            <div class="panel-body">
                <form action="<?php echo $Accion_Formulario; ?>" method="post" name="frmCrearCarpeta">
                    <fieldset>
                        <label><strong>Nombre de la Carpeta</strong></label>
                        <input name="txtNombreCarpeta" type="text" id="txtNombreCarpeta" size="40" required/>
                        <input type="submit" name="Submit" value="Crear" />
                    </fieldset>
                    <input type="hidden" name="OC_Aceptar" value="frmCrearCarpeta" />
                </form>
            </div>
        </div>
    </main>

    <footer class="row">

    </footer>
    <?php include_once('../partes/final.inc'); ?>
</body>
</html>