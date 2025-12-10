<?php 
$corepage = explode('/', $_SERVER['PHP_SELF']);
$corepage = end($corepage);
if ($corepage !== 'index.php') {
    if ($corepage == $corepage) {
        $corepage = explode('.', $corepage);
        header('Location: index.php?page='.$corepage[0]);
        exit();
    }
}

// Solo administradores pueden ver esta página
if ($_SESSION['user_type'] !== 'administrador') {
    header('Location: index.php?page=dashboard');
    exit();
}
?>

<h1 class="text-primary">
    <i class="fas fa-users"></i> Todas las Encargadas
    <small class="text-warning"> Gestión de Usuarios</small>
</h1>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" aria-current="page">
            <a href="index.php">Panel de Control</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Todas las Encargadas</li>
    </ol>
</nav>

<div class="mb-3">
    <a href="index.php?page=add-administrador" class="btn btn-danger">
        <i class="fa fa-user-shield"></i> Agregar Administrador
    </a>
    <a href="index.php?page=add-encargada" class="btn btn-primary">
        <i class="fa fa-user-plus"></i> Agregar Nueva Encargada
    </a>
</div>

<div class="row mb-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <i class="fa fa-info-circle"></i> Administradores del Sistema
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Correo</th>
                            <th>Teléfono</th>
                            <th>Fecha Registro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $query_admin = mysqli_query($db_con, 'SELECT * FROM administrador');
                        $i = 1;
                        while ($admin = mysqli_fetch_array($query_admin)) {
                        ?>
                        <tr>
                            <td><?php echo $i; ?></td>
                            <td><?php echo ucwords($admin['nombre']); ?></td>
                            <td><?php echo $admin['usuario']; ?></td>
                            <td><?php echo $admin['correo'] ?: 'N/A'; ?></td>
                            <td><?php echo $admin['telefono'] ?: 'N/A'; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($admin['fecha_registro'])); ?></td>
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
</div>

<h3><i class="fa fa-user-friends"></i> Encargadas de Matrícula</h3>
<div class="table-responsive">
    <table class="table table-striped table-hover table-bordered" id="data">
        <thead class="thead-dark">
            <tr>
                <th scope="col">#</th>
                <th scope="col">Nombre</th>
                <th scope="col">DNI</th>
                <th scope="col">Usuario</th>
                <th scope="col">Correo</th>
                <th scope="col">Teléfono</th>
                <th scope="col">Estado</th>
                <th scope="col">Último Login</th>
                <th scope="col">Matrículas Realizadas</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $query = mysqli_query($db_con, "
                SELECT e.*, 
                       COUNT(m.id_matricula) as total_matriculas
                FROM encargada e
                LEFT JOIN matricula m ON e.id_encargada = m.id_encargada
                GROUP BY e.id_encargada
                ORDER BY e.id_encargada DESC
            ");
            
            $i = 1;
            while ($result = mysqli_fetch_array($query)) { 
            ?>
            <tr>
                <td><?php echo $i; ?></td>
                <td><?php echo ucwords($result['nombre']); ?></td>
                <td><?php echo $result['dni']; ?></td>
                <td><?php echo $result['username']; ?></td>
                <td><?php echo $result['correo'] ?: 'N/A'; ?></td>
                <td><?php echo $result['telefono'] ?: 'N/A'; ?></td>
                <td>
                    <?php 
                    if ($result['status'] == 'activo') {
                        echo '<span class="badge badge-success">Activo</span>';
                    } else {
                        echo '<span class="badge badge-danger">Inactivo</span>';
                    }
                    ?>
                </td>
                <td>
                    <?php 
                    if ($result['last_login']) {
                        echo date('d/m/Y H:i', strtotime($result['last_login']));
                    } else {
                        echo '<span class="text-muted">Nunca</span>';
                    }
                    ?>
                </td>
                <td>
                    <span class="badge badge-info"><?php echo $result['total_matriculas']; ?></span>
                </td>
                <td>
                    <a class="btn btn-xs btn-info" 
                       href="index.php?page=ver-encargada&id=<?php echo base64_encode($result['id_encargada']); ?>"
                       title="Ver detalles">
                        <i class="fa fa-eye"></i>
                    </a>
                    
                    <a class="btn btn-xs btn-warning" 
                       href="index.php?page=edit-encargada&id=<?php echo base64_encode($result['id_encargada']); ?>"
                       title="Editar">
                        <i class="fa fa-edit"></i>
                    </a>
                    
                    <button class="btn btn-xs <?php echo ($result['status'] == 'activo') ? 'btn-danger' : 'btn-success'; ?>" 
                            onclick="toggleStatus(<?php echo $result['id_encargada']; ?>, '<?php echo $result['status']; ?>')"
                            title="<?php echo ($result['status'] == 'activo') ? 'Desactivar' : 'Activar'; ?>">
                        <i class="fa fa-<?php echo ($result['status'] == 'activo') ? 'ban' : 'check'; ?>"></i>
                    </button>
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
function toggleStatus(id, currentStatus) {
    var newStatus = (currentStatus == 'activo') ? 'inactivo' : 'activo';
    var message = (newStatus == 'inactivo') 
        ? '¿Deseas desactivar esta encargada? No podrá iniciar sesión.' 
        : '¿Deseas activar esta encargada?';
    
    if (confirm(message)) {
        window.location.href = 'index.php?page=toggle-encargada-status&id=' + id + '&status=' + newStatus;
    }
}
</script>