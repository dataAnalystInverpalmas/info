<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Models\ComparadorTika;
use App\Models\DemandaTika;

class DemandaTikaController extends BaseController
{
    private const AGRUPAR_RESUMEN_OPCIONES = [
        'mercado'       => 'Mercado',
        'submercado'    => 'Submercado',
        'color'         => 'Color',
        'flor'          => 'Flor',
        'flor_color'    => 'Flor y Color',
        'grupo_demanda' => 'Grupo de demanda',
    ];

    public function index(): void
    {
        $filtros = DemandaTika::getFilterOptions();
        [$semanaDesdeDefault, $semanaHastaDefault] = DemandaTika::getRangoSemanasPorDefecto();

        $semanasParaRango = DemandaTika::combinarSemanas($filtros['semanas'], [$semanaDesdeDefault, $semanaHastaDefault]);
        $catalogoGrupos = $filtros['catalogoGrupos'] ?? [];
        $grupoPorDefecto = DemandaTika::getGrupoPorDefecto($catalogoGrupos);
        $archivosRed = DemandaTika::listarArchivosRed();
        $redDisponible = ComparadorTika::isNetworkPathAccessible();
        $rutaDatosRed = ComparadorTika::getNetworkDataPath();

        $this->render('DemandaTika/index', [
            'aniosCatalogo'      => $filtros['aniosCatalogo'] ?? [],
            'periodosCatalogo'   => $filtros['periodosCatalogo'] ?? [],
            'catalogoGrupos'     => $catalogoGrupos,
            'grupoPorDefecto'    => $grupoPorDefecto,
            'flores'             => $filtros['flores'],
            'colores'            => $filtros['colores'] ?? [],
            'mercados'           => $filtros['mercados'],
            'submercados'        => $filtros['submercados'],
            'gruposDemanda'      => $filtros['gruposDemanda'],
            'items'              => $filtros['items'],
            'semanas'            => $semanasParaRango,
            'semanaDesdeDefault' => $semanaDesdeDefault,
            'semanaHastaDefault' => $semanaHastaDefault,
            'agruparOpciones'    => self::AGRUPAR_RESUMEN_OPCIONES,
            'agruparPorDefecto'  => DemandaTika::RESUMEN_POR_DEFECTO,
            'archivosRed'        => $archivosRed,
            'redDisponible'      => $redDisponible,
            'rutaDatosRed'       => $rutaDatosRed,
        ]);
    }

