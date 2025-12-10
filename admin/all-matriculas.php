<?php 
$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    if ($corepage == $corepage) {
        $corepage = explode('.', $corepage);
        header('Location: index.php?page='.$corepage[0]);
    }
}

// Actualizar estado de matrícula si se envió el formulario
if (isset($_POST['update_estado'])) {
    $id_matricula = mysqli_real_escape_string($db_con, $_POST['id_matricula']);
    $nuevo_estado = mysqli_real_escape_string($db_con, $_POST['nuevo_estado']);
    
    $update = "UPDATE `matricula` SET `id_estado` = '$nuevo_estado' WHERE `id_matricula` = '$id_matricula'";
    if (mysqli_query($db_con, $update)) {
        $success_message = "Estado actualizado correctamente";
    } else {
        $error_message = "Error al actualizar estado";
    }
}

// Activar TODAS las matrículas pendientes
if (isset($_POST['activar_todas'])) {
    // id_estado = 2 es "Pendiente", id_estado = 1 es "Activa"
    $count_query = mysqli_query($db_con, "SELECT COUNT(*) as total FROM `matricula` WHERE `id_estado` = 2");
    $count_row = mysqli_fetch_array($count_query);
    $total_pendientes = $count_row['total'];
    
    if ($total_pendientes > 0) {
        $update_all = "UPDATE `matricula` SET `id_estado` = 1 WHERE `id_estado` = 2";
        if (mysqli_query($db_con, $update_all)) {
            $success_message = "Se activaron correctamente $total_pendientes matrículas pendientes";
        } else {
            $error_message = "Error al activar matrículas";
        }
    } else {
        $error_message = "No hay matrículas pendientes para activar";
    }
}
?>

<h1 class="text-primary">
    <i class="fas fa-file-alt"></i> Todas las Matrículas
    <small class="text-warning"> Gestión de Matrículas</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php">Panel de Control</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Matrículas</li>
    </ol>
</nav>

<?php if(isset($success_message) || isset($error_message)) { ?>
<div role="alert" aria-live="assertive" aria-atomic="true" 
     class="toast fade show" data-autohide="true" data-animation="true" data-delay="4000">
    <div class="toast-header">
        <strong class="mr-auto">Actualización de Estado</strong>
        <small><?php echo date('d-M-Y'); ?></small>
        <button type="button" class="ml-2 mb-1 close" data-dismiss="toast" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <div class="toast-body">
        <?php 
        if (isset($success_message)) {
            echo "<p style='color: green; font-weight: bold;'>".$success_message."</p>";
        }
        if (isset($error_message)) {
            echo "<p style='color: red; font-weight: bold;'>".$error_message."</p>";
        }
        ?>
    </div>
</div>
<?php } ?>

<!-- Botón de Activación Masiva -->
<?php 
$pendientes_count = mysqli_query($db_con, "SELECT COUNT(*) as total FROM matricula WHERE id_estado = 2");
$total_pendientes_display = mysqli_fetch_array($pendientes_count)['total'];
?>

<?php if ($total_pendientes_display > 0): ?>
<div class="alert alert-warning mb-3">
    <div class="row align-items-center">
        <div class="col-md-8">
            <i class="fa fa-exclamation-triangle"></i> 
            Hay <strong><?php echo $total_pendientes_display; ?></strong> matrícula(s) pendiente(s) de activación.
        </div>
        <div class="col-md-4 text-right">
            <form method="POST" style="display: inline;" 
                  onsubmit="return confirm('¿Desea activar TODAS las <?php echo $total_pendientes_display; ?> matrículas pendientes?');">
                <button type="submit" name="activar_todas" class="btn btn-success">
                    <i class="fa fa-check-circle"></i> Activar Todas las Pendientes
                </button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Filtros -->
