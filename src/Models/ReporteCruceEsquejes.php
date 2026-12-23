<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;

class ReporteCruceEsquejes
{
    /**
     * Normaliza el nombre de variedad en PHP para cruzar de forma homogénea las 3 tablas.
     */
    public static function normalizarVariedad(?string $variedad): string
    {
        $v = strtoupper(trim((string)$variedad));
        if ($v === 'DC 2301516' || $v === 'DC2301516') {
            return 'DC231516';
        }
        return $v;
    }

    /**
     * Normaliza el nombre del maquilador / proveedor entre program, EMV y hplane.
     */
    public static function normalizarMaquilador(?string $maquilador): string
    {
        $m = strtoupper(trim((string)$maquilador));
        if ($m === '' || $m === '0') {
            return 'SIN ASIGNAR';
        }
        $mapa = [
            'PROPAGAR PLANTAS'          => 'PROPAGAR',
            'SELESCTA'                  => 'SELECTA',
            'HILVERDA FLORIST COLOMBIA' => 'HILVERDA KOOIJ',
            'HILVERDA'                  => 'HILVERDA KOOIJ',
        ];
        return $mapa[$m] ?? $m;
    }

    /**
     * Convierte una fecha Y-m-d a semana ISO en formato YYYYWW (ej. 202601) y YYWW (ej. 2601).
     */
    public static function fechaASemanaIso(?string $fecha): array
    {
        if (empty($fecha) || $fecha === '0000-00-00') {
            return ['yyyyww' => 'N/D', 'yyww' => 'N/D', 'anio' => 0, 'semana' => 0];
        }
        try {
            $dt = new \DateTimeImmutable($fecha);
            $anioIso = (int)$dt->format('o');
            $semIso  = (int)$dt->format('W');
            $yyyyww  = sprintf('%04d%02d', $anioIso, $semIso);
            $yyww    = substr($yyyyww, 2);
            return [
                'yyyyww' => $yyyyww,
                'yyww'   => $yyww,
                'anio'   => $anioIso,
                'semana' => $semIso,
            ];
        } catch (\Throwable $e) {
            return ['yyyyww' => 'N/D', 'yyww' => 'N/D', 'anio' => 0, 'semana' => 0];
        }
    }

    /**
     * Calcula la distancia en semanas ISO entre dos códigos YYYYWW (ej. 202552 y 202601 -> +1).
     */
    public static function diferenciaSemanasIso(string $yyyywwA, string $yyyywwB): int
    {
        if (!preg_match('/^(\d{4})(\d{2})$/', $yyyywwA, $mA) || !preg_match('/^(\d{4})(\d{2})$/', $yyyywwB, $mB)) {
            return 999;
        }
        try {
            $dtA = (new \DateTimeImmutable())->setISODate((int)$mA[1], (int)$mA[2], 1);
            $dtB = (new \DateTimeImmutable())->setISODate((int)$mB[1], (int)$mB[2], 1);
            $dias = (int)$dtA->diff($dtB)->format('%r%a');
            return (int)round($dias / 7);
        } catch (\Throwable $e) {
            return 999;
        }
    }

    /**
     * Suma o resta semanas a un código YYYYWW y devuelve el nuevo YYYYWW.
     */
    public static function desplazarSemanaIso(string $yyyyww, int $deltaSemanas): string
    {
        if (!preg_match('/^(\d{4})(\d{2})$/', $yyyyww, $m)) {
            return $yyyyww;
        }
        try {
            $dt = (new \DateTimeImmutable())->setISODate((int)$m[1], (int)$m[2], 1);
            $signo = $deltaSemanas >= 0 ? '+' : '';
            $dt2 = $dt->modify("{$signo}{$deltaSemanas} weeks");
            return sprintf('%04d%02d', (int)$dt2->format('o'), (int)$dt2->format('W'));
        } catch (\Throwable $e) {
            return $yyyyww;
        }
    }

