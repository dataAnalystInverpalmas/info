<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;

/**
 * Modelo para el Reporte de Control de Siembras de Reemplazo.
 * Analiza los registros de `hplane` con tipo_siembra = 'REEMPLAZO'
 * cruzados con `ld_variedades` y `ld_colores` tanto para la variedad
 * sembrada (nueva) como para la variedad reemplazada (anterior).
 */
class ControlReemplazos
{
    /**
     * Expresión SQL reutilizable para clasificar el nivel de cumplimiento
     * de cada reemplazo:
     *  - MISMA_VARIEDAD: variedad sembrada == variedad reemplazada
     *  - MISMO_COLOR: distinta variedad pero mismo color
     *  - DIFERENTE_COLOR: distinta variedad y distinto color
     *  - SIN_DATO_ANTERIOR: variedad_rem vacía o nula
     */
    private const CASE_ESTADO = "
        CASE
            WHEN TRIM(COALESCE(h.variedad_rem, '')) = '' THEN 'SIN_DATO_ANTERIOR'
            WHEN TRIM(UPPER(h.variedad)) = TRIM(UPPER(h.variedad_rem)) THEN 'MISMA_VARIEDAD'
            WHEN cn.nombre IS NOT NULL AND cr.nombre IS NOT NULL
                 AND TRIM(UPPER(cn.nombre)) = TRIM(UPPER(cr.nombre)) THEN 'MISMO_COLOR'
            ELSE 'DIFERENTE_COLOR'
        END
    ";

    private const BASE_FROM = "
        FROM hplane h
        LEFT JOIN ld_variedades vn ON vn.nombre = h.variedad
        LEFT JOIN ld_colores cn ON vn.codgcol = cn.codigo
        LEFT JOIN ld_variedades vr ON vr.nombre = h.variedad_rem
        LEFT JOIN ld_colores cr ON vr.codgcol = cr.codigo
    ";

    /**
     * Construye cláusula WHERE y parámetros preparados a partir de los filtros.
     *
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: array<int, mixed>}
     */
    private static function buildWhere(array $filters, bool $includeEstado = true): array
    {
        $clauses = ["h.tipo_siembra = 'REEMPLAZO'"];
        $params = [];

        if (!empty($filters['anio'])) {
            $anios = is_array($filters['anio']) ? $filters['anio'] : [$filters['anio']];
            $anios = array_values(array_filter(array_map('intval', $anios), static fn(int $y): bool => $y > 2000));
            if (!empty($anios)) {
                $ph = implode(',', array_fill(0, count($anios), '?'));
                $clauses[] = "YEAR(h.fecha_siembra) IN ({$ph})";
                foreach ($anios as $y) {
                    $params[] = $y;
                }
            }
        }

        if (!empty($filters['fecha_desde']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filters['fecha_desde'])) {
            $clauses[] = "h.fecha_siembra >= ?";
            $params[] = (string)$filters['fecha_desde'];
        }

        if (!empty($filters['fecha_hasta']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filters['fecha_hasta'])) {
            $clauses[] = "h.fecha_siembra <= ?";
            $params[] = (string)$filters['fecha_hasta'];
        }

        self::addMultiFilter($clauses, $params, $filters['finca'] ?? null, 'h.finca');
        self::addMultiFilter($clauses, $params, $filters['bloque'] ?? null, 'CAST(h.bloque AS CHAR)');
        self::addMultiFilter($clauses, $params, $filters['flor'] ?? null, 'vn.codflor');
        self::addMultiFilter($clauses, $params, $filters['color_anterior'] ?? null, 'cr.nombre');
        self::addMultiFilter($clauses, $params, $filters['color_nuevo'] ?? null, 'cn.nombre');
        self::addMultiFilter($clauses, $params, $filters['variedad_anterior'] ?? null, 'h.variedad_rem');
        self::addMultiFilter($clauses, $params, $filters['variedad_nueva'] ?? null, 'h.variedad');
        self::addMultiFilter($clauses, $params, $filters['maquilador'] ?? null, 'h.maquilador');

        if ($includeEstado && !empty($filters['estado'])) {
            $estadosPermitidos = ['MISMA_VARIEDAD', 'MISMO_COLOR', 'DIFERENTE_COLOR', 'SIN_DATO_ANTERIOR'];
            $estados = is_array($filters['estado']) ? $filters['estado'] : [$filters['estado']];
            $estados = array_values(array_intersect($estadosPermitidos, array_map('strval', $estados)));
            if (!empty($estados)) {
                $ph = implode(',', array_fill(0, count($estados), '?'));
                $clauses[] = "(" . self::CASE_ESTADO . ") IN ({$ph})";
                foreach ($estados as $est) {
                    $params[] = $est;
                }
            }
        }

        return ['WHERE ' . implode(' AND ', $clauses), $params];
    }

