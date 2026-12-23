<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;

/**
 * Modelo para el reporte "Aporte por Pico vs Demanda" sobre la tabla `compara_pto_proy_real`.
 *
 * Reglas de negocio clave:
 * 1. Para `tipo = 'tika'`, el pico efectivo se asigna según la edad:
 *    - edad < 40  => Pico 1
 *    - edad >= 40 => Pico 2
 *    Para los demás tipos (`PT`, `RE`, `IN`, `AJ`, `proyección`, `demanda`), se utiliza
 *    la columna física `pico` (normalizada a entero >= 0).
 * 2. La `demanda` (`tipo = 'demanda'`) no tiene pico (`pico = 0`), ni edad (`NULL`),
 *    ni bloque/cosecha, y su finca es `'000'`. Sin embargo, siempre se necesita como
 *    referencia para comparar contra los demás tipos. Por ello, los filtros de
 *    `pico`, `edad_min`, `edad_max`, `finca`, `bloque`, `cosecha` y `ncosecha`
 *    se aplican a los tipos de oferta/producción, pero NO excluyen a `tipo = 'demanda'`,
 *    la cual se filtra únicamente por `aass` (rango de semanas), `flor`, `color` y `variedad`.
 */
class ComparaPtoProyReal
{
    private const TABLE = 'compara_pto_proy_real';

    public const SEMANAS_ATRAS_DEFAULT = 8;
    public const SEMANAS_ADELANTE_DEFAULT = 30;

    /** Tipos filtrados por defecto al abrir el reporte para carga rápida */
    public const TIPOS_DEFAULT = ['RE', 'demanda'];

    /** TTL en segundos para caché de catálogo de tipos en sesión */
    private const CATALOG_CACHE_TTL = 300;

    /** Orden preferido para los tipos en leyendas y selectores */
    public const ORDEN_TIPOS = ['PT', 'proyección', 'tika', 'AJ', 'IN', 'RE', 'demanda'];

    /**
     * Obtiene el catálogo inicial de semanas y tipos disponibles.
     * Aprovecha el índice sobre `aass` (loose index scan ~2ms) y caché corta de sesión para `tipos`.
     */
    public static function getInitialCatalog(): array
    {
        $conexion = Database::getConnection();
        if (!$conexion) {
            return [
                'semanas'       => [],
                'tipos'         => [],
                'tipos_default' => self::TIPOS_DEFAULT,
                'flores'        => [],
                'picos'         => ['1', '2', '3', '0'],
            ];
        }

        // Sin CAST() en SELECT/ORDER BY para que MySQL use loose index scan sobre idx_cppr_aass
        $semanas = [];
        $resSem = $conexion->query(
            "SELECT DISTINCT `aass`
             FROM " . self::TABLE . "
             WHERE `aass` > 0
             ORDER BY `aass` ASC"
        );
        if ($resSem) {
            while ($row = $resSem->fetch_row()) {
                $val = (int)$row[0];
                if ($val > 0) {
                    $semanas[] = (string)$val;
                }
            }
            $resSem->free();
        }

        // Caché corta en sesión para los distintos `tipo` (evita full scan en recargas frecuentes)
        $tipos = null;
        if (
            session_status() === PHP_SESSION_ACTIVE
            && isset($_SESSION['ppr_tipos_cache']['ts'], $_SESSION['ppr_tipos_cache']['data'])
            && (time() - (int)$_SESSION['ppr_tipos_cache']['ts']) < self::CATALOG_CACHE_TTL
            && is_array($_SESSION['ppr_tipos_cache']['data'])
            && !empty($_SESSION['ppr_tipos_cache']['data'])
        ) {
            $tipos = $_SESSION['ppr_tipos_cache']['data'];
        }

        if ($tipos === null) {
            $tiposRaw = [];
            $resTip = $conexion->query(
                "SELECT DISTINCT `tipo`
                 FROM " . self::TABLE . "
                 WHERE `tipo` IS NOT NULL"
            );
            if ($resTip) {
                while ($row = $resTip->fetch_row()) {
                    $t = trim((string)$row[0]);
                    if ($t !== '') {
                        $tiposRaw[] = $t;
                    }
                }
                $resTip->free();
            }
            $tipos = self::ordenarTipos($tiposRaw);
            if (session_status() === PHP_SESSION_ACTIVE && !empty($tipos)) {
                $_SESSION['ppr_tipos_cache'] = [
                    'ts'   => time(),
                    'data' => $tipos,
                ];
            }
        }

        $tiposDefault = array_values(array_intersect(self::TIPOS_DEFAULT, $tipos));
        if (empty($tiposDefault)) {
            $tiposDefault = self::TIPOS_DEFAULT;
        }

        return [
            'semanas'       => $semanas,
            'tipos'         => $tipos,
            'tipos_default' => $tiposDefault,
            'flores'        => [],
            'picos'         => ['1', '2', '3', '0'],
        ];
    }

