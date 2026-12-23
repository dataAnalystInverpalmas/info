<?php
namespace App\Controllers;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportFvController
{
    /**
     * Columnas visibles en el reporte tabular de floreros y su orden exacto.
     */
    private const EXPORT_COLUMNS = [
        ['key' => 'id',                    'label' => 'Id',                             'type' => 'numeric'],
        ['key' => 'variedad',              'label' => 'Variedad',                       'type' => 'string'],
        ['key' => 'origen',                'label' => 'Origen',                         'type' => 'string'],
        ['key' => 'tipo',                  'label' => 'Tipo',                           'type' => 'string'],
        ['key' => 'grupo_descripcion',     'label' => 'Descripción',                    'type' => 'string'],
        ['key' => 'viaje',                 'label' => 'Viaje Simulado',                 'type' => 'string'],
        ['key' => 'granel',                'label' => 'Guarde Granel',                  'type' => 'numeric'],
        ['key' => 'puntaje',               'label' => 'Evaluación Calificación',        'type' => 'numeric'],
        ['key' => 'vida',                  'label' => 'Vida Florero',                   'type' => 'numeric'],
        ['key' => 'CONSISTENCIA_COLOR',    'label' => 'Consistencia Color',             'type' => 'numeric'],
        ['key' => 'PETALOS',               'label' => 'Pétalos',                        'type' => 'numeric'],
        ['key' => 'VELOCIDAD_APERTURA',    'label' => 'Velocidad Apertura',             'type' => 'numeric'],
        ['key' => 'FORMA_APERTURA',        'label' => 'Forma Apertura',                 'type' => 'numeric'],
        ['key' => 'TALLO',                 'label' => 'Tallo',                          'type' => 'numeric'],
        ['key' => 'FOLLAJE',               'label' => 'Follaje',                        'type' => 'numeric'],
        ['key' => 'FINAL_OPTIMO',          'label' => 'Final Óptimo %',                 'type' => 'string'],
        ['key' => 'NO_CONFORME',           'label' => 'No Conforme %',                  'type' => 'string'],
        ['key' => 'inconformidad_florero', 'label' => 'Inconformidades Causa % - Días', 'type' => 'string'],
        ['key' => 'observacion',           'label' => 'Observaciones',                  'type' => 'string'],
        ['key' => 'fecha_florero',         'label' => 'Fecha Florero',                  'type' => 'string'],
    ];

    public function index()
    {
        require_once __DIR__ . '/../Views/ReportFv/index.php';
    }

