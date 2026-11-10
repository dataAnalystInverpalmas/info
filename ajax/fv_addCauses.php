<?php
// Guarda una causa de descarte de un florero. Responde JSON.
header('Content-Type: application/json; charset=utf-8');
include(is_file('funciones/conexion.php') ? 'funciones/conexion.php' : '../funciones/conexion.php');

$user_id  = (int) ($_SESSION['id'] ?? 0);
$fvId     = (int) ($_POST['fv_id'] ?? 0);
$causa    = trim($_POST['causa'] ?? '');
$dias     = (int) ($_POST['dias'] ?? 0);
$cantidad = (int) ($_POST['cantidad'] ?? 0);
if ($user_id <= 0 || $fvId <= 0 || $causa === '') {
    echo json_encode(['ok' => false, 'message' => 'Datos incompletos o sesión expirada']);
    exit;
}
$st = $conexion->prepare('SELECT id FROM fv_causes_items WHERE nombre=? LIMIT 1');
$st->bind_param('s', $causa);
$st->execute();
$row = $st->get_result()->fetch_row();
$st->close();
if (!$row) {
    echo json_encode(['ok' => false, 'message' => 'Causa no encontrada']);
    exit;
}
$causeId = (int) $row[0];
try {
    $st = $conexion->prepare('INSERT INTO fv_causes (fv_id,causes_item_id,dias,cantidad) VALUES (?,?,?,?)');
    $st->bind_param('iiii', $fvId, $causeId, $dias, $cantidad);
    echo json_encode(['ok' => $st->execute(), 'message' => $st->error ?: 'OK']);
} catch (Throwable $e) {
    error_log('fv_addCauses: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'message' => 'No se pudo guardar la causa: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