    /**
     * Retorna los registros agregados para el rango de semanas y tipos seleccionados.
     *
     * Optimizaciones clave:
     * 1. Filtra por defecto `tipo IN ('RE', 'demanda')` (a menos que el usuario solicite otros tipos
     *    o `tipos_all=1`), aprovechando `idx_cppr_tipo_aass (tipo(12), aass)`.
     * 2. Siempre garantiza que `'demanda'` viaje en la consulta como serie de referencia.
     * 3. Realiza la normalización y agregación (GROUP BY) en PHP con `fetch_row()` para evitar
     *    tablas temporales InnoDB en disco de MySQL sobre columnas TEXT (>36s -> ~0.15s).
     * 4. Devuelve filas en formato compacto de tuplas (`format: 'tuples'`) para minimizar
     *    CPU de serialización JSON, tamaño de red y tiempo de parseo en el navegador.
     */
    public static function getRows(array $raw = []): array
    {
        $conexion = Database::getConnection();
        if (!$conexion) {
            return ['ok' => false, 'message' => 'No hay conexión activa a la base de datos.', 'rows' => []];
        }

        [$defaultDesde, $defaultHasta] = self::getRangoPorDefecto();
        $desde = isset($raw['semana_desde']) && trim((string)$raw['semana_desde']) !== ''
            ? (int)$raw['semana_desde']
            : (int)$defaultDesde;
        $hasta = isset($raw['semana_hasta']) && trim((string)$raw['semana_hasta']) !== ''
            ? (int)$raw['semana_hasta']
            : (int)$defaultHasta;

        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        $tiposAllRaw = $raw['tipos_all'] ?? '';
        $tiposAll = !empty($tiposAllRaw) && !in_array(strtolower(trim((string)$tiposAllRaw)), ['0', 'false'], true);

        $tiposReq = [];
        if (isset($raw['tipos'])) {
            if (is_array($raw['tipos'])) {
                foreach ($raw['tipos'] as $tp) {
                    $tp = trim((string)$tp);
                    if ($tp !== '') {
                        $tiposReq[] = $tp;
                    }
                }
            } elseif (is_string($raw['tipos']) && trim($raw['tipos']) !== '') {
                foreach (explode(',', $raw['tipos']) as $tp) {
                    $tp = trim($tp);
                    if ($tp !== '') {
                        $tiposReq[] = $tp;
                    }
                }
            }
        }

        $tiposSql = null;
        if (!$tiposAll) {
            if (empty($tiposReq)) {
                $tiposReq = self::TIPOS_DEFAULT;
            }
            // Asegurar siempre 'demanda' en la consulta para la serie de referencia
            $tiposSql = array_values(array_unique(array_merge($tiposReq, ['demanda'])));
        }

        $conditions = ['`aass` >= ?', '`aass` <= ?'];
        $types = 'dd';
        $params = [(float)$desde, (float)$hasta];

        if ($tiposSql !== null) {
            $ph = implode(',', array_fill(0, count($tiposSql), '?'));
            $conditions[] = "`tipo` IN ($ph)";
            foreach ($tiposSql as $tp) {
                $types .= 's';
                $params[] = $tp;
            }
        }

        // Filtro opcional de flor desde servidor si se desea acotar aún más
        if (!empty($raw['flor_server']) && is_array($raw['flor_server'])) {
            $flores = array_values(array_filter(array_map('trim', $raw['flor_server'])));
            if (!empty($flores)) {
                $ph = implode(',', array_fill(0, count($flores), '?'));
                $conditions[] = "`flor` IN ($ph)";
                foreach ($flores as $fl) {
                    $types .= 's';
                    $params[] = $fl;
                }
            }
        }

        $conditions[] = '(`tallos` <> 0 OR `matas` <> 0)';
        $where = 'WHERE ' . implode(' AND ', $conditions);

        $sql = "SELECT
                    `aass`, `tipo`, `flor`, `color`, `variedad`, `finca`,
                    `bloque`, `cosecha`, `ncosecha`, `pico`, `edad`,
                    `tallos`, `matas`
                FROM " . self::TABLE . "
                $where";

        $stmt = $conexion->prepare($sql);
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Error al preparar la consulta.', 'rows' => []];
        }

        $bindArgs = [$types];
        foreach ($params as $idx => $value) {
            $bindArgs[] = &$params[$idx];
        }
        call_user_func_array([$stmt, 'bind_param'], $bindArgs);

