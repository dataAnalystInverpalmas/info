<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ReporteCruceEsquejes;

class ReporteCruceEsquejesController extends BaseController
{
    public function index(): void
    {
        $programaDefault = 2026;
        $fechaIniDefault = "{$programaDefault}-01-01";
        $fechaFinDefault = "{$programaDefault}-12-31";

        $filtrosOpciones = ReporteCruceEsquejes::obtenerOpcionesFiltro([
            'programa'  => $programaDefault,
            'fecha_ini' => $fechaIniDefault,
            'fecha_fin' => $fechaFinDefault,
        ]);

        require_once __DIR__ . '/../Views/ReporteCruceEsquejes/index.php';
    }

    private static function extraerFiltros(array $get): array
    {
        $limpiarArray = static function ($valor): array {
            if (!is_array($valor)) {
                $valor = ($valor !== null && $valor !== '') ? [$valor] : [];
            }
            return array_values(array_filter(
                array_map(static fn($v) => trim((string)$v), $valor),
                static fn($v) => $v !== ''
            ));
        };

        $programa = isset($get['programa']) && (int)$get['programa'] > 2000 ? (int)$get['programa'] : 2026;
        $fechaIni = trim((string)($get['fecha_ini'] ?? ''));
        $fechaFin = trim((string)($get['fecha_fin'] ?? ''));

        if ($fechaIni === '') {
            $fechaIni = "{$programa}-01-01";
        }
        if ($fechaFin === '') {
            $fechaFin = "{$programa}-12-31";
        }

        $mRaw = (string)($get['metrica_emv'] ?? 'total_con_adicional');
        $metricaEmv = in_array($mRaw, ['total_con_adicional', 'cantidad_recibida', 'facturado'], true) ? $mRaw : 'total_con_adicional';
        $desfaseSemanas = isset($get['desfase_semanas']) && is_numeric($get['desfase_semanas'])
            ? max(0, min(12, (int)$get['desfase_semanas']))
            : 6;

        return [
            'programa'            => $programa,
            'fecha_ini'           => $fechaIni,
            'fecha_fin'           => $fechaFin,
            'metrica_emv'         => $metricaEmv,
            'desfase_semanas'     => $desfaseSemanas,
            'variedad'            => $limpiarArray($get['variedad'] ?? []),
            'flor'                => $limpiarArray($get['flor'] ?? []),
            'color'               => $limpiarArray($get['color'] ?? []),
            'maquilador'          => $limpiarArray($get['maquilador'] ?? []),
            'raiz'                => $limpiarArray($get['raiz'] ?? []),
            'finca'               => $limpiarArray($get['finca'] ?? []),
            'estado_conciliacion' => $limpiarArray($get['estado_conciliacion'] ?? []),
        ];
    }

    public static function opciones(array $get): array
    {
        return ReporteCruceEsquejes::obtenerOpcionesFiltro(self::extraerFiltros($get));
    }

    public static function datos(array $get): array
    {
        $filtros = self::extraerFiltros($get);
        $filas   = ReporteCruceEsquejes::obtenerDatosCruce($filtros);

        return [
            'filtrosAplicados' => [
                'programa'        => $filtros['programa'],
                'fecha_ini'       => $filtros['fecha_ini'],
                'fecha_fin'       => $filtros['fecha_fin'],
                'metrica_emv'     => $filtros['metrica_emv'],
                'desfase_semanas' => $filtros['desfase_semanas'],
            ],
            'kpis'             => self::construirKpis($filas, $filtros['metrica_emv']),
            'chartSemanal'     => self::construirChartSemanal($filas),
            'chartMaquilador'  => self::construirChartPorMaquilador($filas),
            'tablaSemanal'     => self::construirTablaSemanal($filas),
            'tablaVariedad'    => self::construirTablaConsolidadaVariedad($filas),
            'tablaResumenSem'  => self::construirTablaResumenSemanal($filas),
        ];
    }

