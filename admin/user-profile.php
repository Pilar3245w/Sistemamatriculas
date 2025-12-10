<?php 
$user = $_SESSION['user_login'];
$user_type = $_SESSION['user_type'];

$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    if ($corepage == $corepage) {
        $corepage = explode('.', $corepage);
        header('Location: index.php?page='.$corepage[0]);
    }
}
?>

<h1 class="text-primary">
    <i class="fas fa-user"></i> Perfil de Usuario
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php">Panel de Control</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Perfil de Usuario</li>
    </ol>
</nav>

<?php 
// Consultar datos según tipo de usuario
if ($user_type == 'administrador') {
    $query = mysqli_query($db_con, "SELECT * FROM `administrador` WHERE `usuario` = '$user'");
    $row = mysqli_fetch_array($query);
    $id_field = 'id_administrador';
    $user_field = 'usuario';
    $password_field = 'contraseña';
    $registro_field = 'fecha_registro';
} else {
    $query = mysqli_query($db_con, "SELECT * FROM `encargada` WHERE `username` = '$user'");
    $row = mysqli_fetch_array($query);
    $id_field = 'id_encargada';
    $user_field = 'username';
    $password_field = 'password';
    $registro_field = 'id_encargada'; // No hay campo fecha_registro en encargada
}

// Procesar cambio de contraseña
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verificar contraseña actual
    $password_correct = false;
    if (password_verify($current_password, $row[$password_field])) {
        $password_correct = true;
    } elseif (md5($current_password) == $row[$password_field]) {
        $password_correct = true;
    }
    
    if (!$password_correct) {
        $password_error = "Contraseña actual incorrecta";
    } elseif ($new_password !== $confirm_password) {
        $password_error = "Las contraseñas nuevas no coinciden";
    } elseif (strlen($new_password) < 6) {
        $password_error = "La contraseña debe tener al menos 6 caracteres";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $table = ($user_type == 'administrador') ? 'administrador' : 'encargada';
        $update_query = "UPDATE `$table` SET `$password_field` = '$hashed_password' WHERE `$user_field` = '$user'";
        
        if (mysqli_query($db_con, $update_query)) {
            $password_success = "Contraseña actualizada correctamente";
        } else {
            $password_error = "Error al actualizar contraseña";
        }
    }
}
?>

<?php if(isset($password_success) || isset($password_error)) { ?>
<div role="alert" aria-live="assertive" aria-atomic="true" 
     class="toast fade show" data-autohide="true" data-animation="true" data-delay="3000">
    <div class="toast-header">
        <strong class="mr-auto">Cambio de Contraseña</strong>
        <small><?php echo date('d-M-Y'); ?></small>
        <button type="button" class="ml-2 mb-1 close" data-dismiss="toast" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <div class="toast-body">
        <?php 
        if (isset($password_success)) {
            echo "<p style='color: green; font-weight: bold;'>".$password_success."</p>";
        }
        if (isset($password_error)) {
            echo "<p style='color: red; font-weight: bold;'>".$password_error."</p>";
        }
        ?>
    </div>
</div>
<?php } ?>

