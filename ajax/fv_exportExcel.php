<?php
if (is_file("funciones/conexion.php")) {
    include("funciones/conexion.php");
} else {
    include("../funciones/conexion.php");
}

$filters = array_merge($_GET ?? [], $_POST ?? []);
\App\Controllers\ReportFvController::exportExcel($conexion, $filters);