    private static function construirKpis(array $filas, string $metricaEmv): array
    {
        $totProg      = 0;
        $totRecTotal  = 0;
        $totFacturado = 0;
        $totOtrosEmv  = 0;
        $totRecActivo = 0;
        $totSembrado  = 0;
        $variedades   = [];

        foreach ($filas as $f) {
            $totProg      += (int)$f['programado'];
            $totRecTotal  += (int)$f['recibido_total'];
            $totFacturado += (int)$f['facturado'];
            $totOtrosEmv  += (int)$f['otros_emv'];
            $totRecActivo += (int)$f['recibido_activo'];
            $totSembrado  += (int)$f['sembrado'];
            $variedades[$f['variedad']] = true;
        }

        $cumpMaquilador = $totProg > 0 ? round(($totRecActivo / $totProg) * 100, 1) : null;
        $cumpSiembraRec = $totRecActivo > 0 ? round(($totSembrado / $totRecActivo) * 100, 1) : null;
        $cumpSiembraPrg = $totProg > 0 ? round(($totSembrado / $totProg) * 100, 1) : null;

        $difRecProg = $totRecActivo - $totProg;
        $difSemRec  = $totSembrado - $totRecActivo;

        $labelMetrica = $metricaEmv === 'facturado' ? 'Facturado Maquilador' : 'Recibido Maquilador';
        $helpRecibido = sprintf(
            'Fact: %s | Otros (Rep/Exc/Adic): %s (%s)',
            number_format($totFacturado, 0, ',', '.'),
            number_format($totOtrosEmv, 0, ',', '.'),
            $cumpMaquilador !== null ? $cumpMaquilador . '% vs Prog.' : 'N/D'
        );

        $helpSembrado = sprintf(
            '%s vs Recibido | %s vs Prog.',
            $cumpSiembraRec !== null ? $cumpSiembraRec . '%' : 'N/D',
            $cumpSiembraPrg !== null ? $cumpSiembraPrg . '%' : 'N/D'
        );

        $signoRec = $difRecProg >= 0 ? '+' : '';
        $signoSem = $difSemRec >= 0 ? '+' : '';

        return [
            [
                'key'   => 'programado',
                'label' => 'Programado (program)',
                'value' => number_format($totProg, 0, ',', '.'),
                'sub'   => number_format(round($totProg / 960), 0, ',', '.') . ' camas eq. • ' . count($variedades) . ' variedades',
            ],
            [
                'key'   => 'recibido',
                'label' => $labelMetrica,
                'value' => number_format($totRecActivo, 0, ',', '.'),
                'sub'   => $helpRecibido,
            ],
            [
                'key'   => 'sembrado',
                'label' => 'Sembrado Real (hplane)',
                'value' => number_format($totSembrado, 0, ',', '.'),
                'sub'   => $helpSembrado,
            ],
            [
                'key'   => 'balance',
                'label' => 'Balance (Sembrado vs Recibido)',
                'value' => $signoSem . number_format($difSemRec, 0, ',', '.'),
                'sub'   => 'Recibido vs Prog: ' . $signoRec . number_format($difRecProg, 0, ',', '.'),
            ],
        ];
    }

    private static function construirChartSemanal(array $filas): array
    {
        $porSemana = [];
        foreach ($filas as $f) {
            $sem = $f['semana_yyww'];
            if (!isset($porSemana[$sem])) {
                $porSemana[$sem] = [
                    'yyyyww'     => $f['semana_yyyyww'],
                    'programado' => 0,
                    'recibido'   => 0,
                    'sembrado'   => 0,
                ];
            }
            $porSemana[$sem]['programado'] += (int)$f['programado'];
            $porSemana[$sem]['recibido']   += (int)$f['recibido_activo'];
            $porSemana[$sem]['sembrado']   += (int)$f['sembrado'];
        }

        uasort($porSemana, static fn($a, $b) => strcmp($a['yyyyww'], $b['yyyyww']));

        return [
            'labels'   => array_keys($porSemana),
            'datasets' => [
                [
                    'label'           => 'Programado (program)',
                    'data'            => array_values(array_column($porSemana, 'programado')),
                    'borderColor'     => '#64748B',
                    'backgroundColor' => 'rgba(100, 116, 139, 0.12)',
                    'borderWidth'     => 2,
                    'fill'            => true,
                ],
                [
                    'label'           => 'Recibido Maquilador (+6 sem sin raíz)',
                    'data'            => array_values(array_column($porSemana, 'recibido')),
                    'borderColor'     => '#1565C0',
                    'backgroundColor' => 'rgba(21, 101, 192, 0.14)',
                    'borderWidth'     => 2,
                    'fill'            => true,
                ],
                [
                    'label'           => 'Sembrado Real (hplane)',
                    'data'            => array_values(array_column($porSemana, 'sembrado')),
                    'borderColor'     => '#00796B',
                    'backgroundColor' => 'rgba(0, 121, 107, 0.16)',
                    'borderWidth'     => 2,
                    'fill'            => true,
                ],
            ],
        ];
    }

