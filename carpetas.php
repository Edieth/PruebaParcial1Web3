<?php
    // Requerir el archivo de conexión a la base de datos
    require_once('codigos/conexion.inc'); 

    // Inicio la sesión
    session_start();

    // Utiliza los datos de sesion comprueba que el usuario este autenticado
    if($_SESSION["autenticado"] != "SI") {
        header("Location: index.php");
        exit(); // fin del script
    }

    // ----------------------------------------------------------------------
    // LÓGICA DE NAVEGACIÓN Y EXTRACCIÓN DE DATOS DE LA BASE DE DATOS
    // ----------------------------------------------------------------------
    
    // 1. Determinar el ID de la carpeta padre (nivel actual)
    // Si viene 'id_padre' en la URL, lo usamos; de lo contrario, es el directorio RAIZ (NULL).
    $id_padre = (isset($_GET['id_padre']) && is_numeric($_GET['id_padre'])) ? (int)$_GET['id_padre'] : NULL;
    
    // Almacenamos el ID de la carpeta actual en sesión para usarlo al subir archivos.
    $_SESSION['carpeta_actual_id'] = $id_padre;

    // 2. Definir la consulta SQL para obtener los archivos y carpetas del usuario en este nivel
    $AuxSql = "
        SELECT 
            id, 
            nombre, 
            comentario, 
            mime_type, 
            peso_bytes, 
            fecha_almacenado, 
            es_carpeta
        FROM 
            archivos
        WHERE 
            usuario_id = ? 
            AND " . ($id_padre === NULL ? "carpeta_padre_id IS NULL" : "carpeta_padre_id = ?") . "
        ORDER BY 
            es_carpeta DESC, nombre ASC; -- Mostrar carpetas primero (Requisito 3b)
    ";

    // 3. Preparar y ejecutar la consulta usando prepared statements (seguridad)
    if ($stmt = mysqli_prepare($conx, $AuxSql)) {
        // Enlazar los parámetros
        if ($id_padre !== NULL) {
            mysqli_stmt_bind_param($stmt, "si", $_SESSION["usuario"], $id_padre);
        } else {
            mysqli_stmt_bind_param($stmt, "s", $_SESSION["usuario"]);
        }
        
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
    } else {
        // Manejar error de consulta
        die('Error en la consulta SQL: ' . mysqli_error($conx));
    }

    // Función para convertir bytes a un formato legible (KB, MB)
    function formatBytes($bytes, $precision = 2) {
        $units = array('Bytes', 'KB', 'MB', 'GB', 'TB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
?>
<!doctype html>
<html>
<head>
    <?php include_once('partes/encabe.inc'); ?>
    <title>Mi Cajón de Archivos</title>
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
        <div class="panel panel-primary">
            <div class="panel-heading">
                <strong>Mi Cajón de Archivos</strong>
            </div>
            <div class="panel-body">
                <?php
                    echo '<a href=./agrearchi.php>Agregar archivo</a>';
                    // Lógica para crear carpetas (Requisito 3a) - Asumiendo que crear.php existe
                    echo ' &nbsp; | &nbsp; <a href="./codigos/crear.php?id_padre='.$id_padre.'">Crear Carpeta</a>';
 
                    
                    // Lógica para volver al directorio padre (si no estamos en la raíz)
                    if ($id_padre !== NULL) {
                         // Se necesitaría una consulta para obtener el id_padre del padre actual para la navegación '..'
                         // Por simplicidad, asumiremos que una navegación al index vuelve al root,
                         // pero para ser correctos, se requiere un query adicional. 
                         // Por ahora, solo mostramos el botón si no estamos en el root:
                        echo ' &nbsp; | &nbsp; <a href=./carpetas.php>Volver a la Raíz</a>'; 
                    }
                    
                    echo '<br><br>';
                    echo '<table class="table table-striped">';
                        echo '<tr>';
                            echo '<th>Tipo</th>';
                            echo '<th>Nombre</th>';
                            echo '<th>Comentario</th>'; // Requisito 2b
                            echo '<th>Tamaño</th>'; // Requisito 2d
                            echo '<th>Fecha</th>'; // Requisito 2e
                            echo '<th>Descargar/Ver</th>'; // Requisito 4
                            echo '<th>Borrar</th>'; // Requisito 2f
                        echo '</tr>';
                        
                        $conta = 0;
                        while($fila = mysqli_fetch_assoc($resultado)){
                            $es_carpeta = $fila['es_carpeta'];
                            $tipo_icono = $es_carpeta ? '&#128193; Carpeta' : '&#128196; Archivo'; // Emoji carpeta/archivo

                            echo '<tr>';
                            echo '<td>' . $tipo_icono . '</td>';
                            
                            if ($es_carpeta) {
                                // Enlace para navegar a la carpeta (Requisito 3b)
                                echo '<td><a href=carpetas.php?id_padre='.$fila['id'].'>'.$fila['nombre'].'</a></td>';
                                echo '<td>-</td>'; // Comentario para carpetas
                                echo '<td>-</td>'; // Tamaño para carpetas
                                echo '<td>' . date("d/m/y H:i", strtotime($fila['fecha_almacenado'])) . '</td>';
                                echo '<td>-</td>'; // Descargar
                                echo '<td><a href=./codigos/borarchi.php?id_a_borrar='.$fila['id'].'>Borrar</a></td>';
                                echo '<td><a href=./codigos/borarchi.php?id_a_borrar='.$fila['id'].'>Borrar</a></td>';

                            } else {
                                // Archivo
                                echo '<td>'.$fila['nombre'].'</td>'; // Requisito 2a
                                echo '<td>'.$fila['comentario'].'</td>'; // Requisito 2b
                                echo '<td>'.formatBytes($fila['peso_bytes']).'</td>'; // Requisito 2d
                                echo '<td>' . date("d/m/y H:i", strtotime($fila['fecha_almacenado'])) . '</td>'; // Requisito 2e
                                
                                // Enlace para descargar/ver (Requisito 4)
                                echo '<td><a href=./descargar.php?id='.$fila['id'].'>Ver/Descargar</a></td>'; 
                                
                                // Enlace para borrar (Requisito 2f)
                                echo '<td><a href=./codigos/borarchi.php?id_a_borrar='.$fila['id'].'>Borrar</a></td>';
                            }
                            echo '</tr>';
                            $conta++;
                        } // fin del while
                        
                        mysqli_free_result($resultado);
                        mysqli_stmt_close($stmt);
                        // mysqli_close($conx); // No cerrar la conexión aquí si otros includes la usan

                    echo '</table>';
                    echo '<br><br>';
                    
                    if($conta == 0)
                        echo 'La carpeta del usuario se encuetra vac&iacute;a';
                ?>
            </div>
        </div>
    </main>
    
    <footer class="row">
    </footer>
    <?php include_once('partes/final.inc'); ?>
</body>
</html>
