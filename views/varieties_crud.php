<?php
include_once('funciones/conexion.php');

$selects = '{"producto":"ajax/fv_fetchProductos.php","color":"ajax/fetch_colores.php","casa_comercial":"ajax/fv_fetchBreeders.php"}';
$filters = '{"nombre":true,"producto":"ajax/fv_fetchProductos.php","color":"ajax/fetch_colores.php","codvari":true}';

$c = new \App\Controllers\CatalogCrudController();
$c->show('varieties', 'varieties', 'CRUD Varieties', $selects, '', $filters);
?>
