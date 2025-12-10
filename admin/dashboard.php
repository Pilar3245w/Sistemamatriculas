<?php 
$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    if ($corepage == $corepage) {
        $corepage = explode('.', $corepage);
        header('Location: index.php?page='.$corepage[0]);
    }
}

// Obtener estadísticas
$total_alumnos = mysqli_fetch_array(mysqli_query($db_con, 'SELECT COUNT(*) as total FROM alumno'))['total'];
$matriculas_activas = mysqli_fetch_array(mysqli_query($db_con, "SELECT COUNT(*) as total FROM matricula WHERE id_estado = 1"))['total'];
$matriculas_pendientes = mysqli_fetch_array(mysqli_query($db_con, "SELECT COUNT(*) as total FROM matricula WHERE id_estado = 2"))['total'];

// Estadísticas por grado para el gráfico
$grados_data = array();
$grados_labels = array();
for ($i = 1; $i <= 5; $i++) {
    $result = mysqli_fetch_array(mysqli_query($db_con, "SELECT COUNT(*) as total FROM alumno WHERE id_grado = $i"));
    $grados_data[] = $result['total'];
    $grados_labels[] = $i . '° Sec';
}
?>

<h1 class="text-primary">
    <i class="fas fa-tachometer-alt"></i> Panel de Control
    <small class="text-muted">Vista General</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item active" aria-current="page">
            <i class="fas fa-home"></i> - Dashboard
        </li>
    </ol>
</nav>

<!-- Tarjetas de estadísticas principales -->
<div class="row student mb-4">
    <!-- Total de Alumnos -->
    <div class="col-sm-4">
        <div class="card text-white bg-primary mb-3">
            <div class="card-header">
                <div class="row">
                    <div class="col-sm-4">
                        <i class="fa fa-users fa-3x"></i>
                    </div>
                    <div class="col-sm-8">
                        <div class="float-sm-right">&nbsp;
                            <span style="font-size: 30px"><?php echo $total_alumnos; ?></span>
                        </div>
                        <div class="clearfix"></div>
                        <div class="float-sm-right">Total de Alumnos</div>
                    </div>
                </div>
            </div>
            <a href="index.php?page=all-student" class="list-group-item-primary list-group-item list-group-item-action">
                <div class="row">
                    <div class="col-sm-8">
                        <p class="">Ver Alumnos</p>
                    </div>
                    <div class="col-sm-4">
                        <i class="fa fa-arrow-right float-sm-right"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Matrículas Activas -->
    <div class="col-sm-4">
        <div class="card text-white bg-success mb-3">
            <div class="card-header">
                <div class="row">
                    <div class="col-sm-4">
                        <i class="fa fa-check-circle fa-3x"></i>
                    </div>
                    <div class="col-sm-8">
                        <div class="float-sm-right">&nbsp;
                            <span style="font-size: 30px"><?php echo $matriculas_activas; ?></span>
                        </div>
                        <div class="clearfix"></div>
                        <div class="float-sm-right">Matrículas Activas</div>
                    </div>
                </div>
            </div>
            <a href="index.php?page=all-matriculas" class="list-group-item-success list-group-item list-group-item-action">
                <div class="row">
                    <div class="col-sm-8">
                        <p class="">Ver Matrículas</p>
                    </div>
                    <div class="col-sm-4">
                        <i class="fa fa-arrow-right float-sm-right"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Matrículas Pendientes -->
    <div class="col-sm-4">
        <div class="card text-white bg-warning mb-3">
            <div class="card-header">
                <div class="row">
                    <div class="col-sm-4">
                        <i class="fa fa-clock fa-3x"></i>
                    </div>
                    <div class="col-sm-8">
                        <div class="float-sm-right">&nbsp;
                            <span style="font-size: 30px"><?php echo $matriculas_pendientes; ?></span>
                        </div>
                        <div class="clearfix"></div>
                        <div class="float-sm-right">Pendientes</div>
                    </div>
                </div>
            </div>
            <a href="index.php?page=all-matriculas&filter_estado=2" class="list-group-item-warning list-group-item list-group-item-action">
                <div class="row">
                    <div class="col-sm-8">
                        <p class="">Ver Pendientes</p>
                    </div>
                    <div class="col-sm-4">
                        <i class="fa fa-arrow-right float-sm-right"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>  
</div>

