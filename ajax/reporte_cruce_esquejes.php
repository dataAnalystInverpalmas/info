<?php
/**
 * Endpoint AJAX del Reporte Cruce de Esquejes (Programado vs. Recibido Maquilador vs. Sembrado Real).
 */

require_once dirname(__DIR__) . '/funciones/conexion.php';

use App\Controllers\ReporteCruceEsquejesController;

header('Content-Type: application/json; charset=utf-8');

$accion = $_GET['accion'] ?? 'datos';
$respuesta = $accion === 'opciones'
    ? ReporteCruceEsquejesController::opciones($_GET)
    : ReporteCruceEsquejesController::datos($_GET);

echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
