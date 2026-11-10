<?php
// Guarda las evaluaciones de un florero. Responde JSON.
// - Lote: evals[ITEM]=valor  -> reemplaza todas las evaluaciones del florero.
// - Individual (compatibilidad): item + valor.
header('Content-Type: application/json; charset=utf-8');
include(is_file('funciones/conexion.php') ? 'funciones/conexion.php' : '../funciones/conexion.php');

$user_id = (int) ($_SESSION['id'] ?? 0);
$fvId    = (int) ($_POST['fv_id'] ?? 0);
$evals   = $_POST['evals'] ?? null;
if (!is_array($evals)) {
    $item = trim($_POST['item'] ?? '');
    $evals = $item === '' ? [] : [$item => $_POST['valor'] ?? 0];
}
if ($user_id <= 0 || $fvId <= 0 || !$evals) {
    echo json_encode(['ok' => false, 'message' => 'Datos incompletos o sesión expirada']);
    exit;
}

$find = $conexion->prepare('SELECT id FROM fv_evaluation_items WHERE nombre=? AND puntaje=? LIMIT 1');
$ids = [];
foreach ($evals as $item => $valor) {
    $item = trim((string) $item);
    $valor = (int) $valor;
    $find->bind_param('si', $item, $valor);
    $find->execute();
    $row = $find->get_result()->fetch_row();
    if (!$row) {
        echo json_encode(['ok' => false, 'message' => 'Ítem/valor no encontrado: ' . $item . ' = ' . $valor], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $ids[] = (int) $row[0];
}
$find->close();

$batch = is_array($_POST['evals'] ?? null);
$conexion->begin_transaction();
try {
    if ($batch) {
        $del = $conexion->prepare('DELETE FROM fv_evaluations WHERE fv_id=?');
        $del->bind_param('i', $fvId);
        $del->execute();
        $del->close();
    }
    $ins = $conexion->prepare('INSERT INTO fv_evaluations (fv_id,evaluation_item_id) VALUES (?,?)');
    foreach ($ids as $itemId) {
        $ins->bind_param('ii', $fvId, $itemId);
        if (!$ins->execute()) {
            throw new RuntimeException($ins->error);
        }
    }
    $ins->close();
    $conexion->commit();
    echo json_encode(['ok' => true, 'message' => 'OK']);
} catch (Throwable $e) {
    $conexion->rollback();
    echo json_encode(['ok' => false, 'message' => 'Error al guardar: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
