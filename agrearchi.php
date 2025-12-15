<?php
    // Requerir el archivo de conexión a la base de datos
    require_once('codigos/conexion.inc'); 
    
    // Inicio la sesión
    session_start();

    // Comprueba que el usuario esté autenticado
    if ($_SESSION["autenticado"] != "SI") {
        header("Location: index.php");
        exit(); // fin del script
    }

    $Accion_Formulario = $_SERVER['PHP_SELF'];
    
    // El formulario también debe enviar el comentario
    if ((isset($_POST["OC_Aceptar"])) && ($_POST["OC_Aceptar"] == "frmArchi") && isset($_FILES['txtArchi']) && isset($_POST['txtComentario'])) {
        
        $nombre_archivo = str_replace(' ','_',$_FILES['txtArchi']['name']); // Reemplazar espacios
        $comentario     = substr(trim($_POST['txtComentario']), 0, 50); // Comentario de 50 caracteres
        $mime_type      = $_FILES['txtArchi']['type']; // Tipo MIME
        $peso_bytes     = $_FILES['txtArchi']['size']; // Tamaño
        $usuario_id     = $_SESSION["usuario"];
        $carpeta_padre  = $_SESSION['carpeta_actual_id']; // ID de la carpeta actual (NULL si es la raíz)

        // Verificar errores en la subida
        if ($_FILES['txtArchi']['error'] !== UPLOAD_ERR_OK) {
             echo '<h4 style="color:red">Error en la subida del archivo. Posiblemente excede el tamaño máximo permitido (40MB en php.ini).</h4>';
        } else {
             // Obtener el contenido BINARIO del archivo
            $data_binaria = file_get_contents($_FILES['txtArchi']['tmp_name']);

            // Lógica para manejar la inserción con o sin carpeta padre
            if ($carpeta_padre === NULL) {
                $AuxSql = "
                    INSERT INTO archivos 
                    (usuario_id, nombre, comentario, mime_type, peso_bytes, es_carpeta, carpeta_padre_id, data) 
                    VALUES (?, ?, ?, ?, ?, FALSE, NULL, ?)
                ";
                if ($stmt = mysqli_prepare($conx, $AuxSql)) {
                    // 6 parámetros + 1 BLOB
                    mysqli_stmt_bind_param($stmt, "ssssib", $usuario_id, $nombre_archivo, $comentario, $mime_type, $peso_bytes, $data_binaria);
                    mysqli_stmt_send_long_data($stmt, 5, $data_binaria); // índice 5 = data
                } else {
                    die('Error al preparar la consulta con NULL: ' . mysqli_error($conx));
                }
            } else {
                $AuxSql = "
                    INSERT INTO archivos 
                    (usuario_id, nombre, comentario, mime_type, peso_bytes, es_carpeta, carpeta_padre_id, data) 
                    VALUES (?, ?, ?, ?, ?, FALSE, ?, ?)
                ";
                if ($stmt = mysqli_prepare($conx, $AuxSql)) {
                    // 7 parámetros + 1 BLOB
                    mysqli_stmt_bind_param($stmt, "ssssiib", $usuario_id, $nombre_archivo, $comentario, $mime_type, $peso_bytes, $carpeta_padre, $data_binaria);
                    mysqli_stmt_send_long_data($stmt, 6, $data_binaria); // índice 6 = data
                } else {
                    die('Error al preparar la consulta con ID: ' . mysqli_error($conx));
                }
            }

            // Ejecutar y redirigir
            if (mysqli_stmt_execute($stmt)) {
                header("Location: carpetas.php" . ($carpeta_padre !== NULL ? "?id_padre=" . $carpeta_padre : ""));
                exit();
            } else {
                echo '<h4 style="color:red">Error al guardar el archivo en la base de datos: ' . mysqli_error($conx) . '</h4>';
            }
            mysqli_stmt_close($stmt);
        }
    }
?>
<!doctype html>
<html>
<head>
    <?php include_once('partes/encabe.inc'); ?>
    <title>Agregar archivos.</title>
</head>
<body class="container cuerpo">
    <header class="row">
        <div class="row">
            <div class="col-lg-6 col-sm-6">
                <img  src="imagenes/encabe.png" alt="logo institucional" width="100%">
            </div>
        </div>
        <div class="row">
            <?php include_once('partes/menu.inc'); ?>
        </div>
        <br />
    </header>

    <main class="row">
        <div class="panel panel-primary datos1">
            <div class="panel-heading">
                <strong>Agregar archivo</strong>
            </div>
            <div class="panel-body">
                <form action="<?php echo $Accion_Formulario; ?>" method="post" enctype="multipart/form-data" name="frmArchi">
                    <fieldset>
                        <label><strong>Archivo</strong></label><input name="txtArchi" type="file" id="txtArchi" size="60" required/><br>
                        
                        <label><strong>Comentario (máx. 50)</strong></label>
                        <input name="txtComentario" type="text" id="txtComentario" size="60" maxlength="50" required /><br>

                        <input type="submit" name="Submit" value="Cargar" />
                    </fieldset>
                    <input type="hidden" name="OC_Aceptar" value="frmArchi" />
                </form>
            </div>
        </div>
    </main>

    <footer class="row">

    </footer>
    <?php include_once('partes/final.inc'); ?>
</body>
</html>
