<?php
include_once('funciones/conexion.php');

$c = new \App\Controllers\CatalogCrudController();
$c->show('seasons', 'seasons', 'Temporadas', '', '', '["nombre","fiesta","cod_temporada"]');
?>