    /**
     * Obtiene los registros del reporte tabular de floreros aplicando los filtros activos.
     *
     * @param \mysqli $conexion
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public static function fetchReportData(\mysqli $conexion, array $filters = []): array
    {
        $where = "WHERE 1 ";
        $params = [];
        $types = "";

        $fini = trim((string)($filters['fini'] ?? ''));
        $ffin = trim((string)($filters['ffin'] ?? ''));
        $flor = trim((string)($filters['flor'] ?? ''));
        $descripcion = trim((string)($filters['descripcion'] ?? ''));
        $granel = isset($filters['granel']) ? trim((string)$filters['granel']) : '';

        if ($flor !== '') {
            $where .= "AND v.nombre = ? ";
            $types .= "s";
            $params[] = $flor;
        }

        if ($descripcion !== '') {
            $where .= "AND f.grupo_descripcion LIKE ? ";
            $types .= "s";
            $params[] = '%' . $descripcion . '%';
        }

        if ($granel !== '') {
            $where .= "AND f.guarde_granel = ? ";
            $types .= "i";
            $params[] = (int)$granel;
        }

        if ($fini !== '' && $ffin !== '') {
            $where .= "AND f.fecha_florero BETWEEN ? AND ? ";
            $types .= "ss";
            $params[] = $fini;
            $params[] = $ffin;
        }

        $query = "
SELECT
    f.id,
    f.fecha_corte,
    f.fecha_florero,
    f.pcorte,
    f.pempaque,
    f.pflorero,
    f.grupo_descripcion,
    k.nombre AS tipo,
    v.nombre AS variedad,
    o.nombre AS origen,
    f.simulacion AS viaje,
    f.guarde_granel AS granel,
    f.observacion,
    fin.vida AS vida,
    eval.puntaje AS puntaje,
    subquery.CONSISTENCIA_COLOR,
    subquery.PETALOS,
    subquery.VELOCIDAD_APERTURA,
    subquery.FORMA_APERTURA,
    subquery.TALLO,
    subquery.FOLLAJE,
    subquery.FINAL_OPTIMO,
    subquery.NO_CONFORME,
    if(subquery_incf.inconformidad is null, 'No hay inconformidades', subquery_incf.inconformidad) as inconformidad_florero
FROM
    flower_vases AS f
        LEFT JOIN
    fv_causes AS c ON f.id = c.fv_id
        LEFT JOIN
    fv_causes_items AS ci ON ci.id = c.causes_item_id
        LEFT JOIN
    fv_evaluations AS e ON e.fv_id = f.id
        LEFT JOIN
    fv_evaluation_items AS ei ON ei.id = e.evaluation_item_id
        LEFT JOIN
    varieties AS v ON v.id = f.variedad_id
        LEFT JOIN
    fv_origens AS o ON o.id = f.origen_id
        LEFT JOIN
    fv_kinds AS k ON k.id = f.tipo_id
        LEFT JOIN
    (SELECT 
        fv_id AS id,
            ROUND(SUM(ca.dias / 15 * ca.cantidad / fl.tallos) * 15) AS vida
    FROM
        fv_causes AS ca
    INNER JOIN flower_vases AS fl ON fl.id = ca.fv_id
    GROUP BY fv_id) AS fin ON fin.id = f.id
        LEFT JOIN
    (SELECT 
        fv_id, ROUND(AVG(t2.puntaje) / 3 * 100) AS puntaje
    FROM
        fv_evaluations AS t1
    INNER JOIN fv_evaluation_items AS t2 ON t2.id = t1.evaluation_item_id
    GROUP BY 1) AS eval ON eval.fv_id = f.id
        LEFT JOIN
    (SELECT 
        t.id,
        GROUP_CONCAT(t.inconformidad) AS inconformidad
    FROM
        (SELECT 
            f.id,
            CONCAT_WS(' - ', CONCAT(fc.nombre, ' ', CONCAT(ROUND(AVG(c.cantidad) / NULLIF(SUM(f.tallos), 0) * 100, 0), '%')), ROUND(AVG(c.dias), 0)) AS inconformidad
        FROM
            flower_vases AS f
        LEFT JOIN varieties AS v ON v.id = f.variedad_id
        LEFT JOIN fv_causes AS c ON c.fv_id = f.id
        LEFT JOIN fv_causes_items AS fc ON fc.id = c.causes_item_id
        WHERE
            fc.id <> 1
        GROUP BY f.id, c.id, fc.id, fc.nombre) AS t
    GROUP BY t.id) AS subquery_incf ON subquery_incf.id = f.id
        LEFT JOIN
    (SELECT 
        f.id,
            MAX(eval.CONSISTENCIA_COLOR) AS CONSISTENCIA_COLOR,
            MAX(eval.PETALOS) AS PETALOS,
            MAX(eval.VELOCIDAD_APERTURA) AS VELOCIDAD_APERTURA,
            MAX(eval.FORMA_APERTURA) AS FORMA_APERTURA,
            MAX(eval.TALLO) AS TALLO,
            MAX(eval.FOLLAJE) AS FOLLAJE,
            CONCAT(COALESCE(ROUND(SUM(CASE WHEN fc.id = 1 THEN c.cantidad ELSE 0 END) / 
                NULLIF(SUM(CASE WHEN fc.id = 1 THEN f.tallos ELSE 0 END), 0) * 100, 0), 0), '%') AS FINAL_OPTIMO,
            CONCAT(COALESCE(MAX(t.sum_incof), 0), '%') AS NO_CONFORME
    FROM
        flower_vases AS f
    LEFT JOIN fv_causes AS c ON c.fv_id = f.id
    LEFT JOIN (SELECT 
        f.id,
            SUM(ROUND(c.cantidad / NULLIF(f.tallos, 0) * 100, 0)) AS sum_incof
    FROM
        flower_vases AS f
    LEFT JOIN fv_causes AS c ON c.fv_id = f.id
    LEFT JOIN fv_causes_items AS fc ON fc.id = c.causes_item_id
    WHERE
        fc.id <> 1
    GROUP BY f.id) AS t ON t.id = f.id
    LEFT JOIN fv_causes_items AS fc ON fc.id = c.causes_item_id
    LEFT JOIN (SELECT 
        fv_id,
            SUM(CASE
                WHEN items.nombre LIKE '%CONSISTENCIA EN COLOR%' THEN puntaje
                ELSE 0
            END) AS CONSISTENCIA_COLOR,
            SUM(CASE
                WHEN items.nombre LIKE '%PETALOS%' THEN puntaje
                ELSE 0
            END) PETALOS,
            SUM(CASE
                WHEN items.nombre LIKE '%VELOCIDAD APERTURA%' THEN puntaje
                ELSE 0
            END) AS VELOCIDAD_APERTURA,
            SUM(CASE
                WHEN items.nombre LIKE '%FORMA APERTURA%' THEN puntaje
                ELSE 0
            END) AS FORMA_APERTURA,
            SUM(CASE
                WHEN items.nombre LIKE '%TALLO%' THEN puntaje
                ELSE 0
            END) AS TALLO,
            SUM(CASE
                WHEN items.nombre LIKE '%FOLLAJE%' THEN puntaje
                ELSE 0
            END) AS FOLLAJE
    FROM
        fv_evaluations AS eval
    LEFT JOIN fv_evaluation_items AS items ON items.id = eval.evaluation_item_id
    GROUP BY fv_id) AS eval ON eval.fv_id = f.id
    GROUP BY f.id) AS subquery ON subquery.id = f.id
$where
GROUP BY f.id , f.fecha_corte , f.fecha_florero , f.pcorte , f.pempaque , f.pflorero , f.grupo_descripcion , k.nombre , v.nombre , o.nombre , f.simulacion , f.guarde_granel , f.observacion
ORDER BY f.id DESC
";

        $stmt = $conexion->prepare($query);
        if (!$stmt) {
            return [];
        }

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $rows = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        $stmt->close();

        return $rows;
    }

    /**
     * Genera y descarga el reporte tabular de floreros en formato Excel (.xlsx).
     *
     * @param \mysqli $conexion
     * @param array<string, mixed> $filters
     */
    public static function exportExcel(\mysqli $conexion, array $filters = []): void
    {
        require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

        $rows = self::fetchReportData($conexion, $filters);

        // Si el usuario escribió texto en el buscador de la tabla, aplicar el mismo filtro por palabras
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $terms = preg_split('/\s+/u', mb_strtolower($search, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY);
            if (!empty($terms)) {
                $rows = array_values(array_filter($rows, function (array $row) use ($terms): bool {
                    $haystackParts = [];
                    foreach (self::EXPORT_COLUMNS as $col) {
                        if ($col['key'] === 'PETALOS') {
                            continue; // Columna no buscable en DataTable (targets: 10)
                        }
                        $val = $row[$col['key']] ?? '';
                        if ($val !== null && $val !== '') {
                            $haystackParts[] = (string)$val;
                        }
                    }
                    $haystack = mb_strtolower(implode(' ', $haystackParts), 'UTF-8');
                    foreach ($terms as $term) {
                        if (mb_strpos($haystack, $term, 0, 'UTF-8') === false) {
                            return false;
                        }
                    }
                    return true;
                }));
            }
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Reporte Floreros');

        $colCount = count(self::EXPORT_COLUMNS);
        $lastColLetter = Coordinate::stringFromColumnIndex($colCount);

        // Encabezados
        foreach (self::EXPORT_COLUMNS as $index => $colDef) {
            $colLetter = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue($colLetter . '1', $colDef['label']);
        }

        $sheet->getStyle('A1:' . $lastColLetter . '1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '00796B'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '004D40'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        // Filas de datos
        $rowNum = 2;
        foreach ($rows as $row) {
            foreach (self::EXPORT_COLUMNS as $index => $colDef) {
                $colLetter = Coordinate::stringFromColumnIndex($index + 1);
                $cellCoord = $colLetter . $rowNum;
                $value = $row[$colDef['key']] ?? '';

                if ($colDef['type'] === 'numeric' && $value !== '' && $value !== null && is_numeric($value)) {
                    $sheet->setCellValueExplicit($cellCoord, $value + 0, DataType::TYPE_NUMERIC);
                } else {
                    $sheet->setCellValueExplicit($cellCoord, $value === null ? '' : (string)$value, DataType::TYPE_STRING);
                }
            }
            $rowNum++;
        }

        $lastDataRow = max(1, $rowNum - 1);

        if ($lastDataRow > 1) {
            $sheet->getStyle('A2:' . $lastColLetter . $lastDataRow)->applyFromArray([
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
            ]);
        }

        // Autofiltro y congelar encabezado
        $sheet->setAutoFilter('A1:' . $lastColLetter . $lastDataRow);
        $sheet->freezePane('A2');

        // Ajuste de anchos de columna con tope razonable para textos largos
        $maxWidthByKey = [
            'grupo_descripcion'     => 34,
            'inconformidad_florero' => 42,
            'observacion'           => 42,
        ];
        foreach (self::EXPORT_COLUMNS as $index => $colDef) {
            $colLetter = Coordinate::stringFromColumnIndex($index + 1);
            if (isset($maxWidthByKey[$colDef['key']])) {
                $sheet->getColumnDimension($colLetter)->setWidth($maxWidthByKey[$colDef['key']]);
                if ($lastDataRow > 1) {
                    $sheet->getStyle($colLetter . '2:' . $colLetter . $lastDataRow)
                        ->getAlignment()
                        ->setWrapText(true);
                }
            } else {
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }
        }

        $fini = preg_replace('/[^0-9\-]/', '', (string)($filters['fini'] ?? ''));
        $ffin = preg_replace('/[^0-9\-]/', '', (string)($filters['ffin'] ?? ''));
        if ($fini !== '' && $ffin !== '') {
            $filename = 'reporte_floreros_' . $fini . '_a_' . $ffin . '.xlsx';
        } else {
            $filename = 'reporte_floreros_' . date('Y-m-d') . '.xlsx';
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
