<?php 
$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    header('Location: index.php?page=promocion-grado');
}

$mensaje = '';

// Promocionar alumnos
if (isset($_POST['promover'])) {
    $opcion_secciones = $_POST['opcion_secciones'] ?? 'mantener';
    
    mysqli_begin_transaction($db_con);
    
    try {
        // 1. Marcar alumnos de 5to como "Finalizada"
        $query_5to = "UPDATE matricula m
                     INNER JOIN alumno a ON m.id_alumno = a.id_alumno
                     SET m.id_estado = 5
                     WHERE a.id_grado = 5";
        mysqli_query($db_con, $query_5to);
        
        // 2. Promover del 1° al 4° al siguiente grado
        for ($grado = 4; $grado >= 1; $grado--) {
            $siguiente_grado = $grado + 1;
            
            if ($opcion_secciones == 'mantener') {
                // Opción 1: Mantener las mismas secciones
                $query_promover = "UPDATE alumno SET id_grado = $siguiente_grado WHERE id_grado = $grado";
                mysqli_query($db_con, $query_promover);
                
            } elseif ($opcion_secciones == 'redistribuir') {
                // Opción 2: Redistribuir automáticamente en orden (A, B, C, D, E)
                $alumnos = mysqli_query($db_con, "SELECT id_alumno FROM alumno WHERE id_grado = $grado ORDER BY nombre");
                $seccion = 1;
                while ($alumno = mysqli_fetch_array($alumnos)) {
                    $update = "UPDATE alumno SET id_grado = $siguiente_grado, id_seccion = $seccion 
                              WHERE id_alumno = ".$alumno['id_alumno'];
                    mysqli_query($db_con, $update);
                    $seccion = ($seccion % 5) + 1; // Rotar entre 1-5 (A-E)
                }
                
            } elseif ($opcion_secciones == 'sin_seccion') {
                // Opción 3: Quitar secciones (NULL) para asignar manualmente después
                $query_promover = "UPDATE alumno SET id_grado = $siguiente_grado, id_seccion = NULL WHERE id_grado = $grado";
                mysqli_query($db_con, $query_promover);
            }
        }
        
        // 3. Actualizar año académico de matrículas
        $nuevo_anio = date('Y') + 1;
        $query_anio = "UPDATE matricula SET anio_academico = '$nuevo_anio'";
        mysqli_query($db_con, $query_anio);
        
        mysqli_commit($db_con);
        
        switch($opcion_secciones) {
            case 'mantener':
                $mensaje = "✓ Promoción completada. Las secciones se mantuvieron igual.";
                break;
            case 'redistribuir':
                $mensaje = "✓ Promoción completada. Los alumnos fueron redistribuidos automáticamente.";
                break;
            case 'sin_seccion':
                $mensaje = "✓ Promoción completada. Las secciones fueron eliminadas. Asígnalas manualmente.";
                break;
        }
        
    } catch (Exception $e) {
        mysqli_rollback($db_con);
        $mensaje = "✗ Error en la promoción: " . $e->getMessage();
    }
}

// Eliminar alumnos egresados
if (isset($_POST['eliminar_egresados'])) {
    $query = "DELETE a FROM alumno a
              INNER JOIN matricula m ON a.id_alumno = m.id_alumno
              WHERE m.id_estado = 5";
    
    if (mysqli_query($db_con, $query)) {
        $mensaje = "✓ Alumnos egresados eliminados correctamente";
    }
}

// Estadísticas actuales
$stats = array();
for ($i = 1; $i <= 5; $i++) {
    $query = mysqli_query($db_con, "SELECT COUNT(*) as total FROM alumno WHERE id_grado = $i");
    $row = mysqli_fetch_array($query);
    $stats[$i] = $row['total'];
}

// Estadísticas por sección
$stats_secciones = array();
for ($grado = 1; $grado <= 5; $grado++) {
    for ($seccion = 1; $seccion <= 5; $seccion++) {
        $q = mysqli_query($db_con, "SELECT COUNT(*) as total FROM alumno WHERE id_grado = $grado AND id_seccion = $seccion");
        $r = mysqli_fetch_array($q);
        $stats_secciones[$grado][$seccion] = $r['total'];
    }
}

$egresados = mysqli_query($db_con, "SELECT COUNT(*) as total FROM matricula WHERE id_estado = 5");
$total_egresados = mysqli_fetch_array($egresados)['total'];
?>

<h1 class="text-primary">
    <i class="fas fa-graduation-cap"></i> Promoción de Grado
    <small class="text-warning"> Fin de Año Escolar</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Panel de Control</a></li>
        <li class="breadcrumb-item active">Promoción de Grado</li>
    </ol>
</nav>

<?php if (!empty($mensaje)) { ?>
<div class="alert alert-info alert-dismissible fade show">
    <strong><?php echo $mensaje; ?></strong>
    <button type="button" class="close" data-dismiss="alert">&times;</button>
</div>
<?php } ?>

