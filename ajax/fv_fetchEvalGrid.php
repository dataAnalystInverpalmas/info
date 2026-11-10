<?php
// Ítems de evaluación con sus opciones (puntaje + descripción). Responde JSON.
header('Content-Type: application/json; charset=utf-8');
include(is_file('funciones/conexion.php') ? 'funciones/conexion.php' : '../funciones/conexion.php');

$items = [];
$res = $conexion->query('SELECT nombre, puntaje, descripcion FROM fv_evaluation_items ORDER BY id');
while ($row = $res->fetch_assoc()) {
    $n = $row['nombre'];
    if (!isset($items[$n])) {
        $items[$n] = ['nombre' => $n, 'opciones' => []];
    }
    $items[$n]['opciones'][] = ['puntaje' => (int) $row['puntaje'], 'descripcion' => $row['descripcion']];
}
foreach ($items as &$it) {
    usort($it['opciones'], fn($a, $b) => $a['puntaje'] <=> $b['puntaje']);
}
unset($it);
echo json_encode(array_values($items), JSON_UNESCAPED_UNICODE);