    /**
     * Agrega filtro simple o múltiple de texto de forma segura con marcadores '?'.
     *
     * @param array<int, string> $clauses
     * @param array<int, mixed> $params
     * @param mixed $rawValue
     */
    private static function addMultiFilter(array &$clauses, array &$params, mixed $rawValue, string $columnExpr): void
    {
        if ($rawValue === null || $rawValue === '' || $rawValue === []) {
            return;
        }
        $values = is_array($rawValue) ? $rawValue : [$rawValue];
        $values = array_values(array_filter(array_map(static fn($v): string => trim((string)$v), $values), static fn(string $v): bool => $v !== ''));
        if (empty($values)) {
            return;
        }
        $ph = implode(',', array_fill(0, count($values), '?'));
        $clauses[] = "{$columnExpr} IN ({$ph})";
        foreach ($values as $v) {
            $params[] = $v;
        }
    }

    /**
     * Obtiene las opciones disponibles para poblar los filtros del reporte.
     *
     * @return array<string, mixed>
     */
    public static function obtenerOpcionesFiltro(): array
    {
        $anios = array_map(
            static fn(array $r): int => (int)$r['anio'],
            Database::fetchAll("SELECT DISTINCT YEAR(fecha_siembra) AS anio FROM hplane WHERE tipo_siembra = 'REEMPLAZO' AND fecha_siembra IS NOT NULL ORDER BY anio DESC")
        );

        $fincas = array_column(
            Database::fetchAll("SELECT DISTINCT finca FROM hplane WHERE tipo_siembra = 'REEMPLAZO' AND finca != '' ORDER BY finca ASC"),
            'finca'
        );

        $bloques = array_column(
            Database::fetchAll("SELECT DISTINCT bloque FROM hplane WHERE tipo_siembra = 'REEMPLAZO' ORDER BY bloque ASC"),
            'bloque'
        );

        $flores = array_column(
            Database::fetchAll("
                SELECT DISTINCT vn.codflor AS flor
                FROM hplane h
                INNER JOIN ld_variedades vn ON vn.nombre = h.variedad
                WHERE h.tipo_siembra = 'REEMPLAZO' AND vn.codflor IS NOT NULL AND vn.codflor != ''
                ORDER BY vn.codflor ASC
            "),
            'flor'
        );

        $coloresAnteriores = array_column(
            Database::fetchAll("
                SELECT DISTINCT cr.nombre AS color
                FROM hplane h
                INNER JOIN ld_variedades vr ON vr.nombre = h.variedad_rem
                INNER JOIN ld_colores cr ON cr.codigo = vr.codgcol
                WHERE h.tipo_siembra = 'REEMPLAZO' AND cr.nombre IS NOT NULL AND cr.nombre != ''
                ORDER BY cr.nombre ASC
            "),
            'color'
        );

        $coloresNuevos = array_column(
            Database::fetchAll("
                SELECT DISTINCT cn.nombre AS color
                FROM hplane h
                INNER JOIN ld_variedades vn ON vn.nombre = h.variedad
                INNER JOIN ld_colores cn ON cn.codigo = vn.codgcol
                WHERE h.tipo_siembra = 'REEMPLAZO' AND cn.nombre IS NOT NULL AND cn.nombre != ''
                ORDER BY cn.nombre ASC
            "),
            'color'
        );

        $variedadesAnteriores = array_column(
            Database::fetchAll("SELECT DISTINCT variedad_rem FROM hplane WHERE tipo_siembra = 'REEMPLAZO' AND TRIM(COALESCE(variedad_rem, '')) != '' ORDER BY variedad_rem ASC"),
            'variedad_rem'
        );

        $variedadesNuevas = array_column(
            Database::fetchAll("SELECT DISTINCT variedad FROM hplane WHERE tipo_siembra = 'REEMPLAZO' AND TRIM(COALESCE(variedad, '')) != '' ORDER BY variedad ASC"),
            'variedad'
        );

        $maquiladores = array_column(
            Database::fetchAll("SELECT DISTINCT maquilador FROM hplane WHERE tipo_siembra = 'REEMPLAZO' AND TRIM(COALESCE(maquilador, '')) != '' ORDER BY maquilador ASC"),
            'maquilador'
        );

        return [
            'anios'                => $anios,
            'anio_default'         => $anios[0] ?? (int)date('Y'),
            'fincas'               => $fincas,
            'bloques'              => array_map('strval', $bloques),
            'flores'               => $flores,
            'colores_anteriores'   => $coloresAnteriores,
            'colores_nuevos'       => $coloresNuevos,
            'variedades_anteriores'=> $variedadesAnteriores,
            'variedades_nuevas'    => $variedadesNuevas,
            'maquiladores'         => $maquiladores,
        ];
    }

    /**
     * Obtiene toda la analítica del reporte en una sola carga consistente.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public static function obtenerDashboard(array $filters): array
    {
        return [
            'kpis'             => self::obtenerKpis($filters),
            'evolucion'        => self::obtenerEvolucion($filters),
            'por_finca'        => self::obtenerPorFinca($filters),
            'por_color'        => self::obtenerResumenPorColor($filters),
            'por_bloque'       => self::obtenerResumenPorBloque($filters),
            'transiciones'     => self::obtenerTransiciones($filters),
            'detalle'          => self::obtenerDetalle($filters),
        ];
    }

    /**
     * KPIs principales de cumplimiento de reemplazos (en plantas y en registros).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public static function obtenerKpis(array $filters): array
    {
        [$where, $params] = self::buildWhere($filters, true);
        $case = self::CASE_ESTADO;

        $sql = "
            SELECT
                COUNT(*) AS total_registros,
                COALESCE(SUM(h.plantas), 0) AS total_plantas,
                SUM(CASE WHEN ({$case}) <> 'SIN_DATO_ANTERIOR' THEN 1 ELSE 0 END) AS evaluables_registros,
                COALESCE(SUM(CASE WHEN ({$case}) <> 'SIN_DATO_ANTERIOR' THEN h.plantas ELSE 0 END), 0) AS evaluables_plantas,
                SUM(CASE WHEN ({$case}) = 'MISMA_VARIEDAD' THEN 1 ELSE 0 END) AS misma_var_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'MISMA_VARIEDAD' THEN h.plantas ELSE 0 END), 0) AS misma_var_plantas,
                SUM(CASE WHEN ({$case}) = 'MISMO_COLOR' THEN 1 ELSE 0 END) AS mismo_color_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'MISMO_COLOR' THEN h.plantas ELSE 0 END), 0) AS mismo_color_plantas,
                SUM(CASE WHEN ({$case}) = 'DIFERENTE_COLOR' THEN 1 ELSE 0 END) AS dif_color_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'DIFERENTE_COLOR' THEN h.plantas ELSE 0 END), 0) AS dif_color_plantas,
                SUM(CASE WHEN ({$case}) = 'SIN_DATO_ANTERIOR' THEN 1 ELSE 0 END) AS sin_dato_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'SIN_DATO_ANTERIOR' THEN h.plantas ELSE 0 END), 0) AS sin_dato_plantas,
                MIN(h.fecha_siembra) AS fecha_min,
                MAX(h.fecha_siembra) AS fecha_max
            " . self::BASE_FROM . "
            {$where}
        ";

        $row = Database::fetchOne($sql, $params) ?? [];

        $totalReg   = (int)($row['total_registros'] ?? 0);
        $totalPl    = (int)($row['total_plantas'] ?? 0);
        $evalReg    = (int)($row['evaluables_registros'] ?? 0);
        $evalPl     = (int)($row['evaluables_plantas'] ?? 0);
        $mvReg      = (int)($row['misma_var_registros'] ?? 0);
        $mvPl       = (int)($row['misma_var_plantas'] ?? 0);
        $mcReg      = (int)($row['mismo_color_registros'] ?? 0);
        $mcPl       = (int)($row['mismo_color_plantas'] ?? 0);
        $dcReg      = (int)($row['dif_color_registros'] ?? 0);
        $dcPl       = (int)($row['dif_color_plantas'] ?? 0);
        $sdReg      = (int)($row['sin_dato_registros'] ?? 0);
        $sdPl       = (int)($row['sin_dato_plantas'] ?? 0);

        $cumpPl  = $mvPl + $mcPl;
        $cumpReg = $mvReg + $mcReg;

        return [
            'total_registros'             => $totalReg,
            'total_plantas'               => $totalPl,
            'evaluables_registros'        => $evalReg,
            'evaluables_plantas'          => $evalPl,
            'misma_var_registros'         => $mvReg,
            'misma_var_plantas'           => $mvPl,
            'mismo_color_registros'       => $mcReg,
            'mismo_color_plantas'         => $mcPl,
            'cumplimiento_color_registros'=> $cumpReg,
            'cumplimiento_color_plantas'  => $cumpPl,
            'dif_color_registros'         => $dcReg,
            'dif_color_plantas'           => $dcPl,
            'sin_dato_registros'          => $sdReg,
            'sin_dato_plantas'            => $sdPl,
            'pct_misma_var_plantas'       => $evalPl > 0 ? round(($mvPl / $evalPl) * 100, 1) : 0.0,
            'pct_mismo_color_plantas'     => $evalPl > 0 ? round(($mcPl / $evalPl) * 100, 1) : 0.0,
            'pct_cumplimiento_plantas'    => $evalPl > 0 ? round(($cumpPl / $evalPl) * 100, 1) : 0.0,
            'pct_dif_color_plantas'       => $evalPl > 0 ? round(($dcPl / $evalPl) * 100, 1) : 0.0,
            'pct_misma_var_registros'     => $evalReg > 0 ? round(($mvReg / $evalReg) * 100, 1) : 0.0,
            'pct_mismo_color_registros'   => $evalReg > 0 ? round(($mcReg / $evalReg) * 100, 1) : 0.0,
            'pct_cumplimiento_registros'  => $evalReg > 0 ? round(($cumpReg / $evalReg) * 100, 1) : 0.0,
            'pct_dif_color_registros'     => $evalReg > 0 ? round(($dcReg / $evalReg) * 100, 1) : 0.0,
            'fecha_min'                   => $row['fecha_min'] ?? null,
            'fecha_max'                   => $row['fecha_max'] ?? null,
        ];
    }

    /**
     * Evolución temporal por mes (o por año si hay más de 2 años seleccionados sin rango específico).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public static function obtenerEvolucion(array $filters): array
    {
        [$where, $params] = self::buildWhere($filters, true);
        $case = self::CASE_ESTADO;

        $agrupacion = (string)($filters['agrupacion_tiempo'] ?? 'mes');
        if (!in_array($agrupacion, ['mes', 'anio', 'semana'], true)) {
            $agrupacion = 'mes';
        }

        if ($agrupacion === 'anio') {
            $periodoExpr = "CAST(YEAR(h.fecha_siembra) AS CHAR)";
        } elseif ($agrupacion === 'semana') {
            $periodoExpr = "DATE_FORMAT(h.fecha_siembra, '%x-S%v')";
        } else {
            $periodoExpr = "DATE_FORMAT(h.fecha_siembra, '%Y-%m')";
        }

        $sql = "
            SELECT
                {$periodoExpr} AS periodo,
                COUNT(*) AS total_registros,
                COALESCE(SUM(h.plantas), 0) AS total_plantas,
                SUM(CASE WHEN ({$case}) <> 'SIN_DATO_ANTERIOR' THEN 1 ELSE 0 END) AS eval_registros,
                COALESCE(SUM(CASE WHEN ({$case}) <> 'SIN_DATO_ANTERIOR' THEN h.plantas ELSE 0 END), 0) AS eval_plantas,
                SUM(CASE WHEN ({$case}) = 'MISMA_VARIEDAD' THEN 1 ELSE 0 END) AS misma_var_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'MISMA_VARIEDAD' THEN h.plantas ELSE 0 END), 0) AS misma_var_plantas,
                SUM(CASE WHEN ({$case}) = 'MISMO_COLOR' THEN 1 ELSE 0 END) AS mismo_color_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'MISMO_COLOR' THEN h.plantas ELSE 0 END), 0) AS mismo_color_plantas,
                SUM(CASE WHEN ({$case}) = 'DIFERENTE_COLOR' THEN 1 ELSE 0 END) AS dif_color_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'DIFERENTE_COLOR' THEN h.plantas ELSE 0 END), 0) AS dif_color_plantas
            " . self::BASE_FROM . "
            {$where}
            GROUP BY periodo
            ORDER BY periodo ASC
        ";

        $rows = Database::fetchAll($sql, $params);
        foreach ($rows as &$r) {
            $ep = (int)$r['eval_plantas'];
            $er = (int)$r['eval_registros'];
            $mvP = (int)$r['misma_var_plantas'];
            $mcP = (int)$r['mismo_color_plantas'];
            $dcP = (int)$r['dif_color_plantas'];
            $mvR = (int)$r['misma_var_registros'];
            $mcR = (int)$r['mismo_color_registros'];
            $dcR = (int)$r['dif_color_registros'];

            $r['total_registros']       = (int)$r['total_registros'];
            $r['total_plantas']         = (int)$r['total_plantas'];
            $r['eval_registros']        = $er;
            $r['eval_plantas']          = $ep;
            $r['misma_var_plantas']     = $mvP;
            $r['mismo_color_plantas']   = $mcP;
            $r['dif_color_plantas']     = $dcP;
            $r['misma_var_registros']   = $mvR;
            $r['mismo_color_registros'] = $mcR;
            $r['dif_color_registros']   = $dcR;
            $r['pct_misma_var_plantas']    = $ep > 0 ? round(($mvP / $ep) * 100, 1) : 0.0;
            $r['pct_mismo_color_plantas']  = $ep > 0 ? round(($mcP / $ep) * 100, 1) : 0.0;
            $r['pct_cumplimiento_plantas'] = $ep > 0 ? round((($mvP + $mcP) / $ep) * 100, 1) : 0.0;
            $r['pct_dif_color_plantas']    = $ep > 0 ? round(($dcP / $ep) * 100, 1) : 0.0;
            $r['pct_misma_var_registros']    = $er > 0 ? round(($mvR / $er) * 100, 1) : 0.0;
            $r['pct_mismo_color_registros']  = $er > 0 ? round(($mcR / $er) * 100, 1) : 0.0;
            $r['pct_cumplimiento_registros'] = $er > 0 ? round((($mvR + $mcR) / $er) * 100, 1) : 0.0;
            $r['pct_dif_color_registros']    = $er > 0 ? round(($dcR / $er) * 100, 1) : 0.0;
        }
        unset($r);

        return [
            'agrupacion' => $agrupacion,
            'series'     => $rows,
        ];
    }

    /**
     * Comparativo de indicadores de reemplazo agrupado por finca.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public static function obtenerPorFinca(array $filters): array
    {
        [$where, $params] = self::buildWhere($filters, true);
        $case = self::CASE_ESTADO;

        $sql = "
            SELECT
                h.finca,
                COUNT(*) AS total_registros,
                COALESCE(SUM(h.plantas), 0) AS total_plantas,
                SUM(CASE WHEN ({$case}) <> 'SIN_DATO_ANTERIOR' THEN 1 ELSE 0 END) AS eval_registros,
                COALESCE(SUM(CASE WHEN ({$case}) <> 'SIN_DATO_ANTERIOR' THEN h.plantas ELSE 0 END), 0) AS eval_plantas,
                SUM(CASE WHEN ({$case}) = 'MISMA_VARIEDAD' THEN 1 ELSE 0 END) AS misma_var_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'MISMA_VARIEDAD' THEN h.plantas ELSE 0 END), 0) AS misma_var_plantas,
                SUM(CASE WHEN ({$case}) = 'MISMO_COLOR' THEN 1 ELSE 0 END) AS mismo_color_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'MISMO_COLOR' THEN h.plantas ELSE 0 END), 0) AS mismo_color_plantas,
                SUM(CASE WHEN ({$case}) = 'DIFERENTE_COLOR' THEN 1 ELSE 0 END) AS dif_color_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'DIFERENTE_COLOR' THEN h.plantas ELSE 0 END), 0) AS dif_color_plantas
            " . self::BASE_FROM . "
            {$where}
            GROUP BY h.finca
            ORDER BY total_plantas DESC
        ";

        $rows = Database::fetchAll($sql, $params);
        foreach ($rows as &$r) {
            $ep = (int)$r['eval_plantas'];
            $er = (int)$r['eval_registros'];
            $mvP = (int)$r['misma_var_plantas'];
            $mcP = (int)$r['mismo_color_plantas'];
            $dcP = (int)$r['dif_color_plantas'];
            $mvR = (int)$r['misma_var_registros'];
            $mcR = (int)$r['mismo_color_registros'];
            $dcR = (int)$r['dif_color_registros'];

            $r['total_registros']          = (int)$r['total_registros'];
            $r['total_plantas']            = (int)$r['total_plantas'];
            $r['eval_registros']           = $er;
            $r['eval_plantas']             = $ep;
            $r['misma_var_plantas']        = $mvP;
            $r['mismo_color_plantas']      = $mcP;
            $r['dif_color_plantas']        = $dcP;
            $r['misma_var_registros']      = $mvR;
            $r['mismo_color_registros']    = $mcR;
            $r['dif_color_registros']      = $dcR;
            $r['pct_misma_var_plantas']    = $ep > 0 ? round(($mvP / $ep) * 100, 1) : 0.0;
            $r['pct_mismo_color_plantas']  = $ep > 0 ? round(($mcP / $ep) * 100, 1) : 0.0;
            $r['pct_cumplimiento_plantas'] = $ep > 0 ? round((($mvP + $mcP) / $ep) * 100, 1) : 0.0;
            $r['pct_dif_color_plantas']    = $ep > 0 ? round(($dcP / $ep) * 100, 1) : 0.0;
            $r['pct_misma_var_registros']    = $er > 0 ? round(($mvR / $er) * 100, 1) : 0.0;
            $r['pct_mismo_color_registros']  = $er > 0 ? round(($mcR / $er) * 100, 1) : 0.0;
            $r['pct_cumplimiento_registros'] = $er > 0 ? round((($mvR + $mcR) / $er) * 100, 1) : 0.0;
            $r['pct_dif_color_registros']    = $er > 0 ? round(($dcR / $er) * 100, 1) : 0.0;
        }
        unset($r);

        return $rows;
    }

    /**
     * Resumen por Color Reemplazado (salidas) + Balance Neto (entradas nuevas vs salidas por color).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public static function obtenerResumenPorColor(array $filters): array
    {
        [$where, $params] = self::buildWhere($filters, true);
        $case = self::CASE_ESTADO;

        // Cumplimiento por color anterior (el color que debía ser reemplazado)
        $sqlSalidas = "
            SELECT
                COALESCE(NULLIF(TRIM(cr.nombre), ''), '(Sin color anterior)') AS color,
                COUNT(*) AS total_registros,
                COALESCE(SUM(h.plantas), 0) AS plantas_salen,
                SUM(CASE WHEN ({$case}) = 'MISMA_VARIEDAD' THEN 1 ELSE 0 END) AS misma_var_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'MISMA_VARIEDAD' THEN h.plantas ELSE 0 END), 0) AS misma_var_plantas,
                SUM(CASE WHEN ({$case}) = 'MISMO_COLOR' THEN 1 ELSE 0 END) AS mismo_color_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'MISMO_COLOR' THEN h.plantas ELSE 0 END), 0) AS mismo_color_plantas,
                SUM(CASE WHEN ({$case}) = 'DIFERENTE_COLOR' THEN 1 ELSE 0 END) AS dif_color_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'DIFERENTE_COLOR' THEN h.plantas ELSE 0 END), 0) AS dif_color_plantas
            " . self::BASE_FROM . "
            {$where}
            GROUP BY color
            ORDER BY plantas_salen DESC
        ";
        $salidas = Database::fetchAll($sqlSalidas, $params);

        // Entradas por color nuevo (lo que realmente se sembró en los reemplazos filtrados)
        $sqlEntradas = "
            SELECT
                COALESCE(NULLIF(TRIM(cn.nombre), ''), '(Sin color nuevo)') AS color,
                COALESCE(SUM(h.plantas), 0) AS plantas_entran,
                COUNT(*) AS registros_entran
            " . self::BASE_FROM . "
            {$where}
            GROUP BY color
        ";
        $entradasRows = Database::fetchAll($sqlEntradas, $params);
        $entradasMap = [];
        foreach ($entradasRows as $e) {
            $entradasMap[(string)$e['color']] = [
                'plantas_entran'   => (int)$e['plantas_entran'],
                'registros_entran' => (int)$e['registros_entran'],
            ];
        }

        $consolidado = [];
        $vistos = [];

        foreach ($salidas as $s) {
            $color = (string)$s['color'];
            $vistos[$color] = true;
            $salen = (int)$s['plantas_salen'];
            $entran = $entradasMap[$color]['plantas_entran'] ?? 0;
            $mvP = (int)$s['misma_var_plantas'];
            $mcP = (int)$s['mismo_color_plantas'];
            $dcP = (int)$s['dif_color_plantas'];
            $mvR = (int)$s['misma_var_registros'];
            $mcR = (int)$s['mismo_color_registros'];
            $dcR = (int)$s['dif_color_registros'];
            $evalP = $mvP + $mcP + $dcP;
            $evalR = $mvR + $mcR + $dcR;

            $consolidado[] = [
                'color'                      => $color,
                'total_registros'            => (int)$s['total_registros'],
                'plantas_salen'              => $salen,
                'plantas_entran'             => $entran,
                'balance_plantas'            => $entran - $salen,
                'misma_var_plantas'          => $mvP,
                'mismo_color_plantas'        => $mcP,
                'dif_color_plantas'          => $dcP,
                'misma_var_registros'        => $mvR,
                'mismo_color_registros'      => $mcR,
                'dif_color_registros'        => $dcR,
                'pct_misma_var_plantas'      => $evalP > 0 ? round(($mvP / $evalP) * 100, 1) : 0.0,
                'pct_mismo_color_plantas'    => $evalP > 0 ? round(($mcP / $evalP) * 100, 1) : 0.0,
                'pct_cumplimiento_plantas'   => $evalP > 0 ? round((($mvP + $mcP) / $evalP) * 100, 1) : 0.0,
                'pct_dif_color_plantas'      => $evalP > 0 ? round(($dcP / $evalP) * 100, 1) : 0.0,
                'pct_misma_var_registros'    => $evalR > 0 ? round(($mvR / $evalR) * 100, 1) : 0.0,
                'pct_mismo_color_registros'  => $evalR > 0 ? round(($mcR / $evalR) * 100, 1) : 0.0,
                'pct_cumplimiento_registros' => $evalR > 0 ? round((($mvR + $mcR) / $evalR) * 100, 1) : 0.0,
                'pct_dif_color_registros'    => $evalR > 0 ? round(($dcR / $evalR) * 100, 1) : 0.0,
            ];
        }

        // Colores que solo recibieron plantas nuevas (no tenían salidas en el filtro)
        foreach ($entradasMap as $color => $info) {
            if (isset($vistos[$color])) {
                continue;
            }
            $consolidado[] = [
                'color'                      => $color,
                'total_registros'            => 0,
                'plantas_salen'              => 0,
                'plantas_entran'             => $info['plantas_entran'],
                'balance_plantas'            => $info['plantas_entran'],
                'misma_var_plantas'          => 0,
                'mismo_color_plantas'        => 0,
                'dif_color_plantas'          => 0,
                'misma_var_registros'        => 0,
                'mismo_color_registros'      => 0,
                'dif_color_registros'        => 0,
                'pct_misma_var_plantas'      => 0.0,
                'pct_mismo_color_plantas'    => 0.0,
                'pct_cumplimiento_plantas'   => 0.0,
                'pct_dif_color_plantas'      => 0.0,
                'pct_misma_var_registros'    => 0.0,
                'pct_mismo_color_registros'  => 0.0,
                'pct_cumplimiento_registros' => 0.0,
                'pct_dif_color_registros'    => 0.0,
            ];
        }

        return $consolidado;
    }

    /**
     * Resumen por Finca y Bloque para detectar focos de desviación.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public static function obtenerResumenPorBloque(array $filters): array
    {
        [$where, $params] = self::buildWhere($filters, true);
        $case = self::CASE_ESTADO;

        $sql = "
            SELECT
                h.finca,
                h.bloque,
                COUNT(*) AS total_registros,
                COALESCE(SUM(h.plantas), 0) AS total_plantas,
                SUM(CASE WHEN ({$case}) = 'MISMA_VARIEDAD' THEN 1 ELSE 0 END) AS misma_var_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'MISMA_VARIEDAD' THEN h.plantas ELSE 0 END), 0) AS misma_var_plantas,
                SUM(CASE WHEN ({$case}) = 'MISMO_COLOR' THEN 1 ELSE 0 END) AS mismo_color_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'MISMO_COLOR' THEN h.plantas ELSE 0 END), 0) AS mismo_color_plantas,
                SUM(CASE WHEN ({$case}) = 'DIFERENTE_COLOR' THEN 1 ELSE 0 END) AS dif_color_registros,
                COALESCE(SUM(CASE WHEN ({$case}) = 'DIFERENTE_COLOR' THEN h.plantas ELSE 0 END), 0) AS dif_color_plantas,
                MAX(h.fecha_siembra) AS ultima_siembra
            " . self::BASE_FROM . "
            {$where}
            GROUP BY h.finca, h.bloque
            ORDER BY h.finca ASC, h.bloque ASC
        ";

        $rows = Database::fetchAll($sql, $params);
        foreach ($rows as &$r) {
            $mvP = (int)$r['misma_var_plantas'];
            $mcP = (int)$r['mismo_color_plantas'];
            $dcP = (int)$r['dif_color_plantas'];
            $evalP = $mvP + $mcP + $dcP;

            $mvR = (int)$r['misma_var_registros'];
            $mcR = (int)$r['mismo_color_registros'];
            $dcR = (int)$r['dif_color_registros'];
            $evalR = $mvR + $mcR + $dcR;

            $r['bloque']                     = (int)$r['bloque'];
            $r['total_registros']            = (int)$r['total_registros'];
            $r['total_plantas']              = (int)$r['total_plantas'];
            $r['misma_var_plantas']          = $mvP;
            $r['mismo_color_plantas']        = $mcP;
            $r['dif_color_plantas']          = $dcP;
            $r['misma_var_registros']        = $mvR;
            $r['mismo_color_registros']      = $mcR;
            $r['dif_color_registros']        = $dcR;
            $r['pct_misma_var_plantas']      = $evalP > 0 ? round(($mvP / $evalP) * 100, 1) : 0.0;
            $r['pct_mismo_color_plantas']    = $evalP > 0 ? round(($mcP / $evalP) * 100, 1) : 0.0;
            $r['pct_cumplimiento_plantas']   = $evalP > 0 ? round((($mvP + $mcP) / $evalP) * 100, 1) : 0.0;
            $r['pct_dif_color_plantas']      = $evalP > 0 ? round(($dcP / $evalP) * 100, 1) : 0.0;
            $r['pct_cumplimiento_registros'] = $evalR > 0 ? round((($mvR + $mcR) / $evalR) * 100, 1) : 0.0;
        }
        unset($r);

        return $rows;
    }

    /**
     * Matriz de transiciones (qué variedad/color salió y por cuál variedad/color se reemplazó)
     * enfocada en los casos con cambio de variedad (mismo color o diferente color).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public static function obtenerTransiciones(array $filters): array
    {
        [$where, $params] = self::buildWhere($filters, true);
        $case = self::CASE_ESTADO;

        $sql = "
            SELECT
                h.variedad_rem AS variedad_anterior,
                COALESCE(cr.nombre, '') AS color_anterior,
                h.variedad AS variedad_nueva,
                COALESCE(cn.nombre, '') AS color_nuevo,
                COALESCE(vn.codflor, '') AS flor,
                ({$case}) AS estado,
                COUNT(*) AS registros,
                COALESCE(SUM(h.plantas), 0) AS plantas
            " . self::BASE_FROM . "
            {$where}
            GROUP BY h.variedad_rem, cr.nombre, h.variedad, cn.nombre, vn.codflor, estado
            ORDER BY plantas DESC
            LIMIT 250
        ";

        $rows = Database::fetchAll($sql, $params);
        foreach ($rows as &$r) {
            $r['registros'] = (int)$r['registros'];
            $r['plantas']   = (int)$r['plantas'];
        }
        unset($r);

        return $rows;
    }

    /**
     * Listado detallado de todas las siembras de reemplazo filtradas.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public static function obtenerDetalle(array $filters): array
    {
        [$where, $params] = self::buildWhere($filters, true);
        $case = self::CASE_ESTADO;

        $sql = "
            SELECT
                h.id,
                h.fecha_siembra,
                DATE_FORMAT(h.fecha_siembra, '%x-S%v') AS semana_siembra,
                h.finca,
                h.bloque,
                COALESCE(vn.codflor, '') AS flor,
                h.variedad_rem AS variedad_anterior,
                COALESCE(cr.nombre, '') AS color_anterior,
                h.temporada_rem AS temporada_anterior,
                h.variedad AS variedad_nueva,
                COALESCE(cn.nombre, '') AS color_nuevo,
                h.temporada AS temporada_nueva,
                h.plantas,
                COALESCE(h.maquilador, '') AS maquilador,
                ({$case}) AS estado
            " . self::BASE_FROM . "
            {$where}
            ORDER BY h.fecha_siembra DESC, h.finca ASC, h.bloque ASC, h.id DESC
        ";

        $rows = Database::fetchAll($sql, $params);
        foreach ($rows as &$r) {
            $r['id']      = (int)$r['id'];
            $r['bloque']  = (int)$r['bloque'];
            $r['plantas'] = (int)$r['plantas'];
        }
        unset($r);

        return $rows;
    }
}
