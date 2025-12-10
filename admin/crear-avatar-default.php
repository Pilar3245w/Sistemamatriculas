<?php
/**
 * Script para crear una imagen de avatar por defecto
 * Ejecuta este archivo UNA VEZ visitando: http://localhost/Colegio2025-main/admin/crear-avatar-default.php
 */

// Configuración
$ancho = 200;
$alto = 200;
$ruta_destino = 'images/default-avatar.png';

// Crear imagen
$imagen = imagecreatetruecolor($ancho, $alto);

// Colores
$fondo = imagecolorallocate($imagen, 200, 200, 200); // Gris claro
$circulo = imagecolorallocate($imagen, 100, 100, 100); // Gris oscuro
$blanco = imagecolorallocate($imagen, 255, 255, 255);

// Llenar fondo
imagefilledrectangle($imagen, 0, 0, $ancho, $alto, $fondo);

// Dibujar círculo para la cabeza
imagefilledellipse($imagen, 100, 70, 60, 60, $circulo);

// Dibujar cuerpo (arco)
imagefilledellipse($imagen, 100, 160, 120, 120, $circulo);

// Guardar imagen
if (!file_exists('images')) {
    mkdir('images', 0755, true);
}

if (imagepng($imagen, $ruta_destino)) {
    echo "✅ Avatar por defecto creado exitosamente en: $ruta_destino";
} else {
    echo "❌ Error al crear la imagen";
}

// Liberar memoria
imagedestroy($imagen);
?>

<br><br>
<a href="index.php?page=all-student">← Volver a ver alumnos</a>