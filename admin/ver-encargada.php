<?php 
$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    if ($corepage == $corepage) {
        $corepage = explode('.', $corepage);
        header('Location: index.php?page='.$corepage[0]);
    }
}

// Solo administradores pueden ver
if ($_SESSION['user_type'] !== 'administrador') {
    header('Location: index.php?page=dashboard');
    exit();
}

$id = base64_decode($_GET['id']);

// Consultar información de la encargada
$query = "SELECT e.*,
          COUNT(m.id_matricula) as total_matriculas,
          SUM(CASE WHEN m.id_estado = 1 THEN 1 ELSE 0 END) as matriculas_activas,
          SUM(CASE WHEN m.id_estado = 2 THEN 1 ELSE 0 END) as matriculas_pendientes
          FROM encargada e
          LEFT JOIN matricula m ON e.id_encargada = m.id_encargada
          WHERE e.id_encargada = $id
          GROUP BY e.id_encargada";

$result = mysqli_query($db_con, $query);
$encargada = mysqli_fetch_array($result);

if (!$encargada) {
    header('Location: index.php?page=all-users');
    exit();
}
?>

<h1 class="text-primary">
    <i class="fas fa-user-tie"></i> Ficha de Encargada
    <small class="text-warning"> Información Completa</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Panel de Control</a></li>
        <li class="breadcrumb-item"><a href="index.php?page=all-users">Gestionar Encargadas</a></li>
        <li class="breadcrumb-item active"><?php echo ucwords($encargada['nombre']); ?></li>
    </ol>
</nav>

<!-- Botones -->
<div class="mb-3">
    <a href="index.php?page=edit-encargada&id=<?php echo base64_encode($encargada['id_encargada']); ?>" 
       class="btn btn-warning">
        <i class="fa fa-edit"></i> Editar Información
    </a>
    <a href="index.php?page=all-users" class="btn btn-secondary">
        <i class="fa fa-arrow-left"></i> Volver al Listado
    </a>
    <?php if ($encargada['status'] == 'activo') { ?>
    <button onclick="cambiarEstado(<?php echo $encargada['id_encargada']; ?>, 'inactivo')" class="btn btn-danger">
        <i class="fa fa-ban"></i> Desactivar Usuario
    </button>
    <?php } else { ?>
    <button onclick="cambiarEstado(<?php echo $encargada['id_encargada']; ?>, 'activo')" class="btn btn-success">
        <i class="fa fa-check"></i> Activar Usuario
    </button>
    <?php } ?>
</div>