    private static function construirChartPorMaquilador(array $filas): array
    {
        $porMaq = [];
        foreach ($filas as $f) {
            $maq = $f['maquilador_principal'] ?: 'SIN ASIGNAR';
            if (!isset($porMaq[$maq])) {
                $porMaq[$maq] = ['programado' => 0, 'recibido' => 0, 'sembrado' => 0];
            }
            $porMaq[$maq]['programado'] += (int)$f['programado'];
            $porMaq[$maq]['recibido']   += (int)$f['recibido_activo'];
            $porMaq[$maq]['sembrado']   += (int)$f['sembrado'];
        }

        uasort($porMaq, static function ($a, $b) {
            $maxA = max($a['programado'], $a['recibido'], $a['sembrado']);
            $maxB = max($b['programado'], $b['recibido'], $b['sembrado']);
            return $maxB <=> $maxA;
        });

        $porMaq = array_slice($porMaq, 0, 8, true);

        return [
            'labels'   => array_keys($porMaq),
            'datasets' => [
                [
                    'label'           => 'Programado',
                    'data'            => array_values(array_column($porMaq, 'programado')),
                    'backgroundColor' => '#94A3B8',
                ],
                [
                    'label'           => 'Recibido Maquilador',
                    'data'            => array_values(array_column($porMaq, 'recibido')),
                    'backgroundColor' => '#1E88E5',
                ],
                [
                    'label'           => 'Sembrado Real',
                    'data'            => array_values(array_column($porMaq, 'sembrado')),
                    'backgroundColor' => '#00796B',
                ],
            ],
        ];
    }

    /**
     * Pestaña 1: Detalle Semanal por Variedad (con ventana de tolerancia ±1 semana).
     */
    private static function construirTablaSemanal(array $filas): array
    {
        $rows = [];
        foreach ($filas as $f) {
            $rows[] = [
                'semana_yyww'          => $f['semana_yyww'],
                'semanas_envio_label'  => $f['semanas_envio_label'],
                'flor'                 => $f['flor'],
                'variedad'             => $f['variedad'],
                'raiz_label'           => $f['raiz_label'],
                'maquilador_principal' => $f['maquilador_principal'],
                'programado'           => (int)$f['programado'],
                'recibido_activo'      => (int)$f['recibido_activo'],
                'facturado'            => (int)$f['facturado'],
                'otros_emv'            => (int)$f['otros_emv'],
                'sembrado'             => (int)$f['sembrado'],
                'dif_rec_prog'         => (int)$f['dif_rec_prog'],
                'dif_sem_rec'          => (int)$f['dif_sem_rec'],
                'prog_ventana_3sem'    => (int)$f['prog_ventana_3sem'],
                'rec_ventana_3sem'     => (int)$f['rec_ventana_3sem'],
                'sem_ventana_3sem'     => (int)$f['sem_ventana_3sem'],
                'estado_conciliacion'  => $f['estado_conciliacion'],
                'fincas_label'         => $f['fincas_label'],
                'temporadas_label'     => $f['temporadas_label'],
            ];
        }

        $columns = [
            ['data' => 'semana_yyww',          'title' => 'Sem. Siembra (yyww)'],
            ['data' => 'semanas_envio_label',  'title' => 'Sem. Envío EMV'],
            ['data' => 'flor',                 'title' => 'Flor'],
            ['data' => 'variedad',             'title' => 'Variedad'],
            ['data' => 'raiz_label',           'title' => 'Raíz'],
            ['data' => 'maquilador_principal', 'title' => 'Maquilador'],
            ['data' => 'programado',           'title' => 'Programado'],
            ['data' => 'recibido_activo',      'title' => 'Recibido'],
            ['data' => 'facturado',            'title' => 'Facturado'],
            ['data' => 'otros_emv',            'title' => 'Rep/Exc/Adic'],
            ['data' => 'sembrado',             'title' => 'Sembrado (hplane)'],
            ['data' => 'dif_rec_prog',         'title' => 'Dif. Rec vs Prog'],
            ['data' => 'dif_sem_rec',          'title' => 'Dif. Sem vs Rec'],
            ['data' => 'rec_ventana_3sem',     'title' => 'Recibido Ventana (±1s)'],
            ['data' => 'prog_ventana_3sem',    'title' => 'Prog. Ventana (±1s)'],
            ['data' => 'estado_conciliacion',  'title' => 'Conciliación Quincenal'],
        ];

        return ['columns' => $columns, 'rows' => $rows];
    }

