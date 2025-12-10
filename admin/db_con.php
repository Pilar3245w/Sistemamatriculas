<?php 
define('DBHOST', 'localhost');
define('DBUSER', 'root');
define('DBPASS', '');  // Si tienes contraseña en MySQL, ponla aquí
define('DBNAME', 'sistemamatriculas');

$db_con = mysqli_connect(DBHOST, DBUSER, DBPASS, DBNAME);

if (!$db_con) {
    die("Error de conexión: " . mysqli_connect_error());
}

mysqli_set_charset($db_con, "utf8mb4");
?>