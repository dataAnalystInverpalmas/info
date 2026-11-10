<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;
use PDO;
use RuntimeException;

class ComparadorTika
{
    public const DEFAULT_NETWORK_PATH = '\\\\172.10.18.2\\Usuarios\\Hilder\\Data\\tika';

    public const DEFAULT_GRUPO_DEMANDA = 'demanda_27-28v4';

    public const REQUIRED_FILES = [
        'esquejes_futuros.csv',
        'proy1.csv',
        'proy2.csv',
        'proy3.csv',
        'guarde.csv',
        'salvamento.csv',
    ];

    /**
     * Nombres alternativos aceptados por cada archivo requerido (ej. granel.csv equivale a guarde.csv).
     */
    public const FILE_ALIASES = [
        'esquejes_futuros.csv' => ['esquejes_futuros.csv', 'equejes_futuros.csv'],
        'proy1.csv'            => ['proy1.csv'],
        'proy2.csv'            => ['proy2.csv'],
        'proy3.csv'            => ['proy3.csv'],
        'guarde.csv'           => ['guarde.csv', 'granel.csv'],
        'salvamento.csv'       => ['salvamento.csv'],
    ];

    /**
     * Resuelve el nombre canónico de uno de los 6 archivos CSV de Tika a partir del nombre subido.
     */
    public static function resolveCanonicalCsvName(string $rawName): ?string
    {
        $base = strtolower(trim(basename($rawName)));
        if ($base === '') {
            return null;
        }

        foreach (self::FILE_ALIASES as $canonical => $aliases) {
            if (in_array($base, $aliases, true)) {
                return $canonical;
            }
        }

        // Coincidencia flexible por prefijo/contenido (ej. "granel (1).csv", "proy1_553.csv")
        if (strpos($base, 'esquejes_futuros') !== false || strpos($base, 'equejes_futuros') !== false) {
            return 'esquejes_futuros.csv';
        }
        if (preg_match('/(^|[^a-z0-9])proy1([^0-9]|$)/', $base)) {
            return 'proy1.csv';
        }
        if (preg_match('/(^|[^a-z0-9])proy2([^0-9]|$)/', $base)) {
            return 'proy2.csv';
        }
        if (preg_match('/(^|[^a-z0-9])proy3([^0-9]|$)/', $base)) {
            return 'proy3.csv';
        }
        if (strpos($base, 'guarde') !== false || strpos($base, 'granel') !== false) {
            return 'guarde.csv';
        }
        if (strpos($base, 'salvamento') !== false) {
            return 'salvamento.csv';
        }

        return null;
    }

    /**
     * Obtiene la ruta base de red configurada para los modelos Tika.
     */
    public static function getNetworkBasePath(): string
    {
        $envPath = getenv('TIKA_MODELS_PATH');
        if (is_string($envPath) && trim($envPath) !== '') {
            return rtrim(trim($envPath), "\\/");
        }
        return self::DEFAULT_NETWORK_PATH;
    }

    /**
     * Obtiene la carpeta padre de datos en red (ej. \\172.10.18.2\Usuarios\Hilder\Data)
     * donde se ubican los archivos CSV de demanda exportados de Tika.
     */
    public static function getNetworkDataPath(): string
    {
        return dirname(self::getNetworkBasePath());
    }

    /**
     * Verifica si la carpeta base de red es accesible desde este servidor.
     */
    public static function isNetworkPathAccessible(): bool
    {
        $base = self::getNetworkBasePath();
        return @is_dir($base);
    }

    private static bool $schemaEnsured = false;

    /**
     * Crea las tablas del comparador Tika si no existen aún.
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaEnsured) {
            return;
        }
        $pdo = Database::getPdo();
        $sqlPath = dirname(__DIR__, 2) . '/scripts/crear_tablas_comparador_tika.sql';
        if (!file_exists($sqlPath)) {
            throw new RuntimeException("No se encontró el archivo de migración: {$sqlPath}");
        }

        $sql = file_get_contents($sqlPath);
        if ($sql === false) {
            throw new RuntimeException("No se pudo leer el archivo SQL: {$sqlPath}");
        }

        $statements = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($statements as $stmt) {
            if ($stmt !== '') {
                $pdo->exec($stmt);
            }
        }

        // Asegurar columna `bajas` en instalaciones existentes de `tika_guarde`
        $colCheck = $pdo->query("SHOW COLUMNS FROM `tika_guarde` LIKE 'bajas'");
        if ($colCheck && $colCheck->rowCount() === 0) {
            $pdo->exec("ALTER TABLE `tika_guarde` ADD COLUMN `bajas` BIGINT NOT NULL DEFAULT 0 AFTER `cantidad`");
        }

        // Asegurar columna `activo` en instalaciones existentes de `tika_modelo`
        $colModCheck = $pdo->query("SHOW COLUMNS FROM `tika_modelo` LIKE 'activo'");
        if ($colModCheck && $colModCheck->rowCount() === 0) {
            $pdo->exec("ALTER TABLE `tika_modelo` ADD COLUMN `activo` TINYINT(1) NOT NULL DEFAULT 1 AFTER `cargado_por`");
        }

        // Asegurar columna `alias` en instalaciones existentes de `tika_modelo`
        $colAliasCheck = $pdo->query("SHOW COLUMNS FROM `tika_modelo` LIKE 'alias'");
        if ($colAliasCheck && $colAliasCheck->rowCount() === 0) {
            $pdo->exec("ALTER TABLE `tika_modelo` ADD COLUMN `alias` VARCHAR(50) DEFAULT NULL AFTER `escenario`");
        }

        self::$schemaEnsured = true;
    }

    /**
     * Convierte una cantidad con separador de miles "." o "," a entero.
     *
     * @param mixed $val
     */
    public static function parseIntQty($val): int
    {
        if ($val === null) {
            return 0;
        }
        $clean = str_replace(['.', ','], '', trim((string)$val));
        if ($clean === '' || !is_numeric($clean)) {
            return 0;
        }
        return (int)$clean;
    }

