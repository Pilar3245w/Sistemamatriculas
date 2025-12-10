<?php 
$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    if ($corepage == $corepage) {
        $corepage = explode('.', $corepage);
        header('Location: index.php?page='.$corepage[0]);
    }
}

// Solo administradores
if ($_SESSION['user_type'] !== 'administrador') {
    header('Location: index.php?page=dashboard');
    exit();
}

$id = base64_decode($_GET['id']);

if (isset($_POST['update_encargada'])) {
    $nombre = mysqli_real_escape_string($db_con, $_POST['nombre']);
    $dni = mysqli_real_escape_string($db_con, $_POST['dni']);
    $telefono = mysqli_real_escape_string($db_con, $_POST['telefono']);
    $correo = mysqli_real_escape_string($db_con, $_POST['correo']);
    $direccion = mysqli_real_escape_string($db_con, $_POST['direccion']);
    
    $errors = array();
    
    // Verificar DNI duplicado
    $check_dni = mysqli_query($db_con, "SELECT dni FROM encargada WHERE dni='$dni' AND id_encargada != $id");
    if (mysqli_num_rows($check_dni) > 0) {
        $errors[] = "El DNI ya está registrado para otra encargada";
    }
    
    if (count($errors) == 0) {
        $query = "UPDATE encargada SET 
                  nombre='$nombre',
                  dni='$dni',
                  telefono='$telefono',
                  correo='$correo',
                  direccion='$direccion'
                  WHERE id_encargada=$id";
        
        if (mysqli_query($db_con, $query)) {
            // Usar JavaScript para redireccionar (evita error de headers)
            echo '<script>window.location.href = "index.php?page=all-users&edit=success";</script>';
            exit();
        } else {
            $errors[] = "Error al actualizar: " . mysqli_error($db_con);
        }
    }
}

// Obtener datos actuales
$query = "SELECT * FROM encargada WHERE id_encargada = $id";
$result = mysqli_query($db_con, $query);
$encargada = mysqli_fetch_array($result);
?>

<h1 class="text-primary">
    <i class="fas fa-user-edit"></i> Editar Encargada
    <small class="text-warning"> Actualizar Información</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Panel de Control</a></li>
        <li class="breadcrumb-item"><a href="index.php?page=all-users">Gestionar Encargadas</a></li>
        <li class="breadcrumb-item active">Editar</li>
    </ol>
</nav>

<?php if(isset($errors) && count($errors) > 0) { ?>
<div class="alert alert-danger alert-dismissible fade show">
    <strong><i class="fa fa-exclamation-triangle"></i> Error:</strong>
    <ul class="mb-0">
        <?php foreach($errors as $error) { echo "<li>$error</li>"; } ?>
    </ul>
    <button type="button" class="close" data-dismiss="alert">&times;</button>
</div>
<?php } ?>

<div class="row">
    <div class="col-md-8">
        <form method="POST">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fa fa-user"></i> Datos de la Encargada
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nombre Completo *</label>
                                <input type="text" name="nombre" class="form-control" 
                                       value="<?php echo htmlspecialchars($encargada['nombre']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>DNI *</label>
                                <input type="text" name="dni" class="form-control" 
                                       pattern="[0-9]{8}" maxlength="8"
                                       value="<?php echo $encargada['dni']; ?>" required>
                                <small class="form-text text-muted">8 dígitos</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Correo Electrónico *</label>
                                <input type="email" name="correo" class="form-control" 
                                       value="<?php echo htmlspecialchars($encargada['correo']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Teléfono *</label>
                                <input type="text" name="telefono" class="form-control" 
                                       pattern="[0-9]{9}" maxlength="9"
                                       value="<?php echo $encargada['telefono']; ?>" required>
                                <small class="form-text text-muted">9 dígitos</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Dirección *</label>
                        <input type="text" name="direccion" class="form-control" 
                               value="<?php echo htmlspecialchars($encargada['direccion']); ?>" required>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i>
                        <strong>Nota:</strong> El nombre de usuario no puede ser modificado por seguridad.
                        Usuario actual: <strong><?php echo $encargada['username']; ?></strong>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-3">
                <button type="submit" name="update_encargada" class="btn btn-primary btn-lg">
                    <i class="fa fa-save"></i> Actualizar Información
                </button>
                <a href="index.php?page=all-users" class="btn btn-secondary btn-lg">
                    <i class="fa fa-times"></i> Cancelar
                </a>
            </div>
        </form>
    </div>
    
    <div class="col-md-4">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <i class="fa fa-info-circle"></i> Información Actual
            </div>
            <div class="card-body">
                <p><strong>Usuario:</strong><br>
                   <span class="text-muted"><?php echo $encargada['username']; ?></span>
                </p>
                
                <p><strong>Estado:</strong><br>
                    <span class="badge badge-<?php echo ($encargada['status']=='activo')?'success':'danger'; ?>">
                        <?php echo ucfirst($encargada['status']); ?>
                    </span>
                </p>
                
                <?php if($encargada['last_login']) { ?>
                <p><strong>Último acceso:</strong><br>
                   <span class="text-muted"><?php echo date('d/m/Y H:i', strtotime($encargada['last_login'])); ?></span>
                </p>
                <?php } ?>
                
                <hr>
                <p class="text-muted small mb-0">
                    <i class="fa fa-lock"></i> Para cambiar la contraseña o el estado de la cuenta, 
                    use las opciones en la lista de encargadas.
                </p>
            </div>
        </div>
        
        <div class="card border-warning mt-3">
            <div class="card-header bg-warning text-dark">
                <i class="fa fa-shield-alt"></i> Acciones de Seguridad
            </div>
            <div class="card-body">
                <a href="index.php?page=all-users" class="btn btn-sm btn-block btn-outline-primary">
                    <i class="fa fa-list"></i> Ver todas las encargadas
                </a>
                <a href="index.php?action=toggle-status&id=<?php echo base64_encode($id); ?>" 
                   class="btn btn-sm btn-block btn-outline-<?php echo ($encargada['status']=='activo')?'danger':'success'; ?>"
                   onclick="return confirm('¿Cambiar estado de esta encargada?');">
                    <i class="fa fa-<?php echo ($encargada['status']=='activo')?'ban':'check'; ?>"></i> 
                    <?php echo ($encargada['status']=='activo')?'Desactivar':'Activar'; ?> Cuenta
                </a>
            </div>
        </div>
    </div>
</div>