    /**
     * Pestaña 2: Consolidado Anual por Variedad (elimina el efecto de desfase semanal y audita el total del año).
     */
    private static function construirTablaConsolidadaVariedad(array $filas): array
    {
        $grupos = [];
        foreach ($filas as $f) {
            $var = $f['variedad'];
            if (!isset($grupos[$var])) {
                $grupos[$var] = [
                    'flor'             => $f['flor'],
                    'variedad'         => $var,
                    'color'            => $f['color'],
                    'maquiladores_map' => [],
                    'raices_map'       => [],
                    'programado'       => 0,
                    'recibido_activo'  => 0,
                    'recibido_total'   => 0,
                    'facturado'        => 0,
                    'reposicion'       => 0,
                    'excedente'        => 0,
                    'adicional'        => 0,
                    'otros_emv'        => 0,
                    'sembrado'         => 0,
                ];
            }
            foreach ($f['todos_maquiladores'] as $m) {
                if ($m !== 'SIN ASIGNAR') {
                    $grupos[$var]['maquiladores_map'][$m] = true;
                }
            }
            foreach ($f['tipos_raiz'] as $rz) {
                $grupos[$var]['raices_map'][$rz] = true;
            }
            $grupos[$var]['programado']      += (int)$f['programado'];
            $grupos[$var]['recibido_activo'] += (int)$f['recibido_activo'];
            $grupos[$var]['recibido_total']  += (int)$f['recibido_total'];
            $grupos[$var]['facturado']       += (int)$f['facturado'];
            $grupos[$var]['reposicion']      += (int)$f['reposicion'];
            $grupos[$var]['excedente']       += (int)$f['excedente'];
            $grupos[$var]['adicional']       += (int)$f['adicional'];
            $grupos[$var]['otros_emv']       += (int)$f['otros_emv'];
            $grupos[$var]['sembrado']        += (int)$f['sembrado'];
        }

        $rows = [];
        foreach ($grupos as $g) {
            $maqs = array_keys($g['maquiladores_map']);
            $raices = array_keys($g['raices_map']);
            $prog = $g['programado'];
            $rec  = $g['recibido_activo'];
            $sem  = $g['sembrado'];

            $rows[] = [
                'flor'                => $g['flor'],
                'variedad'            => $g['variedad'],
                'color'               => $g['color'],
                'maquiladores'        => !empty($maqs) ? implode(' / ', $maqs) : 'SIN ASIGNAR',
                'raices'              => !empty($raices) ? implode(' / ', $raices) : '—',
                'programado'          => $prog,
                'recibido_activo'     => $rec,
                'facturado'           => $g['facturado'],
                'reposicion'          => $g['reposicion'],
                'excedente'           => $g['excedente'],
                'otros_emv'           => $g['otros_emv'],
                'sembrado'            => $sem,
                'dif_rec_prog'        => $rec - $prog,
                'dif_sem_rec'         => $sem - $rec,
                'dif_sem_prog'        => $sem - $prog,
                'cump_rec_prog_pct'   => $prog > 0 ? round(($rec / $prog) * 100, 1) : null,
                'cump_sem_rec_pct'    => $rec > 0 ? round(($sem / $rec) * 100, 1) : null,
            ];
        }

        usort($rows, static fn($a, $b) => $b['programado'] <=> $a['programado']);

        $columns = [
            ['data' => 'flor',              'title' => 'Flor'],
            ['data' => 'variedad',          'title' => 'Variedad'],
            ['data' => 'maquiladores',      'title' => 'Maquilador(es)'],
            ['data' => 'raices',            'title' => 'Raíz'],
            ['data' => 'programado',        'title' => 'Programado Anual'],
            ['data' => 'recibido_activo',   'title' => 'Recibido Maquilador'],
            ['data' => 'facturado',         'title' => 'Facturado'],
            ['data' => 'otros_emv',         'title' => 'Rep / Exc / Adic'],
            ['data' => 'sembrado',          'title' => 'Sembrado (hplane)'],
            ['data' => 'dif_rec_prog',      'title' => 'Dif. Rec vs Prog'],
            ['data' => 'dif_sem_rec',       'title' => 'Dif. Sem vs Rec'],
            ['data' => 'cump_rec_prog_pct', 'title' => '% Rec / Prog'],
            ['data' => 'cump_sem_rec_pct',  'title' => '% Sem / Rec'],
        ];

        return ['columns' => $columns, 'rows' => $rows];
    }

