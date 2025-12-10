<?php 
$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    if ($corepage == $corepage) {
        $corepage = explode('.', $corepage);
        header('Location: index.php?page='.$corepage[0]);
    }
}

if (isset($_POST['addstudent'])) {
    $nombre = mysqli_real_escape_string($db_con, $_POST['nombre']);
    $dni = mysqli_real_escape_string($db_con, $_POST['dni']);
    $direccion = mysqli_real_escape_string($db_con, $_POST['direccion']);
    $telefono = mysqli_real_escape_string($db_con, $_POST['telefono']);
    $fecha_nacimiento = mysqli_real_escape_string($db_con, $_POST['fecha_nacimiento']);
    $id_grado = mysqli_real_escape_string($db_con, $_POST['id_grado']);
    $id_seccion = mysqli_real_escape_string($db_con, $_POST['id_seccion']);
    
    // Procesar foto
    $foto = null;
    if (!empty($_FILES['foto']['name'])) {
        $photo_ext = explode('.', $_FILES['foto']['name']);
        $photo_ext = end($photo_ext); 
        $foto = $dni . '_' . date('Y-m-d-H-i-s') . '.' . $photo_ext;
    }

    // Verificar si el DNI ya existe
    $check_dni = mysqli_query($db_con, "SELECT dni FROM alumno WHERE dni='$dni'");
    
    if (mysqli_num_rows($check_dni) > 0) {
        $datainsert['inserterror'] = '<p style="color: red;">El DNI ya está registrado en el sistema.</p>';
    } else {
        // Insertar alumno
        $query = "INSERT INTO `alumno`(`nombre`, `dni`, `direccion`, `telefono`, `fecha_nacimiento`, `id_grado`, `id_seccion`, `foto`) 
                  VALUES ('$nombre', '$dni', '$direccion', '$telefono', '$fecha_nacimiento', '$id_grado', '$id_seccion', '$foto')";
        
        if (mysqli_query($db_con, $query)) {
            $id_alumno = mysqli_insert_id($db_con);
            
            // Registrar en historial
            $usuario = $_SESSION['user_login'];
            $descripcion = "Alumno registrado en el sistema: " . $nombre;
            $historial = "INSERT INTO historial_cambios (id_alumno, tipo_cambio, descripcion, usuario) 
                         VALUES ($id_alumno, 'creacion', '$descripcion', '$usuario')";
            mysqli_query($db_con, $historial);
            
            // Crear matrícula automáticamente
            $anio_actual = date('Y');
            $id_encargada = $_SESSION['user_id'];
            $id_estado = 2; // Estado: Pendiente
            
            $query_matricula = "INSERT INTO `matricula`(`id_alumno`, `id_encargada`, `id_estado`, `fecha_matricula`, `anio_academico`) 
                               VALUES ('$id_alumno', '$id_encargada', '$id_estado', CURDATE(), '$anio_actual')";
            mysqli_query($db_con, $query_matricula);
            
            // Registrar matrícula en historial
            $desc_matricula = "Matrícula creada para el año " . $anio_actual;
            $hist_matricula = "INSERT INTO historial_cambios (id_alumno, tipo_cambio, descripcion, usuario) 
                              VALUES ($id_alumno, 'matricula', '$desc_matricula', '$usuario')";
            mysqli_query($db_con, $hist_matricula);
            
            // Mover foto si se subió
            if ($foto && move_uploaded_file($_FILES['foto']['tmp_name'], 'images/'.$foto)) {
                $datainsert['insertsucess'] = '<p style="color: green;">Alumno registrado exitosamente y matrícula creada.</p>';
            } else {
                $datainsert['insertsucess'] = '<p style="color: green;">Alumno registrado exitosamente (sin foto).</p>';
            }
            
            // Limpiar variables para nuevo registro
            $nombre = $dni = $direccion = $telefono = $fecha_nacimiento = $id_grado = $id_seccion = '';
            unset($_POST);
        } else {
            $datainsert['inserterror'] = '<p style="color: red;">Error al registrar alumno: ' . mysqli_error($db_con) . '</p>';
        }
    }
}
?>

<h1 class="text-primary">
    <i class="fas fa-user-plus"></i> Agregar Alumno
    <small class="text-warning"> Nuevo Estudiante</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php">Panel de Control</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Agregar Alumno</li>
    </ol>
</nav>

