<?php 
require_once 'db_con.php';
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_login'])) {
    header('Location: login.php');
    exit();
}

// ===== MANEJAR ACCIONES QUE REQUIEREN REDIRECT ANTES DEL HTML =====
if (isset($_GET['page'])) {
    // Páginas que necesitan ejecutarse antes del HTML
    $pre_html_pages = ['toggle-encargada-status', 'delete-student'];
    
    if (in_array($_GET['page'], $pre_html_pages)) {
        $page = $_GET['page'] . '.php';
        $page = basename($page);
        
        if (file_exists($page)) {
            require_once $page;
            exit(); // Terminar después de ejecutar
        }
    }
}

// ===== MANEJAR ELIMINACIÓN ANTES DE CUALQUIER HTML =====
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = base64_decode($_GET['id']);
    $foto = isset($_GET['foto']) ? base64_decode($_GET['foto']) : '';
    
    // Sanitizar el ID
    $id = mysqli_real_escape_string($db_con, $id);
    
    // Iniciar transacción
    mysqli_begin_transaction($db_con);
    
    try {
        // Eliminar matrículas asociadas
        $delete_matriculas = "DELETE FROM `matricula` WHERE `id_alumno` = '$id'";
        mysqli_query($db_con, $delete_matriculas);
        
        // Eliminar el alumno
        $delete_alumno = "DELETE FROM `alumno` WHERE `id_alumno` = '$id'";
        
        if (mysqli_query($db_con, $delete_alumno)) {
            // Eliminar foto si existe
            if (!empty($foto) && file_exists('images/'.$foto)) {
                @unlink('images/'.$foto);
            }
            
            mysqli_commit($db_con);
            header('Location: index.php?page=all-student&delete=success');
            exit();
        } else {
            mysqli_rollback($db_con);
            header('Location: index.php?page=all-student&delete=error');
            exit();
        }
    } catch (Exception $e) {
        mysqli_rollback($db_con);
        header('Location: index.php?page=all-student&delete=error');
        exit();
    }
}
// ===== FIN DE MANEJO DE ELIMINACIÓN =====

?>
<!doctype html>
<html lang="es">
<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="../css/fontawesome.min.css">
    <link rel="stylesheet" href="../css/solid.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.0.0/animate.min.css"/>
    <link rel="stylesheet" type="text/css" href="../css/style.css">
    <link rel="stylesheet" href="../css/notifications.css">

    <!-- Optional JavaScript -->
    <script src="../js/jquery-3.5.1.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
    <script src="../js/jquery.dataTables.min.js"></script>
    <script src="../js/dataTables.bootstrap4.min.js"></script>
    <script src="../js/fontawesome.min.js"></script>
    <script src="../js/script.js"></script>
    <title>Sistema de Matrículas - Panel de Control</title>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <a class="navbar-brand" href="index.php">
        <i class="fas fa-graduation-cap fa-3x"></i>
    </a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" 
            aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>

    <div class="navbar-collapse collapse justify-content-end" id="navbarSupportedContent">
        <?php 
        $showuser = $_SESSION['user_login'];
        $user_type = $_SESSION['user_type']; // 'administrador' o 'encargada'
        
        // Consulta según el tipo de usuario
        if ($user_type == 'administrador') {
            $query = "SELECT nombre FROM administrador WHERE usuario='$showuser'";
        } else {
            $query = "SELECT nombre FROM encargada WHERE username='$showuser'";
        }
        
        $result = mysqli_query($db_con, $query);
        $showrow = mysqli_fetch_array($result);
        ?>
        <ul class="nav navbar-nav">
            <li class="nav-item">
                <a class="nav-link" href="index.php?page=user-profile">
                    <i class="fa fa-user"></i> Hola, <?php echo htmlspecialchars($showrow['nombre']); ?>!
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="index.php?page=add-student">
                    <i class="fa fa-user-plus"></i> Agregar Alumno
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="index.php?page=user-profile">
                    <i class="fa fa-user"></i> Perfil
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="logout.php">
                    <i class="fa fa-power-off"></i> Cerrar Sesión
                </a>
            </li>
        </ul>
    </div>
</nav>
<br>

<div class="container">
    <div class="row">
        <div class="col-md-3">
            <div class="list-group">
                <a href="index.php?page=dashboard" class="list-group-item list-group-item-action active">
                    <i class="fas fa-tachometer-alt"></i> Panel de Control
                </a>
                <a href="index.php?page=add-student" class="list-group-item list-group-item-action">
                    <i class="fa fa-user-plus"></i> Agregar Alumno
                </a>
                <a href="index.php?page=all-student" class="list-group-item list-group-item-action">
                    <i class="fa fa-users"></i> Todos los Alumnos
                </a>
                <a href="index.php?page=all-matriculas" class="list-group-item list-group-item-action">
                    <i class="fa fa-file-alt"></i> Todas las Matrículas
                </a>
                <a href="index.php?page=importar-excel" class="list-group-item list-group-item-action">
                    <i class="fa fa-file-excel"></i> Importar desde Excel
                </a>
                <a href="index.php?page=promocion-grado" class="list-group-item list-group-item-action">
                    <i class="fa fa-graduation-cap"></i> Promoción de Grado
                </a>
                <?php if ($user_type == 'administrador'): ?>
                <a href="index.php?page=all-users" class="list-group-item list-group-item-action">
                    <i class="fa fa-users"></i> Gestionar Encargadas
                </a>
                <?php endif; ?>
                <a href="index.php?page=user-profile" class="list-group-item list-group-item-action">
                    <i class="fa fa-user"></i> Perfil de Usuario
                </a>
            </div>
        </div>
        
        <div class="col-md-9">
            <div class="content">
                <?php 
                if (isset($_GET['page'])) {
                    $page = $_GET['page'] . '.php';
                } else {
                    $page = 'dashboard.php';
                }

                // Sanitizar nombre de archivo
                $page = basename($page);
                
                if (file_exists($page)) {
                    require_once $page;
                } else {
                    require_once '404.php';
                }
                ?>
            </div>
        </div>
    </div>  
</div>

<div class="clearfix"></div>
<br><br><br><br><br><br><br><br><br><br><br><br>

<script type="text/javascript">
    jQuery('.toast').toast('show');
</script>
</body>
</html>