<!-- Gráficos y Estadísticas -->
<div class="row mb-4">
    <!-- Gráfico de barras -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fa fa-chart-bar"></i> Alumnos por Grado
            </div>
            <div class="card-body">
                <canvas id="graficoGrados" height="250"></canvas>
            </div>
        </div>
    </div>

    <!-- Gráfico circular -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-info text-white">
                <i class="fa fa-chart-pie"></i> Estado de Matrículas
            </div>
            <div class="card-body">
                <canvas id="graficoMatriculas" height="250"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Distribución detallada por grado -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <i class="fa fa-graduation-cap"></i> Distribución Detallada por Grado y Sección
            </div>
            <div class="card-body">
                <div class="row">
                    <?php 
                    $grados_stats = mysqli_query($db_con, "
                        SELECT g.nombre_grado, g.id_grado, COUNT(a.id_alumno) as total 
                        FROM grado g 
                        LEFT JOIN alumno a ON g.id_grado = a.id_grado 
                        GROUP BY g.id_grado 
                        ORDER BY g.id_grado
                    ");
                    
                    while ($grado_stat = mysqli_fetch_array($grados_stats)) {
                        // Contar por sección
                        $secciones_html = '';
                        for ($sec = 1; $sec <= 5; $sec++) {
                            $sec_query = mysqli_query($db_con, "SELECT COUNT(*) as total FROM alumno WHERE id_grado = {$grado_stat['id_grado']} AND id_seccion = $sec");
                            $sec_count = mysqli_fetch_array($sec_query)['total'];
                            $letra = chr(64 + $sec); // A, B, C, D, E
                            $secciones_html .= "<small class='badge badge-secondary mr-1'>{$letra}: {$sec_count}</small>";
                        }
                        
                        echo '<div class="col-md-2">
                                <div class="card text-center border-primary mb-2">
                                    <div class="card-body p-2">
                                        <h3 class="text-primary mb-1">'.$grado_stat['total'].'</h3>
                                        <p class="mb-1"><strong>'.$grado_stat['nombre_grado'].'</strong></p>
                                        <div class="mt-1">'.$secciones_html.'</div>
                                    </div>
                                </div>
                              </div>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Perfil de Usuario y Accesos Rápidos -->
<div class="row mb-4">
    <!-- Perfil -->
    <div class="col-md-4">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <i class="fa fa-user"></i> Tu Perfil
            </div>
            <div class="card-body text-center">
                <?php 
                $user_type = $_SESSION['user_type'];
                $username = $_SESSION['user_login'];
                
                if ($user_type == 'administrador') {
                    $query = "SELECT nombre, correo FROM administrador WHERE usuario='$username'";
                } else {
                    $query = "SELECT nombre, correo FROM encargada WHERE username='$username'";
                }
                
                $user_info = mysqli_query($db_con, $query);
                $userrow = mysqli_fetch_array($user_info);
                ?>
                <i class="fa fa-user-circle fa-5x text-info mb-3"></i>
                <h5 class="mb-1"><?php echo ucwords($userrow['nombre']); ?></h5>
                <p class="text-muted mb-2"><?php echo ucfirst($user_type); ?></p>
                <p class="text-muted small mb-3"><i class="fa fa-envelope"></i> <?php echo $userrow['correo']; ?></p>
                <a href="index.php?page=user-profile" class="btn btn-info btn-sm btn-block">
                    <i class="fa fa-edit"></i> Ver Perfil Completo
                </a>
            </div>
        </div>
    </div>

    <!-- Accesos Rápidos -->
    <div class="col-md-8">
        <div class="card border-success">
            <div class="card-header bg-success text-white">
                <i class="fa fa-bolt"></i> Accesos Rápidos
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <a href="index.php?page=add-student" class="btn btn-outline-primary btn-block">
                            <i class="fa fa-user-plus"></i> Registrar Nuevo Alumno
                        </a>
                    </div>
                    <div class="col-md-6 mb-2">
                        <a href="index.php?page=all-student" class="btn btn-outline-info btn-block">
                            <i class="fa fa-users"></i> Ver Todos los Alumnos
                        </a>
                    </div>
                    <div class="col-md-6 mb-2">
                        <a href="index.php?page=all-matriculas" class="btn btn-outline-success btn-block">
                            <i class="fa fa-file-alt"></i> Gestionar Matrículas
                        </a>
                    </div>
                    <div class="col-md-6 mb-2">
                        <a href="index.php?page=importar-excel" class="btn btn-outline-warning btn-block">
                            <i class="fa fa-file-excel"></i> Importar desde Excel
                        </a>
                    </div>
                    <div class="col-md-6 mb-2">
                        <a href="index.php?page=promocion-grado" class="btn btn-outline-danger btn-block">
                            <i class="fa fa-graduation-cap"></i> Promoción de Grado
                        </a>
                    </div>
                    <?php if ($user_type == 'administrador'): ?>
                    <div class="col-md-6 mb-2">
                        <a href="index.php?page=all-users" class="btn btn-outline-secondary btn-block">
                            <i class="fa fa-users-cog"></i> Gestionar Encargadas
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alumnos Registrados Recientemente -->
<div class="card">
    <div class="card-header bg-dark text-white">
        <i class="fa fa-list"></i> Alumnos Registrados Recientemente (Últimos 10)
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover table-bordered table-sm">
                <thead class="thead-light">
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">DNI</th>
                        <th scope="col">Grado</th>
                        <th scope="col">Sección</th>
                        <th scope="col">Teléfono</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Foto</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $query = mysqli_query($db_con, "
                        SELECT a.*, g.nombre_grado, s.nombre_seccion, e.descripcion as estado_matricula
                        FROM alumno a 
                        LEFT JOIN grado g ON a.id_grado = g.id_grado
                        LEFT JOIN seccion s ON a.id_seccion = s.id_seccion
                        LEFT JOIN matricula m ON a.id_alumno = m.id_alumno
                        LEFT JOIN estado_matricula e ON m.id_estado = e.id_estado
                        ORDER BY a.id_alumno DESC 
                        LIMIT 10
                    ");
                    
                    $i = 1;
                    while ($result = mysqli_fetch_array($query)) { 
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
                        <td><?php echo $result['telefono']; ?></td>
                        <td>
                            <?php 
                            if ($result['estado_matricula']) {
                                $badge_class = '';
                                switch($result['estado_matricula']) {
                                    case 'Activa': $badge_class = 'badge-success'; break;
                                    case 'Pendiente': $badge_class = 'badge-warning'; break;
                                    case 'Retirada': $badge_class = 'badge-danger'; break;
                                    default: $badge_class = 'badge-secondary';
                                }
                                echo '<span class="badge '.$badge_class.'">'.$result['estado_matricula'].'</span>';
                            } else {
                                echo '<span class="badge badge-secondary">Sin matrícula</span>';
                            }
                            ?>
                        </td>
                        <td>
                            <img src="<?php echo $foto_path; ?>" height="40px" 
                                 onerror="this.src='images/default-avatar.png'" class="rounded">
                        </td>
                        <td>
                            <a href="index.php?page=editstudent&id=<?php echo base64_encode($result['id_alumno']); ?>" 
                               class="btn btn-xs btn-info" title="Editar">
                                <i class="fa fa-edit"></i>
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
    </div>
</div>

<!-- Scripts para gráficos -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
// Gráfico de Barras - Alumnos por Grado
const ctx1 = document.getElementById('graficoGrados');
new Chart(ctx1, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($grados_labels); ?>,
        datasets: [{
            label: 'Cantidad de Alumnos',
            data: <?php echo json_encode($grados_data); ?>,
            backgroundColor: [
                'rgba(255, 99, 132, 0.8)',
                'rgba(54, 162, 235, 0.8)',
                'rgba(255, 206, 86, 0.8)',
                'rgba(75, 192, 192, 0.8)',
                'rgba(153, 102, 255, 0.8)'
            ],
            borderColor: [
                'rgba(255, 99, 132, 1)',
                'rgba(54, 162, 235, 1)',
                'rgba(255, 206, 86, 1)',
                'rgba(75, 192, 192, 1)',
                'rgba(153, 102, 255, 1)'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { stepSize: 1 }
            }
        }
    }
});

// Gráfico Circular - Estado de Matrículas
<?php
$estados_query = mysqli_query($db_con, "
    SELECT e.descripcion, COUNT(m.id_matricula) as total 
    FROM estado_matricula e 
    LEFT JOIN matricula m ON e.id_estado = m.id_estado 
    GROUP BY e.id_estado
");
$estados_labels = array();
$estados_data = array();
while ($estado = mysqli_fetch_array($estados_query)) {
    $estados_labels[] = $estado['descripcion'];
    $estados_data[] = $estado['total'];
}
?>

const ctx2 = document.getElementById('graficoMatriculas');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($estados_labels); ?>,
        datasets: [{
            label: 'Matrículas',
            data: <?php echo json_encode($estados_data); ?>,
            backgroundColor: [
                'rgba(40, 167, 69, 0.8)',   // Verde - Activa
                'rgba(255, 193, 7, 0.8)',   // Amarillo - Pendiente
                'rgba(220, 53, 69, 0.8)',   // Rojo - Retirada
                'rgba(23, 162, 184, 0.8)',  // Azul - Transladada
                'rgba(108, 117, 125, 0.8)'  // Gris - Finalizada
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
</script>