    /**
     * Importa un modelo desde la carpeta de red \\172.10.18.2\Usuarios\Hilder\Data\tika\<ID>
     * (o desde docs/tika/modelos/<ID> si existe como fallback local).
     */
    public static function importFromNetwork(int $modeloId, ?string $cargadoPor = null): array
    {
        if ($modeloId <= 0) {
            throw new RuntimeException("El ID del modelo debe ser un entero positivo.");
        }

        $baseRed = self::getNetworkBasePath();
        $candidateDirs = [
            $baseRed . DIRECTORY_SEPARATOR . $modeloId,
            dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'tika' . DIRECTORY_SEPARATOR . 'modelos' . DIRECTORY_SEPARATOR . $modeloId,
        ];

        $chosenDir = null;
        foreach ($candidateDirs as $dir) {
            if (@is_dir($dir)) {
                $chosenDir = $dir;
                break;
            }
        }

        if ($chosenDir === null) {
            throw new RuntimeException(
                "No se encontró la carpeta del modelo {$modeloId} en la red ({$baseRed}\\{$modeloId}). " .
                "Si el servidor no tiene acceso a la ruta de red, use la opción de subir los 6 archivos CSV."
            );
        }

        $filesMap = [];
        foreach (self::REQUIRED_FILES as $fileName) {
            $aliases = self::FILE_ALIASES[$fileName] ?? [$fileName];
            $foundPath = null;
            foreach ($aliases as $candidateName) {
                $fullPath = $chosenDir . DIRECTORY_SEPARATOR . $candidateName;
                if (is_file($fullPath)) {
                    $foundPath = $fullPath;
                    break;
                }
            }
            if ($foundPath === null) {
                $label = count($aliases) > 1 ? implode(' o ', $aliases) : $fileName;
                throw new RuntimeException("Falta el archivo {$label} en {$chosenDir}");
            }
            $filesMap[$fileName] = $foundPath;
        }

        return self::importFromFiles($modeloId, $filesMap, $cargadoPor, $chosenDir);
    }

