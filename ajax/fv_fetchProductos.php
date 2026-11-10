<?php
// Combo de productos (flores) desde la tabla products
include('../funciones/conexion.php');

$res = $conexion->query("SELECT DISTINCT nombre FROM products WHERE nombre IS NOT NULL AND nombre <> '' ORDER BY nombre ASC");
echo '<option value="">Producto</option>';
while ($row = mysqli_fetch_assoc($res)) {
    $nombre = htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8');
    echo '<option value="' . $nombre . '">' . $nombre . '</option>';
}
