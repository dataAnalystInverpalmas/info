<?php
require_once dirname(__DIR__) . '/funciones/conexion.php';

use App\Helpers\Database;

header('Content-Type: application/json; charset=utf-8');

// Filtros opcionales enviados por GET
$programa = isset($_GET['programa']) && $_GET['programa'] !== '' ? (int)$_GET['programa'] : null;
$estado = isset($_GET['estado']) && $_GET['estado'] !== '' ? trim((string)$_GET['estado']) : null;
$variedad = isset($_GET['variedad']) && $_GET['variedad'] !== '' ? trim((string)$_GET['variedad']) : null;
$temporada = isset($_GET['temporada']) && $_GET['temporada'] !== '' ? trim((string)$_GET['temporada']) : null;
$producto = isset($_GET['producto']) && $_GET['producto'] !== '' ? trim((string)$_GET['producto']) : null;
$color = isset($_GET['color']) && $_GET['color'] !== '' ? trim((string)$_GET['color']) : null;
$ciclo = isset($_GET['ciclo']) && $_GET['ciclo'] !== '' ? (int)$_GET['ciclo'] : null;
$adicional = isset($_GET['adicional']) && $_GET['adicional'] !== '' ? (int)$_GET['adicional'] : null;

$semana_desde = isset($_GET['semana_siembra_desde']) ? preg_replace('/\D/', '', (string)$_GET['semana_siembra_desde']) : '';
$semana_hasta = isset($_GET['semana_siembra_hasta']) ? preg_replace('/\D/', '', (string)$_GET['semana_siembra_hasta']) : '';
$semana_siembra = isset($_GET['semana_siembra']) ? preg_replace('/\D/', '', (string)$_GET['semana_siembra']) : '';

// Select columns ordered to match table headers
$sql = "SELECT id, programa, variedad, ciclo, fecha_siembra, temporada_obj, pico, ncamas, casa_id, raiz, pm, ferradica, estado, adicional, cantidad_pedida FROM program";
$where = [];
$params = [];

if ($programa !== null) {
    $where[] = "programa = ?";
    $params[] = $programa;
}
if ($estado !== null) {
    $where[] = "estado = ?";
    $params[] = $estado;
}
if ($variedad !== null) {
    $where[] = "variedad = ?";
    $params[] = $variedad;
}
if ($temporada !== null) {
    $where[] = "temporada_obj LIKE ?";
    $params[] = '%' . $temporada . '%';
}
if ($producto !== null) {
    $where[] = "producto = ?";
    $params[] = $producto;
}
if ($color !== null) {
    $where[] = "color = ?";
    $params[] = $color;
}
if ($ciclo !== null) {
    $where[] = "ciclo = ?";
    $params[] = $ciclo;
}
if ($adicional !== null) {
    $where[] = "adicional = ?";
    $params[] = $adicional;
}

if (strlen($semana_desde) === 4) {
    $where[] = "YEARWEEK(fecha_siembra, 3) >= ?";
    $params[] = 200000 + (int)$semana_desde;
}
if (strlen($semana_hasta) === 4) {
    $where[] = "YEARWEEK(fecha_siembra, 3) <= ?";
    $params[] = 200000 + (int)$semana_hasta;
}
if (strlen($semana_desde) !== 4 && strlen($semana_hasta) !== 4 && strlen($semana_siembra) === 4) {
    $where[] = "YEARWEEK(fecha_siembra, 3) = ?";
    $params[] = 200000 + (int)$semana_siembra;
}

if (count($where) > 0) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY programa DESC";

try {
    $data = Database::fetchAll($sql, $params);
} catch (\Throwable $e) {
    error_log('program_list error: ' . $e->getMessage());
    $data = [];
}

echo json_encode(['data' => $data]);
