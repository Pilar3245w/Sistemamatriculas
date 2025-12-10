<?php 
$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    if ($corepage == $corepage) {
        $corepage = explode('.', $corepage);
        header('Location: index.php?page='.$corepage[0]);
    }
}

// Obtener ID del alumno
$id = base64_decode($_GET['id']);

// Procesar cambio de foto
if (isset($_POST['cambiar_foto'])) {
    if (!empty($_FILES['nueva_foto']['name'])) {
        $foto_antigua = '';
        // Primero obtener foto antigua
        $query_foto = mysqli_query($db_con, "SELECT foto FROM alumno WHERE id_alumno=$id");
        $row_foto = mysqli_fetch_array($query_foto);
        $foto_antigua = $row_foto['foto'];
        
        $photo_ext = explode('.', $_FILES['nueva_foto']['name']);
        $photo_ext = end($photo_ext);
        
        // Obtener DNI para nombre de archivo
        $query_dni = mysqli_query($db_con, "SELECT dni FROM alumno WHERE id_alumno=$id");
        $row_dni = mysqli_fetch_array($query_dni);
        $dni = $row_dni['dni'];
        
        $nueva_foto = $dni . '_' . date('Y-m-d-H-i-s') . '.' . $photo_ext;
        
        if (move_uploaded_file($_FILES['nueva_foto']['tmp_name'], 'images/'.$nueva_foto)) {
            // Actualizar en BD
            $update_foto = "UPDATE alumno SET foto='$nueva_foto' WHERE id_alumno=$id";
            if (mysqli_query($db_con, $update_foto)) {
                // Eliminar foto anterior
                if (!empty($foto_antigua) && file_exists('images/'.$foto_antigua)) {
                    unlink('images/'.$foto_antigua);
                }
                
                // Registrar en historial
                $cambio = "Cambió la fotografía del alumno";
                $usuario = $_SESSION['user_login'];
                $registro_historial = "INSERT INTO historial_cambios (id_alumno, tipo_cambio, descripcion, usuario, fecha) 
                                      VALUES ($id, 'foto', '$cambio', '$usuario', NOW())";
                mysqli_query($db_con, $registro_historial);
                
                $foto_actualizada = true;
            }
        }
    }
}

// Consultar información completa del alumno
$query = "SELECT a.*, 
          g.nombre_grado, 
          s.nombre_seccion,
          m.id_matricula,
          m.fecha_matricula,
          m.anio_academico,
          e.descripcion as estado_matricula,
          e.id_estado,
          enc.nombre as encargada_nombre
          FROM alumno a 
          LEFT JOIN grado g ON a.id_grado = g.id_grado
          LEFT JOIN seccion s ON a.id_seccion = s.id_seccion
          LEFT JOIN matricula m ON a.id_alumno = m.id_alumno
          LEFT JOIN estado_matricula e ON m.id_estado = e.id_estado
          LEFT JOIN encargada enc ON m.id_encargada = enc.id_encargada
          WHERE a.id_alumno = $id";

$result = mysqli_query($db_con, $query);
$alumno = mysqli_fetch_array($result);

if (!$alumno) {
    header('Location: index.php?page=all-student');
    exit();
}

// Calcular edad
$edad = '';
if ($alumno['fecha_nacimiento']) {
    $fecha_nac = new DateTime($alumno['fecha_nacimiento']);
    $hoy = new DateTime();
    $edad = $hoy->diff($fecha_nac)->y;
}
?>

<h1 class="text-primary">
    <i class="fas fa-id-card"></i> Ficha del Alumno
    <small class="text-warning"> Información Completa</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php">Panel de Control</a>
        </li>
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php?page=all-student">Todos los Alumnos</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">
            <?php echo ucwords($alumno['nombre']); ?>
        </li>
    </ol>
</nav>

<!-- Alerta de éxito al cambiar foto -->
<?php if(isset($foto_actualizada)) { ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <strong><i class="fa fa-check-circle"></i> ¡Éxito!</strong> La fotografía se actualizó correctamente.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
<?php } ?>

<!-- Botones de Acción -->
<div class="mb-3 d-print-none">
    <a href="index.php?page=editstudent&id=<?php echo base64_encode($alumno['id_alumno']); ?>&foto=<?php echo base64_encode($alumno['foto']); ?>" 
       class="btn btn-warning">
        <i class="fa fa-edit"></i> Editar Información
    </a>
    <a href="index.php?page=all-student" class="btn btn-secondary">
        <i class="fa fa-arrow-left"></i> Volver al Listado
    </a>
    <a href="index.php?page=exportar-pdf-alumno&id=<?php echo base64_encode($alumno['id_alumno']); ?>" 
       class="btn btn-danger" target="_blank">
        <i class="fa fa-file-pdf"></i> Exportar a PDF
    </a>
</div>