    /**
     * Lee, agrega según las reglas exactas de preparar_comparacion.py e inserta por lotes en MySQL.
     *
     * @param int $modeloId
     * @param array<string, string> $filesMap Mapa nombre_archivo => ruta_fisica
     * @param string|null $cargadoPor
     * @param string $rutaOrigen
     * @return array Resumen con totales del modelo importado
     */
    public static function importFromFiles(
        int $modeloId,
        array $filesMap,
        ?string $cargadoPor = null,
        string $rutaOrigen = 'upload'
    ): array {
        if ($modeloId <= 0) {
            throw new RuntimeException("El ID del modelo debe ser un entero positivo.");
        }

        foreach (self::REQUIRED_FILES as $req) {
            if (empty($filesMap[$req]) || !is_file($filesMap[$req])) {
                throw new RuntimeException("Falta el archivo obligatorio: {$req}");
            }
        }

        self::ensureSchema();

        $variedades = []; // variedad => [flor, color]
        $allVars = [];    // variedad => true
        $escenario = '';

        // 1. esquejes_futuros.csv
        $esqAgg = []; // "semana|variedad|finca|ciclo" => [semana, variedad, finca, ciclo, cantidad]
        $totalEsq = 0;
        self::readCsv($filesMap['esquejes_futuros.csv'], function (array $row, array $idx) use (&$esqAgg, &$variedades, &$allVars, &$escenario, &$totalEsq) {
            $col0 = trim((string)($row[0] ?? ''));
            if ($col0 === '') {
                return;
            }
            $semStr = trim((string)($row[$idx['Semana']] ?? ''));
            $var = trim((string)($row[$idx['Variedad']] ?? ''));
            if ($semStr === '' || $var === '') {
                return;
            }

            $semana = (int)$semStr;
            $finca = trim((string)($row[$idx['Finca']] ?? ''));
            $ciclo = (int)trim((string)($row[$idx['Ciclo']] ?? '0'));
            $qty = self::parseIntQty($row[$idx['Cantidad']] ?? '0');

            if ($escenario === '') {
                $escCandidate = trim((string)($row[$idx['Escenario']] ?? ''));
                if ($escCandidate !== '') {
                    $escenario = $escCandidate;
                }
            }

            $flor = trim((string)($row[$idx['Flor']] ?? ''));
            $color = trim((string)($row[$idx['Color']] ?? ''));
            if (!isset($variedades[$var])) {
                $variedades[$var] = [$flor !== '' ? $flor : 'SIN FLOR', $color];
            }
            $allVars[$var] = true;

            $key = "{$semana}|{$var}|{$finca}|{$ciclo}";
            if (!isset($esqAgg[$key])) {
                $esqAgg[$key] = [$semana, $var, $finca, $ciclo, $qty];
            } else {
                $esqAgg[$key][4] += $qty;
            }
            $totalEsq += $qty;
        }, ['Variedad', 'Color', 'Finca', 'Ciclo', 'Cantidad', 'Semana', 'Escenario', 'Flor']);

        if ($escenario === '') {
            $escenario = 'Modelo_' . $modeloId;
        }

        // 2. proy1.csv, proy2.csv, proy3.csv
        $prodAgg = []; // "semana|variedad|finca|nueva" => [semana, variedad, finca, nueva, cantidad]
        $totalProd = 0;
        foreach (['proy1.csv', 'proy2.csv', 'proy3.csv'] as $proyFile) {
            self::readCsv($filesMap[$proyFile], function (array $row, array $idx) use (&$prodAgg, &$variedades, &$allVars, &$totalProd) {
                $semStr = trim((string)($row[$idx['SemanaProducion']] ?? ''));
                $var = trim((string)($row[$idx['Variedad']] ?? ''));
                if ($semStr === '' || $var === '') {
                    return;
                }

                $semana = (int)$semStr;
                $finca = trim((string)($row[$idx['Finca']] ?? ''));
                $origen = trim((string)($row[$idx['Origen']] ?? ''));
                $nueva = ($origen !== 'Planeado') ? 1 : 0;
                $qty = self::parseIntQty($row[$idx['Cantidad']] ?? '0');

                $flor = trim((string)($row[$idx['Flor']] ?? ''));
                $color = trim((string)($row[$idx['Color']] ?? ''));
                if (!isset($variedades[$var])) {
                    $variedades[$var] = [$flor !== '' ? $flor : 'SIN FLOR', $color];
                }
                $allVars[$var] = true;

                $key = "{$semana}|{$var}|{$finca}|{$nueva}";
                if (!isset($prodAgg[$key])) {
                    $prodAgg[$key] = [$semana, $var, $finca, $nueva, $qty];
                } else {
                    $prodAgg[$key][4] += $qty;
                }
                $totalProd += $qty;
            }, ['SemanaProducion', 'Variedad', 'Color', 'Cantidad', 'Finca', 'Origen', 'Flor']);
        }

        // 3. guarde.csv (lectura por posición: 0 semana, 1 variedad, 2 finca, 3 nsg, 4 cantidad, 5 bajas, 6 pérdidas)
        $guaAgg = []; // "semana|variedad|finca|nsg" => [semana, variedad, finca, nsg, cantidad, perdidas, bajas]
        $totalGuarde = 0;
        $totalBajas = 0;
        $totalPerdidas = 0;
        self::readCsv($filesMap['guarde.csv'], function (array $row) use (&$guaAgg, &$allVars, &$totalGuarde, &$totalBajas, &$totalPerdidas) {
            $semStr = trim((string)($row[0] ?? ''));
            $var = trim((string)($row[1] ?? ''));
            if ($semStr === '' || $var === '') {
                return;
            }

            $semana = (int)$semStr;
            $finca = trim((string)($row[2] ?? ''));
            $nsg = trim((string)($row[3] ?? ''));
            $qty = self::parseIntQty($row[4] ?? '0');
            $bajas = self::parseIntQty($row[5] ?? '0');
            $perd = self::parseIntQty($row[6] ?? '0');

            $allVars[$var] = true;

            $key = "{$semana}|{$var}|{$finca}|{$nsg}";
            if (!isset($guaAgg[$key])) {
                $guaAgg[$key] = [$semana, $var, $finca, $nsg, $qty, $perd, $bajas];
            } else {
                $guaAgg[$key][4] += $qty;
                $guaAgg[$key][5] += $perd;
                $guaAgg[$key][6] += $bajas;
            }
            $totalGuarde += $qty;
            $totalBajas += $bajas;
            $totalPerdidas += $perd;
        });

        // 4. salvamento.csv
        $salRaw = [];
        $subsSet = [];
        self::readCsv($filesMap['salvamento.csv'], function (array $row, array $idx) use (&$salRaw, &$subsSet, &$allVars) {
            $col0 = trim((string)($row[0] ?? ''));
            if ($col0 === '') {
                return;
            }
            $semStr = trim((string)($row[$idx['Semana']] ?? ''));
            $var = trim((string)($row[$idx['Variedad']] ?? ''));
            if ($semStr === '' || $var === '') {
                return;
            }

            $semana = (int)$semStr;
            $sub = trim((string)($row[$idx['Submercado']] ?? ''));
            $qty = self::parseIntQty($row[$idx['Cantidad']] ?? '0');

            if ($sub !== '') {
                $subsSet[$sub] = true;
            }
            $allVars[$var] = true;
            $salRaw[] = [$semana, $var, $sub, $qty];
        }, ['Semana', 'Variedad', 'Submercado', 'Cantidad']);

        $subsList = array_keys($subsSet);
        sort($subsList, SORT_STRING);
        $defaultSub = $subsList[0] ?? 'SIN_SUBMERCADO';

        $salAgg = []; // "semana|variedad|submercado" => [semana, variedad, submercado, cantidad]
        $totalSalv = 0;
        foreach ($salRaw as [$semana, $var, $sub, $qty]) {
            $subFinal = $sub !== '' ? $sub : $defaultSub;
            $key = "{$semana}|{$var}|{$subFinal}";
            if (!isset($salAgg[$key])) {
                $salAgg[$key] = [$semana, $var, $subFinal, $qty];
            } else {
                $salAgg[$key][3] += $qty;
            }
            $totalSalv += $qty;
        }
        unset($salRaw);

        // Asegurar todas las variedades en el catálogo
        foreach (array_keys($allVars) as $v) {
            if (!isset($variedades[$v])) {
                $variedades[$v] = ['SIN FLOR', ''];
            }
        }

        // Inserción transaccional por lotes usando PDO
        $pdo = Database::getPdo();
        $pdo->beginTransaction();
        $prevAlias = null;
        $prevActivo = 1;
        try {
            // Conservar alias y estado activo si el modelo ya existía antes de reimportar
            $stmtPrev = $pdo->prepare('SELECT `alias`, COALESCE(`activo`, 1) AS `activo` FROM `tika_modelo` WHERE `id` = ?');
            $stmtPrev->execute([$modeloId]);
            $prevRow = $stmtPrev->fetch(PDO::FETCH_ASSOC);
            if ($prevRow) {
                $prevAlias = isset($prevRow['alias']) && trim((string)$prevRow['alias']) !== '' ? trim((string)$prevRow['alias']) : null;
                $prevActivo = (int)($prevRow['activo'] ?? 1);
            }

            // Reemplazar completamente los datos anteriores del modelo si ya existía
            foreach (['tika_esquejes', 'tika_produccion', 'tika_guarde', 'tika_salvamento'] as $childTable) {
                $stmtDelChild = $pdo->prepare("DELETE FROM `{$childTable}` WHERE `modelo_id` = ?");
                $stmtDelChild->execute([$modeloId]);
            }
            $stmtDel = $pdo->prepare('DELETE FROM `tika_modelo` WHERE `id` = ?');
            $stmtDel->execute([$modeloId]);

            $stmtMod = $pdo->prepare(
                'INSERT INTO `tika_modelo` (`id`, `escenario`, `alias`, `ruta`, `cargado_en`, `cargado_por`, `activo`) VALUES (?, ?, ?, ?, NOW(), ?, ?)'
            );
            $stmtMod->execute([$modeloId, $escenario, $prevAlias, $rutaOrigen, $cargadoPor, $prevActivo]);

            // Upsert tika_variedad por lotes
            $varRows = [];
            foreach ($variedades as $nombre => [$flor, $color]) {
                $varRows[] = [$nombre, $flor, $color];
            }
            self::batchInsert(
                $pdo,
                'tika_variedad',
                ['nombre', 'flor', 'color'],
                $varRows,
                500,
                'ON DUPLICATE KEY UPDATE `flor` = IF(VALUES(`flor`) <> "SIN FLOR", VALUES(`flor`), `flor`), `color` = IF(VALUES(`color`) <> "", VALUES(`color`), `color`)'
            );

            // Insert tika_esquejes
            $esqRows = [];
            foreach ($esqAgg as $r) {
                $esqRows[] = [$modeloId, $r[0], $r[1], $r[2], $r[3], $r[4]];
            }
            self::batchInsert($pdo, 'tika_esquejes', ['modelo_id', 'semana', 'variedad', 'finca', 'ciclo', 'cantidad'], $esqRows, 1000);
            unset($esqAgg, $esqRows);

            // Insert tika_produccion
            $prodRows = [];
            foreach ($prodAgg as $r) {
                $prodRows[] = [$modeloId, $r[0], $r[1], $r[2], $r[3], $r[4]];
            }
            self::batchInsert($pdo, 'tika_produccion', ['modelo_id', 'semana', 'variedad', 'finca', 'nueva', 'cantidad'], $prodRows, 1000);
            unset($prodAgg, $prodRows);

            // Insert tika_guarde
            $guaRows = [];
            foreach ($guaAgg as $r) {
                $guaRows[] = [$modeloId, $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6]];
            }
            self::batchInsert($pdo, 'tika_guarde', ['modelo_id', 'semana', 'variedad', 'finca', 'nsg', 'cantidad', 'perdidas', 'bajas'], $guaRows, 1000);
            unset($guaAgg, $guaRows);

            // Insert tika_salvamento
            $salRows = [];
            foreach ($salAgg as $r) {
                $salRows[] = [$modeloId, $r[0], $r[1], $r[2], $r[3]];
            }
            self::batchInsert($pdo, 'tika_salvamento', ['modelo_id', 'semana', 'variedad', 'submercado', 'cantidad'], $salRows, 1000);
            unset($salAgg, $salRows);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return [
            'id'         => $modeloId,
            'escenario'  => $escenario,
            'alias'      => $prevAlias ?? '',
            'ruta'       => $rutaOrigen,
            'totales'    => [
                'esquejes'   => $totalEsq,
                'produccion' => $totalProd,
                'guarde'     => $totalGuarde,
                'bajas'      => $totalBajas,
                'perdidas'   => $totalPerdidas,
                'salvamento' => $totalSalv,
            ],
        ];
    }

