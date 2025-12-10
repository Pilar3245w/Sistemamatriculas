<?php 
$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    if ($corepage == $corepage) {
        $corepage = explode('.', $corepage);
        header('Location: index.php?page='.$corepage[0]);
    }
}

$id = base64_decode($_GET['id']);

// IMPORTANTE: Obtener la foto actual ANTES del if isset
$query_foto = "SELECT foto FROM alumno WHERE id_alumno = $id";
$result_foto = mysqli_query($db_con, $query_foto);
$row_foto = mysqli_fetch_array($result_foto);
$oldFoto = $row_foto['foto']; // Guardar foto actual

if (isset($_POST['updatestudent'])) {
    $nombre = mysqli_real_escape_string($db_con, $_POST['nombre']);
    $dni = mysqli_real_escape_string($db_con, $_POST['dni']);
    $direccion = mysqli_real_escape_string($db_con, $_POST['direccion']);
    $telefono = mysqli_real_escape_string($db_con, $_POST['telefono']);
    $fecha_nacimiento = mysqli_real_escape_string($db_con, $_POST['fecha_nacimiento']);
    $id_grado = mysqli_real_escape_string($db_con, $_POST['id_grado']);
    $id_seccion = mysqli_real_escape_string($db_con, $_POST['id_seccion']);
    
    // Procesar foto si se subió una nueva
    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] == 0) {
        // Se subió una nueva foto
        $photo_ext = explode('.', $_FILES['foto']['name']);
        $photo_ext = strtolower(end($photo_ext)); 
        $foto = $dni . '_' . date('Y-m-d-H-i-s') . '.' . $photo_ext;
    } else {
        // NO se subió foto nueva, mantener la actual
        $foto = $oldFoto;
    }

    $query = "UPDATE `alumno` SET 
              `nombre`='$nombre',
              `dni`='$dni',
              `direccion`='$direccion',
              `telefono`='$telefono',
              `fecha_nacimiento`='$fecha_nacimiento',
              `id_grado`='$id_grado',
              `id_seccion`='$id_seccion',
              `foto`='$foto' 
              WHERE `id_alumno`= $id";
    
    if (mysqli_query($db_con, $query)) {
        // Registrar en historial (solo si existe la tabla)
        $usuario = $_SESSION['user_login'];
        $descripcion = "Información actualizada del alumno";
        $historial = "INSERT INTO historial_cambios (id_alumno, tipo_cambio, descripcion, usuario) 
                     VALUES ($id, 'edicion', '$descripcion', '$usuario')";
        @mysqli_query($db_con, $historial); // @ para evitar error si no existe la tabla
        
        // Si se subió una NUEVA foto
        if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] == 0) {
            // Subir la nueva foto
            if (move_uploaded_file($_FILES['foto']['tmp_name'], 'images/'.$foto)) {
                // Eliminar foto anterior si existe y es diferente
                if (!empty($oldFoto) && $oldFoto != $foto && file_exists('images/'.$oldFoto)) {
                    @unlink('images/'.$oldFoto);
                }
                
                // Registrar cambio de foto en historial
                $desc_foto = "Fotografía actualizada";
                $hist_foto = "INSERT INTO historial_cambios (id_alumno, tipo_cambio, descripcion, usuario) 
                             VALUES ($id, 'foto', '$desc_foto', '$usuario')";
                @mysqli_query($db_con, $hist_foto);
            }
        }
        
        // Usar JavaScript para redirigir (evita error de headers)
        echo '<script>window.location.href = "index.php?page=all-student&edit=success";</script>';
        exit();
    } else {
        echo '<script>window.location.href = "index.php?page=all-student&edit=error";</script>';
        exit();
    }
}
?>

<h1 class="text-primary">
    <i class="fas fa-user-edit"></i> Editar Información de Alumno
    <small class="text-warning"> Actualizar Datos</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php">Panel de Control</a>
        </li>
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php?page=all-student">Todos los Alumnos</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Editar Alumno</li>
    </ol>
</nav>

