<?php 
require_once 'db_con.php';

if (isset($_SESSION['user_login'])) {
    $id = base64_decode($_GET['id']);
    $foto = base64_decode($_GET['foto']);
    
    // Sanitizar el ID
    $id = mysqli_real_escape_string($db_con, $id);
    
    // Iniciar transacción para asegurar integridad
    mysqli_begin_transaction($db_con);
    
    try {
        // Primero eliminar las matrículas asociadas
        $delete_matriculas = "DELETE FROM `matricula` WHERE `id_alumno` = '$id'";
        mysqli_query($db_con, $delete_matriculas);
        
        // Luego eliminar el alumno
        $delete_alumno = "DELETE FROM `alumno` WHERE `id_alumno` = '$id'";
        
        if (mysqli_query($db_con, $delete_alumno)) {
            // Si hay foto, intentar eliminarla
            if (!empty($foto) && file_exists('images/'.$foto)) {
                unlink('images/'.$foto);
            }
            
            // Confirmar transacción
            mysqli_commit($db_con);
            header('Location: index.php?page=all-student&delete=success');
            exit();
        } else {
            // Revertir cambios
            mysqli_rollback($db_con);
            header('Location: index.php?page=all-student&delete=error');
            exit();
        }
    } catch (Exception $e) {
        // Revertir en caso de error
        mysqli_rollback($db_con);
        header('Location: index.php?page=all-student&delete=error');
        exit();
    }
} else {
    header('Location: login.php');
    exit();
}
// NO agregues nada después de este punto, ni siquiera espacios en blanco
?>