<div class="row">
    <div class="col-sm-8">
        <?php if (isset($datainsert)) { ?>
        <div role="alert" aria-live="assertive" aria-atomic="true" 
             class="toast fade show" data-autohide="true" data-animation="true" data-delay="3000">
            <div class="toast-header">
                <strong class="mr-auto">Registro de Alumno</strong>
                <small><?php echo date('d-M-Y'); ?></small>
                <button type="button" class="ml-2 mb-1 close" data-dismiss="toast" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="toast-body">
                <?php 
                if (isset($datainsert['insertsucess'])) {
                    echo $datainsert['insertsucess'];
                }
                if (isset($datainsert['inserterror'])) {
                    echo $datainsert['inserterror'];
                }
                ?>
            </div>
        </div>
        <?php } ?>

        <form enctype="multipart/form-data" method="POST" action="">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="nombre">Nombre Completo del Alumno *</label>
                        <input name="nombre" type="text" class="form-control" id="nombre" 
                               value="<?= isset($nombre) ? htmlspecialchars($nombre) : ''; ?>" required>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="dni">DNI *</label>
                        <input name="dni" type="text" class="form-control" id="dni" 
                               pattern="[0-9]{8,15}" maxlength="15"
                               value="<?= isset($dni) ? htmlspecialchars($dni) : ''; ?>" 
                               placeholder="Documento de identidad" required>
                        <small class="form-text text-muted">8-15 dígitos</small>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="direccion">Dirección *</label>
                <input name="direccion" type="text" class="form-control" id="direccion" 
                       value="<?= isset($direccion) ? htmlspecialchars($direccion) : ''; ?>" required>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="telefono">Teléfono de Contacto *</label>
                        <input name="telefono" type="text" class="form-control" id="telefono" 
                               pattern="[0-9]{7,15}" maxlength="15"
                               value="<?= isset($telefono) ? htmlspecialchars($telefono) : ''; ?>" 
                               placeholder="Ej: 987654321" required>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="fecha_nacimiento">Fecha de Nacimiento *</label>
                        <input name="fecha_nacimiento" type="date" class="form-control" 
                               id="fecha_nacimiento" 
                               value="<?= isset($fecha_nacimiento) ? $fecha_nacimiento : ''; ?>" 
                               max="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="id_grado">Grado *</label>
                        <select name="id_grado" class="form-control" id="id_grado" required>
                            <option value="">Selecciona un grado</option>
                            <?php 
                            $grados = mysqli_query($db_con, "SELECT * FROM grado ORDER BY id_grado");
                            while ($grado = mysqli_fetch_array($grados)) {
                                $selected = (isset($id_grado) && $id_grado == $grado['id_grado']) ? 'selected' : '';
                                echo '<option value="'.$grado['id_grado'].'" '.$selected.'>'.$grado['nombre_grado'].'</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="id_seccion">Sección *</label>
                        <select name="id_seccion" class="form-control" id="id_seccion" required>
                            <option value="">Selecciona una sección</option>
                            <?php 
                            $secciones = mysqli_query($db_con, "SELECT * FROM seccion ORDER BY nombre_seccion");
                            while ($seccion = mysqli_fetch_array($secciones)) {
                                $selected = (isset($id_seccion) && $id_seccion == $seccion['id_seccion']) ? 'selected' : '';
                                echo '<option value="'.$seccion['id_seccion'].'" '.$selected.'>Sección '.$seccion['nombre_seccion'].'</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="foto">Fotografía del Alumno (Opcional)</label>
                <input name="foto" type="file" class="form-control-file" id="foto" 
                       accept="image/png, image/jpeg, image/jpg">
                <small class="form-text text-muted">Formatos aceptados: JPG, JPEG, PNG</small>
            </div>

            <div class="form-group text-center">
                <button name="addstudent" type="submit" class="btn btn-primary btn-lg">
                    <i class="fa fa-save"></i> Registrar Alumno
                </button>
                <a href="index.php?page=all-student" class="btn btn-secondary btn-lg">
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
                <h5 class="card-title">Registro de Alumnos</h5>
                <p class="card-text">
                    Al registrar un nuevo alumno, se creará automáticamente una matrícula 
                    en estado "Pendiente" para el año académico actual.
                </p>
                <hr>
                <p><strong>Campos obligatorios:</strong></p>
                <ul>
                    <li>Nombre completo</li>
                    <li>DNI (único)</li>
                    <li>Dirección</li>
                    <li>Teléfono</li>
                    <li>Fecha de nacimiento</li>
                    <li>Grado y Sección</li>
                </ul>
            </div>
        </div>
    </div>
</div>
