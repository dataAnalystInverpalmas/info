<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ControlReemplazos;
use Throwable;

/**
 * Controlador MVC para el Reporte de Control de Siembras de Reemplazo.
 */
class ControlReemplazosController extends BaseController
{
    public function index(): void
    {
        $this->requireAuth();

        $opciones = ControlReemplazos::obtenerOpcionesFiltro();

        $this->render('ControlReemplazos/index', [
            'opciones' => $opciones,
        ]);
    }

    /**
     * Endpoint JSON / Exportación CSV para filtros dinámicos.
     */
    public function handleAjax(): void
    {
        $this->requireAuth();

        $action = (string)$this->get('action', 'dashboard');
        $filters = $this->extraerFiltros($_GET);

        try {
            if ($action === 'export_csv') {
                $this->exportarCsv($filters);
                return;
            }

            if ($action === 'opciones') {
                $this->jsonSuccess(ControlReemplazos::obtenerOpcionesFiltro());
            }

            $dashboard = ControlReemplazos::obtenerDashboard($filters);
            $this->jsonSuccess($dashboard, 'Datos cargados correctamente');
        } catch (Throwable $e) {
            $this->jsonError('Error al consultar el control de reemplazos: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Extrae y normaliza los parámetros de filtro desde GET.
     *
     * @param array<string, mixed> $source
     * @return array<string, mixed>
     */
    private function extraerFiltros(array $source): array
    {
        $multi = static function (string $key) use ($source): array {
            if (!isset($source[$key])) {
                return [];
            }
            $val = $source[$key];
            if (is_array($val)) {
                return array_values(array_filter(array_map(static fn($v): string => trim((string)$v), $val), static fn(string $v): bool => $v !== ''));
            }
            $str = trim((string)$val);
            if ($str === '') {
                return [];
            }
            if (str_contains($str, ',')) {
                return array_values(array_filter(array_map('trim', explode(',', $str)), static fn(string $v): bool => $v !== ''));
            }
            return [$str];
        };

        return [
            'anio'              => $multi('anio'),
            'fecha_desde'       => trim((string)($source['fecha_desde'] ?? '')),
            'fecha_hasta'       => trim((string)($source['fecha_hasta'] ?? '')),
            'finca'             => $multi('finca'),
            'bloque'            => $multi('bloque'),
            'flor'              => $multi('flor'),
            'color_anterior'    => $multi('color_anterior'),
            'color_nuevo'       => $multi('color_nuevo'),
            'variedad_anterior' => $multi('variedad_anterior'),
            'variedad_nueva'    => $multi('variedad_nueva'),
            'maquilador'        => $multi('maquilador'),
            'estado'            => $multi('estado'),
            'agrupacion_tiempo' => trim((string)($source['agrupacion_tiempo'] ?? 'mes')),
        ];
    }

    /**
     * Exporta el detalle filtrado como CSV compatible con Excel (UTF-8 con BOM).
     *
     * @param array<string, mixed> $filters
     */
    private function exportarCsv(array $filters): void
    {
        $rows = ControlReemplazos::obtenerDetalle($filters);
        $filename = 'control_reemplazos_' . date('Ymd_His') . '.csv';

        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }

        $out = fopen('php://output', 'w');
        if ($out === false) {
            exit;
        }

        // BOM UTF-8 para tildes correctas en Excel
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'Fecha Siembra',
            'Semana',
            'Finca',
            'Bloque',
            'Flor',
            'Variedad Reemplazada',
            'Color Anterior',
            'Temporada Anterior',
            'Variedad Sembrada',
            'Color Nuevo',
            'Temporada Nueva',
            'Plantas',
            'Maquilador',
            'Cumplimiento',
        ], ';');

        $labels = [
            'MISMA_VARIEDAD'    => 'Misma Variedad',
            'MISMO_COLOR'       => 'Mismo Color (Otra Variedad)',
            'DIFERENTE_COLOR'   => 'Diferente Color',
            'SIN_DATO_ANTERIOR' => 'Sin Dato Anterior',
        ];

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['fecha_siembra'],
                $r['semana_siembra'],
                $r['finca'],
                $r['bloque'],
                $r['flor'],
                $r['variedad_anterior'],
                $r['color_anterior'],
                $r['temporada_anterior'],
                $r['variedad_nueva'],
                $r['color_nuevo'],
                $r['temporada_nueva'],
                $r['plantas'],
                $r['maquilador'],
                $labels[$r['estado']] ?? $r['estado'],
            ], ';');
        }

        fclose($out);
        exit;
    }
}