    /**
     * Obtiene el catálogo maestro de variedades (flor, color) combinando `varieties` y `ld_variedades`.
     */
    public static function obtenerCatalogoVariedades(): array
    {
        $sql = "
            SELECT 
                UPPER(TRIM(v.nombre)) AS variedad_norm,
                UPPER(TRIM(COALESCE(v.producto, 'CLAVEL'))) AS flor,
                UPPER(TRIM(COALESCE(v.color, 'SIN COLOR'))) AS color
            FROM varieties v
            WHERE v.nombre IS NOT NULL AND TRIM(v.nombre) != ''
        ";
        $rows = Database::fetchAll($sql);
        $cat = [];
        foreach ($rows as $r) {
            $vNorm = self::normalizarVariedad($r['variedad_norm']);
            if (!isset($cat[$vNorm])) {
                $cat[$vNorm] = [
                    'flor'  => $r['flor'] !== '' ? $r['flor'] : 'CLAVEL',
                    'color' => $r['color'] !== '' ? $r['color'] : 'SIN COLOR',
                ];
            }
        }

        // Complementar con ld_variedades -> ld_colores cuando no esté en varieties
        $sqlLd = "
            SELECT 
                UPPER(TRIM(lv.nombre)) AS variedad_norm,
                UPPER(TRIM(COALESCE(lc.nombre, lc.orden, 'SIN COLOR'))) AS color,
                UPPER(TRIM(COALESCE(lv.codflor, ''))) AS codflor
            FROM ld_variedades lv
            LEFT JOIN ld_colores lc ON lc.codigo = lv.codgcol
            WHERE lv.nombre IS NOT NULL AND TRIM(lv.nombre) != ''
        ";
        try {
            $ldRows = Database::fetchAll($sqlLd);
            foreach ($ldRows as $r) {
                $vNorm = self::normalizarVariedad($r['variedad_norm']);
                if (!isset($cat[$vNorm])) {
                    $flor = ($r['codflor'] === 'MC' || strpos($r['codflor'], 'MINI') !== false) ? 'MINICLAVEL' : 'CLAVEL';
                    $cat[$vNorm] = [
                        'flor'  => $flor,
                        'color' => $r['color'] !== '' ? $r['color'] : 'SIN COLOR',
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Ignorar si ld_colores no tiene columna nombre
        }

        return $cat;
    }

    /**
     * Extrae y cruza las 3 fuentes:
     * 1. program (estado = 1, programa = :programa)
     * 2. entrada_material_vegetal + detalle (maquila = :programa, material = 'ESQUEJE', desfase +6 sem cuando raiz = 0)
     * 3. hplane (fecha_siembra BETWEEN :fecha_ini AND :fecha_fin)
     */
    public static function obtenerDatosCruce(array $filtros = []): array
    {
        $programa  = (int)($filtros['programa'] ?? 2026);
        $fechaIni  = trim((string)($filtros['fecha_ini'] ?? "{$programa}-01-01"));
        $fechaFin  = trim((string)($filtros['fecha_fin'] ?? "{$programa}-12-31"));
        $mRaw      = (string)($filtros['metrica_emv'] ?? 'total_con_adicional');
        $metricaEmv = in_array($mRaw, ['total_con_adicional', 'cantidad_recibida', 'facturado'], true) ? $mRaw : 'total_con_adicional';
        $desfaseSem = isset($filtros['desfase_semanas']) ? (int)$filtros['desfase_semanas'] : 6;

        $catalogoVar = self::obtenerCatalogoVariedades();

        // -----------------------------------------------------------------
        // 1. PROGRAM (Lo que se debía sembrar: estado=1, programa=:programa)
        // -----------------------------------------------------------------
        $sqlProg = "
            SELECT 
                p.variedad,
                p.producto,
                p.color,
                p.fecha_siembra,
                p.fecha_ensarte,
                p.temporada_obj,
                p.tipo,
                p.raiz,
                COALESCE(b.nombre, 'SIN ASIGNAR') AS maquilador,
                SUM(COALESCE(p.plantas, 0)) AS plantas,
                SUM(COALESCE(p.cantidad_pedida, 0)) AS cantidad_pedida,
                SUM(COALESCE(p.esquejes_ensarte, 0)) AS esquejes_ensarte,
                SUM(COALESCE(p.esquejes_cosecha, 0)) AS esquejes_cosecha
            FROM program p
            LEFT JOIN breeders b ON b.id = p.casa_id
            WHERE p.estado = 1
              AND p.programa = ?
              AND p.fecha_siembra IS NOT NULL
            GROUP BY p.variedad, p.producto, p.color, p.fecha_siembra, p.fecha_ensarte, p.temporada_obj, p.tipo, p.raiz, b.nombre
        ";
        $rowsProg = Database::fetchAll($sqlProg, [$programa]);

        // -----------------------------------------------------------------
        // 2. ENTRADA MATERIAL VEGETAL DETALLE (Lo enviado por el maquilador)
        //    maquila = :programa, material = 'ESQUEJE'
        //    Si d.raiz = 0 -> se desfasa +6 semanas hacia fecha equivalente de siembra
        //    Si d.raiz = 1 -> misma fecha de recepción
        // -----------------------------------------------------------------
        $sqlEmv = "
            SELECT 
                e.id AS entrada_id,
                e.fecha AS fecha_recepcion,
                CASE 
                    WHEN COALESCE(d.raiz, 0) = 0 THEN DATE_ADD(e.fecha, INTERVAL ? WEEK)
                    ELSE e.fecha
                END AS fecha_siembra_equiv,
                e.maquila,
                e.remision,
                COALESCE(bp.nombre, e.proveedor) AS maquilador,
                COALESCE(bd.nombre, e.destino) AS destino,
                d.variedad AS variedad_raw,
                COALESCE(lv.nombre, d.variedad) AS variedad_nombre,
                COALESCE(d.raiz, 0) AS raiz,
                SUM(COALESCE(d.cantidad_recibida, 0)) AS cantidad_recibida,
                SUM(COALESCE(d.facturado, 0)) AS facturado,
                SUM(COALESCE(d.reposicion, 0)) AS reposicion,
                SUM(COALESCE(d.excedente, 0)) AS excedente,
                SUM(COALESCE(d.obsequio, 0)) AS obsequio,
                SUM(COALESCE(d.adicional, 0)) AS adicional
            FROM entrada_material_vegetal e
            INNER JOIN entrada_material_vegetal_detalle d ON d.entrada_id = e.id
            LEFT JOIN breeders bp ON bp.id = e.proveedor
            LEFT JOIN breeders bd ON bd.id = e.destino
            LEFT JOIN (
                SELECT codigo, MIN(nombre) AS nombre
                FROM ld_variedades
                GROUP BY codigo
            ) lv ON lv.codigo = d.variedad
            WHERE e.maquila = ?
              AND UPPER(TRIM(e.material)) = 'ESQUEJE'
              AND e.fecha IS NOT NULL
            GROUP BY e.id, e.fecha, fecha_siembra_equiv, e.maquila, e.remision,
                     bp.nombre, e.proveedor, bd.nombre, e.destino, d.variedad, lv.nombre, d.raiz
        ";
        $rowsEmv = Database::fetchAll($sqlEmv, [$desfaseSem, (string)$programa]);

        // -----------------------------------------------------------------
        // 3. HPLANE (Lo que realmente se sembró entre fecha_ini y fecha_fin)
        // -----------------------------------------------------------------
        $paramsHplane = [$fechaIni, $fechaFin];
        $whereFincaHplane = '';
        if (!empty($filtros['finca']) && is_array($filtros['finca'])) {
            $placeholders = implode(',', array_fill(0, count($filtros['finca']), '?'));
            $whereFincaHplane = " AND h.finca IN ($placeholders)";
            foreach ($filtros['finca'] as $f) {
                $paramsHplane[] = (string)$f;
            }
        }

        $sqlHplane = "
            SELECT 
                h.finca,
                h.bloque,
                h.variedad,
                h.temporada,
                h.tipo_siembra,
                h.fecha_siembra,
                h.maquilador,
                SUM(COALESCE(h.plantas, 0)) AS plantas
            FROM hplane h
            WHERE h.fecha_siembra BETWEEN ? AND ?
              AND h.plantas > 0
              $whereFincaHplane
            GROUP BY h.finca, h.bloque, h.variedad, h.temporada, h.tipo_siembra, h.fecha_siembra, h.maquilador
        ";
        $rowsHplane = Database::fetchAll($sqlHplane, $paramsHplane);

        // -----------------------------------------------------------------
        // 4. CONSOLIDACIÓN POR (VARIEDAD + SEMANA ISO YYYYWW)
        //    Además guardamos metadata de maquiladores, raíz y temporadas
        // -----------------------------------------------------------------
        $celdas = []; // llave: "{variedad}|{yyyyww}"

        $asegurarCelda = function (string $variedadNorm, string $yyyyww, string $yyww) use (&$celdas, &$catalogoVar) {
            $key = "{$variedadNorm}|{$yyyyww}";
            if (!isset($celdas[$key])) {
                $infoCat = $catalogoVar[$variedadNorm] ?? ['flor' => 'CLAVEL', 'color' => 'SIN COLOR'];
                $celdas[$key] = [
                    'key'                => $key,
                    'variedad'           => $variedadNorm,
                    'flor'               => $infoCat['flor'],
                    'color'              => $infoCat['color'],
                    'semana_yyyyww'      => $yyyyww,
                    'semana_yyww'        => $yyww,
                    'semanas_envio_emv'  => [],
                    'maquiladores_prog'  => [],
                    'maquiladores_emv'   => [],
                    'maquiladores_sem'   => [],
                    'fincas_sem'         => [],
                    'temporadas'         => [],
                    'raices'             => [],
                    'programado'         => 0,
                    'pedido_prog'        => 0,
                    'ensarte_prog'       => 0,
                    'cosecha_prog'       => 0,
                    'recibido_total'     => 0,
                    'facturado'          => 0,
                    'reposicion'         => 0,
                    'excedente'          => 0,
                    'obsequio'           => 0,
                    'adicional'          => 0,
                    'recibido_sin_raiz'  => 0,
                    'recibido_con_raiz'  => 0,
                    'sembrado'           => 0,
                ];
            }
            return $key;
        };

        // Procesar Programado
        foreach ($rowsProg as $r) {
            // Si el usuario acotó por rango de fechas, filtramos también program por su fecha_siembra
            $fSiembra = (string)$r['fecha_siembra'];
            if ($fechaIni !== '' && $fSiembra < $fechaIni) {
                continue;
            }
            if ($fechaFin !== '' && $fSiembra > $fechaFin) {
                continue;
            }

            $vNorm = self::normalizarVariedad($r['variedad']);
            if ($vNorm === '') {
                continue;
            }
            if (!empty($r['producto']) && (!isset($catalogoVar[$vNorm]) || $catalogoVar[$vNorm]['flor'] === '')) {
                $catalogoVar[$vNorm]['flor'] = strtoupper(trim((string)$r['producto']));
            }
            if (!empty($r['color']) && (!isset($catalogoVar[$vNorm]['color']) || $catalogoVar[$vNorm]['color'] === 'SIN COLOR')) {
                $catalogoVar[$vNorm]['color'] = strtoupper(trim((string)$r['color']));
            }

            $sem = self::fechaASemanaIso($fSiembra);
            $key = $asegurarCelda($vNorm, $sem['yyyyww'], $sem['yyww']);

            $maq = self::normalizarMaquilador($r['maquilador']);
            $celdas[$key]['maquiladores_prog'][$maq] = true;
            if (!empty($r['temporada_obj'])) {
                $celdas[$key]['temporadas'][strtoupper(trim((string)$r['temporada_obj']))] = true;
            }
            $tipoRaiz = ((int)$r['raiz'] === 1) ? 'CON RAÍZ' : 'SIN RAÍZ';
            $celdas[$key]['raices'][$tipoRaiz] = true;

            $celdas[$key]['programado']   += (int)$r['plantas'];
            $celdas[$key]['pedido_prog']  += (int)$r['cantidad_pedida'];
            $celdas[$key]['ensarte_prog'] += (int)$r['esquejes_ensarte'];
            $celdas[$key]['cosecha_prog'] += (int)$r['esquejes_cosecha'];
        }

        // Procesar EMV (Recibido Maquilador)
        foreach ($rowsEmv as $r) {
            $fEquiv = (string)$r['fecha_siembra_equiv'];
            if ($fechaIni !== '' && $fEquiv < $fechaIni) {
                continue;
            }
            if ($fechaFin !== '' && $fEquiv > $fechaFin) {
                continue;
            }

            $vNorm = self::normalizarVariedad($r['variedad_nombre']);
            if ($vNorm === '') {
                continue;
            }

            $semEquiv = self::fechaASemanaIso($fEquiv);
            $semEnvio = self::fechaASemanaIso((string)$r['fecha_recepcion']);
            $key = $asegurarCelda($vNorm, $semEquiv['yyyyww'], $semEquiv['yyww']);

            $maq = self::normalizarMaquilador($r['maquilador']);
            $celdas[$key]['maquiladores_emv'][$maq] = true;
            if ($semEnvio['yyww'] !== 'N/D') {
                $celdas[$key]['semanas_envio_emv'][$semEnvio['yyww']] = true;
            }
            $esRaiz = ((int)$r['raiz'] === 1);
            $tipoRaiz = $esRaiz ? 'CON RAÍZ' : 'SIN RAÍZ';
            $celdas[$key]['raices'][$tipoRaiz] = true;

            $cantRec = (int)$r['cantidad_recibida'];
            $celdas[$key]['recibido_total'] += $cantRec;
            $celdas[$key]['facturado']      += (int)$r['facturado'];
            $celdas[$key]['reposicion']     += (int)$r['reposicion'];
            $celdas[$key]['excedente']      += (int)$r['excedente'];
            $celdas[$key]['obsequio']       += (int)$r['obsequio'];
            $celdas[$key]['adicional']      += (int)$r['adicional'];

            if ($esRaiz) {
                $celdas[$key]['recibido_con_raiz'] += $cantRec;
            } else {
                $celdas[$key]['recibido_sin_raiz'] += $cantRec;
            }
        }

        // Procesar HPLANE (Sembrado Real)
        foreach ($rowsHplane as $r) {
            $fSiembra = (string)$r['fecha_siembra'];
            $vNorm = self::normalizarVariedad($r['variedad']);
            if ($vNorm === '') {
                continue;
            }

            $sem = self::fechaASemanaIso($fSiembra);
            $key = $asegurarCelda($vNorm, $sem['yyyyww'], $sem['yyww']);

            $maq = self::normalizarMaquilador($r['maquilador']);
            $celdas[$key]['maquiladores_sem'][$maq] = true;
            if (!empty($r['finca'])) {
                $celdas[$key]['fincas_sem'][strtoupper(trim((string)$r['finca']))] = true;
            }
            if (!empty($r['temporada'])) {
                $celdas[$key]['temporadas'][strtoupper(trim((string)$r['temporada']))] = true;
            }

            $celdas[$key]['sembrado'] += (int)$r['plantas'];
        }

        // -----------------------------------------------------------------
        // 5. NORMALIZAR METADATA Y CALCULAR TOLERANCIA ±1 SEMANA POR VARIEDAD
        //    El maquilador envía cada 2 semanas (semanas pares) para cubrir
        //    la siembra de esa semana y la adyacente (±1 semana).
        // -----------------------------------------------------------------
        $porVariedad = [];
        foreach ($celdas as $key => &$c) {
            // Determinar maquilador principal para mostrar y filtrar:
            // Prioridad: EMV (quien realmente envió) -> HPLANE (quien se registró en siembra) -> PROGRAM (presupuesto)
            $maqsEmv  = array_keys($c['maquiladores_emv']);
            $maqsSem  = array_keys($c['maquiladores_sem']);
            $maqsProg = array_keys($c['maquiladores_prog']);

            $todosMaq = array_values(array_unique(array_merge($maqsEmv, $maqsSem, $maqsProg)));
            $todosMaqReales = array_values(array_filter($todosMaq, static fn($m) => $m !== 'SIN ASIGNAR'));
            $c['todos_maquiladores'] = !empty($todosMaqReales) ? $todosMaqReales : ['SIN ASIGNAR'];

            if (!empty($maqsEmv)) {
                $c['maquilador_principal'] = implode(' / ', $maqsEmv);
            } elseif (!empty($maqsSem)) {
                $c['maquilador_principal'] = implode(' / ', $maqsSem);
            } elseif (!empty($maqsProg)) {
                $c['maquilador_principal'] = implode(' / ', $maqsProg);
            } else {
                $c['maquilador_principal'] = 'SIN ASIGNAR';
            }

            $raicesList = array_keys($c['raices']);
            if (empty($raicesList)) {
                // Inferir por maquilador de hplane si solo hubo siembra
                $esCundayOPropagar = in_array('CUNDAY', $c['todos_maquiladores'], true) || in_array('PROPAGAR', $c['todos_maquiladores'], true);
                $raicesList = [$esCundayOPropagar ? 'CON RAÍZ' : 'SIN RAÍZ'];
            }
            $c['tipos_raiz'] = $raicesList;
            $c['raiz_label'] = implode(' / ', $raicesList);

            $c['semanas_envio_label'] = !empty($c['semanas_envio_emv'])
                ? implode(', ', array_keys($c['semanas_envio_emv']))
                : '—';
            $c['fincas_list'] = array_keys($c['fincas_sem']);
            $c['fincas_label'] = !empty($c['fincas_list']) ? implode(', ', $c['fincas_list']) : '—';
            $c['temporadas_list'] = array_keys($c['temporadas']);
            $c['temporadas_label'] = !empty($c['temporadas_list']) ? implode(', ', $c['temporadas_list']) : '—';

            // Métrica activa de recibido:
            // - total_con_adicional: GREATEST(cantidad_recibida, facturado + reposicion + excedente + obsequio + adicional)
            //   (cubre entregas históricas donde adicional no se sumó a cantidad_recibida)
            // - cantidad_recibida: columna cantidad_recibida exacta
            // - facturado: solo columna facturado
            $sumaComponentes = (int)$c['facturado'] + (int)$c['reposicion'] + (int)$c['excedente'] + (int)$c['obsequio'] + (int)$c['adicional'];
            $c['recibido_con_adicional'] = max((int)$c['recibido_total'], $sumaComponentes);

            if ($metricaEmv === 'facturado') {
                $c['recibido_activo'] = (int)$c['facturado'];
            } elseif ($metricaEmv === 'cantidad_recibida') {
                $c['recibido_activo'] = (int)$c['recibido_total'];
            } else {
                $c['recibido_activo'] = (int)$c['recibido_con_adicional'];
            }

            $c['otros_emv'] = (int)$c['reposicion'] + (int)$c['excedente'] + (int)$c['obsequio'] + (int)$c['adicional'];

            $porVariedad[$c['variedad']][(string)$c['semana_yyyyww']] = &$c;
        }
        unset($c);

        // Conciliación en ventana de ±1 semana por variedad
        foreach ($porVariedad as $var => &$semanasMap) {
            ksort($semanasMap);
            $codigosSemana = array_keys($semanasMap);

            // Calculamos para cada semana el balance puntual y el balance en ventana [W-1, W, W+1]
            foreach ($codigosSemana as $yyyywwKey) {
                $yyyyww = (string)$yyyywwKey;
                $actual = &$semanasMap[$yyyywwKey];
                $semAnterior = self::desplazarSemanaIso($yyyyww, -1);
                $semSiguiente = self::desplazarSemanaIso($yyyyww, +1);

                $progVentana = $actual['programado'];
                $recVentana  = $actual['recibido_activo'];
                $semVentana  = $actual['sembrado'];
                $semanasVecinasConEnvio = [];

                if (isset($semanasMap[$semAnterior])) {
                    $progVentana += $semanasMap[$semAnterior]['programado'];
                    $recVentana  += $semanasMap[$semAnterior]['recibido_activo'];
                    $semVentana  += $semanasMap[$semAnterior]['sembrado'];
                    if ($semanasMap[$semAnterior]['recibido_activo'] > 0) {
                        $semanasVecinasConEnvio[] = $semanasMap[$semAnterior]['semana_yyww'];
                    }
                }
                if (isset($semanasMap[$semSiguiente])) {
                    $progVentana += $semanasMap[$semSiguiente]['programado'];
                    $recVentana  += $semanasMap[$semSiguiente]['recibido_activo'];
                    $semVentana  += $semanasMap[$semSiguiente]['sembrado'];
                    if ($semanasMap[$semSiguiente]['recibido_activo'] > 0) {
                        $semanasVecinasConEnvio[] = $semanasMap[$semSiguiente]['semana_yyww'];
                    }
                }

                $actual['prog_ventana_3sem'] = $progVentana;
                $actual['rec_ventana_3sem']  = $recVentana;
                $actual['sem_ventana_3sem']  = $semVentana;
                $actual['dif_rec_prog']      = $actual['recibido_activo'] - $actual['programado'];
                $actual['dif_sem_rec']       = $actual['sembrado'] - $actual['recibido_activo'];
                $actual['dif_sem_prog']      = $actual['sembrado'] - $actual['programado'];
                $actual['dif_ventana_rec_prog'] = $recVentana - $progVentana;

                // Determinar estado de conciliación considerando el despacho quincenal (±1 semana)
                $prog = $actual['programado'];
                $rec  = $actual['recibido_activo'];
                $sem  = $actual['sembrado'];

                if ($prog > 0 && $rec > 0) {
                    $ratio = $rec / $prog;
                    if ($ratio >= 0.90 && $ratio <= 1.15) {
                        $actual['estado_conciliacion'] = 'EXACTO';
                    } elseif ($ratio > 1.15 && $progVentana > 0 && ($recVentana / $progVentana) >= 0.85 && ($recVentana / $progVentana) <= 1.20) {
                        $actual['estado_conciliacion'] = 'ENVÍO QUINCENAL (±1 SEM)';
                    } elseif ($ratio < 0.90) {
                        $actual['estado_conciliacion'] = 'PARCIAL / FALTANTE';
                    } else {
                        $actual['estado_conciliacion'] = 'EXCEDENTE';
                    }
                } elseif ($prog > 0 && $rec === 0) {
                    // No llegó en esta semana exacta, revisar si llegó en W-1 o W+1 (envío quincenal)
                    if (!empty($semanasVecinasConEnvio) && $recVentana >= ($prog * 0.85)) {
                        $actual['estado_conciliacion'] = 'CUBIERTO EN ±1 SEM (' . implode('/', $semanasVecinasConEnvio) . ')';
                    } else {
                        $actual['estado_conciliacion'] = 'PENDIENTE / SIN ENVÍO';
                    }
                } elseif ($prog === 0 && $rec > 0) {
                    // Llegó en una semana sin programa exacto, revisar si cubre programa de W-1 o W+1
                    if ($progVentana > 0) {
                        $actual['estado_conciliacion'] = 'ENVÍO QUINCENAL (±1 SEM)';
                    } elseif ($sem > 0) {
                        $actual['estado_conciliacion'] = 'ADICIONAL SEMBRADO';
                    } else {
                        $actual['estado_conciliacion'] = 'NO PROGRAMADO';
                    }
                } else {
                    // prog == 0 && rec == 0, pero sembrado > 0
                    if ($recVentana > 0) {
                        $actual['estado_conciliacion'] = 'SEMBRADO DE ±1 SEM';
                    } else {
                        $actual['estado_conciliacion'] = 'SIEMBRA SIN REGISTRO EMV';
                    }
                }
            }
            unset($actual);
        }
        unset($semanasMap);

        // -----------------------------------------------------------------
        // 6. APLICAR FILTROS MULTISELECCIÓN DEL USUARIO
        // -----------------------------------------------------------------
        $filasFiltradas = [];
        foreach ($celdas as $c) {
            if (!self::cumpleFiltrosCelda($c, $filtros)) {
                continue;
            }
            // Limpiar mapas internos pesados antes de retornar al controlador
            unset(
                $c['semanas_envio_emv'],
                $c['maquiladores_prog'],
                $c['maquiladores_emv'],
                $c['maquiladores_sem'],
                $c['fincas_sem'],
                $c['temporadas'],
                $c['raices']
            );
            $filasFiltradas[] = $c;
        }

        // Ordenar por semana ISO ascendente y variedad
        usort($filasFiltradas, static function (array $a, array $b): int {
            $cmp = strcmp($a['semana_yyyyww'], $b['semana_yyyyww']);
            return $cmp !== 0 ? $cmp : strcmp($a['variedad'], $b['variedad']);
        });

        return $filasFiltradas;
    }

    /**
     * Evalúa si una celda consolidada cumple los filtros activos (con opción de excluir una clave para cascada).
     */
    private static function cumpleFiltrosCelda(array $c, array $filtros, ?string $excluirClave = null): bool
    {
        if ($excluirClave !== 'variedad' && !empty($filtros['variedad'])) {
            if (!in_array($c['variedad'], (array)$filtros['variedad'], true)) {
                return false;
            }
        }
        if ($excluirClave !== 'flor' && !empty($filtros['flor'])) {
            if (!in_array($c['flor'], (array)$filtros['flor'], true)) {
                return false;
            }
        }
        if ($excluirClave !== 'color' && !empty($filtros['color'])) {
            if (!in_array($c['color'], (array)$filtros['color'], true)) {
                return false;
            }
        }
        if ($excluirClave !== 'maquilador' && !empty($filtros['maquilador'])) {
            $inter = array_intersect($c['todos_maquiladores'], (array)$filtros['maquilador']);
            if (empty($inter)) {
                return false;
            }
        }
        if ($excluirClave !== 'raiz' && !empty($filtros['raiz'])) {
            $inter = array_intersect($c['tipos_raiz'], (array)$filtros['raiz']);
            if (empty($inter)) {
                return false;
            }
        }
        if ($excluirClave !== 'estado_conciliacion' && !empty($filtros['estado_conciliacion'])) {
            $estadosFiltro = (array)$filtros['estado_conciliacion'];
            $estadoBase = strpos($c['estado_conciliacion'], 'CUBIERTO EN ±1 SEM') === 0
                ? 'CUBIERTO EN ±1 SEM'
                : $c['estado_conciliacion'];
            if (!in_array($estadoBase, $estadosFiltro, true) && !in_array($c['estado_conciliacion'], $estadosFiltro, true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Devuelve las opciones disponibles para los selectores de filtro.
     */
    public static function obtenerOpcionesFiltro(array $filtros = []): array
    {
        // Programas disponibles combinando program y entrada_material_vegetal
        $sqlProgramas = "
            SELECT DISTINCT programa AS prog FROM program WHERE programa >= 2024
            UNION
            SELECT DISTINCT CAST(maquila AS UNSIGNED) AS prog FROM entrada_material_vegetal WHERE maquila REGEXP '^[0-9]{4}$' AND CAST(maquila AS UNSIGNED) >= 2024
            ORDER BY prog DESC
        ";
        $progRows = Database::fetchAll($sqlProgramas);
        $programas = [];
        foreach ($progRows as $r) {
            if (!empty($r['prog'])) {
                $programas[] = (string)$r['prog'];
            }
        }
        if (empty($programas)) {
            $programas = ['2026', '2025'];
        }

        // Fincas disponibles en hplane
        $fincasRows = Database::fetchAll("SELECT DISTINCT UPPER(TRIM(finca)) AS finca FROM hplane WHERE finca IS NOT NULL AND TRIM(finca) != '' ORDER BY finca ASC");
        $fincas = array_values(array_filter(array_map(static fn($r) => (string)$r['finca'], $fincasRows)));

        // Extraer dataset base sin los filtros de dimensión en memoria para poblar cascada
        $filtrosBase = $filtros;
        unset(
            $filtrosBase['variedad'],
            $filtrosBase['flor'],
            $filtrosBase['color'],
            $filtrosBase['maquilador'],
            $filtrosBase['raiz'],
            $filtrosBase['estado_conciliacion']
        );
        $filasBase = self::obtenerDatosCruce($filtrosBase);

        $variedades = [];
        $flores     = [];
        $colores    = [];
        $maquiladores = [];
        $raices     = [];
        $estados    = [];

        foreach ($filasBase as $c) {
            if (self::cumpleFiltrosCelda($c, $filtros, 'variedad')) {
                $variedades[$c['variedad']] = true;
            }
            if (self::cumpleFiltrosCelda($c, $filtros, 'flor')) {
                $flores[$c['flor']] = true;
            }
            if (self::cumpleFiltrosCelda($c, $filtros, 'color')) {
                $colores[$c['color']] = true;
            }
            if (self::cumpleFiltrosCelda($c, $filtros, 'maquilador')) {
                foreach ($c['todos_maquiladores'] as $m) {
                    $maquiladores[$m] = true;
                }
            }
            if (self::cumpleFiltrosCelda($c, $filtros, 'raiz')) {
                foreach ($c['tipos_raiz'] as $rz) {
                    $raices[$rz] = true;
                }
            }
            if (self::cumpleFiltrosCelda($c, $filtros, 'estado_conciliacion')) {
                $est = strpos($c['estado_conciliacion'], 'CUBIERTO EN ±1 SEM') === 0
                    ? 'CUBIERTO EN ±1 SEM'
                    : $c['estado_conciliacion'];
                $estados[$est] = true;
            }
        }

        $varList = array_keys($variedades);
        $florList = array_keys($flores);
        $colList = array_keys($colores);
        $maqList = array_keys($maquiladores);
        $raizList = array_keys($raices);
        $estList = array_keys($estados);

        sort($varList);
        sort($florList);
        sort($colList);
        sort($maqList);
        sort($raizList);
        sort($estList);

        return [
            'programas'    => $programas,
            'fincas'       => $fincas,
            'variedades'   => $varList,
            'flores'       => $florList,
            'colores'      => $colList,
            'maquiladores' => $maqList,
            'raices'       => $raizList,
            'estados'      => $estList,
        ];
    }
}
