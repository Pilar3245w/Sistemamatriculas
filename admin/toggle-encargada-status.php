<?php 
ob_start();
require_once 'db_con.php';


// Solo administradores
if (!isset($_SESSION['user_login']) || $_SESSION['user_type'] !== 'administrador') {
    header('Location: login.php');
    exit();
}

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = mysqli_real_escape_string($db_con, $_GET['id']);
    $status = mysqli_real_escape_string($db_con, $_GET['status']);
    
    // Validar que el status sea válido
    if ($status == 'activo' || $status == 'inactivo') {
        $query = "UPDATE encargada SET status='$status' WHERE id_encargada=$id";
        
        if (mysqli_query($db_con, $query)) {
            header('Location: index.php?page=ver-encargada&id='.base64_encode($id).'&status=success');
        } else {
            header('Location: index.php?page=ver-encargada&id='.base64_encode($id).'&status=error');
        }
    } else {
        header('Location: index.php?page=all-users');
    }
} else {
    header('Location: index.php?page=all-users');
}
exit();
?>