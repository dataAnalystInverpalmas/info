<?php
//////////////conexion////////////////////
require_once dirname(__DIR__) . '/funciones/conexion.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';
///////////////////////////////////////////

/**
 * Convierte Semana en formato YYWW al Jueves (día 4 ISO) de esa semana (formato Y-m-d).
 */
function yywwToIsoThursday($yyww)
{
	$yyww = trim((string) $yyww);
	if (!preg_match('/^\d{4}$/', $yyww)) {
		return null;
	}
	$year = 2000 + intval(substr($yyww, 0, 2));
	$week = intval(substr($yyww, 2, 2));
	if ($week < 1 || $week > 53) {
		return null;
	}
	$dt = new DateTime();
	$dt->setISODate($year, $week, 4); // Día 4 ISO = Jueves
	return $dt->format('Y-m-d');
}

// Por seguridad, ejecuta en modo simulación (dry-run) a menos que se pase ?execute=1 o --execute
$isCli = (php_sapi_name() === 'cli');
$dryRun = true;
if ($isCli) {
	if (in_array('--execute', $argv ?? array(), true)) {
		$dryRun = false;
	}
} else {
	if (isset($_GET['execute']) && $_GET['execute'] === '1') {
		$dryRun = false;
	}
}

$nombrearchivo = dirname(__DIR__) . '/archivos/esquejes_futuros.csv';
if (!file_exists($nombrearchivo)) {
	if (!headers_sent()) {
		header('Content-Type: application/json; charset=utf-8');
	}
	die(json_encode(array('error' => 'No se encontró el archivo CSV: ' . $nombrearchivo), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$programaObjetivo = 2027;

// Cargar catálogo de variedades (con producto y color) para validación y enriquecimiento
$catalogoVariedades = array();
$rv = $conexion->query("SELECT UPPER(TRIM(nombre)) AS v, MAX(producto) AS producto, MAX(color) AS color FROM varieties WHERE nombre IS NOT NULL GROUP BY UPPER(TRIM(nombre))");
if ($rv) {
	while ($r = $rv->fetch_assoc()) {
		$catalogoVariedades[$r['v']] = array(
			'producto' => $r['producto'] !== null ? strtoupper(trim($r['producto'])) : null,
			'color' => $r['color'] !== null ? strtoupper(trim($r['color'])) : null
		);
	}
}

// Cargar picos por variedad desde program_peaks para el programa objetivo
$picosPorVariedad = array();
$rp = $conexion->query("SELECT UPPER(TRIM(variedad)) AS v, pico FROM program_peaks WHERE programa = " . intval($programaObjetivo));
if ($rp) {
	while ($r = $rp->fetch_assoc()) {
		$picosPorVariedad[$r['v']] = intval($r['pico']);
	}
}

// Cargar temporadas desde seasons indexadas por fecha_pico (Y-m-d)
$temporadasPorFechaPico = array();
$rs = $conexion->query("SELECT fecha_pico, nombre FROM seasons WHERE fecha_pico IS NOT NULL");
if ($rs) {
	while ($r = $rs->fetch_assoc()) {
		$temporadasPorFechaPico[$r['fecha_pico']] = strtoupper(trim($r['nombre']));
	}
}

$fh = fopen($nombrearchivo, 'r');
$headers = fgetcsv($fh);

$resumen = array(
	'modo' => $dryRun ? 'DRY_RUN (SIMULACION - SIN GUARDAR)' : 'EJECUCION_REAL',
	'archivo' => '../archivos/esquejes_futuros.csv',
	'filas_csv' => 0,
	'filas_filtradas_2653_2752' => 0,
	'insertados' => 0,
	'actualizados' => 0,
	'omitidos_fuera_rango' => 0,
	'fallidos' => 0,
	'total_ncamas' => 0,
	'total_cantidad_pedida' => 0,
	'errores' => array(),
	'inserciones' => array()
);

$sqlInsert = "INSERT INTO program (
	programa, producto, color, variedad, ciclo, fecha_siembra, temporada_obj,
	pico, ncamas, plantas, casa_id, raiz,
	pm, ferradica, estado, adicional, cantidad_pedida
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = null;
if (!$dryRun) {
	$stmt = $conexion->prepare($sqlInsert);
	if (!$stmt) {
		if (!headers_sent()) {
			header('Content-Type: application/json; charset=utf-8');
		}
		die(json_encode(array('error' => 'Error preparando INSERT: ' . $conexion->error), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
	}
}

$filaCsv = 1; // La fila 1 corresponde a los encabezados
while (($row = fgetcsv($fh)) !== false) {
	$filaCsv++;
	if (count($row) === 1 && $row[0] === null) {
		continue;
	}
	$resumen['filas_csv']++;

	$rawVariedad = trim($row[0] ?? '');
	$rawColor    = trim($row[1] ?? '');
	$rawCiclo    = trim($row[3] ?? '');
	$rawCantidad = trim($row[4] ?? '');
	$rawSemana   = trim($row[5] ?? '');
	$rawArranque = trim($row[6] ?? '');
	$rawFiesta   = trim($row[9] ?? '');
	$rawFlor     = trim($row[11] ?? '');

	// 1. Filtro de semana: solo entre 2653 y 2752 (inclusive)
	if (!preg_match('/^\d{4}$/', $rawSemana)) {
		$resumen['omitidos_fuera_rango']++;
		continue;
	}
	$semanaInt = intval($rawSemana);
	if ($semanaInt < 2653 || $semanaInt > 2752) {
		$resumen['omitidos_fuera_rango']++;
		continue;
	}

	$resumen['filas_filtradas_2653_2752']++;

	// 6. Variedad: convertir guion bajo a espacio
	$variedad = strtoupper(trim(str_replace('_', ' ', $rawVariedad)));
	if ($variedad === '' || !isset($catalogoVariedades[$variedad])) {
		$resumen['fallidos']++;
		$resumen['errores'][] = array(
			'fila' => $filaCsv,
			'motivo' => 'Variedad vacía o no existe en el sistema',
			'variedad' => $variedad
		);
		continue;
	}

	// 8. Ciclo: pasar el valor del CSV tal cual (1 o 2)
	if (!in_array($rawCiclo, array('1', '2'), true)) {
		$resumen['fallidos']++;
		$resumen['errores'][] = array(
			'fila' => $filaCsv,
			'motivo' => 'Ciclo distinto de 1 o 2',
			'variedad' => $variedad,
			'ciclo' => $rawCiclo
		);
		continue;
	}
	$ciclo = intval($rawCiclo);

	// 5. Cantidad: quitar separadores de miles con punto y cargar en Cantidad Pedida
	$cantidadLimpia = str_replace('.', '', $rawCantidad);
	if ($cantidadLimpia === '' || !is_numeric($cantidadLimpia) || intval($cantidadLimpia) <= 0) {
		$resumen['fallidos']++;
		$resumen['errores'][] = array(
			'fila' => $filaCsv,
			'motivo' => 'Cantidad vacía o no numérica',
			'variedad' => $variedad,
			'cantidad' => $rawCantidad
		);
		continue;
	}
	$cantidad_pedida = intval($cantidadLimpia);

	// 7. Fecha Siembra: convertir Semana (YYWW) a jueves de la semana ISO
	$fecha_siembra = yywwToIsoThursday($rawSemana);
	if ($fecha_siembra === null) {
		$resumen['fallidos']++;
		$resumen['errores'][] = array(
			'fila' => $filaCsv,
			'motivo' => 'Semana inválida para conversión a fecha ISO',
			'variedad' => $variedad,
			'semana' => $rawSemana
		);
		continue;
	}

	// 2. Casa ID = 9 para todas, excepto RODAS, VERONA y FRONTERA que van con Casa ID = 4
	$casa_id = in_array($variedad, array('RODAS', 'VERONA', 'FRONTERA'), true) ? 4 : 9;

	// 3. PM = 1 para todas las filas
	$pm = 1;

	// 4. Estado = 1 para todas las filas
	$estado = 1;

	// Pico desde program_peaks (por programa y variedad) y temporada_obj sumando pico semanas a fecha_siembra
	$programa = $programaObjetivo;
	$pico = isset($picosPorVariedad[$variedad]) ? $picosPorVariedad[$variedad] : null;
	$temporada_obj = strtoupper($rawFiesta);
	if ($pico !== null) {
		$dtPico = new DateTime($fecha_siembra);
		$dtPico->modify('+' . $pico . ' weeks');
		$fechaPicoStr = $dtPico->format('Y-m-d');
		if (isset($temporadasPorFechaPico[$fechaPicoStr])) {
			$temporada_obj = $temporadasPorFechaPico[$fechaPicoStr];
		}
	}

	$varProd   = $catalogoVariedades[$variedad]['producto'] ?? null;
	$varColor  = $catalogoVariedades[$variedad]['color'] ?? null;
	$producto  = ($varProd !== null && $varProd !== '') ? $varProd : ($rawFlor !== '' ? strtoupper($rawFlor) : null);
	$color     = ($varColor !== null && $varColor !== '') ? $varColor : ($rawColor !== '' ? strtoupper(str_replace('_', ' ', $rawColor)) : null);
	$ncamas    = $cantidad_pedida / 960;
	$plantas   = $cantidad_pedida;
	$raiz      = 1;
	$ferradica = $rawArranque;
	$adicional = 0;

	if (!$dryRun) {
		$stmt->bind_param(
			'isssissidiiiisiii',
			$programa,
			$producto,
			$color,
			$variedad,
			$ciclo,
			$fecha_siembra,
			$temporada_obj,
			$pico,
			$ncamas,
			$plantas,
			$casa_id,
			$raiz,
			$pm,
			$ferradica,
			$estado,
			$adicional,
			$cantidad_pedida
		);
		if (!$stmt->execute()) {
			$resumen['fallidos']++;
			$resumen['errores'][] = array(
				'fila' => $filaCsv,
				'motivo' => $stmt->error,
				'variedad' => $variedad,
				'fecha_siembra' => $fecha_siembra
			);
			continue;
		}
	}

	$resumen['insertados']++;
	$resumen['total_ncamas'] += $ncamas;
	$resumen['total_cantidad_pedida'] += $cantidad_pedida;
	$resumen['inserciones'][] = array(
		'fila' => $filaCsv,
		'programa' => $programa,
		'variedad' => $variedad,
		'ciclo' => $ciclo,
		'semana' => $rawSemana,
		'fecha_siembra' => $fecha_siembra,
		'temporada_obj' => $temporada_obj,
		'pico' => $pico,
		'ncamas' => $ncamas,
		'casa_id' => $casa_id,
		'raiz' => $raiz,
		'pm' => $pm,
		'ferradica' => $ferradica,
		'estado' => $estado,
		'adicional' => $adicional,
		'cantidad_pedida' => $cantidad_pedida
	);
}

fclose($fh);
if ($stmt) {
	$stmt->close();
}

// Actualizar pico (desde program_peaks) y temporada_obj (desde seasons sumando pico semanas a fecha_siembra) solo para estado = 1
if (!$dryRun) {
	$sqlUPD = "
		UPDATE program p
		INNER JOIN program_peaks pp
			ON pp.programa = p.programa
		   AND UPPER(TRIM(pp.variedad)) = p.variedad
		INNER JOIN seasons s
			ON s.fecha_pico = DATE_ADD(p.fecha_siembra, INTERVAL pp.pico WEEK)
		SET
			p.pico = pp.pico,
			p.temporada_obj = s.nombre
		WHERE p.programa = " . intval($programaObjetivo) . "
		  AND p.estado = 1
	";
	if (!$conexion->query($sqlUPD)) {
		$resumen['errores'][] = array(
			'fila' => 'UPDATE_FINAL',
			'motivo' => $conexion->error
		);
	}
}

if (!headers_sent()) {
	header('Content-Type: application/json; charset=utf-8');
}
echo json_encode(array(
	'modo' => $resumen['modo'],
	'archivo' => $resumen['archivo'],
	'filas_csv' => $resumen['filas_csv'],
	'filas_filtradas_2653_2752' => $resumen['filas_filtradas_2653_2752'],
	'insertados' => $resumen['insertados'],
	'actualizados' => $resumen['actualizados'],
	'omitidos_fuera_rango' => $resumen['omitidos_fuera_rango'],
	'fallidos' => $resumen['fallidos'],
	'total_ncamas' => $resumen['total_ncamas'],
	'total_cantidad_pedida' => $resumen['total_cantidad_pedida'],
	'errores' => $resumen['errores'],
	'muestras_insertadas' => array_slice($resumen['inserciones'], 0, 20)
), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>