    /**
     * Lista todos los modelos cargados en BD con sus totales de validación y estado activo/inactivo.
     */
    public static function listarModelos(bool $conTotales = false, bool $soloActivos = false): array
    {
        self::ensureSchema();
        $pdo = Database::getPdo();
        $where = $soloActivos ? 'WHERE `activo` = 1' : '';

        if (!$conTotales) {
            $stmt = $pdo->query(
                "SELECT `id`, `escenario`, COALESCE(`alias`, '') AS `alias`, `ruta`, `cargado_en` AS `fecha`, `cargado_por`, COALESCE(`activo`, 1) AS `activo`
                 FROM `tika_modelo`
                 {$where}
                 ORDER BY `id` DESC"
            );
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $r['id'] = (int)$r['id'];
                $r['alias'] = trim((string)($r['alias'] ?? ''));
                $r['activo'] = (int)($r['activo'] ?? 1);
            }
            return $rows;
        }

        $whereMod = $soloActivos ? 'WHERE m.`activo` = 1' : '';
        $sql = "SELECT
                    m.`id`,
                    m.`escenario`,
                    COALESCE(m.`alias`, '') AS `alias`,
                    m.`ruta`,
                    m.`cargado_en` AS `fecha`,
                    m.`cargado_por`,
                    COALESCE(m.`activo`, 1) AS `activo`,
                    COALESCE(e.tot_esq, 0) AS `esquejes`,
                    COALESCE(p.tot_prod, 0) AS `produccion`,
                    COALESCE(g.tot_gua, 0) AS `guarde`,
                    COALESCE(s.tot_sal, 0) AS `salvamento`
                FROM `tika_modelo` m
                LEFT JOIN (SELECT `modelo_id`, SUM(`cantidad`) AS tot_esq FROM `tika_esquejes` GROUP BY `modelo_id`) e ON e.`modelo_id` = m.`id`
                LEFT JOIN (SELECT `modelo_id`, SUM(`cantidad`) AS tot_prod FROM `tika_produccion` GROUP BY `modelo_id`) p ON p.`modelo_id` = m.`id`
                LEFT JOIN (SELECT `modelo_id`, SUM(`cantidad`) AS tot_gua FROM `tika_guarde` GROUP BY `modelo_id`) g ON g.`modelo_id` = m.`id`
                LEFT JOIN (SELECT `modelo_id`, SUM(`cantidad`) AS tot_sal FROM `tika_salvamento` GROUP BY `modelo_id`) s ON s.`modelo_id` = m.`id`
                {$whereMod}
                ORDER BY m.`id` DESC";

        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['alias'] = trim((string)($r['alias'] ?? ''));
            $r['activo'] = (int)($r['activo'] ?? 1);
            $r['esquejes'] = (int)$r['esquejes'];
            $r['produccion'] = (int)$r['produccion'];
            $r['guarde'] = (int)$r['guarde'];
            $r['salvamento'] = (int)$r['salvamento'];
        }
        return $rows;
    }

    /**
     * Cambia el estado activo/inactivo de un modelo cargado en BD.
     */
    public static function cambiarEstadoModelo(int $modeloId, bool $activo): bool
    {
        if ($modeloId <= 0) {
            throw new RuntimeException('El ID del modelo debe ser un entero positivo.');
        }
        self::ensureSchema();
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('UPDATE `tika_modelo` SET `activo` = ? WHERE `id` = ?');
        $stmt->execute([$activo ? 1 : 0, $modeloId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Actualiza o limpia el alias corto personalizado de un modelo en BD.
     */
    public static function actualizarAliasModelo(int $modeloId, ?string $alias): string
    {
        if ($modeloId <= 0) {
            throw new RuntimeException('El ID del modelo debe ser un entero positivo.');
        }
        self::ensureSchema();
        $cleanAlias = trim((string)($alias ?? ''));
        if (function_exists('mb_substr')) {
            $cleanAlias = mb_substr($cleanAlias, 0, 50);
        } else {
            $cleanAlias = substr($cleanAlias, 0, 50);
        }
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('UPDATE `tika_modelo` SET `alias` = ? WHERE `id` = ?');
        $stmt->execute([$cleanAlias !== '' ? $cleanAlias : null, $modeloId]);
        return $cleanAlias;
    }

    /**
     * Elimina un modelo cargado en BD.
     */
    public static function eliminarModelo(int $modeloId): bool
    {
        self::ensureSchema();
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('DELETE FROM `tika_modelo` WHERE `id` = ?');
        $stmt->execute([$modeloId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Lista todos los grupos de demanda cargados en `tika_demanda` con totales y rango de semanas.
     *
     * @return array<int, array{grupo:string, filas:int, total:int, semana_min:int, semana_max:int}>
     */
    public static function listarGruposDemanda(): array
    {
        try {
            $pdo = Database::getPdo();
            $sql = 'SELECT
                        TRIM(`grupo_demanda`) AS `grupo`,
                        COUNT(*) AS `filas`,
                        COALESCE(SUM(`cantidad`), 0) AS `total`,
                        MIN(CAST(`semana` AS UNSIGNED)) AS `semana_min`,
                        MAX(CAST(`semana` AS UNSIGNED)) AS `semana_max`
                    FROM `tika_demanda`
                    WHERE `grupo_demanda` IS NOT NULL AND TRIM(`grupo_demanda`) <> ""
                    GROUP BY TRIM(`grupo_demanda`)';
            $stmt = $pdo->query($sql);
            if (!$stmt) {
                return [];
            }
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $out = [];
            foreach ($rows as $r) {
                $g = trim((string)($r['grupo'] ?? ''));
                if ($g === '') {
                    continue;
                }
                $out[] = [
                    'grupo'      => $g,
                    'filas'      => (int)($r['filas'] ?? 0),
                    'total'      => (int)($r['total'] ?? 0),
                    'semana_min' => (int)($r['semana_min'] ?? 0),
                    'semana_max' => (int)($r['semana_max'] ?? 0),
                ];
            }
            usort($out, static fn(array $a, array $b): int => ($b['semana_max'] <=> $a['semana_max']) ?: strnatcasecmp($b['grupo'], $a['grupo']));
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Escanea la carpeta de datos en red buscando archivos CSV de demanda de Tika.
     *
     * @return array<int, array{archivo:string, grupo:string, fecha:string, mtime:int}>
     */
    public static function listarArchivosDemandaRed(): array
    {
        $dataDir = self::getNetworkDataPath();
        if (!@is_dir($dataDir)) {
            return [];
        }

        $entries = @scandir($dataDir);
        if (!is_array($entries)) {
            return [];
        }

        $out = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (strtolower((string)pathinfo($entry, PATHINFO_EXTENSION)) !== 'csv') {
                continue;
            }
            $lower = strtolower($entry);
            if (strpos($lower, 'demanda') === false || $lower === 'compara_demandas.csv') {
                continue;
            }

            $fullPath = $dataDir . DIRECTORY_SEPARATOR . $entry;
            if (!@is_file($fullPath)) {
                continue;
            }

            // Inspeccionar encabezado y primera fila para confirmar que es un CSV de demanda Tika
            $fh = @fopen($fullPath, 'r');
            if ($fh === false) {
                continue;
            }
            $bom = fread($fh, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($fh);
            }
            $header = fgetcsv($fh);
            $firstRow = fgetcsv($fh);
            fclose($fh);

            if (!is_array($header) || empty($header)) {
                continue;
            }
            $headerClean = array_map(static fn($h) => trim((string)$h, " \t\n\r\0\x0B\""), $header);
            $idx = array_flip($headerClean);
            if (!isset($idx['Item Demanda']) || !isset($idx['Semana'])) {
                continue;
            }

            $grupoDetectado = '';
            if (is_array($firstRow) && isset($idx['Grupo de demanda'])) {
                $grupoDetectado = trim((string)($firstRow[$idx['Grupo de demanda']] ?? ''));
            }
            if ($grupoDetectado === '') {
                $grupoDetectado = (string)pathinfo($entry, PATHINFO_FILENAME);
            }

            $mtime = (int)(@filemtime($fullPath) ?: 0);
            $out[] = [
                'archivo' => $entry,
                'grupo'   => $grupoDetectado,
                'fecha'   => $mtime > 0 ? date('Y-m-d H:i', $mtime) : '',
                'mtime'   => $mtime,
            ];
        }

        usort($out, static fn(array $a, array $b): int => ($b['mtime'] <=> $a['mtime']) ?: strnatcasecmp($b['archivo'], $a['archivo']));
        return $out;
    }

    /**
     * Importa un archivo CSV de demanda ubicado en la carpeta de datos en red.
     *
     * @param string $fileName Nombre del archivo dentro de getNetworkDataPath()
     * @param string|null $grupoOverride Nombre opcional para forzar grupo_demanda
     * @return array<int, array{grupo:string, filas:int, total:int, semana_min:int, semana_max:int}>
     */
    public static function importDemandaFromNetwork(string $fileName, ?string $grupoOverride = null): array
    {
        $cleanName = basename(trim($fileName));
        if ($cleanName === '' || strtolower((string)pathinfo($cleanName, PATHINFO_EXTENSION)) !== 'csv') {
            throw new RuntimeException('Nombre de archivo CSV de demanda inválido.');
        }

        $fullPath = self::getNetworkDataPath() . DIRECTORY_SEPARATOR . $cleanName;
        if (!@is_file($fullPath)) {
            throw new RuntimeException("No se encontró el archivo de demanda en red: {$fullPath}");
        }

        return self::importDemandaFromFile($fullPath, $grupoOverride);
    }

    /**
     * Importa uno o varios grupos de demanda desde un archivo CSV exportado de Tika hacia `tika_demanda`.
     * Ignora la fila final de sumatoria/total y reemplaza transaccionalmente los registros previos del mismo grupo.
     *
     * @param string $filePath Ruta física del CSV
     * @param string|null $grupoOverride Si se especifica, sobrescribe la columna `Grupo de demanda`
     * @return array<int, array{grupo:string, filas:int, total:int, semana_min:int, semana_max:int}>
     */
    public static function importDemandaFromFile(string $filePath, ?string $grupoOverride = null): array
    {
        if (!is_file($filePath)) {
            throw new RuntimeException("No se encontró el archivo CSV de demanda: {$filePath}");
        }

        self::ensureSchema();

        $grupoForzado = $grupoOverride !== null ? trim($grupoOverride) : '';
        $rowsByGrupo = [];
        $statsByGrupo = [];
        $variedades = [];

        self::readCsv($filePath, function (array $row, array $idx) use ($grupoForzado, &$rowsByGrupo, &$statsByGrupo, &$variedades, $filePath) {
            $flor = trim((string)($row[$idx['Flor']] ?? ''));
            $item = trim((string)($row[$idx['Item Demanda']] ?? ''));
            $semana = trim((string)($row[$idx['Semana']] ?? ''));

            // Omitir filas vacías o la última fila de totales que exporta Tika sin Flor/Item/Semana
            if ($flor === '' || $item === '' || $semana === '') {
                return;
            }

            $grupo = $grupoForzado !== ''
                ? $grupoForzado
                : (isset($idx['Grupo de demanda']) ? trim((string)($row[$idx['Grupo de demanda']] ?? '')) : '');

            if ($grupo === '') {
                $grupo = (string)pathinfo($filePath, PATHINFO_FILENAME);
            }

            $color = isset($idx['Color']) ? trim((string)($row[$idx['Color']] ?? '')) : '';
            $tipo = isset($idx['Tipo']) ? trim((string)($row[$idx['Tipo']] ?? '')) : 'TALLOS';
            if ($tipo === '') {
                $tipo = 'TALLOS';
            }
            $mercado = isset($idx['Mercado']) ? trim((string)($row[$idx['Mercado']] ?? '')) : '';
            $submercado = isset($idx['Submercado']) ? trim((string)($row[$idx['Submercado']] ?? '')) : '';
            $semEnraiz = isset($idx['Semana enraizamiento']) ? trim((string)($row[$idx['Semana enraizamiento']] ?? '')) : $semana;
            if ($semEnraiz === '') {
                $semEnraiz = $semana;
            }

            $fechaRaw = isset($idx['Fecha']) ? trim((string)($row[$idx['Fecha']] ?? '')) : '';
            $fecha = null;
            if ($fechaRaw !== '') {
                $fecha = strlen($fechaRaw) === 10 ? ($fechaRaw . ' 00:00:00') : $fechaRaw;
            }

            $colCant = $idx['Cantidad'] ?? ($idx['Tallos'] ?? null);
            if ($colCant === null) {
                throw new RuntimeException("El archivo CSV de demanda no contiene la columna 'Cantidad' ni 'Tallos'.");
            }
            $cantidad = self::parseIntQty($row[$colCant] ?? '0');

            $colCantEnr = $idx['Cantidad para enraizar'] ?? $colCant;
            $cantidadEnr = self::parseIntQty($row[$colCantEnr] ?? (string)$cantidad);

            $precioRaw = isset($idx['Precio']) ? str_replace(',', '.', trim((string)($row[$idx['Precio']] ?? '0'))) : '0';
            $precio = is_numeric($precioRaw) ? (float)$precioRaw : 0.0;

            if (!isset($variedades[$item])) {
                $variedades[$item] = [$flor, $color];
            }

            $rowsByGrupo[$grupo][] = [
                $flor,
                $color,
                $item,
                $tipo,
                $mercado,
                $submercado,
                $semana,
                $semEnraiz,
                $fecha,
                $cantidad,
                $cantidadEnr,
                $precio,
                $grupo,
            ];

            $semInt = (int)$semana;
            if (!isset($statsByGrupo[$grupo])) {
                $statsByGrupo[$grupo] = [
                    'grupo'      => $grupo,
                    'filas'      => 0,
                    'total'      => 0,
                    'semana_min' => $semInt > 0 ? $semInt : PHP_INT_MAX,
                    'semana_max' => $semInt > 0 ? $semInt : 0,
                ];
            }
            $statsByGrupo[$grupo]['filas']++;
            $statsByGrupo[$grupo]['total'] += $cantidad;
            if ($semInt > 0) {
                if ($semInt < $statsByGrupo[$grupo]['semana_min']) {
                    $statsByGrupo[$grupo]['semana_min'] = $semInt;
                }
                if ($semInt > $statsByGrupo[$grupo]['semana_max']) {
                    $statsByGrupo[$grupo]['semana_max'] = $semInt;
                }
            }
        }, ['Flor', 'Item Demanda', 'Semana']);

        if (empty($rowsByGrupo)) {
            throw new RuntimeException('No se encontraron filas válidas de demanda en el archivo CSV.');
        }

        $pdo = Database::getPdo();
        $pdo->beginTransaction();
        try {
            $columns = [
                'flor',
                'color',
                'item_demanda',
                'tipo',
                'mercado',
                'submercado',
                'semana',
                'semana_enraizamiento',
                'fecha',
                'cantidad',
                'cantidad_enraizar',
                'precio',
                'grupo_demanda',
            ];

            $stmtDel = $pdo->prepare('DELETE FROM `tika_demanda` WHERE `grupo_demanda` = ?');
            foreach ($rowsByGrupo as $grupo => $rows) {
                $stmtDel->execute([$grupo]);
                self::batchInsert($pdo, 'tika_demanda', $columns, $rows, 1000);
            }

            if (!empty($variedades)) {
                $varRows = [];
                foreach ($variedades as $nombre => [$flor, $color]) {
                    $varRows[] = [$nombre, $flor !== '' ? $flor : 'SIN FLOR', $color];
                }
                self::batchInsert(
                    $pdo,
                    'tika_variedad',
                    ['nombre', 'flor', 'color'],
                    $varRows,
                    500,
                    'ON DUPLICATE KEY UPDATE `flor` = IF(VALUES(`flor`) <> "SIN FLOR", VALUES(`flor`), `flor`), `color` = IF(VALUES(`color`) <> "", VALUES(`color`), `color`)'
                );
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        foreach ($statsByGrupo as &$st) {
            if ($st['semana_min'] === PHP_INT_MAX) {
                $st['semana_min'] = 0;
            }
        }

        return array_values($statsByGrupo);
    }

    /**
     * Construye la estructura exacta DATOS para el frontend del comparador Tika,
     * incluyendo la serie de Demanda (`tika_demanda`) para comparar contra Producción y Salvamento.
     *
     * @param int[] $modeloIds
     * @param string|null $grupoDemanda
     * @return array{generado:string, infoVar:array<string,array{0:string,1:string}>, modelos:array, demanda:array}
     */
    public static function obtenerDatosComparador(
        array $modeloIds,
        ?string $grupoDemanda = null
    ): array {
        self::ensureSchema();
        $pdo = Database::getPdo();

        $grupoDemanda = trim((string)($grupoDemanda ?? ''));
        if ($grupoDemanda === '') {
            $gruposDisp = self::listarGruposDemanda();
            $grupoDemanda = !empty($gruposDisp) ? $gruposDisp[0]['grupo'] : self::DEFAULT_GRUPO_DEMANDA;
        }

        $cleanIds = [];
        foreach ($modeloIds as $id) {
            $val = filter_var($id, FILTER_VALIDATE_INT);
            if ($val !== false && $val > 0 && !in_array($val, $cleanIds, true)) {
                $cleanIds[] = $val;
            }
        }

        if (empty($cleanIds)) {
            return [
                'generado' => date('Y-m-d H:i'),
                'infoVar'  => (object)[],
                'modelos'  => [],
                'demanda'  => [
                    'grupo' => $grupoDemanda,
                    'vars'  => [],
                    'rows'  => [],
                ],
            ];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmtMod = $pdo->prepare("SELECT `id`, `escenario`, COALESCE(`alias`, '') AS `alias`, `cargado_en` FROM `tika_modelo` WHERE `id` IN ({$placeholders})");
        $stmtMod->execute($cleanIds);
        $modMap = [];
        while ($row = $stmtMod->fetch(PDO::FETCH_ASSOC)) {
            $modMap[(int)$row['id']] = $row;
        }

        $stmtEsq = $pdo->prepare(
            "SELECT `semana`, `variedad`, `finca`, `ciclo`, `cantidad`
             FROM `tika_esquejes`
             WHERE `modelo_id` = ?
             ORDER BY `semana` ASC, `variedad` ASC, `finca` ASC, `ciclo` ASC"
        );
        $stmtProd = $pdo->prepare(
            "SELECT `semana`, `variedad`, `finca`, `nueva`, `cantidad`
             FROM `tika_produccion`
             WHERE `modelo_id` = ?
             ORDER BY `semana` ASC, `variedad` ASC, `finca` ASC, `nueva` ASC"
        );
        $stmtGua = $pdo->prepare(
            "SELECT `semana`, `variedad`, `finca`, `nsg`, `cantidad`, `perdidas`, `bajas`
             FROM `tika_guarde`
             WHERE `modelo_id` = ?
             ORDER BY `semana` ASC, `variedad` ASC, `finca` ASC, `nsg` ASC"
        );
        $stmtSal = $pdo->prepare(
            "SELECT `semana`, `variedad`, `submercado`, `cantidad`
             FROM `tika_salvamento`
             WHERE `modelo_id` = ?
             ORDER BY `semana` ASC, `variedad` ASC, `submercado` ASC"
        );

        $allRequestedVars = [];
        $modelosOut = [];

        foreach ($cleanIds as $mId) {
            if (!isset($modMap[$mId])) {
                continue;
            }
            $modInfo = $modMap[$mId];

            $stmtEsq->execute([$mId]);
            $esqDb = $stmtEsq->fetchAll(PDO::FETCH_NUM);

            $stmtProd->execute([$mId]);
            $prodDb = $stmtProd->fetchAll(PDO::FETCH_NUM);

            $stmtGua->execute([$mId]);
            $guaDb = $stmtGua->fetchAll(PDO::FETCH_NUM);

            $stmtSal->execute([$mId]);
            $salDb = $stmtSal->fetchAll(PDO::FETCH_NUM);

            $varsSet = [];
            $fincasSet = [];
            $subsSet = [];
            $nsgSet = [];

            foreach ($esqDb as $r) {
                $varsSet[$r[1]] = true;
                $fincasSet[$r[2]] = true;
            }
            foreach ($prodDb as $r) {
                $varsSet[$r[1]] = true;
                $fincasSet[$r[2]] = true;
            }
            foreach ($guaDb as $r) {
                $varsSet[$r[1]] = true;
                $fincasSet[$r[2]] = true;
                $nsgSet[$r[3]] = true;
            }
            foreach ($salDb as $r) {
                $varsSet[$r[1]] = true;
                $subsSet[$r[2]] = true;
            }

            $vars = array_keys($varsSet);
            sort($vars, SORT_STRING);
            foreach ($vars as $v) {
                $allRequestedVars[$v] = true;
            }

            $fincas = array_keys($fincasSet);
            sort($fincas, SORT_STRING);

            $subs = array_keys($subsSet);
            sort($subs, SORT_STRING);

            $nsg = array_keys($nsgSet);
            sort($nsg, SORT_STRING);

            $iVar = array_flip($vars);
            $iFinca = array_flip($fincas);
            $iSub = array_flip($subs);
            $iNsg = array_flip($nsg);

            $esqRows = [];
            foreach ($esqDb as $r) {
                $esqRows[] = [(int)$r[0], $iVar[$r[1]], $iFinca[$r[2]], (int)$r[3], (int)$r[4]];
            }
            unset($esqDb);

            $prodRows = [];
            foreach ($prodDb as $r) {
                $prodRows[] = [(int)$r[0], $iVar[$r[1]], $iFinca[$r[2]], (int)$r[3], (int)$r[4]];
            }
            unset($prodDb);

            $guaRows = [];
            foreach ($guaDb as $r) {
                $guaRows[] = [(int)$r[0], $iVar[$r[1]], $iFinca[$r[2]], $iNsg[$r[3]], (int)$r[4], (int)$r[5], (int)($r[6] ?? 0)];
            }
            unset($guaDb);

            $salRows = [];
            foreach ($salDb as $r) {
                $salRows[] = [(int)$r[0], $iVar[$r[1]], $iSub[$r[2]], (int)$r[3]];
            }
            unset($salDb);

            $modelosOut[] = [
                'id'        => (string)$mId,
                'escenario' => (string)$modInfo['escenario'],
                'alias'     => trim((string)($modInfo['alias'] ?? '')),
                'vars'      => $vars,
                'fincas'    => $fincas,
                'subs'      => $subs,
                'nsg'       => $nsg,
                'esq'       => $esqRows,
                'prod'      => $prodRows,
                'guarde'    => $guaRows,
                'salv'      => $salRows,
            ];
        }

        // Consultar demanda (informes.tika_demanda) para comparar contra producción y salvamento
        $demVarsSet = [];
        $demVarsInfo = [];
        $demAgg = [];

        try {
            $stmtDem = $pdo->prepare(
                "SELECT
                    `flor`,
                    `color`,
                    `item_demanda` AS `variedad`,
                    `semana`,
                    SUM(`cantidad`) AS `cantidad`
                 FROM `tika_demanda`
                 WHERE `grupo_demanda` = ?
                 GROUP BY `flor`, `color`, `item_demanda`, `semana`
                 ORDER BY CAST(`semana` AS UNSIGNED) ASC, `item_demanda` ASC"
            );
            $stmtDem->execute([$grupoDemanda]);
            while ($dr = $stmtDem->fetch(PDO::FETCH_ASSOC)) {
                $var = trim((string)($dr['variedad'] ?? ''));
                $semInt = (int)trim((string)($dr['semana'] ?? '0'));
                if ($var === '' || $semInt <= 0) {
                    continue;
                }
                $qty = (int)($dr['cantidad'] ?? 0);
                $flor = trim((string)($dr['flor'] ?? ''));
                $color = trim((string)($dr['color'] ?? ''));

                $demVarsSet[$var] = true;
                $allRequestedVars[$var] = true;
                if (!isset($demVarsInfo[$var]) && $flor !== '') {
                    $demVarsInfo[$var] = [$flor, $color];
                }

                $key = "{$semInt}|{$var}";
                if (!isset($demAgg[$key])) {
                    $demAgg[$key] = [$semInt, $var, $qty];
                } else {
                    $demAgg[$key][2] += $qty;
                }
            }
        } catch (\Throwable $e) {
            // Si la tabla tika_demanda no existe o falla en un entorno de prueba, continuar sin bloquear
        }

        $demVars = array_keys($demVarsSet);
        sort($demVars, SORT_STRING);
        $iDemVar = array_flip($demVars);
        $demRows = [];
        foreach ($demAgg as [$semInt, $var, $qty]) {
            $demRows[] = [$semInt, $iDemVar[$var], $qty];
        }
        unset($demAgg);

        $infoVar = [];
        if (!empty($allRequestedVars)) {
            $varNames = array_keys($allRequestedVars);
            sort($varNames, SORT_STRING);
            foreach (array_chunk($varNames, 500) as $chunk) {
                $ph = implode(',', array_fill(0, count($chunk), '?'));
                $stmtVar = $pdo->prepare("SELECT `nombre`, `flor`, `color` FROM `tika_variedad` WHERE `nombre` IN ({$ph})");
                $stmtVar->execute($chunk);
                while ($vr = $stmtVar->fetch(PDO::FETCH_ASSOC)) {
                    $flor = trim((string)$vr['flor']);
                    if ($flor !== '' && $flor !== 'SIN FLOR') {
                        $infoVar[$vr['nombre']] = [$flor, (string)$vr['color']];
                    }
                }
            }
            // Completar infoVar con flor y color provenientes de tika_demanda cuando falten en tika_variedad
            foreach ($demVarsInfo as $vName => [$dFlor, $dColor]) {
                if (!isset($infoVar[$vName])) {
                    $infoVar[$vName] = [$dFlor, $dColor];
                } elseif ($infoVar[$vName][1] === '' && $dColor !== '') {
                    $infoVar[$vName][1] = $dColor;
                }
            }
            ksort($infoVar, SORT_STRING);
        }

        return [
            'generado' => date('Y-m-d H:i'),
            'infoVar'  => !empty($infoVar) ? $infoVar : (object)[],
            'modelos'  => $modelosOut,
            'demanda'  => [
                'grupo' => $grupoDemanda,
                'vars'  => $demVars,
                'rows'  => $demRows,
            ],
        ];
    }

    /**
     * Lee un archivo CSV de forma eficiente en streaming, manejando BOM UTF-8.
     *
     * @param string $filePath
     * @param callable $onRow function(array $row, array $headerIndex): void
     * @param string[] $requiredHeaders
     */
    private static function readCsv(string $filePath, callable $onRow, array $requiredHeaders = []): void
    {
        $handle = @fopen($filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException("No se pudo abrir el archivo CSV: {$filePath}");
        }

        try {
            // Avanzar puntero si el archivo inicia con BOM UTF-8 (\xEF\xBB\xBF)
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $header = fgetcsv($handle);
            if ($header === false || empty($header)) {
                throw new RuntimeException("El archivo CSV está vacío: " . basename($filePath));
            }

            // Limpiar posibles comillas residuales o espacios en encabezados
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
            $header = array_map(static fn($h) => trim((string)$h, " \t\n\r\0\x0B\""), $header);
            $idx = array_flip($header);

            foreach ($requiredHeaders as $reqCol) {
                if (!isset($idx[$reqCol])) {
                    throw new RuntimeException(
                        sprintf("No se encontró la columna '%s' en %s", $reqCol, basename($filePath))
                    );
                }
            }

            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) <= 1 && trim((string)($row[0] ?? '')) === '') {
                    continue;
                }
                $onRow($row, $idx);
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * Inserta múltiples registros por lotes dentro de una transacción PDO activa.
     */
    private static function batchInsert(
        PDO $pdo,
        string $table,
        array $columns,
        array $rows,
        int $chunkSize = 1000,
        string $onDuplicateClause = ''
    ): void {
        if (empty($rows)) {
            return;
        }

        $colList = implode(', ', array_map(static fn($c) => "`{$c}`", $columns));
        $rowPlaceholder = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';

        foreach (array_chunk($rows, $chunkSize) as $chunk) {
            $placeholders = implode(', ', array_fill(0, count($chunk), $rowPlaceholder));
            $sql = "INSERT INTO `{$table}` ({$colList}) VALUES {$placeholders}";
            if ($onDuplicateClause !== '') {
                $sql .= ' ' . $onDuplicateClause;
            }
            $params = [];
            foreach ($chunk as $r) {
                foreach ($r as $val) {
                    $params[] = $val;
                }
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
        }
    }
}
