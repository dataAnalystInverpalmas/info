<?php
require_once dirname(__DIR__) . '/funciones/conexion.php';

use App\Helpers\Database;

header('Content-Type: application/json; charset=utf-8');

// Filtros opcionales enviados por GET
$programa = isset($_GET['programa']) && $_GET['programa'] !== '' ? (int)$_GET['programa'] : null;
$estado = isset($_GET['estado']) && $_GET['estado'] !== '' ? trim((string)$_GET['estado']) : null;
$variedad = isset($_GET['variedad']) && trim((string)$_GET['variedad']) !== '' ? trim((string)$_GET['variedad']) : null;
$temporada = isset($_GET['temporada']) && trim((string)$_GET['temporada']) !== '' ? trim((string)$_GET['temporada']) : null;
$producto = isset($_GET['producto']) && $_GET['producto'] !== '' ? trim((string)$_GET['producto']) : null;
$finca = isset($_GET['finca']) && $_GET['finca'] !== '' ? trim((string)$_GET['finca']) : null;
$bloqueRaw = isset($_GET['bloque']) && $_GET['bloque'] !== '' ? trim((string)$_GET['bloque']) : null;
$ciclo = isset($_GET['ciclo']) && $_GET['ciclo'] !== '' ? (int)$_GET['ciclo'] : null;
$adicional = isset($_GET['adicional']) && $_GET['adicional'] !== '' ? trim((string)$_GET['adicional']) : null;
$color = isset($_GET['color']) && trim((string)$_GET['color']) !== '' ? trim((string)$_GET['color']) : null;

$semana_desde = isset($_GET['semana_siembra_desde']) ? preg_replace('/\D/', '', (string)$_GET['semana_siembra_desde']) : '';
$semana_hasta = isset($_GET['semana_siembra_hasta']) ? preg_replace('/\D/', '', (string)$_GET['semana_siembra_hasta']) : '';
$semana_siembra = isset($_GET['semana_siembra']) ? preg_replace('/\D/', '', (string)$_GET['semana_siembra']) : '';

$sql = "SELECT id, programa, producto, variedad, temporada_obj, plantas, finca, bloque, ncamas, ciclo, fecha_siembra, fecha_pico, ferradica, adicional, estado, COALESCE(color, (SELECT v.color FROM varieties v WHERE TRIM(v.nombre) = TRIM(programf.variedad) LIMIT 1)) AS color FROM programf";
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
    $where[] = "TRIM(variedad) = ?";
    $params[] = $variedad;
}
if ($temporada !== null) {
    $temporadas = array_filter(
        array_map(static fn($item) => trim($item), preg_split('/[,;\n]/', $temporada)),
        static fn($item) => $item !== ''
    );
    if (!empty($temporadas)) {
        $or = [];
        foreach ($temporadas as $tmp) {
            $or[] = "UPPER(TRIM(temporada_obj)) = ?";
            $params[] = strtoupper($tmp);
        }
        $where[] = '(' . implode(' OR ', $or) . ')';
    }
}
if ($producto !== null) {
    $where[] = "producto LIKE ?";
    $params[] = '%' . $producto . '%';
}
if ($finca !== null) {
    $where[] = "finca LIKE ?";
    $params[] = '%' . $finca . '%';
}
if ($bloqueRaw !== null) {
    if (strtoupper($bloqueRaw) === 'NULL' || strtoupper($bloqueRaw) === 'SIN_BLOQUE') {
        $where[] = "bloque IS NULL";
    } else {
        $where[] = "bloque = ?";
        $params[] = (int)$bloqueRaw;
    }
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

if ($color !== null) {
    $where[] = "UPPER(TRIM(COALESCE(NULLIF(TRIM(color), ''), (SELECT v.color FROM varieties v WHERE TRIM(v.nombre) = TRIM(programf.variedad) LIMIT 1)))) = ?";
    $params[] = strtoupper($color);
}

if (count($where) > 0) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY programa DESC, fecha_siembra ASC";

try {
    $data = Database::fetchAll($sql, $params);
} catch (\Throwable $e) {
    error_log('programf_list error: ' . $e->getMessage());
    $data = [];
}

echo json_encode(['data' => $data]);