        if (!$stmt->execute()) {
            $stmt->close();
            return ['ok' => false, 'message' => 'Error al ejecutar la consulta.', 'rows' => []];
        }

        $result = $stmt->get_result();
        $grouped = [];
        $hasMb = function_exists('mb_strtoupper');

        if ($result) {
            while ($row = $result->fetch_row()) {
                $s = (string)(int)$row[0];
                $t = trim((string)($row[1] ?? ''));

                $l = trim((string)($row[2] ?? ''));
                if ($l === '') {
                    $l = 'SIN FLOR';
                }

                $c = trim((string)($row[3] ?? ''));
                if ($c === '' || strcasecmp($c, 'nan') === 0) {
                    $c = 'SIN COLOR';
                } else {
                    $c = $hasMb ? mb_strtoupper($c, 'UTF-8') : strtoupper($c);
                }

                $v = trim((string)($row[4] ?? ''));
                if ($v === '') {
                    $v = 'SIN VARIEDAD';
                }

                $f = trim((string)($row[5] ?? ''));
                if ($f === '') {
                    $f = '000';
                }

                $b = ($row[6] === null || (int)$row[6] === 0) ? '' : (string)(int)$row[6];

                $o = trim((string)($row[7] ?? ''));
                if ($o === '0') {
                    $o = '';
                }

                $g = trim((string)($row[8] ?? ''));
                if ($g === '0') {
                    $g = '';
                }

                $e = $row[10] !== null ? (int)$row[10] : null;
                $p = ($t === 'tika' && $e !== null) ? ($e < 40 ? 1 : 2) : (int)($row[9] ?? 0);

                $key = $s . "\x1f" . $t . "\x1f" . $l . "\x1f" . $c . "\x1f" . $v . "\x1f"
                     . $f . "\x1f" . $b . "\x1f" . $o . "\x1f" . $g . "\x1f" . $p . "\x1f"
                     . ($e === null ? '' : $e);

                if (!isset($grouped[$key])) {
                    $grouped[$key] = [
                        $s,
                        $t,
                        $l,
                        $c,
                        $v,
                        $f,
                        $b,
                        $o,
                        $g,
                        $p,
                        $e,
                        (float)($row[11] ?? 0),
                        (float)($row[12] ?? 0),
                    ];
                } else {
                    $grouped[$key][11] += (float)($row[11] ?? 0);
                    $grouped[$key][12] += (float)($row[12] ?? 0);
                }
            }
            $result->free();
        }
        $stmt->close();

        $tuples = [];
        foreach ($grouped as $item) {
            $n = round($item[11], 1);
            $m = round($item[12], 0);
            if ($n > 0.0 || $m > 0.0) {
                $item[11] = $n;
                $item[12] = $m;
                $tuples[] = $item;
            }
        }
        unset($grouped);

        usort($tuples, static fn(array $a, array $b): int => ((int)$a[0]) <=> ((int)$b[0]));

        return [
            'ok'             => true,
            'format'         => 'tuples',
            'cols'           => ['s', 't', 'l', 'c', 'v', 'f', 'b', 'o', 'g', 'p', 'e', 'n', 'm'],
            'semana_desde'   => (string)$desde,
            'semana_hasta'   => (string)$hasta,
            'tipos_cargados' => $tiposSql,
            'count'          => count($tuples),
            'rows'           => $tuples,
        ];
    }

    public static function semanaIso(int $timestamp): string
    {
        return substr(date('o', $timestamp), -2) . date('W', $timestamp);
    }

    /**
     * @return array{0:string,1:string,2:string} [semanaDesde, semanaHasta, semanaFocoDefault]
     */
    public static function getRangoPorDefecto(): array
    {
        $ahora = time();
        $desde = self::semanaIso(strtotime('-' . self::SEMANAS_ATRAS_DEFAULT . ' weeks', $ahora));
        $hasta = self::semanaIso(strtotime('+' . self::SEMANAS_ADELANTE_DEFAULT . ' weeks', $ahora));
        $actual = self::semanaIso($ahora);
        return [$desde, $hasta, $actual];
    }

    public static function ordenarTipos(array $tipos): array
    {
        $tipos = array_values(array_unique(array_filter(array_map('trim', $tipos))));
        $conocidos = array_values(array_intersect(self::ORDEN_TIPOS, $tipos));
        $otros = array_values(array_diff($tipos, self::ORDEN_TIPOS));
        sort($otros, SORT_NATURAL | SORT_FLAG_CASE);
        return array_merge($conocidos, $otros);
    }
}
