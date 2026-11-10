<?php
// Combo de colores desde la tabla ld_colores
include('../funciones/conexion.php');

$res = $conexion->query("SELECT DISTINCT nombre FROM ld_colores WHERE nombre IS NOT NULL AND nombre <> '' ORDER BY nombre ASC");
echo '<option value="">Color</option>';
while ($row = mysqli_fetch_assoc($res)) {
    $nombre = htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8');
    echo '<option value="' . $nombre . '">' . $nombre . '</option>';
}

