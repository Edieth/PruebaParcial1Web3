<?php
    // --- Requisito 2f: Eliminar Archivo/Carpeta de la base de datos ---

    // Incluir la conexión a la base de datos (asumiendo que 'conexion.inc' está en la misma carpeta)
    require_once('conexion.inc'); 
    
    session_start();

    // Comprueba que el usuario este autenticado
    if ($_SESSION["autenticado"] != "SI") {
        header("Location: ../index.php"); // Redirigir a la raíz
        exit();
    }

    // El ID a borrar se recibe del enlace en carpetas.php (id_a_borrar)
    $id_a_borrar = isset($_GET['id_a_borrar']) ? (int)$_GET['id_a_borrar'] : 0;
    $usuario_id = $_SESSION["usuario"];
    $mensaje = "";

    if ($id_a_borrar > 0) {
        
        // --- Paso intermedio: Verificar si es una carpeta NO vacía ---
        $is_folder = false;
        $check_sql = "SELECT es_carpeta FROM archivos WHERE id = ? AND usuario_id = ?";
        if ($stmt = mysqli_prepare($conx, $check_sql)) {
            mysqli_stmt_bind_param($stmt, "is", $id_a_borrar, $usuario_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($result)) {
                $is_folder = $row['es_carpeta'];
            }
            mysqli_stmt_close($stmt);
        }
        
        // Si es una carpeta, contamos sus hijos
        if ($is_folder) {
            $count_sql = "SELECT COUNT(*) FROM archivos WHERE carpeta_padre_id = ?";
            if ($stmt = mysqli_prepare($conx, $count_sql)) {
                mysqli_stmt_bind_param($stmt, "i", $id_a_borrar);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $count);
                mysqli_stmt_fetch($stmt);
                mysqli_stmt_close($stmt);
                
                if ($count > 0) {
                    $mensaje = "NO se pudo eliminar. La carpeta debe estar vacía.";
                }
            }
        }
        
        if ($mensaje === "") {
            // 2. Ejecutar la instrucción DELETE si es un archivo o una carpeta vacía
            // Asegura que solo se borre si pertenece al usuario actual
            $AuxSql = "DELETE FROM archivos WHERE id = ? AND usuario_id = ?";
            
            if ($stmt = mysqli_prepare($conx, $AuxSql)) {
                mysqli_stmt_bind_param($stmt, "is", $id_a_borrar, $usuario_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    if (mysqli_stmt_affected_rows($stmt) > 0) {
                        $mensaje = "Se ha eliminado el elemento de la base de datos.";
                    } else {
                        $mensaje = "NO se pudo eliminar el elemento (no encontrado o no pertenece al usuario).";
                    }
                } else {
                    $mensaje = "ERROR al ejecutar la eliminación: " . mysqli_error($conx);
                }
                mysqli_stmt_close($stmt);
            } else {
                $mensaje = "ERROR al preparar la consulta: " . mysqli_error($conx);
            }
        }
        
    } else {
        $mensaje = "ID de elemento no válido.";
    }

    // Mostrar mensaje (temporalmente) y redirigir
    echo "<h3>";
    echo $mensaje;
    echo "</h3>";

    // Retorna al punto de invocación (carpeta.php, posiblemente con el id_padre en la URL)
    $Ir_A = $_SERVER["HTTP_REFERER"] ? $_SERVER["HTTP_REFERER"] : '../carpetas.php';
    echo "<script language='JavaScript'>";
    echo "location.href='".$Ir_A."'";
    echo "</script>";
?>