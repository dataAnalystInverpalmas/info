<?php
if (is_file("funciones/conexion.php")) {
    include("funciones/conexion.php");
} else {
    include("../funciones/conexion.php");
}

header('Content-Type: application/json; charset=utf-8');

$response = \App\Controllers\ReportFvController::fetchReportData($conexion, $_POST ?? []);
echo json_encode($response);