<div class="row">
    <!-- Columna Izquierda: Foto y Datos Básicos -->
    <div class="col-md-4">
        <!-- Foto del Alumno -->
        <div class="card mb-3">
            <div class="card-header bg-primary text-white text-center">
                <i class="fa fa-camera"></i> Fotografía
            </div>
            <div class="card-body text-center">
                <?php 
                $foto_path = !empty($alumno['foto']) ? 'images/'.$alumno['foto'] : 'images/default-avatar.png';
                ?>
                <img src="<?php echo $foto_path; ?>" 
                     class="img-fluid rounded shadow-lg" 
                     style="max-height: 350px; object-fit: cover;"
                     onerror="this.src='images/default-avatar.png'"
                     alt="Foto de <?php echo $alumno['nombre']; ?>">
                <hr>
                <h4 class="text-primary mb-0"><?php echo ucwords($alumno['nombre']); ?></h4>
                <p class="text-muted">DNI: <?php echo $alumno['dni']; ?></p>
                
                <!-- Botón para cambiar foto -->
                <button type="button" class="btn btn-sm btn-outline-primary d-print-none" 
                        data-toggle="modal" data-target="#modalCambiarFoto">
                    <i class="fa fa-camera"></i> Cambiar Foto
                </button>
            </div>
        </div>

        <!-- Estado de Matrícula -->
        <div class="card mb-3">
            <div class="card-header text-white text-center
                <?php 
                if ($alumno['id_estado'] == 1) echo 'bg-success';
                elseif ($alumno['id_estado'] == 2) echo 'bg-warning';
                elseif ($alumno['id_estado'] == 3 || $alumno['id_estado'] == 4) echo 'bg-danger';
                else echo 'bg-secondary';
                ?>">
                <i class="fa fa-info-circle"></i> Estado de Matrícula
            </div>
            <div class="card-body text-center">
                <?php if ($alumno['estado_matricula']) { ?>
                    <h2>
                        <span class="badge badge-<?php 
                        if ($alumno['id_estado'] == 1) echo 'success';
                        elseif ($alumno['id_estado'] == 2) echo 'warning';
                        elseif ($alumno['id_estado'] == 3 || $alumno['id_estado'] == 4) echo 'danger';
                        else echo 'secondary';
                        ?> p-3" style="font-size: 1.5rem;">
                            <?php echo $alumno['estado_matricula']; ?>
                        </span>
                    </h2>
                    <hr>
                    <p class="mb-1"><strong>Año Académico:</strong></p>
                    <h4 class="text-primary"><?php echo $alumno['anio_academico']; ?></h4>
                    <p class="mb-1"><strong>Fecha de Matrícula:</strong></p>
                    <p><?php echo date('d/m/Y', strtotime($alumno['fecha_matricula'])); ?></p>
                <?php } else { ?>
                    <span class="badge badge-secondary p-3">Sin Matrícula</span>
                    <p class="mt-2">Este alumno no tiene matrícula registrada</p>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- Columna Derecha: Información Detallada -->
    <div class="col-md-8">
        <!-- Datos Personales -->
        <div class="card mb-3">
            <div class="card-header bg-info text-white">
                <i class="fa fa-user"></i> Datos Personales
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong><i class="fa fa-id-card text-primary"></i> DNI:</strong></td>
                                <td><?php echo $alumno['dni']; ?></td>
                            </tr>
                            <tr>
                                <td><strong><i class="fa fa-user text-primary"></i> Nombre Completo:</strong></td>
                                <td><?php echo ucwords($alumno['nombre']); ?></td>
                            </tr>
                            <tr>
                                <td><strong><i class="fa fa-birthday-cake text-primary"></i> Fecha de Nacimiento:</strong></td>
                                <td>
                                    <?php 
                                    if ($alumno['fecha_nacimiento']) {
                                        echo date('d/m/Y', strtotime($alumno['fecha_nacimiento'])); 
                                    } else {
                                        echo 'No registrado';
                                    }
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong><i class="fa fa-child text-primary"></i> Edad:</strong></td>
                                <td><?php echo $edad ? $edad . ' años' : 'N/A'; ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong><i class="fa fa-phone text-success"></i> Teléfono:</strong></td>
                                <td><?php echo $alumno['telefono'] ?: 'No registrado'; ?></td>
                            </tr>
                            <tr>
                                <td><strong><i class="fa fa-map-marker-alt text-danger"></i> Dirección:</strong></td>
                                <td><?php echo ucwords($alumno['direccion']) ?: 'No registrado'; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Datos Académicos -->
        <div class="card mb-3">
            <div class="card-header bg-success text-white">
                <i class="fa fa-graduation-cap"></i> Información Académica
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-6">
                        <div class="card border-primary">
                            <div class="card-body">
                                <i class="fa fa-book fa-3x text-primary mb-2"></i>
                                <h5>Grado</h5>
                                <h3 class="text-primary">
                                    <?php echo $alumno['nombre_grado'] ?: 'No asignado'; ?>
                                </h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-info">
                            <div class="card-body">
                                <i class="fa fa-users fa-3x text-info mb-2"></i>
                                <h5>Sección</h5>
                                <h3 class="text-info">
                                    <?php echo $alumno['nombre_seccion'] ? 'Sección ' . $alumno['nombre_seccion'] : 'No asignado'; ?>
                                </h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if ($alumno['nombre_grado'] && $alumno['nombre_seccion']) { ?>
                <hr>
                <div class="alert alert-info mb-0">
                    <i class="fa fa-info-circle"></i>
                    <strong>Aula Asignada:</strong> 
                    <?php echo $alumno['nombre_grado'] . ' - Sección ' . $alumno['nombre_seccion']; ?>
                </div>
                <?php } ?>
            </div>
        </div>

        <!-- Información de Matrícula -->
        <?php if ($alumno['id_matricula']) { ?>
        <div class="card mb-3">
            <div class="card-header bg-warning text-dark">
                <i class="fa fa-file-alt"></i> Detalles de Matrícula
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong><i class="fa fa-hashtag text-warning"></i> Nº de Matrícula:</strong></td>
                                <td><?php echo str_pad($alumno['id_matricula'], 6, '0', STR_PAD_LEFT); ?></td>
                            </tr>
                            <tr>
                                <td><strong><i class="fa fa-calendar text-warning"></i> Año Académico:</strong></td>
                                <td><?php echo $alumno['anio_academico']; ?></td>
                            </tr>
                            <tr>
                                <td><strong><i class="fa fa-calendar-check text-warning"></i> Fecha de Matrícula:</strong></td>
                                <td><?php echo date('d/m/Y', strtotime($alumno['fecha_matricula'])); ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong><i class="fa fa-info-circle text-warning"></i> Estado:</strong></td>
                                <td>
                                    <span class="badge badge-<?php 
                                    if ($alumno['id_estado'] == 1) echo 'success';
                                    elseif ($alumno['id_estado'] == 2) echo 'warning';
                                    elseif ($alumno['id_estado'] == 3 || $alumno['id_estado'] == 4) echo 'danger';
                                    else echo 'secondary';
                                    ?>">
                                        <?php echo $alumno['estado_matricula']; ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong><i class="fa fa-user-tie text-warning"></i> Registrado por:</strong></td>
                                <td><?php echo ucwords($alumno['encargada_nombre']) ?: 'No disponible'; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php } ?>

        <!-- Historial de Cambios -->
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <i class="fa fa-history"></i> Historial de Cambios
            </div>
            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                <?php
                // Consultar historial de cambios
                $historial_query = "SELECT * FROM historial_cambios 
                                   WHERE id_alumno = $id 
                                   ORDER BY fecha DESC 
                                   LIMIT 20";
                $historial_result = mysqli_query($db_con, $historial_query);
                
                if ($historial_result && mysqli_num_rows($historial_result) > 0) {
                    while ($cambio = mysqli_fetch_array($historial_result)) {
                        $icon = '';
                        $color = '';
                        switch($cambio['tipo_cambio']) {
                            case 'creacion':
                                $icon = 'fa-plus-circle';
                                $color = 'success';
                                break;
                            case 'edicion':
                                $icon = 'fa-edit';
                                $color = 'warning';
                                break;
                            case 'foto':
                                $icon = 'fa-camera';
                                $color = 'info';
                                break;
                            case 'matricula':
                                $icon = 'fa-file-alt';
                                $color = 'primary';
                                break;
                            default:
                                $icon = 'fa-info-circle';
                                $color = 'secondary';
                        }
                        ?>
                        <div class="media mb-3 pb-3 border-bottom">
                            <div class="mr-3">
                                <i class="fa <?php echo $icon; ?> fa-2x text-<?php echo $color; ?>"></i>
                            </div>
                            <div class="media-body">
                                <h6 class="mt-0 mb-1"><?php echo ucfirst($cambio['descripcion']); ?></h6>
                                <small class="text-muted">
                                    <i class="fa fa-user"></i> <?php echo $cambio['usuario']; ?> - 
                                    <i class="fa fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($cambio['fecha'])); ?>
                                </small>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    ?>
                    <div class="text-center text-muted py-4">
                        <i class="fa fa-info-circle fa-3x mb-3"></i>
                        <p>No hay historial de cambios registrado</p>
                        <small>Los cambios se registrarán a partir de ahora</small>
                    </div>
                    <?php
                }
                ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal para cambiar foto -->
<div class="modal fade" id="modalCambiarFoto" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fa fa-camera"></i> Cambiar Fotografía
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <img src="<?php echo $foto_path; ?>" 
                             class="img-fluid rounded" 
                             style="max-height: 200px;"
                             id="preview-foto"
                             onerror="this.src='images/default-avatar.png'">
                    </div>
                    <div class="form-group">
                        <label for="nueva_foto">Seleccionar nueva fotografía:</label>
                        <input type="file" class="form-control-file" id="nueva_foto" 
                               name="nueva_foto" accept="image/*" required
                               onchange="previewImage(this)">
                        <small class="form-text text-muted">
                            Formatos permitidos: JPG, JPEG, PNG. Tamaño máximo: 5MB
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-times"></i> Cancelar
                    </button>
                    <button type="submit" name="cambiar_foto" class="btn btn-primary">
                        <i class="fa fa-save"></i> Guardar Foto
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Script para preview de imagen -->
<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview-foto').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<!-- Estilos para impresión (ocultos por defecto) -->
<style>
@media print {
    .d-print-none {
        display: none !important;
    }
}
</style>