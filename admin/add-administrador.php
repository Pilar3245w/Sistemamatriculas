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

if (isset($_POST['add_administrador'])) {
    $nombre = mysqli_real_escape_string($db_con, $_POST['nombre']);
    $usuario = mysqli_real_escape_string($db_con, $_POST['usuario']);
    $password = $_POST['password'];
    $correo = mysqli_real_escape_string($db_con, $_POST['correo']);
    $telefono = mysqli_real_escape_string($db_con, $_POST['telefono']);
    
    // Validaciones
    $errors = array();
    
    // Verificar si el usuario ya existe
    $check_usuario = mysqli_query($db_con, "SELECT usuario FROM administrador WHERE usuario='$usuario'");
    if (mysqli_num_rows($check_usuario) > 0) {
        $errors[] = "El nombre de usuario ya está en uso";
    }
    
    // Validar contraseña
    if (strlen($password) < 6) {
        $errors[] = "La contraseña debe tener al menos 6 caracteres";
    }
    
    // Validar correo
    if (!empty($correo) && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "El correo electrónico no es válido";
    }
    
    if (count($errors) == 0) {
        // Hash de la contraseña (usando password_hash para mayor seguridad)
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO `administrador`
                  (`nombre`, `usuario`, `contraseña`, `correo`, `telefono`) 
                  VALUES 
                  ('$nombre', '$usuario', '$hashed_password', '$correo', '$telefono')";
        
        if (mysqli_query($db_con, $query)) {
            $success_message = "Administrador registrado exitosamente";
            // Limpiar variables
            $nombre = $usuario = $correo = $telefono = '';
        } else {
            $errors[] = "Error al registrar: " . mysqli_error($db_con);
        }
    }
}
?>

<h1 class="text-primary">
    <i class="fas fa-user-shield"></i> Agregar Administrador
    <small class="text-warning"> Nuevo Usuario Administrador</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php">Panel de Control</a>
        </li>
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php?page=all-users">Gestión de Usuarios</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Agregar Administrador</li>
    </ol>
</nav>

<?php if(isset($success_message)) { ?>
<div role="alert" aria-live="assertive" aria-atomic="true" 
     class="alert alert-success alert-dismissible fade show" role="alert">
    <strong><i class="fa fa-check-circle"></i> ¡Éxito!</strong> <?php echo $success_message; ?>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
<?php } ?>

<?php if(isset($errors) && count($errors) > 0) { ?>
<div role="alert" aria-live="assertive" aria-atomic="true" 
     class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong><i class="fa fa-exclamation-triangle"></i> ¡Error!</strong>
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
        <div class="alert alert-warning">
            <i class="fa fa-exclamation-circle"></i>
            <strong>Atención:</strong> Los administradores tienen acceso total al sistema. 
            Asegúrate de crear contraseñas seguras.
        </div>

        <form method="POST" action="">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fa fa-user"></i> Datos del Administrador
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nombre">Nombre Completo *</label>
                                <input name="nombre" type="text" class="form-control" id="nombre" 
                                       value="<?= isset($nombre) ? htmlspecialchars($nombre) : ''; ?>" 
                                       placeholder="Ej: Juan Pérez García" required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="usuario">Nombre de Usuario *</label>
                                <input name="usuario" type="text" class="form-control" id="usuario" 
                                       value="<?= isset($usuario) ? htmlspecialchars($usuario) : ''; ?>" 
                                       placeholder="usuario.admin" required>
                                <small class="form-text text-muted">
                                    Sin espacios, puede usar punto o guión bajo
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="correo">Correo Electrónico</label>
                                <input name="correo" type="email" class="form-control" id="correo" 
                                       value="<?= isset($correo) ? htmlspecialchars($correo) : ''; ?>" 
                                       placeholder="correo@ejemplo.com">
                                <small class="form-text text-muted">Opcional</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="telefono">Teléfono</label>
                                <input name="telefono" type="text" class="form-control" id="telefono" 
                                       pattern="[0-9]{9,15}" maxlength="15"
                                       value="<?= isset($telefono) ? htmlspecialchars($telefono) : ''; ?>" 
                                       placeholder="987654321">
                                <small class="form-text text-muted">Opcional, 9-15 dígitos</small>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="password">Contraseña *</label>
                                <input name="password" type="password" class="form-control" id="password" 
                                       minlength="6" placeholder="Mínimo 6 caracteres" required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="confirm_password">Confirmar Contraseña *</label>
                                <input name="confirm_password" type="password" class="form-control" 
                                       id="confirm_password" minlength="6" 
                                       placeholder="Repetir contraseña" required>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i>
                        <strong>Recomendación:</strong> Usa contraseñas con letras, números y símbolos.
                        El administrador podrá cambiarla después desde su perfil.
                    </div>
                </div>
            </div>

            <br>

            <div class="form-group text-center">
                <button name="add_administrador" type="submit" class="btn btn-danger btn-lg">
                    <i class="fa fa-user-shield"></i> Registrar Administrador
                </button>
                <a href="index.php?page=all-users" class="btn btn-secondary btn-lg">
                    <i class="fa fa-times"></i> Cancelar
                </a>
            </div>
        </form>
    </div>

    <div class="col-sm-4">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <i class="fa fa-shield-alt"></i> Permisos de Administrador
            </div>
            <div class="card-body">
                <h5 class="card-title">Acceso Total</h5>
                <p class="card-text">
                    Los administradores tienen acceso completo al sistema:
                </p>
                <ul>
                    <li><strong>Gestión de Encargadas</strong>
                        <ul>
                            <li>Crear, editar, activar/desactivar</li>
                        </ul>
                    </li>
                    <li><strong>Gestión de Alumnos</strong>
                        <ul>
                            <li>Ver, crear, editar, eliminar</li>
                        </ul>
                    </li>
                    <li><strong>Gestión de Matrículas</strong>
                        <ul>
                            <li>Ver todas las matrículas</li>
                            <li>Cambiar estados</li>
                        </ul>
                    </li>
                    <li><strong>Estadísticas</strong>
                        <ul>
                            <li>Ver reportes completos</li>
                            <li>Acceso a toda la información</li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card border-warning mt-3">
            <div class="card-header bg-warning text-dark">
                <i class="fa fa-exclamation-triangle"></i> Seguridad
            </div>
            <div class="card-body">
                <p><strong>Recomendaciones:</strong></p>
                <ul class="mb-0">
                    <li>Usa contraseñas seguras</li>
                    <li>No compartas credenciales</li>
                    <li>Limita el número de administradores</li>
                    <li>Cambia contraseñas periódicamente</li>
                    <li>Cierra sesión al terminar</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
// Validar que las contraseñas coincidan
document.getElementById('confirm_password').addEventListener('input', function() {
    var password = document.getElementById('password').value;
    var confirm = this.value;
    
    if (password !== confirm) {
        this.setCustomValidity('Las contraseñas no coinciden');
    } else {
        this.setCustomValidity('');
    }
});
</script>