<?php
    // Requerir el archivo de conexión a la base de datos
    require_once('codigos/conexion.inc'); 
    
    session_start();

    // Comprueba que el usuario este autenticado
    if ($_SESSION["autenticado"] != "SI") {
        header("Location: index.php");
        exit();
    }

    // 1. Obtener el ID del archivo de la URL
    $archivo_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($archivo_id == 0) {
        die('Error: ID de archivo no especificado.');
    }

    $usuario_id = $_SESSION["usuario"];

    // 2. Preparar la consulta SQL para obtener el archivo BLOB y sus metadatos
    $AuxSql = "
        SELECT 
            nombre, 
            mime_type, 
            data 
        FROM 
            archivos 
        WHERE 
            id = ? AND usuario_id = ? AND es_carpeta = FALSE;
    ";
    
    if ($stmt = mysqli_prepare($conx, $AuxSql)) {
        mysqli_stmt_bind_param($stmt, "is", $archivo_id, $usuario_id);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        if ($fila = mysqli_fetch_assoc($resultado)) {
            $nombre_archivo = $fila['nombre'];
            $mime_type      = $fila['mime_type'];
            $data_binaria   = $fila['data'];

            // 3. Determinar la acción: VISUALIZAR (inline) o DESCARGAR (attachment) (Requisito 4)
            
            // Expresión para tipos de imagen y PDF
            if (preg_match("/^image\//", $mime_type) || $mime_type == 'application/pdf') {
                $disposition = 'inline'; // Visualizar en el navegador
            } else {
                $disposition = 'attachment'; // Forzar la descarga
            }

            // 4. Enviar encabezados HTTP para el archivo
            header("Content-Type: " . $mime_type);
            header("Content-Disposition: " . $disposition . "; filename=\"" . $nombre_archivo . "\"");
            header("Content-Length: " . strlen($data_binaria));
            header("Cache-Control: public, must-revalidate");
            header("Pragma: public");
            header("Expires: 0"); // Evita que se cachee
            
            // 5. Enviar el contenido binario del archivo
            echo $data_binaria;
            
            // Finalizar la ejecución
            exit();

        } else {
            die('Error: Archivo no encontrado o no pertenece a este usuario.');
        }

        mysqli_free_result($resultado);
        mysqli_stmt_close($stmt);

    } else {
        die('Error en la consulta SQL: ' . mysqli_error($conx));
    }
    
?>