<div class="card mb-3">
    <div class="card-header bg-secondary text-white">
        <i class="fa fa-filter"></i> Filtros
    </div>
    <div class="card-body">
        <form method="GET" action="index.php">
            <input type="hidden" name="page" value="all-matriculas">
            <div class="row">
                <div class="col-md-3">
                    <select name="filter_estado" class="form-control">
                        <option value="">Todos los estados</option>
                        <?php 
                        $estados = mysqli_query($db_con, "SELECT * FROM estado_matricula");
                        while ($estado = mysqli_fetch_array($estados)) {
                            $selected = (isset($_GET['filter_estado']) && $_GET['filter_estado'] == $estado['id_estado']) ? 'selected' : '';
                            echo '<option value="'.$estado['id_estado'].'" '.$selected.'>'.$estado['descripcion'].'</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="filter_grado" class="form-control">
                        <option value="">Todos los grados</option>
                        <?php 
                        $grados = mysqli_query($db_con, "SELECT * FROM grado ORDER BY id_grado");
                        while ($grado = mysqli_fetch_array($grados)) {
                            $selected = (isset($_GET['filter_grado']) && $_GET['filter_grado'] == $grado['id_grado']) ? 'selected' : '';
                            echo '<option value="'.$grado['id_grado'].'" '.$selected.'>'.$grado['nombre_grado'].'</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="filter_anio" class="form-control" 
                           placeholder="Año académico" 
                           value="<?php echo isset($_GET['filter_anio']) ? htmlspecialchars($_GET['filter_anio']) : ''; ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-search"></i> Filtrar
                    </button>
                    <a href="index.php?page=all-matriculas" class="btn btn-secondary">
                        <i class="fa fa-redo"></i> Limpiar
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-striped table-hover table-bordered" id="data">
        <thead class="thead-dark">
            <tr>
                <th scope="col">#</th>
                <th scope="col">Alumno</th>
                <th scope="col">DNI</th>
                <th scope="col">Grado</th>
                <th scope="col">Sección</th>
                <th scope="col">Año Académico</th>
                <th scope="col">Fecha Matrícula</th>
                <th scope="col">Estado</th>
                <th scope="col">Encargada</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            // Construir query con filtros
            $where_clauses = array();
            
            if (isset($_GET['filter_estado']) && !empty($_GET['filter_estado'])) {
                $where_clauses[] = "m.id_estado = '".mysqli_real_escape_string($db_con, $_GET['filter_estado'])."'";
            }
            
            if (isset($_GET['filter_grado']) && !empty($_GET['filter_grado'])) {
                $where_clauses[] = "a.id_grado = '".mysqli_real_escape_string($db_con, $_GET['filter_grado'])."'";
            }
            
            if (isset($_GET['filter_anio']) && !empty($_GET['filter_anio'])) {
                $where_clauses[] = "m.anio_academico = '".mysqli_real_escape_string($db_con, $_GET['filter_anio'])."'";
            }
            
            $where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";
            
            $query = mysqli_query($db_con, "
                SELECT m.*, 
                       a.nombre as alumno_nombre, 
                       a.dni,
                       g.nombre_grado, 
                       s.nombre_seccion,
                       e.descripcion as estado_descripcion,
                       enc.nombre as encargada_nombre
                FROM matricula m 
                INNER JOIN alumno a ON m.id_alumno = a.id_alumno
                LEFT JOIN grado g ON a.id_grado = g.id_grado
                LEFT JOIN seccion s ON a.id_seccion = s.id_seccion
                LEFT JOIN estado_matricula e ON m.id_estado = e.id_estado
                LEFT JOIN encargada enc ON m.id_encargada = enc.id_encargada
                $where_sql
                ORDER BY m.fecha_matricula DESC
            ");
            
            $i = 1;
            while ($result = mysqli_fetch_array($query)) { 
            ?>
            <tr>
                <td><?php echo $i; ?></td>
                <td><?php echo ucwords($result['alumno_nombre']); ?></td>
                <td><?php echo $result['dni']; ?></td>
                <td><?php echo $result['nombre_grado'] ?: 'N/A'; ?></td>
                <td><?php echo $result['nombre_seccion'] ?: 'N/A'; ?></td>
                <td><?php echo $result['anio_academico']; ?></td>
                <td><?php echo date('d/m/Y', strtotime($result['fecha_matricula'])); ?></td>
                <td>
                    <?php 
                    $badge_class = '';
                    switch($result['estado_descripcion']) {
                        case 'Activa': $badge_class = 'badge-success'; break;
                        case 'Pendiente': $badge_class = 'badge-warning'; break;
                        case 'Retirada': $badge_class = 'badge-danger'; break;
                        case 'Transladada': $badge_class = 'badge-info'; break;
                        case 'Finalizada': $badge_class = 'badge-secondary'; break;
                        default: $badge_class = 'badge-secondary';
                    }
                    echo '<span class="badge '.$badge_class.'">'.$result['estado_descripcion'].'</span>';
                    ?>
                </td>
                <td><?php echo ucwords($result['encargada_nombre']) ?: 'N/A'; ?></td>
                <td>
                    <button type="button" class="btn btn-xs btn-primary" 
                            data-toggle="modal" 
                            data-target="#modalEstado<?php echo $result['id_matricula']; ?>"
                            title="Cambiar estado">
                        <i class="fa fa-edit"></i>
                    </button>
                    
                    <!-- Modal para cambiar estado -->
                    <div class="modal fade" id="modalEstado<?php echo $result['id_matricula']; ?>" 
                         tabindex="-1" role="dialog">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Cambiar Estado de Matrícula</h5>
                                    <button type="button" class="close" data-dismiss="modal">
                                        <span>&times;</span>
                                    </button>
                                </div>
                                <form method="POST" action="">
                                    <div class="modal-body">
                                        <input type="hidden" name="id_matricula" 
                                               value="<?php echo $result['id_matricula']; ?>">
                                        <p><strong>Alumno:</strong> <?php echo ucwords($result['alumno_nombre']); ?></p>
                                        <p><strong>Estado actual:</strong> 
                                           <span class="badge <?php echo $badge_class; ?>">
                                               <?php echo $result['estado_descripcion']; ?>
                                           </span>
                                        </p>
                                        <div class="form-group">
                                            <label for="nuevo_estado">Nuevo Estado:</label>
                                            <select name="nuevo_estado" class="form-control" required>
                                                <?php 
                                                $estados_modal = mysqli_query($db_con, "SELECT * FROM estado_matricula");
                                                while ($estado_m = mysqli_fetch_array($estados_modal)) {
                                                    $selected = ($estado_m['id_estado'] == $result['id_estado']) ? 'selected' : '';
                                                    echo '<option value="'.$estado_m['id_estado'].'" '.$selected.'>'.
                                                         $estado_m['descripcion'].'</option>';
                                                }
                                                ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                            Cancelar
                                        </button>
                                        <button type="submit" name="update_estado" class="btn btn-primary">
                                            Actualizar Estado
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>  
            <?php 
                $i++;
            } 
            ?>
        </tbody>
    </table>
</div>