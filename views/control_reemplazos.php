<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/autoload.php';
require_once dirname(__DIR__) . '/funciones/conexion.php';

$controller = new \App\Controllers\ControlReemplazosController();
$controller->index();
