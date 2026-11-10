<?php
require_once dirname(__DIR__) . '/src/autoload.php';
require_once dirname(__DIR__) . '/funciones/conexion.php';

use App\Controllers\DemandaTikaController;

DemandaTikaController::handleCatalogoRequest($_GET, $_POST, $_FILES, $_SERVER);

