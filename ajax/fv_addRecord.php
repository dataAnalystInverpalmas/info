<?php
// Guarda un florero (cabecera). Responde JSON: {ok, id, message}
header('Content-Type: application/json; charset=utf-8');
include(is_file('funciones/conexion.php') ? 'funciones/conexion.php' : '../funciones/conexion.php');

function fv_out(bool $ok, string $message, array $extra = []): void
{
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fv_out(false, 'Método no permitido');
}
$user_id = (int) ($_SESSION['id'] ?? 0);
if ($user_id <= 0) {
    fv_out(false, 'Sesión expirada. Inicie sesión nuevamente.');
}

$fechaCorte = trim($_POST['fecha_corte'] ?? '');
$fecha      = trim($_POST['fecha'] ?? '');
$grupo      = (int) ($_POST['grupo'] ?? 0);
$grupoDesc  = strtolower(trim($_POST['gdescripcion'] ?? ''));
$tipo       = trim($_POST['tipo'] ?? '');
$producto   = trim($_POST['producto'] ?? '');
$variedad   = trim($_POST['variedad'] ?? '');
$origen     = trim($_POST['origen'] ?? '');
$tallos     = (int) ($_POST['tallos'] ?? 0);
$pmax       = (int) ($_POST['pmax'] ?? 0);
$pcorte     = max(1, (int) ($_POST['pcorte'] ?? 0));
$pempaque   = max(1, (int) ($_POST['pempaque'] ?? 0));
$pflorero   = (int) ($_POST['pflorero'] ?? 0);
$guarde     = max(0, (int) ($_POST['guarde'] ?? 0));
$simulacion = (int) ($_POST['simulacion'] ?? 0) ? 1 : 0;
$petalosRaw = trim($_POST['petalos'] ?? '');
$petalos    = $petalosRaw === '' ? null : max(0, (int) $petalosRaw);
$comentario = trim($_POST['comentario'] ?? '');

if ($fecha === '' || $tipo === '' || $variedad === '' || $origen === '' || $tallos < 1 || $pmax < 1 || $pflorero < 1) {
    fv_out(false, 'Hay campos obligatorios vacíos.');
}
if ($fechaCorte === '') {
    $fechaCorte = $fecha;
}
// Límites de las columnas (tinyint = máx. 127, observacion = 1000 caracteres).
// Sin esto MySQL lanza una excepción y el usuario solo ve "Error de comunicación".
foreach (['Punto máx. apertura' => $pmax, 'Punto corte' => $pcorte, 'Punto empaque' => $pempaque, 'Punto florero' => $pflorero, 'Días de guarde' => $guarde] as $campo => $v) {
    if ($v > 127) {
        fv_out(false, "$campo no puede ser mayor a 127 (ingresó $v).");
    }
}
if ($petalos !== null && $petalos > 65535) {
    fv_out(false, 'N° pétalos no es válido.');
}
if (mb_strlen($comentario) > 1000) {
    fv_out(false, 'Comentarios finales: máximo 1000 caracteres (tiene ' . mb_strlen($comentario) . ').');
}

function fv_id(mysqli $c, string $sql, string $types, ...$params): ?int
{
    $st = $c->prepare($sql);
    $st->bind_param($types, ...$params);
    $st->execute();
    $row = $st->get_result()->fetch_row();
    $st->close();
    return $row ? (int) $row[0] : null;
}

try {
if ($producto !== '') {
    $idV = fv_id($conexion, 'SELECT id FROM varieties WHERE nombre=? AND producto=? LIMIT 1', 'ss', $variedad, $producto);
} else {
    $idV = fv_id($conexion, 'SELECT id FROM varieties WHERE nombre=? LIMIT 1', 's', $variedad);
}
$idK = fv_id($conexion, 'SELECT id FROM fv_kinds WHERE nombre=? LIMIT 1', 's', $tipo);
$idO = fv_id($conexion, 'SELECT id FROM fv_origens WHERE nombre=? LIMIT 1', 's', $origen);
if (!$idV || !$idK || !$idO) {
    fv_out(false, 'No se encontró la variedad, tipo u origen seleccionado.');
}

$conexion->begin_transaction();
$maxG = (int) ($conexion->query('SELECT COALESCE(MAX(grupo),0) FROM flower_vases')->fetch_row()[0] ?? 0);
$agrupa = ($grupo === 1 && $maxG > 0) ? $maxG : $maxG + 1;

$st = $conexion->prepare(
    'INSERT INTO flower_vases (fecha_corte,fecha_florero,grupo,grupo_descripcion,tipo_id,variedad_id,origen_id,tallos,pmax,pcorte,pempaque,pflorero,guarde_granel,simulacion,observacion,user_id)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
);
$st->bind_param('ssisiiiiiiiiiisi', $fechaCorte, $fecha, $agrupa, $grupoDesc, $idK, $idV, $idO, $tallos, $pmax, $pcorte, $pempaque, $pflorero, $guarde, $simulacion, $comentario, $user_id);
$st->execute();
$newId = (int) $conexion->insert_id;
$st->close();

// Pétalos: solo si la columna ya existe (scripts/alter_flower_vases_petalos.sql)
if ($petalos !== null) {
    $col = $conexion->query("SHOW COLUMNS FROM flower_vases LIKE 'petalos'");
    if ($col && $col->num_rows > 0) {
        $st = $conexion->prepare('UPDATE flower_vases SET petalos=? WHERE id=?');
        $st->bind_param('ii', $petalos, $newId);
        $st->execute();
        $st->close();
    }
}

// Si se agrupa, la descripción del grupo es la lista de variedades que lo componen
if ($grupo === 1) {
    $st = $conexion->prepare(
        'UPDATE flower_vases SET grupo_descripcion = (
            SELECT d FROM (
                SELECT SUBSTRING(GROUP_CONCAT(v.nombre),1,100) AS d FROM flower_vases fv
                JOIN varieties v ON v.id = fv.variedad_id WHERE fv.grupo = ?
            ) t
         ) WHERE grupo = ?'
    );
    $st->bind_param('ii', $agrupa, $agrupa);
    $st->execute();
    $st->close();
}

$conexion->commit();
} catch (Throwable $e) {
    try { $conexion->rollback(); } catch (Throwable $ignore) {}
    error_log('fv_addRecord: ' . $e->getMessage());
    fv_out(false, 'No se pudo guardar el florero: ' . $e->getMessage());
}

$lbl = $conexion->prepare('SELECT v.nombre, fv.fecha_florero FROM flower_vases fv JOIN varieties v ON v.id=fv.variedad_id WHERE fv.id=?');
$lbl->bind_param('i', $newId);
$lbl->execute();
$info = $lbl->get_result()->fetch_assoc() ?: [];
fv_out(true, 'Florero guardado', ['id' => $newId, 'variedad' => $info['nombre'] ?? '', 'fecha_florero' => $info['fecha_florero'] ?? '']);
