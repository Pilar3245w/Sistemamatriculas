<?php 
require_once 'db_con.php'; 
session_start();

// Si ya está logueado, redirigir al panel
if(isset($_SESSION['user_login'])){
    header('Location: index.php');
    exit();
}

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($db_con, $_POST['username']);
    $password = $_POST['password'];
    $input_arr = array();

    // Validaciones
    if (empty($username)) {
        $input_arr['input_user_error'] = "El usuario es requerido!";
    }

    if (empty($password)) {
        $input_arr['input_pass_error'] = "La contraseña es requerida!";
    }

    if(count($input_arr) == 0) {
        // Primero buscar en administradores
        $query_admin = "SELECT * FROM `administrador` WHERE `usuario` = '$username'";
        $result_admin = mysqli_query($db_con, $query_admin);
        
        // Si no es admin, buscar en encargadas
        $query_encargada = "SELECT * FROM `encargada` WHERE `username` = '$username'";
        $result_encargada = mysqli_query($db_con, $query_encargada);
        
        // Verificar si es administrador
        if (mysqli_num_rows($result_admin) == 1) {
            $row = mysqli_fetch_assoc($result_admin);
            if (password_verify($password, $row['contraseña']) || $row['contraseña'] == md5($password)) {
                $_SESSION['user_login'] = $username;
                $_SESSION['user_type'] = 'administrador';
                $_SESSION['user_id'] = $row['id_administrador'];
                $_SESSION['user_name'] = $row['nombre'];
                header('Location: index.php');
                exit();
            } else {
                $worngpass = "Contraseña o Usuario Incorrectos!";
            }
        } 
        // Verificar si es encargada
        elseif (mysqli_num_rows($result_encargada) == 1) {
            $row = mysqli_fetch_assoc($result_encargada);
            
            if ($row['status'] == 'activo') {
                if (password_verify($password, $row['password']) || $row['password'] == md5($password)) {
                    $_SESSION['user_login'] = $username;
                    $_SESSION['user_type'] = 'encargada';
                    $_SESSION['user_id'] = $row['id_encargada'];
                    $_SESSION['user_name'] = $row['nombre'];
                    
                    $update_login = "UPDATE `encargada` SET `last_login` = NOW() WHERE `id_encargada` = ".$row['id_encargada'];
                    mysqli_query($db_con, $update_login);
                    
                    header('Location: index.php');
                    exit();
                } else {
                    $worngpass = "Contraseña o Usuario Incorrectos!";
                }
            } else {
                $status_inactive = "Su cuenta está inactiva. Contacte al administrador del sistema.";
            }
        } 
        else {
            $usernameerr = "El nombre de usuario no existe";
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/login-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <title>I.E Dean Valdivia - Sistema de Matrículas</title>
</head>
<body>
    <div class="login-container">
        <!-- Lado Izquierdo - Formulario -->
        <div class="login-left">
            <div class="login-form-wrapper">
                <div class="login-title">Iniciar Sesión</div>
                <div class="login-subtitle">Sistema de Gestión de Matrículas 2025</div>
                
                <!-- Alertas de Error -->
                <?php if(isset($usernameerr)){ ?>
                    <div class="alert-box">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $usernameerr; ?></span>
                    </div>
                <?php } ?>
                
                <?php if(isset($worngpass)){ ?>
                    <div class="alert-box">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $worngpass; ?></span>
                    </div>
                <?php } ?>
                
                <?php if(isset($status_inactive)){ ?>
                    <div class="alert-box">
                        <i class="fas fa-ban"></i>
                        <span><?php echo $status_inactive; ?></span>
                    </div>
                <?php } ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Usuario</label>
                        <div class="input-group">
                            <i class="fas fa-user"></i>
                            <input type="text" 
                                   class="form-control" 
                                   id="username"
                                   name="username" 
                                   placeholder="Ingrese su usuario"
                                   value="<?= isset($username) ? htmlspecialchars($username) : ''; ?>">
                        </div>
                        <?php if(isset($input_arr['input_user_error'])){ ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-triangle"></i>
                                <?php echo $input_arr['input_user_error']; ?>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <div class="input-group">
                            <i class="fas fa-lock"></i>
                            <input type="password" 
                                   class="form-control" 
                                   id="password"
                                   name="password" 
                                   placeholder="Ingrese su contraseña">
                        </div>
                        <?php if(isset($input_arr['input_pass_error'])){ ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-triangle"></i>
                                <?php echo $input_arr['input_pass_error']; ?>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <button type="submit" name="login" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                    </button>
                </form>
                
                <div class="footer-text">
                    <p>¿Problemas para acceder?</p>
                    <p><a href="mailto:soporte@deanvaldivia.edu.pe">Contacte al administrador</a></p>
                </div>
            </div>
        </div>
        
        <!-- Lado Derecho - Logo -->
        <div class="login-right">
            <!-- Formas decorativas -->
            <div class="bg-shape shape-1"></div>
            <div class="bg-shape shape-2"></div>
            <div class="bg-shape shape-3"></div>
            
            <div class="logo-container">
                <img src="images/DEAN.png" alt="Logo I.E Dean Valdivia" onerror="this.style.display='none'">
                <div class="logo-title">I.E Dean Valdivia</div>
                <div class="logo-subtitle">Institución Educativa Emblemática</div>
            </div>
        </div>
    </div>

    <script src="../js/jquery-3.5.1.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>