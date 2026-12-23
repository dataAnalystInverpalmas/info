<?php
require_once dirname(__DIR__) . '/funciones/conexion.php';

header('Content-Type: application/json; charset=utf-8');

$isCli = (php_sapi_name() === 'cli');

if ($isCli) {
    $opts = getopt('', ['programa::', 'estado::', 'fecha_inicio::', 'fecha_fin::', 'finca::', 'bloque::', 'reemplazar::', 'execute']);
    $programa     = isset($opts['programa']) ? (int)$opts['programa'] : 2027;
    $estado       = isset($opts['estado']) ? (int)$opts['estado'] : 1;
    $fecha_inicio = isset($opts['fecha_inicio']) && trim($opts['fecha_inicio']) !== '' ? trim($opts['fecha_inicio']) : null;
    $fecha_fin    = isset($opts['fecha_fin']) && trim($opts['fecha_fin']) !== '' ? trim($opts['fecha_fin']) : '2027-02-07';
    $finca        = isset($opts['finca']) && trim($opts['finca']) !== '' ? strtoupper(trim($opts['finca'])) : 'INVERPALMAS';
    $bloqueRaw    = $opts['bloque'] ?? '';
    $reemplazar   = isset($opts['reemplazar']) ? ((int)$opts['reemplazar'] === 1) : false;
    $dryRun       = !isset($opts['execute']);
} else {
    $req = array_merge($_GET, $_POST);
    $programa     = isset($req['programa']) && $req['programa'] !== '' ? (int)$req['programa'] : 2027;
    $estado       = isset($req['estado']) && $req['estado'] !== '' ? (int)$req['estado'] : 1;
    $fecha_inicio = isset($req['fecha_inicio']) && trim((string)$req['fecha_inicio']) !== '' ? trim((string)$req['fecha_inicio']) : null;
    $fecha_fin    = isset($req['fecha_fin']) && trim((string)$req['fecha_fin']) !== '' ? trim((string)$req['fecha_fin']) : '2027-02-07';
    $finca        = isset($req['finca']) && trim((string)$req['finca']) !== '' ? strtoupper(trim((string)$req['finca'])) : 'INVERPALMAS';
    $bloqueRaw    = isset($req['bloque']) ? trim((string)$req['bloque']) : '';
    $reemplazar   = isset($req['reemplazar']) && ((string)$req['reemplazar'] === '1' || $req['reemplazar'] === true || $req['reemplazar'] === 'true');
    $executeFlag  = isset($req['execute']) && ((string)$req['execute'] === '1' || $req['execute'] === true || $req['execute'] === 'true');
    $dryRun       = !$executeFlag;
}

$bloque = ($bloqueRaw === '' || strtoupper($bloqueRaw) === 'NULL') ? null : (int)$bloqueRaw;

