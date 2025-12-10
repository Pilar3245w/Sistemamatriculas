<?php 
$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    header('Location: index.php?page=importar-excel');
}

// IMPORTANTE: Ajustar la ruta según tu estructura
// Si composer.json está en la raíz del proyecto:
require __DIR__ . '/../vendor/autoload.php';
// Si está en la carpeta admin, usa:
// require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$mensaje = '';
$errores = array();

if (isset($_POST['importar'])) {
    if (isset($_FILES['archivo_excel']) && $_FILES['archivo_excel']['error'] == 0) {
        $archivo = $_FILES['archivo_excel']['tmp_name'];
        $extension = strtolower(pathinfo($_FILES['archivo_excel']['name'], PATHINFO_EXTENSION));
        
        // Soportar CSV y XLSX
        if ($extension == 'csv' || $extension == 'xlsx') {
            try {
                $importados = 0;
                $errores_importacion = array();
                
                if ($extension == 'xlsx') {
                    // ===== PROCESAR XLSX =====
                    $spreadsheet = IOFactory::load($archivo);
                    $worksheet = $spreadsheet->getActiveSheet();
                    $rows = $worksheet->toArray();
                    
                    // Saltar encabezados (fila 1)
                    array_shift($rows);
                    
                    $fila = 1;
                    foreach ($rows as $data) {
                        $fila++;
                        
                        // Verificar que la fila no esté vacía
                        if (empty(array_filter($data))) {
                            continue;
                        }
                        
                        if (count($data) < 7) {
                            $errores_importacion[] = "Fila $fila: Datos incompletos (faltan columnas)";
                            continue;
                        }
                        
                        $nombre = mysqli_real_escape_string($db_con, trim($data[0]));
                        $dni = mysqli_real_escape_string($db_con, trim($data[1]));
                        $direccion = mysqli_real_escape_string($db_con, trim($data[2]));
                        $telefono = mysqli_real_escape_string($db_con, trim($data[3]));
                        
                        // Manejar fechas de Excel (pueden venir como número)
                        $fecha_nacimiento = $data[4];
                        if (is_numeric($fecha_nacimiento)) {
                            // Convertir fecha de Excel a formato MySQL
                            $fecha_obj = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($fecha_nacimiento);
                            $fecha_nacimiento = $fecha_obj->format('Y-m-d');
                        } else {
                            // Intentar convertir formato DD/MM/YYYY a YYYY-MM-DD
                            $fecha_partes = explode('/', trim($fecha_nacimiento));
                            if (count($fecha_partes) == 3) {
                                $fecha_nacimiento = $fecha_partes[2] . '-' . $fecha_partes[1] . '-' . $fecha_partes[0];
                            }
                        }
                        $fecha_nacimiento = mysqli_real_escape_string($db_con, $fecha_nacimiento);
                        
                        $id_grado = mysqli_real_escape_string($db_con, trim($data[5]));
                        $id_seccion = mysqli_real_escape_string($db_con, trim($data[6]));
                        
                        // Validar que no estén vacíos
                        if (empty($nombre) || empty($dni)) {
                            $errores_importacion[] = "Fila $fila: Nombre o DNI vacío";
                            continue;
                        }
                        
                        // Validar grado y sección
                        if (!is_numeric($id_grado) || $id_grado < 1 || $id_grado > 5) {
                            $errores_importacion[] = "Fila $fila: ID Grado inválido (debe ser 1-5)";
                            continue;
                        }
                        
                        if (!is_numeric($id_seccion) || $id_seccion < 1 || $id_seccion > 5) {
                            $errores_importacion[] = "Fila $fila: ID Sección inválida (debe ser 1-5)";
                            continue;
                        }
                        
                        // Verificar DNI duplicado
                        $check = mysqli_query($db_con, "SELECT dni FROM alumno WHERE dni='$dni'");
                        if (mysqli_num_rows($check) > 0) {
                            $errores_importacion[] = "Fila $fila: DNI $dni ya existe en la base de datos";
                            continue;
                        }
                        
                        // Insertar alumno
                        $query = "INSERT INTO alumno (nombre, dni, direccion, telefono, fecha_nacimiento, id_grado, id_seccion, foto) 
                                 VALUES ('$nombre', '$dni', '$direccion', '$telefono', '$fecha_nacimiento', '$id_grado', '$id_seccion', NULL)";
                        
                        if (mysqli_query($db_con, $query)) {
                            $id_alumno = mysqli_insert_id($db_con);
                            
                            // Crear matrícula con estado "Pendiente" (id_estado = 2)
                            $anio_actual = date('Y'); // Año actual real
                            $id_encargada = $_SESSION['user_id'] ?? 1; // Si no hay user_id, usar 1
                            $query_mat = "INSERT INTO matricula (id_alumno, id_encargada, id_estado, fecha_matricula, anio_academico) 
                                         VALUES ($id_alumno, $id_encargada, 2, CURDATE(), '$anio_actual')";
                            mysqli_query($db_con, $query_mat);
                            
                            $importados++;
                        } else {
                            $errores_importacion[] = "Fila $fila: Error al insertar - " . mysqli_error($db_con);
                        }
                    }
                    
                } else {
                    // ===== PROCESAR CSV =====
                    $handle = fopen($archivo, 'r');
                    $fila = 0;
                    
                    // Saltar encabezados
                    fgetcsv($handle, 1000, ',');
                    
                    while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
                        $fila++;
                        
                        if (count($data) < 7) {
                            $errores_importacion[] = "Fila $fila: Datos incompletos";
                            continue;
                        }
                        
                        $nombre = mysqli_real_escape_string($db_con, trim($data[0]));
                        $dni = mysqli_real_escape_string($db_con, trim($data[1]));
                        $direccion = mysqli_real_escape_string($db_con, trim($data[2]));
                        $telefono = mysqli_real_escape_string($db_con, trim($data[3]));
                        $fecha_nacimiento = mysqli_real_escape_string($db_con, trim($data[4]));
                        $id_grado = mysqli_real_escape_string($db_con, trim($data[5]));
                        $id_seccion = mysqli_real_escape_string($db_con, trim($data[6]));
                        
                        // Verificar DNI duplicado
                        $check = mysqli_query($db_con, "SELECT dni FROM alumno WHERE dni='$dni'");
                        if (mysqli_num_rows($check) > 0) {
                            $errores_importacion[] = "Fila $fila: DNI $dni ya existe";
                            continue;
                        }
                        
                        // Insertar alumno
                        $query = "INSERT INTO alumno (nombre, dni, direccion, telefono, fecha_nacimiento, id_grado, id_seccion, foto) 
                                 VALUES ('$nombre', '$dni', '$direccion', '$telefono', '$fecha_nacimiento', '$id_grado', '$id_seccion', NULL)";
                        
                        if (mysqli_query($db_con, $query)) {
                            $id_alumno = mysqli_insert_id($db_con);
                            
                            // Crear matrícula
                            $anio_actual = date('Y');
                            $id_encargada = $_SESSION['user_id'];
                            $query_mat = "INSERT INTO matricula (id_alumno, id_encargada, id_estado, fecha_matricula, anio_academico) 
                                         VALUES ($id_alumno, $id_encargada, 2, CURDATE(), '$anio_actual')";
                            mysqli_query($db_con, $query_mat);
                            
                            $importados++;
                        } else {
                            $errores_importacion[] = "Fila $fila: Error al insertar";
                        }
                    }
                    
                    fclose($handle);
                }
                
                if ($importados > 0) {
                    $mensaje = "✓ Se importaron exitosamente $importados alumnos con matrícula en estado 'Pendiente'";
                }
                
                if (count($errores_importacion) > 0) {
                    $errores = $errores_importacion;
                }
                
            } catch (Exception $e) {
                $errores[] = "Error al procesar archivo: " . $e->getMessage();
            }
        } else {
            $errores[] = "Solo se permiten archivos CSV o XLSX";
        }
    } else {
        $error_code = $_FILES['archivo_excel']['error'] ?? 'desconocido';
        $errores[] = "No se subió ningún archivo o hubo un error en la carga (código: $error_code)";
    }
}
?>

