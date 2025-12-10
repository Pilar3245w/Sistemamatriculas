<?php 
$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    if ($corepage == $corepage) {
        $corepage = explode('.', $corepage);
        header('Location: index.php?page='.$corepage[0]);
    }
}

// Solo administradores pueden acceder
if ($_SESSION['user_type'] !== 'administrador') {
    header('Location: index.php?page=dashboard');
    exit();
}

if (isset($_POST['add_encargada'])) {
    $nombre = mysqli_real_escape_string($db_con, $_POST['nombre']);
    $username = mysqli_real_escape_string($db_con, $_POST['username']);
    $password = $_POST['password'];
    $dni = mysqli_real_escape_string($db_con, $_POST['dni']);
    $telefono = mysqli_real_escape_string($db_con, $_POST['telefono']);
    $correo = mysqli_real_escape_string($db_con, $_POST['correo']);
    $direccion = mysqli_real_escape_string($db_con, $_POST['direccion']);
    $status = 'activo';
    $id_administrador = $_SESSION['user_id'];
    
    // Validaciones
    $errors = array();
    
    // Verificar si el username ya existe
    $check_username = mysqli_query($db_con, "SELECT username FROM encargada WHERE username='$username'");
    if (mysqli_num_rows($check_username) > 0) {
        $errors[] = "El nombre de usuario ya está en uso";
    }
    
    // Verificar si el DNI ya existe
    $check_dni = mysqli_query($db_con, "SELECT dni FROM encargada WHERE dni='$dni'");
    if (mysqli_num_rows($check_dni) > 0) {
        $errors[] = "El DNI ya está registrado";
    }
    
    // Validar contraseña
    if (strlen($password) < 6) {
        $errors[] = "La contraseña debe tener al menos 6 caracteres";
    }
    
    if (count($errors) == 0) {
        // Hash de la contraseña
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO `encargada`
                  (`nombre`, `username`, `password`, `dni`, `telefono`, `correo`, `status`, `direccion`, `id_administrador`) 
                  VALUES 
                  ('$nombre', '$username', '$hashed_password', '$dni', '$telefono', '$correo', '$status', '$direccion', '$id_administrador')";
        
        if (mysqli_query($db_con, $query)) {
            $success_message = "Encargada registrada exitosamente";
            // Limpiar variables
            $nombre = $username = $dni = $telefono = $correo = $direccion = '';
        } else {
            $errors[] = "Error al registrar: " . mysqli_error($db_con);
        }
    }
}
?>

<h1 class="text-primary">
    <i class="fas fa-user-plus"></i> Agregar Encargada
    <small class="text-warning"> Nueva Usuario</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php">Panel de Control</a>
        </li>
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php?page=all-users">Todas las Encargadas</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Agregar Encargada</li>
    </ol>
</nav>

<?php if(isset($success_message)) { ?>
<div role="alert" aria-live="assertive" aria-atomic="true" 
     class="alert alert-success alert-dismissible fade show" role="alert">
    <strong>¡Éxito!</strong> <?php echo $success_message; ?>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
<?php } ?>

<?php if(isset($errors) && count($errors) > 0) { ?>
<div role="alert" aria-live="assertive" aria-atomic="true" 
     class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong>¡Error!</strong>
    <ul class="mb-0">
        <?php foreach($errors as $error) { ?>
            <li><?php echo $error; ?></li>
        <?php } ?>
    </ul>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
<?php } ?>

<div class="row">
    <div class="col-sm-8">
        <form method="POST" action="">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="nombre">Nombre Completo *</label>
                        <input name="nombre" type="text" class="form-control" id="nombre" 
                               value="<?= isset($nombre) ? htmlspecialchars($nombre) : ''; ?>" 
                               required>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="dni">DNI *</label>
                        <input name="dni" type="text" class="form-control" id="dni" 
                               pattern="[0-9]{8}" maxlength="8"
                               value="<?= isset($dni) ? htmlspecialchars($dni) : ''; ?>" 
                               placeholder="8 dígitos" required>
                        <small class="form-text text-muted">Documento de identidad (8 dígitos)</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="username">Nombre de Usuario *</label>
                        <input name="username" type="text" class="form-control" id="username" 
                               value="<?= isset($username) ? htmlspecialchars($username) : ''; ?>" 
                               placeholder="usuario.nombre" required>
                        <small class="form-text text-muted">Sin espacios, puede usar punto o guión</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="password">Contraseña *</label>
                        <input name="password" type="password" class="form-control" id="password" 
                               minlength="6" placeholder="Mínimo 6 caracteres" required>
                        <small class="form-text text-muted">La encargada podrá cambiarla después</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="correo">Correo Electrónico *</label>
                        <input name="correo" type="email" class="form-control" id="correo" 
                               value="<?= isset($correo) ? htmlspecialchars($correo) : ''; ?>" 
                               placeholder="correo@ejemplo.com" required>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="telefono">Teléfono *</label>
                        <input name="telefono" type="text" class="form-control" id="telefono" 
                               pattern="[0-9]{9}" maxlength="9"
                               value="<?= isset($telefono) ? htmlspecialchars($telefono) : ''; ?>" 
                               placeholder="987654321" required>
                        <small class="form-text text-muted">9 dígitos</small>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="direccion">Dirección *</label>
                <input name="direccion" type="text" class="form-control" id="direccion" 
                       value="<?= isset($direccion) ? htmlspecialchars($direccion) : ''; ?>" 
                       placeholder="Av. Principal 123" required>
            </div>

            <hr>

            <div class="form-group text-center">
                <button name="add_encargada" type="submit" class="btn btn-primary btn-lg">
                    <i class="fa fa-save"></i> Registrar Encargada
                </button>
                <a href="index.php?page=all-users" class="btn btn-secondary btn-lg">
                    <i class="fa fa-times"></i> Cancelar
                </a>
            </div>
        </form>
    </div>

    <div class="col-sm-4">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <i class="fa fa-info-circle"></i> Información
            </div>
            <div class="card-body">
                <h5 class="card-title">Registro de Encargadas</h5>
                <p class="card-text">
                    Las encargadas son usuarios que pueden:
                </p>
                <ul>
                    <li>Registrar nuevos alumnos</li>
                    <li>Crear matrículas</li>
                    <li>Editar información de alumnos</li>
                    <li>Ver estadísticas de sus matrículas</li>
                </ul>
                <hr>
                <p><strong>Campos obligatorios:</strong></p>
                <ul>
                    <li>Nombre completo</li>
                    <li>DNI (único, 8 dígitos)</li>
                    <li>Usuario (único)</li>
                    <li>Contraseña (mín. 6 caracteres)</li>
                    <li>Correo y teléfono</li>
                    <li>Dirección</li>
                </ul>
                <hr>
                <p class="text-muted">
                    <small>
                        <i class="fa fa-lock"></i> 
                        Las contraseñas se almacenan de forma segura con hash.
                    </small>
                </p>
            </div>
        </div>
    </div>
</div>