<div class="row">
    <div class="col-md-8">
        <div class="card border-danger mb-3">
            <div class="card-header bg-danger text-white">
                <i class="fa fa-exclamation-triangle"></i> ZONA DE PELIGRO - Acciones Irreversibles
            </div>
            <div class="card-body">
                <h5 class="card-title">⚠️ Promoción Automática de Alumnos</h5>
                <p>Esta acción realizará lo siguiente:</p>
                <ul>
                    <li>📚 Alumnos de 1° → 2° Secundaria</li>
                    <li>📚 Alumnos de 2° → 3° Secundaria</li>
                    <li>📚 Alumnos de 3° → 4° Secundaria</li>
                    <li>📚 Alumnos de 4° → 5° Secundaria</li>
                    <li>🎓 Alumnos de 5° → Estado "Finalizada" (egresados)</li>
                    <li>📅 Actualiza año académico a <?php echo (date('Y') + 1); ?></li>
                </ul>
                
                <div class="alert alert-warning">
                    <strong>⚠️ ADVERTENCIA:</strong> Esta acción es IRREVERSIBLE. 
                    Asegúrese de hacer un respaldo de la base de datos antes de continuar.
                </div>
                
                <form method="POST" onsubmit="return confirm('¿Está completamente seguro de promover a TODOS los alumnos? Esta acción NO se puede deshacer.');">
                    <div class="form-group">
                        <label class="font-weight-bold">¿Qué hacer con las secciones?</label>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="opcion_secciones" 
                                   id="mantener" value="mantener" checked>
                            <label class="form-check-label" for="mantener">
                                <strong>Mantener secciones actuales</strong>
                                <small class="text-muted d-block">Los alumnos conservan su sección (recomendado si las secciones son fijas)</small>
                            </label>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="opcion_secciones" 
                                   id="redistribuir" value="redistribuir">
                            <label class="form-check-label" for="redistribuir">
                                <strong>Redistribuir automáticamente</strong>
                                <small class="text-muted d-block">Distribuye a los alumnos en orden alfabético entre A, B, C, D, E</small>
                            </label>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="opcion_secciones" 
                                   id="sin_seccion" value="sin_seccion">
                            <label class="form-check-label" for="sin_seccion">
                                <strong>Quitar secciones (asignar manualmente después)</strong>
                                <small class="text-muted d-block">Los alumnos quedarán sin sección asignada para que las configures tú</small>
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" name="promover" class="btn btn-danger btn-lg">
                        <i class="fa fa-arrow-up"></i> PROMOVER TODOS LOS ALUMNOS
                    </button>
                </form>
            </div>
        </div>
        
        <div class="card border-dark">
            <div class="card-header bg-dark text-white">
                <i class="fa fa-trash"></i> Eliminar Alumnos Egresados
            </div>
            <div class="card-body">
                <p>Alumnos con matrícula "Finalizada": <strong class="text-danger"><?php echo $total_egresados; ?></strong></p>
                <p>Esta acción eliminará permanentemente a los alumnos que ya egresaron (5to año completado).</p>
                
                <form method="POST" onsubmit="return confirm('¿Eliminar permanentemente a los <?php echo $total_egresados; ?> alumnos egresados? Esta acción NO se puede deshacer.');">
                    <button type="submit" name="eliminar_egresados" class="btn btn-dark" 
                            <?php echo ($total_egresados == 0) ? 'disabled' : ''; ?>>
                        <i class="fa fa-trash-alt"></i> Eliminar Alumnos Egresados
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <i class="fa fa-chart-bar"></i> Estadísticas Actuales
            </div>
            <div class="card-body">
                <h6>Alumnos por Grado:</h6>
                <ul class="list-group mb-3">
                    <li class="list-group-item d-flex justify-content-between">
                        <span>1° Secundaria</span>
                        <span class="badge badge-primary"><?php echo $stats[1]; ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>2° Secundaria</span>
                        <span class="badge badge-primary"><?php echo $stats[2]; ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>3° Secundaria</span>
                        <span class="badge badge-primary"><?php echo $stats[3]; ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>4° Secundaria</span>
                        <span class="badge badge-primary"><?php echo $stats[4]; ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>5° Secundaria</span>
                        <span class="badge badge-primary"><?php echo $stats[5]; ?></span>
                    </li>
                </ul>
                
                <h6>Distribución por Sección:</h6>
                <div class="accordion" id="seccionesAccordion">
                    <?php 
                    $secciones = ['A', 'B', 'C', 'D', 'E'];
                    for ($g = 1; $g <= 5; $g++): 
                    ?>
                    <div class="card">
                        <div class="card-header p-2" id="heading<?php echo $g; ?>">
                            <button class="btn btn-link btn-sm btn-block text-left" type="button" 
                                    data-toggle="collapse" data-target="#collapse<?php echo $g; ?>">
                                <?php echo $g; ?>° Secundaria (<?php echo $stats[$g]; ?> alumnos)
                            </button>
                        </div>
                        <div id="collapse<?php echo $g; ?>" class="collapse" data-parent="#seccionesAccordion">
                            <div class="card-body p-2">
                                <small>
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <span class="badge badge-secondary mr-1">
                                            <?php echo $secciones[$s-1]; ?>: <?php echo $stats_secciones[$g][$s]; ?>
                                        </span>
                                    <?php endfor; ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
                
                <hr>
                <div class="alert alert-secondary mb-0 mt-3">
                    <strong>Total:</strong> <?php echo array_sum($stats); ?> alumnos<br>
                    <strong>Egresados:</strong> <?php echo $total_egresados; ?>
                </div>
            </div>
        </div>
        
        <div class="card mt-3 border-warning">
            <div class="card-header bg-warning text-dark">
                <i class="fa fa-lightbulb"></i> Recomendaciones
            </div>
            <div class="card-body">
                <ol class="small mb-0">
                    <li>Haz backup de la BD</li>
                    <li>Revisa estadísticas y secciones</li>
                    <li>Elige opción de secciones</li>
                    <li>Promociona alumnos</li>
                    <li>Registra nuevos de 1°</li>
                    <li>Elimina egresados (opcional)</li>
                </ol>
            </div>
        </div>
    </div>
</div>