<h1 class="text-primary">
    <i class="fas fa-file-excel"></i> Importar Alumnos desde Excel
    <small class="text-warning"> Carga Masiva</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Panel de Control</a></li>
        <li class="breadcrumb-item active">Importar Excel</li>
    </ol>
</nav>

<?php if (!empty($mensaje)) { ?>
<div class="alert alert-success alert-dismissible fade show">
    <strong><i class="fa fa-check-circle"></i> ¡Éxito!</strong> <?php echo $mensaje; ?>
    <button type="button" class="close" data-dismiss="alert">&times;</button>
</div>
<?php } ?>

<?php if (!empty($errores)) { ?>
<div class="alert alert-danger alert-dismissible fade show">
    <strong><i class="fa fa-exclamation-triangle"></i> Errores encontrados:</strong>
    <ul class="mb-0">
        <?php foreach ($errores as $error) { echo "<li>$error</li>"; } ?>
    </ul>
    <button type="button" class="close" data-dismiss="alert">&times;</button>
</div>
<?php } ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <i class="fa fa-upload"></i> Subir Archivo Excel
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i>
                        <strong>Tu archivo Excel debe tener estas 7 columnas en este orden:</strong>
                        
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <ol class="mb-0">
                                    <li><strong>Nombre</strong> - Nombre completo del alumno</li>
                                    <li><strong>DNI</strong> - 8 dígitos (ejemplo: 12345678)</li>
                                    <li><strong>Direccion</strong> - Domicilio completo</li>
                                    <li><strong>Telefono</strong> - Número de contacto</li>
                                </ol>
                            </div>
                            <div class="col-md-6">
                                <ol start="5" class="mb-0">
                                    <li><strong>Fecha_Nacimiento</strong> - DD/MM/YYYY</li>
                                    <li><strong>ID_Grado</strong> - 1 al 5 (ver tabla lateral)</li>
                                    <li><strong>ID_Seccion</strong> - 1 al 5 (ver tabla lateral)</li>
                                </ol>
                            </div>
                        </div>
                        
                        <div class="mt-3 p-2 bg-light border rounded">
                            <small><strong>Ejemplo de fila válida:</strong></small><br>
                            <code>Juan Pérez | 12345678 | Av. Lima 123 | 987654321 | 15/05/2008 | 1 | 1</code>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><strong>Seleccionar archivo:</strong></label>
                        <input type="file" name="archivo_excel" class="form-control-file" 
                               accept=".csv,.xlsx" required>
                        <small class="form-text text-muted">
                            <i class="fa fa-check text-success"></i> Archivos soportados: <strong>.XLSX</strong> (Excel) o <strong>.CSV</strong>
                        </small>
                    </div>
                    
                    <button type="submit" name="importar" class="btn btn-success btn-lg">
                        <i class="fa fa-file-import"></i> Importar Alumnos
                    </button>
                </form>
            </div>
        </div>
        
        <div class="card mt-3 border-info">
            <div class="card-header bg-info text-white">
                <i class="fa fa-table"></i> Vista Previa - Así debe verse tu Excel
            </div>
            <div class="card-body">
                <p><strong>Tu archivo de Excel debe tener exactamente estas columnas en este orden:</strong></p>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="thead-dark">
                            <tr>
                                <th>A</th><th>B</th><th>C</th><th>D</th><th>E</th><th>F</th><th>G</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="table-warning">
                                <td><strong>Nombre</strong></td>
                                <td><strong>DNI</strong></td>
                                <td><strong>Direccion</strong></td>
                                <td><strong>Telefono</strong></td>
                                <td><strong>Fecha_Nacimiento</strong></td>
                                <td><strong>ID_Grado</strong></td>
                                <td><strong>ID_Seccion</strong></td>
                            </tr>
                            <tr>
                                <td>Almonte Cárdenas Mateo</td>
                                <td>63195898</td>
                                <td>Av. Principal 125</td>
                                <td>987654328</td>
                                <td>15/05/2008</td>
                                <td>1</td>
                                <td>1</td>
                            </tr>
                            <tr>
                                <td>Chávez Arias Yhassira</td>
                                <td>77999621</td>
                                <td>Jr. Los Pinos 456</td>
                                <td>965432187</td>
                                <td>20/08/2007</td>
                                <td>1</td>
                                <td>1</td>
                            </tr>
                            <tr>
                                <td>Choque Mamani Vanesa</td>
                                <td>77968877</td>
                                <td>Calle Las Flores</td>
                                <td>912345678</td>
                                <td>10/03/2006</td>
                                <td>1</td>
                                <td>1</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="alert alert-warning mt-2">
                    <i class="fa fa-exclamation-circle"></i> <strong>Importante:</strong>
                    <ul class="mb-0">
                        <li>La primera fila DEBE tener los encabezados</li>
                        <li>No dejes filas vacías entre los datos</li>
                        <li>Los DNI no deben repetirse</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-warning">
            <div class="card-header bg-warning text-dark">
                <i class="fa fa-book"></i> Guía Rápida
            </div>
            <div class="card-body">
                <h6>📝 1. Columnas requeridas:</h6>
                <ol class="small mb-3">
                    <li><strong>Nombre</strong> - Nombre completo del alumno</li>
                    <li><strong>DNI</strong> - 8 dígitos únicos</li>
                    <li><strong>Direccion</strong> - Domicilio</li>
                    <li><strong>Telefono</strong> - Número de contacto</li>
                    <li><strong>Fecha_Nacimiento</strong> - DD/MM/YYYY</li>
                    <li><strong>ID_Grado</strong> - Número del 1 al 5</li>
                    <li><strong>ID_Seccion</strong> - Número del 1 al 5</li>
                </ol>
                
                <h6>🎓 2. IDs de Grados:</h6>
                <table class="table table-sm table-bordered">
                    <tr><td><strong>1</strong></td><td>1° Secundaria</td></tr>
                    <tr><td><strong>2</strong></td><td>2° Secundaria</td></tr>
                    <tr><td><strong>3</strong></td><td>3° Secundaria</td></tr>
                    <tr><td><strong>4</strong></td><td>4° Secundaria</td></tr>
                    <tr><td><strong>5</strong></td><td>5° Secundaria</td></tr>
                </table>
                
                <h6>📚 3. IDs de Secciones:</h6>
                <table class="table table-sm table-bordered">
                    <tr><td><strong>1</strong> = A</td><td><strong>2</strong> = B</td><td><strong>3</strong> = C</td></tr>
                    <tr><td><strong>4</strong> = D</td><td><strong>5</strong> = E</td><td></td></tr>
                </table>
                
                <hr>
                <div class="alert alert-success mb-2">
                    <small><i class="fa fa-lightbulb"></i> <strong>Consejo:</strong> Puedes guardar tu archivo directamente como .XLSX desde Excel, no necesitas convertirlo a CSV</small>
                </div>
                
                <a href="#" class="btn btn-sm btn-primary btn-block" onclick="alert('Crea tu plantilla en Excel con las columnas mostradas arriba');">
                    <i class="fa fa-file-excel"></i> Ver ejemplo de plantilla
                </a>
            </div>
        </div>
    </div>
</div>