<div class="row">
    <!-- Columna Izquierda -->
    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header bg-primary text-white text-center">
                <i class="fa fa-user"></i> Información Personal
            </div>
            <div class="card-body text-center">
                <i class="fa fa-user-circle fa-5x text-primary mb-3"></i>
                <h4 class="text-primary mb-0"><?php echo ucwords($encargada['nombre']); ?></h4>
                <p class="text-muted">DNI: <?php echo $encargada['dni']; ?></p>
                <hr>
                <span class="badge badge-<?php echo ($encargada['status'] == 'activo') ? 'success' : 'danger'; ?> p-2" 
                      style="font-size: 1.2rem;">
                    <?php echo strtoupper($encargada['status']); ?>
                </span>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header bg-info text-white">
                <i class="fa fa-chart-bar"></i> Estadísticas
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <h2 class="text-primary"><?php echo $encargada['total_matriculas']; ?></h2>
                    <p class="mb-0">Total Matrículas</p>
                </div>
                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-success"><?php echo $encargada['matriculas_activas']; ?></h4>
                        <small>Activas</small>
                    </div>
                    <div class="col-6">
                        <h4 class="text-warning"><?php echo $encargada['matriculas_pendientes']; ?></h4>
                        <small>Pendientes</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Columna Derecha -->
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-header bg-success text-white">
                <i class="fa fa-info-circle"></i> Datos de Contacto
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <td width="200"><strong><i class="fa fa-id-card text-primary"></i> DNI:</strong></td>
                        <td><?php echo $encargada['dni']; ?></td>
                    </tr>
                    <tr>
                        <td><strong><i class="fa fa-user text-primary"></i> Nombre Completo:</strong></td>
                        <td><?php echo ucwords($encargada['nombre']); ?></td>
                    </tr>
                    <tr>
                        <td><strong><i class="fa fa-envelope text-primary"></i> Correo:</strong></td>
                        <td><?php echo $encargada['correo'] ?: 'No registrado'; ?></td>
                    </tr>
                    <tr>
                        <td><strong><i class="fa fa-phone text-primary"></i> Teléfono:</strong></td>
                        <td><?php echo $encargada['telefono'] ?: 'No registrado'; ?></td>
                    </tr>
                    <tr>
                        <td><strong><i class="fa fa-map-marker-alt text-primary"></i> Dirección:</strong></td>
                        <td><?php echo ucwords($encargada['direccion']) ?: 'No registrado'; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header bg-warning text-dark">
                <i class="fa fa-lock"></i> Datos de Acceso
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <td width="200"><strong><i class="fa fa-user-circle text-warning"></i> Usuario:</strong></td>
                        <td><?php echo $encargada['username']; ?></td>
                    </tr>
                    <tr>
                        <td><strong><i class="fa fa-toggle-on text-warning"></i> Estado:</strong></td>
                        <td>
                            <span class="badge badge-<?php echo ($encargada['status'] == 'activo') ? 'success' : 'danger'; ?>">
                                <?php echo ucfirst($encargada['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td><strong><i class="fa fa-clock text-warning"></i> Último Acceso:</strong></td>
                        <td>
                            <?php 
                            if ($encargada['last_login']) {
                                echo date('d/m/Y H:i:s', strtotime($encargada['last_login']));
                            } else {
                                echo '<span class="text-muted">Nunca ha iniciado sesión</span>';
                            }
                            ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Últimas Matrículas -->
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <i class="fa fa-history"></i> Últimas Matrículas Registradas
            </div>
            <div class="card-body">
                <?php
                $matriculas_query = "SELECT a.nombre, a.dni, m.fecha_matricula, e.descripcion as estado
                                    FROM matricula m
                                    INNER JOIN alumno a ON m.id_alumno = a.id_alumno
                                    INNER JOIN estado_matricula e ON m.id_estado = e.id_estado
                                    WHERE m.id_encargada = $id
                                    ORDER BY m.fecha_matricula DESC
                                    LIMIT 5";
                $matriculas_result = mysqli_query($db_con, $matriculas_query);
                
                if (mysqli_num_rows($matriculas_result) > 0) {
                    echo '<div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Alumno</th>
                                        <th>DNI</th>
                                        <th>Fecha</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>';
                    while ($mat = mysqli_fetch_array($matriculas_result)) {
                        echo '<tr>
                                <td>'.ucwords($mat['nombre']).'</td>
                                <td>'.$mat['dni'].'</td>
                                <td>'.date('d/m/Y', strtotime($mat['fecha_matricula'])).'</td>
                                <td><span class="badge badge-info">'.$mat['estado'].'</span></td>
                              </tr>';
                    }
                    echo '</tbody></table></div>';
                } else {
                    echo '<p class="text-center text-muted">No ha registrado matrículas aún</p>';
                }
                ?>
            </div>
        </div>
    </div>
</div>

<script>
function cambiarEstado(id, nuevoEstado) {
    var mensaje = (nuevoEstado == 'inactivo') 
        ? '¿Está seguro de desactivar esta encargada? No podrá iniciar sesión hasta que se reactive.'
        : '¿Está seguro de activar esta encargada?';
    
    if (confirm(mensaje)) {
        window.location.href = 'index.php?page=toggle-encargada-status&id=' + id + '&status=' + nuevoEstado;
    }
}
</script>