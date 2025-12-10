<?php 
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
    <i class="fas fa-users"></i> Todos los Alumnos
    <small class="text-warning"> Lista de Estudiantes</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php">Panel de Control</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Listado de Alumnos</li>
    </ol>
</nav>

<?php if(isset($_GET['delete']) || isset($_GET['edit'])) { ?>
<div role="alert" aria-live="assertive" aria-atomic="true" 
     class="toast fade show" data-autohide="true" data-animation="true" data-delay="3000">
    <div class="toast-header">
        <strong class="mr-auto">Gestión de Alumnos</strong>
        <small><?php echo date('d-M-Y'); ?></small>
        <button type="button" class="ml-2 mb-1 close" data-dismiss="toast" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <div class="toast-body">
        <?php 
        if (isset($_GET['delete'])) {
            if ($_GET['delete'] == 'success') {
                echo "<p style='color: green; font-weight: bold;'>Alumno eliminado exitosamente</p>";
            } elseif ($_GET['delete'] == 'error') {
                echo "<p style='color: red; font-weight: bold;'>Error al eliminar alumno</p>";
            }
        }
        if (isset($_GET['edit'])) {
            if ($_GET['edit'] == 'success') {
                echo "<p style='color: green; font-weight: bold;'>Alumno actualizado exitosamente</p>";
            } elseif ($_GET['edit'] == 'error') {
                echo "<p style='color: red; font-weight: bold;'>Error al actualizar alumno</p>";
            }
        }
        ?>
    </div>
</div>
<?php } ?>

<div class="mb-3">
    <a href="index.php?page=add-student" class="btn btn-primary">
        <i class="fa fa-plus"></i> Agregar Nuevo Alumno
    </a>
</div>

<div class="table-responsive">
    <table class="table table-striped table-hover table-bordered" id="data">
        <thead class="thead-dark">
            <tr>
                <th scope="col">#</th>
                <th scope="col">Nombre</th>
                <th scope="col">DNI</th>
                <th scope="col">Grado</th>
                <th scope="col">Sección</th>
                <th scope="col">Dirección</th>
                <th scope="col">Teléfono</th>
                <th scope="col">Fotografía</th>
                <th scope="col">Estado Matrícula</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $query = mysqli_query($db_con, "
                SELECT a.*, 
                       g.nombre_grado, 
                       s.nombre_seccion,
                       e.descripcion as estado_matricula,
                       m.anio_academico
                FROM alumno a 
                LEFT JOIN grado g ON a.id_grado = g.id_grado
                LEFT JOIN seccion s ON a.id_seccion = s.id_seccion
                LEFT JOIN matricula m ON a.id_alumno = m.id_alumno
                LEFT JOIN estado_matricula e ON m.id_estado = e.id_estado
                ORDER BY a.id_alumno DESC
            ");
            
            $i = 1;
            while ($result = mysqli_fetch_array($query)) { 
                // Manejar foto por defecto
                if (!empty($result['foto']) && file_exists('images/'.$result['foto'])) {
                    $foto_path = 'images/'.$result['foto'];
                } else {
                    $foto_path = 'images/default-avatar.png';
                }
            ?>
            <tr>
                <td><?php echo $i; ?></td>
                <td><?php echo ucwords($result['nombre']); ?></td>
                <td><?php echo $result['dni']; ?></td>
                <td><?php echo $result['nombre_grado'] ?: 'N/A'; ?></td>
                <td><?php echo $result['nombre_seccion'] ?: 'N/A'; ?></td>
                <td><?php echo ucwords($result['direccion']); ?></td>
                <td><?php echo $result['telefono']; ?></td>
                <td>
                    <img src="<?php echo $foto_path; ?>" height="50px" class="rounded"
                         onerror="this.src='images/default-avatar.png'">
                </td>
                <td>
                    <?php 
                    if ($result['estado_matricula']) {
                        $badge_class = '';
                        switch($result['estado_matricula']) {
                            case 'Activa': $badge_class = 'badge-success'; break;
                            case 'Pendiente': $badge_class = 'badge-warning'; break;
                            case 'Retirada': $badge_class = 'badge-danger'; break;
                            case 'Transladada': $badge_class = 'badge-info'; break;
                            case 'Finalizada': $badge_class = 'badge-secondary'; break;
                            default: $badge_class = 'badge-secondary';
                        }
                        echo '<span class="badge '.$badge_class.'">'.$result['estado_matricula'].'</span>';
                    } else {
                        echo '<span class="badge badge-secondary">Sin matrícula</span>';
                    }
                    ?>
                </td>
                <td class="text-nowrap">
                    <a class="btn btn-xs btn-info" 
                       href="index.php?page=ver-alumno&id=<?php echo base64_encode($result['id_alumno']); ?>"
                       title="Ver ficha completa">
                        <i class="fa fa-eye"></i>
                    </a>
                    
                    <a class="btn btn-xs btn-warning" 
                       href="index.php?page=editstudent&id=<?php echo base64_encode($result['id_alumno']); ?>&foto=<?php echo base64_encode($result['foto']); ?>"
                       title="Editar">
                        <i class="fa fa-edit"></i>
                    </a>

                    <a class="btn btn-xs btn-danger" 
                       onclick="javascript:confirmationDelete($(this));return false;" 
                       href="index.php?action=delete&id=<?php echo base64_encode($result['id_alumno']); ?>&foto=<?php echo base64_encode($result['foto']); ?>"
                       title="Eliminar">
                        <i class="fas fa-trash-alt"></i>
                    </a>
                </td>
            </tr>  
            <?php 
                $i++;
            } 
            ?>
        </tbody>
    </table>
</div>

<script type="text/javascript">
function confirmationDelete(anchor) {
    var conf = confirm('¿Estás seguro que deseas eliminar este alumno?\n\nEsta acción también eliminará sus matrículas asociadas y es irreversible.');
    if(conf)
        window.location = anchor.attr("href");
}
</script>