<div class="row">
    <div class="col-sm-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fa fa-info-circle"></i> Información Personal
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr>
                        <td><strong>ID de Usuario</strong></td>
                        <td><?php echo $row[$id_field]; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Nombre</strong></td>
                        <td><?php echo ucwords($row['nombre']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Correo</strong></td>
                        <td><?php echo $row['correo'] ?: 'No registrado'; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Teléfono</strong></td>
                        <td><?php echo $row['telefono'] ?: 'No registrado'; ?></td>
                    </tr>
                    <?php if ($user_type == 'encargada') { ?>
                    <tr>
                        <td><strong>DNI</strong></td>
                        <td><?php echo $row['dni']; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Dirección</strong></td>
                        <td><?php echo $row['direccion'] ?: 'No registrado'; ?></td>
                    </tr>
                    <?php } ?>
                    <tr>
                        <td><strong>Usuario</strong></td>
                        <td><?php echo $row[$user_field]; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Tipo de Usuario</strong></td>
                        <td>
                            <span class="badge badge-<?php echo ($user_type == 'administrador') ? 'danger' : 'info'; ?>">
                                <?php echo ucfirst($user_type); ?>
                            </span>
                        </td>
                    </tr>
                    <?php if ($user_type == 'encargada') { ?>
                    <tr>
                        <td><strong>Estado</strong></td>
                        <td>
                            <span class="badge badge-<?php echo ($row['status'] == 'activo') ? 'success' : 'danger'; ?>">
                                <?php echo ucfirst($row['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Último Acceso</strong></td>
                        <td>
                            <?php 
                            if ($row['last_login']) {
                                echo date('d/m/Y H:i:s', strtotime($row['last_login']));
                            } else {
                                echo 'Primer acceso';
                            }
                            ?>
                        </td>
                    </tr>
                    <?php } else { ?>
                    <tr>
                        <td><strong>Fecha de Registro</strong></td>
                        <td><?php echo date('d/m/Y H:i:s', strtotime($row[$registro_field])); ?></td>
                    </tr>
                    <?php } ?>
                </table>
            </div>
        </div>

        <?php if ($user_type == 'encargada') { ?>
        <div class="card mt-3">
            <div class="card-header bg-info text-white">
                <i class="fa fa-chart-bar"></i> Estadísticas
            </div>
            <div class="card-body">
                <?php 
                $id_encargada = $row['id_encargada'];
                $stats = mysqli_query($db_con, "
                    SELECT 
                        COUNT(*) as total_matriculas,
                        SUM(CASE WHEN id_estado = 1 THEN 1 ELSE 0 END) as activas,
                        SUM(CASE WHEN id_estado = 2 THEN 1 ELSE 0 END) as pendientes
                    FROM matricula 
                    WHERE id_encargada = $id_encargada
                ");
                $stat_row = mysqli_fetch_array($stats);
                ?>
                <div class="row text-center">
                    <div class="col-md-4">
                        <h3 class="text-primary"><?php echo $stat_row['total_matriculas']; ?></h3>
                        <p>Total Matrículas</p>
                    </div>
                    <div class="col-md-4">
                        <h3 class="text-success"><?php echo $stat_row['activas']; ?></h3>
                        <p>Activas</p>
                    </div>
                    <div class="col-md-4">
                        <h3 class="text-warning"><?php echo $stat_row['pendientes']; ?></h3>
                        <p>Pendientes</p>
                    </div>
                </div>
            </div>
        </div>
        <?php } ?>
    </div>

    <div class="col-sm-6">
        <div class="card">
            <div class="card-header bg-warning text-white">
                <i class="fa fa-lock"></i> Cambiar Contraseña
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="current_password">Contraseña Actual</label>
                        <input type="password" class="form-control" id="current_password" 
                               name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">Nueva Contraseña</label>
                        <input type="password" class="form-control" id="new_password" 
                               name="new_password" minlength="6" required>
                        <small class="form-text text-muted">Mínimo 6 caracteres</small>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirmar Nueva Contraseña</label>
                        <input type="password" class="form-control" id="confirm_password" 
                               name="confirm_password" minlength="6" required>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-warning btn-block">
                        <i class="fa fa-key"></i> Cambiar Contraseña
                    </button>
                </form>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header bg-secondary text-white">
                <i class="fa fa-info"></i> Información de Seguridad
            </div>
            <div class="card-body">
                <ul>
                    <li>Usa una contraseña segura con al menos 6 caracteres</li>
                    <li>No compartas tu contraseña con nadie</li>
                    <li>Cierra sesión cuando termines de usar el sistema</li>
                    <li>Cambia tu contraseña periódicamente</li>
                </ul>
            </div>
        </div>
    </div>
</div>