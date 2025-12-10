<?php
require_once 'db_con.php';


if (!isset($_SESSION['user_login'])) {
    header('Location: login.php');
    exit();
}

// Obtener ID del alumno
$id = base64_decode($_GET['id']);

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
    die("Alumno no encontrado");
}

// Calcular edad
$edad = '';
if ($alumno['fecha_nacimiento']) {
    $fecha_nac = new DateTime($alumno['fecha_nacimiento']);
    $hoy = new DateTime();
    $edad = $hoy->diff($fecha_nac)->y;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha del Alumno - <?php echo $alumno['nombre']; ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: #f5f5f5;
        }
        
        /* Botones de acción (no imprimir) */
        .btn-container {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
            display: flex;
            gap: 10px;
            flex-direction: column;
        }
        
        .btn {
            padding: 15px 25px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #545b62 100%);
            color: white;
        }
        
        /* Contenedor del PDF */
        .pdf-content {
            background: white;
            max-width: 210mm;
            margin: 0 auto;
            padding: 20mm;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            border-bottom: 4px solid #28a745;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        
        .header h1 {
            color: #28a745;
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .header h2 {
            color: #333;
            font-size: 22px;
            margin: 10px 0;
        }
        
        .header p {
            color: #666;
            font-size: 12px;
            margin: 3px 0;
        }
        
        .ficha-container {
            display: flex;
            gap: 25px;
            margin-bottom: 20px;
        }
        
        .foto-seccion {
            width: 200px;
            text-align: center;
        }
        
        .foto-seccion img {
            width: 180px;
            height: 220px;
            object-fit: cover;
            border: 3px solid #28a745;
            border-radius: 10px;
        }
        
        .estado-badge {
            display: inline-block;
            padding: 8px 18px;
            border-radius: 20px;
            font-weight: bold;
            margin-top: 12px;
            font-size: 14px;
        }
        
        .badge-success { background: #28a745; color: white; }
        .badge-warning { background: #ffc107; color: #000; }
        .badge-danger { background: #dc3545; color: white; }
        .badge-secondary { background: #6c757d; color: white; }
        
        .info-seccion {
            flex: 1;
        }
        
        .seccion {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .seccion-titulo {
            background: #28a745;
            color: white;
            padding: 10px 15px;
            margin: -15px -15px 15px -15px;
            border-radius: 8px 8px 0 0;
            font-weight: bold;
            font-size: 16px;
        }
        
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .info-table tr {
            border-bottom: 1px solid #dee2e6;
        }
        
        .info-table tr:last-child {
            border-bottom: none;
        }
        
        .info-table td {
            padding: 10px 5px;
        }
        
        .info-table td:first-child {
            font-weight: bold;
            width: 180px;
            color: #495057;
        }
        
        .academico-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 10px;
        }
        
        .academico-card {
            background: white;
            border: 2px solid #28a745;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
        }
        
        .academico-card p {
            color: #666;
            margin: 0 0 10px 0;
        }
        
        .academico-card h3 {
            color: #28a745;
            font-size: 26px;
            margin: 0;
        }
        
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #28a745;
            color: #666;
            font-size: 11px;
        }
        
        /* Estilos para impresión */
        @media print {
            html, body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                height: 100% !important;
            }
            
            body * {
                visibility: hidden;
            }
            
            .pdf-content, .pdf-content * {
                visibility: visible;
            }
            
            .pdf-content {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                box-shadow: none;
                max-width: 100%;
                padding: 10mm;
                margin: 0;
            }
            
            .btn-container {
                display: none !important;
                visibility: hidden !important;
            }
            
            @page {
                margin: 10mm;
                size: A4 portrait;
            }
        }
    </style>
</head>
<body>
    <!-- Botones de Acción -->
    <div class="btn-container">
        <button onclick="imprimirPDF()" class="btn btn-primary">
            <span>🖨️</span> Imprimir
        </button>
        <button onclick="guardarPDF()" class="btn btn-success">
            <span>💾</span> Guardar PDF
        </button>
        <button onclick="window.close()" class="btn btn-secondary">
            <span>✖️</span> Cerrar
        </button>
    </div>
    
    <!-- Contenido del PDF -->
    <div class="pdf-content" id="pdf-content">
        <div class="header">
            <h1>I.E DEAN VALDIVIA</h1>
            <h2>FICHA DEL ALUMNO</h2>
            <p>Sistema de Gestión de Matrículas</p>
            <p>Fecha de impresión: <?php echo date('d/m/Y H:i'); ?></p>
        </div>
        
        <div class="ficha-container">
            <div class="foto-seccion">
                <?php 
                $foto_path = !empty($alumno['foto']) ? 'images/'.$alumno['foto'] : 'images/default-avatar.png';
                ?>
                <img src="<?php echo $foto_path; ?>" alt="Foto del alumno" onerror="this.src='images/default-avatar.png'">
                
                <?php if ($alumno['estado_matricula']) { ?>
                <div class="estado-badge badge-<?php 
                    if ($alumno['id_estado'] == 1) echo 'success';
                    elseif ($alumno['id_estado'] == 2) echo 'warning';
                    elseif ($alumno['id_estado'] == 3 || $alumno['id_estado'] == 4) echo 'danger';
                    else echo 'secondary';
                ?>">
                    <?php echo $alumno['estado_matricula']; ?>
                </div>
                <?php } ?>
            </div>
            
            <div class="info-seccion">
                <!-- Datos Personales -->
                <div class="seccion">
                    <div class="seccion-titulo">DATOS PERSONALES</div>
                    <table class="info-table">
                        <tr>
                            <td>Nombre Completo:</td>
                            <td><?php echo strtoupper($alumno['nombre']); ?></td>
                        </tr>
                        <tr>
                            <td>DNI:</td>
                            <td><?php echo $alumno['dni']; ?></td>
                        </tr>
                        <tr>
                            <td>Fecha de Nacimiento:</td>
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
                            <td>Edad:</td>
                            <td><?php echo $edad ? $edad . ' años' : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td>Teléfono:</td>
                            <td><?php echo $alumno['telefono'] ?: 'No registrado'; ?></td>
                        </tr>
                        <tr>
                            <td>Dirección:</td>
                            <td><?php echo strtoupper($alumno['direccion']) ?: 'No registrado'; ?></td>
                        </tr>
                    </table>
                </div>
                
                <!-- Información Académica -->
                <div class="seccion">
                    <div class="seccion-titulo">INFORMACIÓN ACADÉMICA</div>
                    <div class="academico-grid">
                        <div class="academico-card">
                            <p>Grado</p>
                            <h3><?php echo $alumno['nombre_grado'] ?: 'N/A'; ?></h3>
                        </div>
                        <div class="academico-card">
                            <p>Sección</p>
                            <h3><?php echo $alumno['nombre_seccion'] ?: 'N/A'; ?></h3>
                        </div>
                    </div>
                </div>
                
                <!-- Datos de Matrícula -->
                <?php if ($alumno['id_matricula']) { ?>
                <div class="seccion">
                    <div class="seccion-titulo">DATOS DE MATRÍCULA</div>
                    <table class="info-table">
                        <tr>
                            <td>Nº de Matrícula:</td>
                            <td><?php echo str_pad($alumno['id_matricula'], 6, '0', STR_PAD_LEFT); ?></td>
                        </tr>
                        <tr>
                            <td>Año Académico:</td>
                            <td><?php echo $alumno['anio_academico']; ?></td>
                        </tr>
                        <tr>
                            <td>Fecha de Matrícula:</td>
                            <td><?php echo date('d/m/Y', strtotime($alumno['fecha_matricula'])); ?></td>
                        </tr>
                        <tr>
                            <td>Estado:</td>
                            <td><strong><?php echo $alumno['estado_matricula']; ?></strong></td>
                        </tr>
                        <tr>
                            <td>Registrado por:</td>
                            <td><?php echo strtoupper($alumno['encargada_nombre']) ?: 'No disponible'; ?></td>
                        </tr>
                    </table>
                </div>
                <?php } ?>
            </div>
        </div>
        
        <div class="footer">
            <p><strong>I.E DEAN VALDIVIA - Institución Educativa Emblemática</strong></p>
            <p>Este documento es una copia fiel de la información registrada en el sistema</p>
        </div>
    </div>

    <script>
        // Función para imprimir
        function imprimirPDF() {
            window.print();
        }
        
        // Función para guardar como PDF
        function guardarPDF() {
            const element = document.getElementById('pdf-content');
            const nombre = '<?php echo preg_replace('/[^a-zA-Z0-9]/', '_', $alumno['nombre']); ?>';
            const dni = '<?php echo $alumno['dni']; ?>';
            
            const opt = {
                margin: 10,
                filename: `Ficha_${nombre}_${dni}.pdf`,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
            
            html2pdf().set(opt).from(element).save();
        }
    </script>
</body>
</html>