if ($programa <= 0) {
    echo json_encode(['success' => false, 'message' => 'El programa es inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($finca === '') {
    echo json_encode(['success' => false, 'message' => 'La finca es obligatoria.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($fecha_inicio !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_inicio)) {
    echo json_encode(['success' => false, 'message' => 'Formato de fecha de inicio inválido (use YYYY-MM-DD).'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($fecha_fin !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_fin)) {
    echo json_encode(['success' => false, 'message' => 'Formato de fecha límite inválido (use YYYY-MM-DD).'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Construir consulta agrupada desde `program` por variedad + ciclo + fecha_siembra
$whereParts = [
    "p.programa = " . (int)$programa,
    "p.estado = " . (int)$estado
];
if ($fecha_inicio !== null) {
    $whereParts[] = "p.fecha_siembra >= '" . $conexion->real_escape_string($fecha_inicio) . "'";
}
if ($fecha_fin !== null) {
    $whereParts[] = "p.fecha_siembra <= '" . $conexion->real_escape_string($fecha_fin) . "'";
}
$whereSql = implode(' AND ', $whereParts);

$sqlSelect = "
    SELECT
        p.programa,
        COALESCE(NULLIF(TRIM(MIN(p.producto)), ''), MIN(v.producto), '') AS producto,
        COALESCE(NULLIF(TRIM(MIN(p.color)), ''), MIN(v.color)) AS color,
        TRIM(p.variedad) AS variedad,
        p.ciclo,
        p.fecha_siembra,
        MIN(p.temporada_obj) AS temporada_obj,
        SUM(p.ncamas) AS ncamas,
        SUM(p.plantas) AS plantas,
        MIN(p.ferradica) AS ferradica,
        MAX(COALESCE(p.adicional, 0)) AS adicional,
        COUNT(*) AS filas_origen
    FROM program p
    LEFT JOIN varieties v ON TRIM(v.nombre) = TRIM(p.variedad)
    WHERE $whereSql
    GROUP BY p.programa, TRIM(p.variedad), p.ciclo, p.fecha_siembra
    ORDER BY p.fecha_siembra ASC, TRIM(p.variedad) ASC, p.ciclo ASC
";

$resSelect = $conexion->query($sqlSelect);
if (!$resSelect) {
    echo json_encode(['success' => false, 'message' => 'Error consultando program: ' . $conexion->error], JSON_UNESCAPED_UNICODE);
    exit;
}

$grupos = [];
$totalFilasOrigen = 0;
$totalCamas = 0;
$totalPlantas = 0;

while ($row = $resSelect->fetch_assoc()) {
    $grupos[] = $row;
    $totalFilasOrigen += (int)$row['filas_origen'];
    $totalCamas += (float)$row['ncamas'];
    $totalPlantas += (int)$row['plantas'];
}

// Consultar registros existentes en programf para ese mismo rango, programa, estado y finca (sin bloque o con ese bloque)
$whereExist = [
    "programa = " . (int)$programa,
    "estado = " . (int)$estado,
    "UPPER(TRIM(finca)) = '" . $conexion->real_escape_string($finca) . "'"
];
if ($bloque === null) {
    $whereExist[] = "bloque IS NULL";
} else {
    $whereExist[] = "bloque = " . (int)$bloque;
}
if ($fecha_inicio !== null) {
    $whereExist[] = "fecha_siembra >= '" . $conexion->real_escape_string($fecha_inicio) . "'";
}
if ($fecha_fin !== null) {
    $whereExist[] = "fecha_siembra <= '" . $conexion->real_escape_string($fecha_fin) . "'";
}
$whereExistSql = implode(' AND ', $whereExist);

$existentesMap = [];
$resExist = $conexion->query("SELECT id, TRIM(variedad) AS variedad, ciclo, fecha_siembra FROM programf WHERE $whereExistSql");
$existentesTotal = 0;
if ($resExist) {
    while ($er = $resExist->fetch_assoc()) {
        $existentesTotal++;
        $key = strtoupper($er['variedad']) . '|' . (int)$er['ciclo'] . '|' . $er['fecha_siembra'];
        $existentesMap[$key] = (int)$er['id'];
    }
}

$insertados = 0;
$omitidosExistentes = 0;
$eliminadosPrevios = 0;
$errores = [];
$muestras = [];

if (!$dryRun && count($grupos) > 0) {
    $conexion->begin_transaction();
    try {
        if ($reemplazar && $existentesTotal > 0) {
            if (!$conexion->query("DELETE FROM programf WHERE $whereExistSql")) {
                throw new \Exception('Error limpiando registros previos en programf: ' . $conexion->error);
            }
            $eliminadosPrevios = $conexion->affected_rows;
            $existentesMap = [];
        }

        $sqlIns = "INSERT INTO programf (
            programa, producto, color, variedad, ciclo,
            fecha_siembra, temporada_obj, ncamas, plantas,
            finca, bloque, ferradica, estado, adicional
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmtIns = $conexion->prepare($sqlIns);
        if (!$stmtIns) {
            throw new \Exception('Error preparando INSERT en programf: ' . $conexion->error);
        }

        foreach ($grupos as $g) {
            $key = strtoupper($g['variedad']) . '|' . (int)$g['ciclo'] . '|' . $g['fecha_siembra'];
            if (!$reemplazar && isset($existentesMap[$key])) {
                $omitidosExistentes++;
                continue;
            }

            $p_programa  = (int)$g['programa'];
            $p_producto  = (string)$g['producto'];
            $p_color     = $g['color'] !== null ? (string)$g['color'] : null;
            $p_variedad  = (string)$g['variedad'];
            $p_ciclo     = (int)$g['ciclo'];
            $p_fsiembra  = $g['fecha_siembra'];
            $p_temporada = (string)$g['temporada_obj'];
            $p_ncamas    = (float)$g['ncamas'];
            $p_plantas   = (int)$g['plantas'];
            $p_finca     = $finca;
            $p_bloque    = $bloque;
            $p_ferradica = $g['ferradica'] !== null ? (string)$g['ferradica'] : '';
            $p_estado    = (int)$estado;
            $p_adicional = (int)$g['adicional'];

            $stmtIns->bind_param(
                'isssissdisisii',
                $p_programa,
                $p_producto,
                $p_color,
                $p_variedad,
                $p_ciclo,
                $p_fsiembra,
                $p_temporada,
                $p_ncamas,
                $p_plantas,
                $p_finca,
                $p_bloque,
                $p_ferradica,
                $p_estado,
                $p_adicional
            );

            if (!$stmtIns->execute()) {
                throw new \Exception("Error insertando {$p_variedad} ({$p_fsiembra}): " . $stmtIns->error);
            }
            $insertados++;
            if (count($muestras) < 15) {
                $muestras[] = $g;
            }
        }

        $stmtIns->close();
        $conexion->commit();
    } catch (\Exception $ex) {
        $conexion->rollback();
        echo json_encode([
            'success' => false,
            'message' => $ex->getMessage()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
} else {
    foreach ($grupos as $g) {
        $key = strtoupper($g['variedad']) . '|' . (int)$g['ciclo'] . '|' . $g['fecha_siembra'];
        if (!$reemplazar && isset($existentesMap[$key])) {
            $omitidosExistentes++;
            continue;
        }
        $insertados++;
        if (count($muestras) < 15) {
            $muestras[] = $g;
        }
    }
}

echo json_encode([
    'success'               => true,
    'modo'                  => $dryRun ? 'SIMULACION' : 'EJECUCION_REAL',
    'parametros'            => [
        'programa'     => $programa,
        'estado'       => $estado,
        'fecha_inicio' => $fecha_inicio,
        'fecha_fin'    => $fecha_fin,
        'finca'        => $finca,
        'bloque'       => $bloque,
        'reemplazar'   => $reemplazar
    ],
    'filas_origen_program'  => $totalFilasOrigen,
    'grupos_consolidados'   => count($grupos),
    'existentes_en_destino' => $existentesTotal,
    'eliminados_previos'    => $eliminadosPrevios,
    'insertados'            => $insertados,
    'omitidos_existentes'   => $omitidosExistentes,
    'total_ncamas'          => $totalCamas,
    'total_plantas'         => $totalPlantas,
    'muestras'              => $muestras
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