    /**
     * Pestaña 3: Resumen Consolidado por Semana ISO (yyww).
     */
    private static function construirTablaResumenSemanal(array $filas): array
    {
        $porSemana = [];
        foreach ($filas as $f) {
            $sem = $f['semana_yyww'];
            if (!isset($porSemana[$sem])) {
                $porSemana[$sem] = [
                    'semana_yyyyww'   => $f['semana_yyyyww'],
                    'semana_yyww'     => $sem,
                    'programado'      => 0,
                    'recibido_activo' => 0,
                    'facturado'       => 0,
                    'otros_emv'       => 0,
                    'sembrado'        => 0,
                    'variedades_set'  => [],
                ];
            }
            $porSemana[$sem]['programado']      += (int)$f['programado'];
            $porSemana[$sem]['recibido_activo'] += (int)$f['recibido_activo'];
            $porSemana[$sem]['facturado']       += (int)$f['facturado'];
            $porSemana[$sem]['otros_emv']       += (int)$f['otros_emv'];
            $porSemana[$sem]['sembrado']        += (int)$f['sembrado'];
            $porSemana[$sem]['variedades_set'][$f['variedad']] = true;
        }

        uasort($porSemana, static fn($a, $b) => strcmp($a['semana_yyyyww'], $b['semana_yyyyww']));

        $rows = [];
        foreach ($porSemana as $s) {
            $prog = $s['programado'];
            $rec  = $s['recibido_activo'];
            $sem  = $s['sembrado'];
            $rows[] = [
                'semana_yyww'       => $s['semana_yyww'],
                'num_variedades'    => count($s['variedades_set']),
                'programado'        => $prog,
                'recibido_activo'   => $rec,
                'facturado'         => $s['facturado'],
                'otros_emv'         => $s['otros_emv'],
                'sembrado'          => $sem,
                'dif_rec_prog'      => $rec - $prog,
                'dif_sem_rec'       => $sem - $rec,
                'cump_rec_prog_pct' => $prog > 0 ? round(($rec / $prog) * 100, 1) : null,
                'cump_sem_rec_pct'  => $rec > 0 ? round(($sem / $rec) * 100, 1) : null,
            ];
        }

        $columns = [
            ['data' => 'semana_yyww',       'title' => 'Semana Siembra (yyww)'],
            ['data' => 'num_variedades',    'title' => 'Variedades'],
            ['data' => 'programado',        'title' => 'Programado'],
            ['data' => 'recibido_activo',   'title' => 'Recibido (+6 sem s/raíz)'],
            ['data' => 'facturado',         'title' => 'Facturado'],
            ['data' => 'otros_emv',         'title' => 'Rep / Exc / Adic'],
            ['data' => 'sembrado',          'title' => 'Sembrado Real'],
            ['data' => 'dif_rec_prog',      'title' => 'Dif. Rec vs Prog'],
            ['data' => 'dif_sem_rec',       'title' => 'Dif. Sem vs Rec'],
            ['data' => 'cump_rec_prog_pct', 'title' => '% Rec / Prog'],
            ['data' => 'cump_sem_rec_pct',  'title' => '% Sem / Rec'],
        ];

        return ['columns' => $columns, 'rows' => $rows];
    }
}