    public static function handleDataRequest(array $queryParams, array $server): void
    {
        self::sendJsonHeader();

        try {
            if (($server['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'message' => 'Método no permitido'], self::JSON_FLAGS);
                return;
            }

            $agrupar = (string)($queryParams['agrupar'] ?? DemandaTika::RESUMEN_POR_DEFECTO);
            if (!isset(self::AGRUPAR_RESUMEN_OPCIONES[$agrupar])) {
                $agrupar = DemandaTika::RESUMEN_POR_DEFECTO;
            }

            echo json_encode(DemandaTika::getPivotData($queryParams, $agrupar), self::JSON_FLAGS);
        } catch (\Throwable $exception) {
            http_response_code(500);
            echo json_encode([
                'ok'      => false,
                'message' => 'Error interno del servidor',
                'error'   => $exception->getMessage(),
            ], self::JSON_FLAGS);
        }
    }

    public static function handleCompareRequest(array $queryParams): void
    {
        self::sendJsonHeader();

        try {
            $modo = trim((string)($queryParams['modo'] ?? 'grupos'));
            if ($modo === 'multi_anio') {
                echo json_encode(DemandaTika::getComparacionMultiAnio($queryParams), self::JSON_FLAGS);
                return;
            }

            echo json_encode(DemandaTika::getComparacionGrupos(
                $queryParams,
                (string)($queryParams['grupo_a'] ?? ''),
                (string)($queryParams['grupo_b'] ?? '')
            ), self::JSON_FLAGS);
        } catch (\Throwable $exception) {
            http_response_code(500);
            echo json_encode([
                'ok'      => false,
                'message' => 'Error interno del servidor',
                'error'   => $exception->getMessage(),
            ], self::JSON_FLAGS);
        }
    }

    public static function handleFiltersRequest(array $queryParams): void
    {
        self::sendJsonHeader();

        try {
            echo json_encode(DemandaTika::getFilterOptions($queryParams), self::JSON_FLAGS);
        } catch (\Throwable $exception) {
            http_response_code(500);
            echo json_encode([
                'ok'      => false,
                'message' => 'Error interno del servidor',
                'error'   => $exception->getMessage(),
            ], self::JSON_FLAGS);
        }
    }

    public static function handleCatalogoRequest(array $queryParams, array $postParams, array $files, array $server): void
    {
        self::sendJsonHeader();

        try {
            $method = $server['REQUEST_METHOD'] ?? 'GET';
            $accion = trim((string)($postParams['accion'] ?? $queryParams['accion'] ?? 'listar'));
            $usuario = Auth::user() ?: 'sistema';

            if ($method === 'GET' || $accion === 'listar') {
                echo json_encode([
                    'ok'          => true,
                    'catalogo'    => DemandaTika::getCatalogoDemandas(false),
                    'archivosRed' => DemandaTika::listarArchivosRed(),
                ], self::JSON_FLAGS);
                return;
            }

            if ($accion === 'guardar_meta') {
                $catalogo = DemandaTika::saveCatalogoMetadata($postParams, $usuario);
                echo json_encode([
                    'ok'       => true,
                    'message'  => 'Metadatos de Año y Período actualizados correctamente.',
                    'catalogo' => $catalogo,
                ], self::JSON_FLAGS);
                return;
            }

            if ($accion === 'eliminar') {
                $grupo = trim((string)($postParams['grupo_demanda'] ?? ''));
                $eliminadas = DemandaTika::deleteGrupoDemanda($grupo);
                echo json_encode([
                    'ok'          => true,
                    'message'     => "Grupo '{$grupo}' eliminado ({$eliminadas} registros).",
                    'catalogo'    => DemandaTika::getCatalogoDemandas(false),
                    'archivosRed' => DemandaTika::listarArchivosRed(),
                ], self::JSON_FLAGS);
                return;
            }

            if ($accion === 'importar_red') {
                @set_time_limit(300);
                @ini_set('memory_limit', '512M');

                $archivo = basename(trim((string)($postParams['archivo'] ?? '')));
                if ($archivo === '') {
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'message' => 'Seleccione un archivo CSV de la carpeta de red.'], self::JSON_FLAGS);
                    return;
                }
                $fullPath = ComparadorTika::getNetworkDataPath() . DIRECTORY_SEPARATOR . $archivo;
                if (!@is_file($fullPath)) {
                    http_response_code(404);
                    echo json_encode(['ok' => false, 'message' => "No se encontró el archivo en red: {$archivo}"], self::JSON_FLAGS);
                    return;
                }

                $stats = DemandaTika::importarCsvDemanda($fullPath, [
                    'grupo_override' => trim((string)($postParams['grupo_override'] ?? '')),
                    'filtro_origen'  => trim((string)($postParams['filtro_origen'] ?? '')),
                    'anio'           => (int)($postParams['anio'] ?? 0),
                    'periodo'        => trim((string)($postParams['periodo'] ?? '')),
                    'alias'          => trim((string)($postParams['alias'] ?? '')),
                    'descripcion'    => trim((string)($postParams['descripcion'] ?? '')),
                    'oficial'        => !empty($postParams['oficial']) ? 1 : 0,
                    'archivo_origen' => $archivo,
                    'usuario'        => $usuario,
                ]);

                $nombres = implode(', ', array_column($stats, 'grupo'));
                echo json_encode([
                    'ok'          => true,
                    'message'     => "Demanda '{$nombres}' importada y catalogada correctamente.",
                    'importados'  => $stats,
                    'catalogo'    => DemandaTika::getCatalogoDemandas(false),
                    'archivosRed' => DemandaTika::listarArchivosRed(),
                ], self::JSON_FLAGS);
                return;
            }

            if ($accion === 'importar_archivo') {
                @set_time_limit(300);
                @ini_set('memory_limit', '512M');

                if (empty($files['csv_demanda']) || (int)($files['csv_demanda']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'message' => 'Seleccione un archivo CSV válido para subir.'], self::JSON_FLAGS);
                    return;
                }

                $tmpPath = (string)$files['csv_demanda']['tmp_name'];
                $origName = basename((string)($files['csv_demanda']['name'] ?? 'upload.csv'));

                $stats = DemandaTika::importarCsvDemanda($tmpPath, [
                    'grupo_override' => trim((string)($postParams['grupo_override'] ?? '')),
                    'anio'           => (int)($postParams['anio'] ?? 0),
                    'periodo'        => trim((string)($postParams['periodo'] ?? '')),
                    'alias'          => trim((string)($postParams['alias'] ?? '')),
                    'descripcion'    => trim((string)($postParams['descripcion'] ?? '')),
                    'oficial'        => !empty($postParams['oficial']) ? 1 : 0,
                    'archivo_origen' => $origName,
                    'usuario'        => $usuario,
                ]);

                $nombres = implode(', ', array_column($stats, 'grupo'));
                echo json_encode([
                    'ok'          => true,
                    'message'     => "Demanda '{$nombres}' cargada desde archivo y catalogada correctamente.",
                    'importados'  => $stats,
                    'catalogo'    => DemandaTika::getCatalogoDemandas(false),
                    'archivosRed' => DemandaTika::listarArchivosRed(),
                ], self::JSON_FLAGS);
                return;
            }

            if ($accion === 'cargar_historico_3anios') {
                @set_time_limit(300);
                @ini_set('memory_limit', '512M');

                $baseDir = ComparadorTika::getNetworkDataPath();
                $lote = [
                    [
                        'archivo'       => 'compara_demandas.csv',
                        'filtro_origen' => 'JUN24',
                        'anio'          => 2024,
                        'periodo'       => 'S1-S2',
                        'alias'         => 'Demanda Junio 2024',
                        'descripcion'   => 'Demanda histórica oficial usada en 2024 (elaborada en Junio 2024)',
                        'oficial'       => 1,
                    ],
                    [
                        'archivo'       => 'compara_demandas.csv',
                        'filtro_origen' => 'ABR25',
                        'anio'          => 2025,
                        'periodo'       => 'S1',
                        'alias'         => 'Demanda Abril 2025 (1S)',
                        'descripcion'   => 'Demanda usada en el primer semestre de 2025 (elaborada en Abril 2025)',
                        'oficial'       => 0,
                    ],
                    [
                        'archivo'       => 'compara_demandas.csv',
                        'filtro_origen' => 'SEP25',
                        'anio'          => 2025,
                        'periodo'       => 'S2',
                        'alias'         => 'Demanda Septiembre 2025 (2S)',
                        'descripcion'   => 'Demanda oficial usada en el segundo semestre de 2025 (elaborada en Septiembre 2025)',
                        'oficial'       => 1,
                    ],
                    [
                        'archivo'       => 'demanda_jun24-2526_abr24-2653_sep25-2752_v5.csv',
                        'filtro_origen' => '',
                        'anio'          => 2026,
                        'periodo'       => 'S1',
                        'alias'         => 'Demanda Consolidada 2026-S1 (v5)',
                        'descripcion'   => 'Demanda empalmada usada en 2026-S1 (Marzo 2026)',
                        'oficial'       => 0,
                    ],
                ];

                $importados = [];
                foreach ($lote as $cfg) {
                    $path = $baseDir . DIRECTORY_SEPARATOR . $cfg['archivo'];
                    if (@is_file($path)) {
                        $res = DemandaTika::importarCsvDemanda($path, [
                            'filtro_origen'  => $cfg['filtro_origen'],
                            'anio'           => $cfg['anio'],
                            'periodo'        => $cfg['periodo'],
                            'alias'          => $cfg['alias'],
                            'descripcion'    => $cfg['descripcion'],
                            'oficial'        => $cfg['oficial'],
                            'archivo_origen' => $cfg['archivo'],
                            'usuario'        => $usuario,
                        ]);
                        $importados = array_merge($importados, $res);
                    }
                }

                echo json_encode([
                    'ok'          => true,
                    'message'     => count($importados) . ' grupos históricos de los últimos 3 años importados y catalogados.',
                    'importados'  => $importados,
                    'catalogo'    => DemandaTika::getCatalogoDemandas(false),
                    'archivosRed' => DemandaTika::listarArchivosRed(),
                ], self::JSON_FLAGS);
                return;
            }

            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Acción no reconocida.'], self::JSON_FLAGS);
        } catch (\Throwable $exception) {
            http_response_code(500);
            echo json_encode([
                'ok'      => false,
                'message' => $exception->getMessage(),
            ], self::JSON_FLAGS);
        }
    }

    private static function sendJsonHeader(): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
    }
}
