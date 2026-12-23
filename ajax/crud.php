<?php
require_once dirname(__DIR__) . '/funciones/conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!\App\Helpers\Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no autorizada.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$conexion = \App\Helpers\Database::getPdo();

$variedad         = isset($_POST['variedad']) ? trim((string)$_POST['variedad']) : '';
$temporada_obj    = isset($_POST['temporada_obj']) ? trim((string)$_POST['temporada_obj']) : '';
$fecha_ensarte_r  = isset($_POST['fecha_ensarte_r']) ? trim((string)$_POST['fecha_ensarte_r']) : '';
$esquejes_ensarte = isset($_POST['esquejes_ensarte']) ? trim((string)$_POST['esquejes_ensarte']) : '';
$fecha_cosecha_r  = isset($_POST['fecha_cosecha_r']) ? trim((string)$_POST['fecha_cosecha_r']) : '';
$esquejes_cosecha = isset($_POST['esquejes_cosecha']) ? trim((string)$_POST['esquejes_cosecha']) : '';
$banco            = isset($_POST['banco']) ? trim((string)$_POST['banco']) : '';

$tipo  = isset($_POST['tipo']) ? (string)$_POST['tipo'] : '0';
$tabla = ($tipo === '1') ? 'program_add_pto' : 'program';

$opcion           = isset($_POST['opcion']) ? (int)$_POST['opcion'] : 0;
$id               = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$fecha_ini        = isset($_POST['fecha_ini']) ? trim((string)$_POST['fecha_ini']) : '';
$fecha_fin        = isset($_POST['fecha_fin']) ? trim((string)$_POST['fecha_fin']) : '';
$filtro_variedad  = isset($_POST['filtro_variedad']) ? trim((string)$_POST['filtro_variedad']) : '';
$filtro_temporada = isset($_POST['filtro_temporada']) ? trim((string)$_POST['filtro_temporada']) : '';

$data = [];