<?php
if (isset($id)) {
    $query = "SELECT a.*, g.nombre_grado, s.nombre_seccion 
              FROM alumno a 
              LEFT JOIN grado g ON a.id_grado = g.id_grado
              LEFT JOIN seccion s ON a.id_seccion = s.id_seccion
              WHERE a.id_alumno = $id";
    $result = mysqli_query($db_con, $query);
    $row = mysqli_fetch_array($result);
}
?>

<div class="row">
    <div class="col-sm-8">
        <form enctype="multipart/form-data" method="POST" action="">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="nombre">Nombre Completo del Alumno *</label>
                        <input name="nombre" type="text" class="form-control" id="nombre" 
                               value="<?php echo htmlspecialchars($row['nombre']); ?>" required>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="dni">DNI *</label>
                        <input name="dni" type="text" class="form-control" id="dni" 
                               pattern="[0-9]{8,15}" maxlength="15"
                               value="<?php echo htmlspecialchars($row['dni']); ?>" required>
                        <small class="form-text text-muted">8-15 dígitos</small>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="direccion">Dirección *</label>
                <input name="direccion" type="text" class="form-control" id="direccion" 
                       value="<?php echo htmlspecialchars($row['direccion']); ?>" required>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="telefono">Teléfono de Contacto *</label>
                        <input name="telefono" type="text" class="form-control" id="telefono" 
                               pattern="[0-9]{7,15}" maxlength="15"
                               value="<?php echo htmlspecialchars($row['telefono']); ?>" required>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="fecha_nacimiento">Fecha de Nacimiento *</label>
                        <input name="fecha_nacimiento" type="date" class="form-control" 
                               id="fecha_nacimiento" 
                               value="<?php echo $row['fecha_nacimiento']; ?>" 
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
                                $selected = ($grado['id_grado'] == $row['id_grado']) ? 'selected' : '';
                                echo '<option value="'.$grado['id_grado'].'" '.$selected.'>'.
                                     $grado['nombre_grado'].'</option>';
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
                                $selected = ($seccion['id_seccion'] == $row['id_seccion']) ? 'selected' : '';
                                echo '<option value="'.$seccion['id_seccion'].'" '.$selected.'>Sección '.
                                     $seccion['nombre_seccion'].'</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="foto">Cambiar Fotografía (Opcional)</label>
                <input name="foto" type="file" class="form-control-file" id="foto" 
                       accept="image/png, image/jpeg, image/jpg">
                <small class="form-text text-muted">
                    <i class="fa fa-info-circle"></i> Dejar vacío para mantener la foto actual
                </small>
            </div>

            <div class="form-group text-center">
                <button name="updatestudent" type="submit" class="btn btn-primary btn-lg">
                    <i class="fa fa-save"></i> Actualizar Alumno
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
                <i class="fa fa-image"></i> Fotografía Actual
            </div>
            <div class="card-body text-center">
                <?php 
                if (!empty($row['foto']) && file_exists('images/'.$row['foto'])) {
                    $foto_actual = 'images/'.$row['foto'];
                } else {
                    $foto_actual = 'images/default-avatar.png';
                }
                ?>
                <img src="<?php echo $foto_actual; ?>" class="img-fluid rounded" 
                     onerror="this.src='images/default-avatar.png'" 
                     style="max-height: 300px;">
                <hr>
                <p class="text-muted"><strong>Alumno:</strong> <?php echo ucwords($row['nombre']); ?></p>
                <p class="text-muted"><strong>DNI:</strong> <?php echo $row['dni']; ?></p>
                <p class="text-muted">
                    <strong>Grado:</strong> <?php echo $row['nombre_grado']; ?><br>
                    <strong>Sección:</strong> <?php echo $row['nombre_seccion']; ?>
                </p>
            </div>
        </div>
        
        <div class="alert alert-warning mt-3">
            <i class="fa fa-exclamation-triangle"></i> <strong>Nota:</strong>
            <ul class="mb-0 small">
                <li>Solo sube una nueva foto si deseas cambiarla</li>
                <li>Si no subes nada, se mantendrá la foto actual</li>
                <li>Formatos permitidos: JPG, JPEG, PNG</li>
            </ul>
        </div>
    </div>
</div>