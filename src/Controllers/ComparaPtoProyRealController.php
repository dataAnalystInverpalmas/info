<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ComparaPtoProyReal;
use Throwable;

class ComparaPtoProyRealController extends BaseController
{
    public function index(): void
    {
        $catalogo = ComparaPtoProyReal::getInitialCatalog();
        [$semanaDesdeDefault, $semanaHastaDefault, $semanaActual] = ComparaPtoProyReal::getRangoPorDefecto();

        $semanas = $catalogo['semanas'];
        $semanas = array_values(array_unique(array_merge($semanas, [$semanaDesdeDefault, $semanaHastaDefault, $semanaActual])));
        sort($semanas, SORT_STRING);

        $this->render('ComparaPtoProyReal/index', [
            'semanas'            => $semanas,
            'tipos'              => $catalogo['tipos'],
            'tiposDefault'       => $catalogo['tipos_default'],
            'flores'             => $catalogo['flores'],
            'picos'              => $catalogo['picos'],
            'semanaDesdeDefault' => $semanaDesdeDefault,
            'semanaHastaDefault' => $semanaHastaDefault,
            'semanaActual'       => $semanaActual,
        ]);
    }

    public static function handleDataRequest(array $queryParams, array $server): void
    {
        try {
            if (($server['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
                http_response_code(405);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => 'Método no permitido'], self::JSON_FLAGS);
                return;
            }

            $payload = ComparaPtoProyReal::getRows($queryParams);
            $json = json_encode($payload, self::JSON_FLAGS);
            if ($json === false) {
                throw new \RuntimeException('No fue posible serializar la respuesta JSON.');
            }

            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
                header('X-Content-Type-Options: nosniff');
                $acceptEncoding = $server['HTTP_ACCEPT_ENCODING'] ?? '';
                $zlibActive = ini_get('zlib.output_compression');
                if (
                    strpos($acceptEncoding, 'gzip') !== false
                    && function_exists('gzencode')
                    && (!$zlibActive || strtolower((string)$zlibActive) === 'off' || $zlibActive === '0')
                ) {
                    $compressed = gzencode($json, 4);
                    if ($compressed !== false) {
                        header('Content-Encoding: gzip');
                        header('Vary: Accept-Encoding');
                        header('Content-Length: ' . strlen($compressed));
                        echo $compressed;
                        return;
                    }
                }
                header('Content-Length: ' . strlen($json));
            }

            echo $json;
        } catch (Throwable $exception) {
            http_response_code(500);
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'ok'      => false,
                'message' => 'Error interno del servidor',
                'error'   => $exception->getMessage(),
            ], self::JSON_FLAGS);
        }
    }
}