try {
    switch ($opcion) {
        case 1: // Alta (usado en Reemplazo / program_add_pto)
            $fechaEnsVal = $fecha_ensarte_r !== '' ? $fecha_ensarte_r : null;
            $esqEnsVal   = $esquejes_ensarte !== '' ? (int)$esquejes_ensarte : null;

            $stmt = $conexion->prepare(
                "INSERT INTO {$tabla} (variedad, temporada_obj, fecha_ensarte, fecha_ensarte_r, esquejes_ensarte, banco)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$variedad, $temporada_obj, $fechaEnsVal, $fechaEnsVal, $esqEnsVal, $banco]);

            $newId = (int)$conexion->lastInsertId();
            $stmtGet = $conexion->prepare("SELECT * FROM {$tabla} WHERE id = ?");
            $stmtGet->execute([$newId]);
            $data = $stmtGet->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 2: // Editar
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID inválido.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $fechaEnsVal = $fecha_ensarte_r !== '' ? $fecha_ensarte_r : null;
            $esqEnsVal   = $esquejes_ensarte !== '' ? (int)$esquejes_ensarte : null;
            $fechaCosVal = $fecha_cosecha_r !== '' ? $fecha_cosecha_r : null;
            $esqCosVal   = $esquejes_cosecha !== '' ? (int)$esquejes_cosecha : null;

            if ($fechaCosVal === null) {
                $stmt = $conexion->prepare(
                    "UPDATE {$tabla}
                     SET fecha_ensarte_r = ?, esquejes_ensarte = ?, banco = ?
                     WHERE id = ?"
                );
                $stmt->execute([$fechaEnsVal, $esqEnsVal, $banco, $id]);
            } else {
                $stmt = $conexion->prepare(
                    "UPDATE {$tabla}
                     SET fecha_ensarte_r = ?, esquejes_ensarte = ?, fecha_cosecha_r = ?, esquejes_cosecha = ?, banco = ?
                     WHERE id = ?"
                );
                $stmt->execute([$fechaEnsVal, $esqEnsVal, $fechaCosVal, $esqCosVal, $banco, $id]);
            }

            $stmtGet = $conexion->prepare("SELECT * FROM {$tabla} WHERE id = ?");
            $stmtGet->execute([$id]);
            $data = $stmtGet->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 3: // Eliminar lógico
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID inválido.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $stmt = $conexion->prepare("UPDATE {$tabla} SET estado = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $data = ['success' => true, 'id' => $id];
            break;

        case 4: // Listar
            $where  = ['estado = 1', 'raiz = 0'];
            $params = [];

            if ($fecha_ini !== '' && $fecha_fin !== '') {
                $where[]  = 'fecha_ensarte BETWEEN ? AND ?';
                $params[] = $fecha_ini;
                $params[] = $fecha_fin;
            } elseif ($fecha_ini !== '') {
                $where[]  = 'fecha_ensarte >= ?';
                $params[] = $fecha_ini;
            } elseif ($fecha_fin !== '') {
                $where[]  = 'fecha_ensarte <= ?';
                $params[] = $fecha_fin;
            }

            if ($filtro_variedad !== '') {
                $where[]  = 'variedad = ?';
                $params[] = $filtro_variedad;
            }

            if ($filtro_temporada !== '') {
                $where[]  = 'temporada_obj = ?';
                $params[] = $filtro_temporada;
            }

            $sql = "SELECT id, variedad, temporada_obj, fecha_ensarte_r, esquejes_ensarte, fecha_cosecha_r, esquejes_cosecha, banco, plantas
                    FROM {$tabla}
                    WHERE " . implode(' AND ', $where);
            $stmt = $conexion->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 6: // Opciones de filtros (variedades y temporadas según tabla activa)
            $stmtVar = $conexion->query(
                "SELECT DISTINCT variedad
                 FROM {$tabla}
                 WHERE estado = 1 AND raiz = 0 AND variedad IS NOT NULL AND variedad <> ''
                 ORDER BY variedad"
            );
            $variedades = $stmtVar ? $stmtVar->fetchAll(PDO::FETCH_COLUMN, 0) : [];

            $stmtTemp = $conexion->query(
                "SELECT DISTINCT temporada_obj
                 FROM {$tabla}
                 WHERE estado = 1 AND raiz = 0 AND temporada_obj IS NOT NULL AND temporada_obj <> ''
                 ORDER BY temporada_obj"
            );
            $temporadas = $stmtTemp ? $stmtTemp->fetchAll(PDO::FETCH_COLUMN, 0) : [];

            $data = [
                'success'    => true,
                'variedades' => $variedades,
                'temporadas' => $temporadas,
            ];
            break;

        case 5: // Duplicar registro sin duplicar cantidad (solo si no tiene esquejes en ensarte ni cosecha)
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID de registro inválido.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $stmtOrig = $conexion->prepare("SELECT * FROM {$tabla} WHERE id = ? AND estado = 1 LIMIT 1");
            $stmtOrig->execute([$id]);
            $orig = $stmtOrig->fetch(PDO::FETCH_ASSOC);

            if (!$orig) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'El registro no existe o se encuentra inactivo.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $ensartados = (int)($orig['esquejes_ensarte'] ?? 0);
            $cosechados = (int)($orig['esquejes_cosecha'] ?? 0);

            if ($ensartados > 0 || $cosechados > 0) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'No se puede duplicar el registro porque ya tiene esquejes registrados en ensarte o cosecha.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            if ($tabla === 'program') {
                // Nota: el trigger program_bi_calc calcula NEW.plantas = IFNULL(NEW.ncamas, 0) * 960
                // y NEW.fecha_ensarte = DATE_SUB(NEW.fecha_siembra, INTERVAL 38 DAY).
                // Al insertar ncamas = 0, plantas = 0 y cantidad_pedida = 0, NO se duplica la cantidad programada.
                $stmtIns = $conexion->prepare(
                    "INSERT INTO program (
                        producto, color, variedad, ciclo,
                        fecha_siembra, fecha_temporada, fecha_ensarte, fecha_cosecha, fecha_pico,
                        tipo, temporada_obj,
                        ncamas, plantas, cantidad_pedida,
                        programa, casa_id, raiz,
                        fecha_ensarte_r, esquejes_ensarte, fecha_cosecha_r, esquejes_cosecha,
                        banco, pm, ferradica, pico, estado, adicional
                     ) VALUES (
                        ?, ?, ?, ?,
                        ?, ?, ?, ?, ?,
                        ?, ?,
                        0, 0, 0,
                        ?, ?, ?,
                        NULL, NULL, NULL, NULL,
                        NULL, ?, ?, ?, 1, ?
                     )"
                );
                $stmtIns->execute([
                    $orig['producto'],
                    $orig['color'],
                    $orig['variedad'],
                    $orig['ciclo'],
                    $orig['fecha_siembra'],
                    $orig['fecha_temporada'],
                    $orig['fecha_ensarte'],
                    $orig['fecha_cosecha'],
                    $orig['fecha_pico'],
                    $orig['tipo'],
                    $orig['temporada_obj'],
                    $orig['programa'],
                    $orig['casa_id'],
                    $orig['raiz'],
                    $orig['pm'],
                    $orig['ferradica'],
                    $orig['pico'],
                    $orig['adicional']
                ]);
            } else {
                // program_add_pto (Reemplazo)
                $stmtIns = $conexion->prepare(
                    "INSERT INTO program_add_pto (
                        producto, color, variedad, ciclo,
                        fecha_siembra, fecha_temporada, fecha_ensarte, fecha_cosecha, fecha_pico,
                        tipo, temporada_obj,
                        ncamas, plantas,
                        programa, casa_id, raiz,
                        fecha_ensarte_r, esquejes_ensarte, fecha_cosecha_r, esquejes_cosecha,
                        banco, pm, estado, adicional
                     ) VALUES (
                        ?, ?, ?, ?,
                        ?, ?, ?, ?, ?,
                        ?, ?,
                        0, 0,
                        ?, ?, ?,
                        NULL, NULL, NULL, NULL,
                        NULL, ?, 1, ?
                     )"
                );
                $stmtIns->execute([
                    $orig['producto'],
                    $orig['color'],
                    $orig['variedad'],
                    $orig['ciclo'],
                    $orig['fecha_siembra'],
                    $orig['fecha_temporada'],
                    $orig['fecha_ensarte'],
                    $orig['fecha_cosecha'],
                    $orig['fecha_pico'],
                    $orig['tipo'],
                    $orig['temporada_obj'],
                    $orig['programa'],
                    $orig['casa_id'],
                    $orig['raiz'],
                    $orig['pm'],
                    $orig['adicional']
                ]);
            }

            $newId = (int)$conexion->lastInsertId();
            $stmtNew = $conexion->prepare(
                "SELECT id, variedad, temporada_obj, fecha_ensarte_r, esquejes_ensarte, fecha_cosecha_r, esquejes_cosecha, banco, plantas
                 FROM {$tabla}
                 WHERE id = ?"
            );
            $stmtNew->execute([$newId]);
            $newRow = $stmtNew->fetch(PDO::FETCH_ASSOC);

            $data = [
                'success' => true,
                'message' => 'Registro duplicado correctamente sin duplicar la cantidad.',
                'id'      => $newId,
                'data'    => $newRow
            ];
            break;

        default:
            http_response_code(400);
            $data = ['success' => false, 'message' => 'Opción no válida.'];
            break;
    }

    echo json_encode($data, JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    error_log('Error en ajax/crud.php (opcion=' . $opcion . '): ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno al procesar la solicitud.'
    ], JSON_UNESCAPED_UNICODE);
}

$conexion = null;
