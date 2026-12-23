<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;
use PDO;
use RuntimeException;

/**
 * Modelo del módulo de Demandas por Variedad Tika (Histórico 3 años, Pivote,
 * Comparativo entre Grupos/Años y Catálogo con identificación de Año y Período).
 */
class DemandaTika
{
    public const RESUMEN_POR_DEFECTO = 'mercado';

    /** Cuántas semanas hacia adelante desde la semana actual cubre el rango por defecto. */
    public const SEMANAS_ADELANTE_POR_DEFECTO = 52;

    private static bool $schemaEnsured = false;

    /**
     * Mapa en memoria de `item_demanda` (o nombre variedad) => ['flor' => 'CLA'|'CM0', 'color' => 'A - BLANCO', ...]
     * @var array<string, array{flor:string, color:string}>|null
     */
    private static ?array $variedadesMap = null;

    /**
     * Cache en memoria del catálogo durante la petición actual.
     * @var array<int, array<string, mixed>>|null
     */
    private static ?array $catalogoCache = null;

    /**
     * Asegura que exista la tabla `tika_demanda_catalogo` con columnas de resumen precalculadas,
     * los índices de `tika_demanda` y sincroniza cualquier `grupo_demanda` nuevo.
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaEnsured) {
            return;
        }

        try {
            $pdo = Database::getPdo();

            $pdo->exec("CREATE TABLE IF NOT EXISTS `tika_demanda_catalogo` (
                `grupo_demanda` VARCHAR(150) NOT NULL,
                `anio` INT NOT NULL DEFAULT 0,
                `periodo` VARCHAR(50) NOT NULL DEFAULT '',
                `alias` VARCHAR(150) DEFAULT NULL,
                `descripcion` VARCHAR(500) DEFAULT NULL,
                `archivo_origen` VARCHAR(255) DEFAULT NULL,
                `oficial` TINYINT(1) NOT NULL DEFAULT 0,
                `activo` TINYINT(1) NOT NULL DEFAULT 1,
                `filas` INT NOT NULL DEFAULT 0,
                `variedades` INT NOT NULL DEFAULT 0,
                `total_semanas` INT NOT NULL DEFAULT 0,
                `total_tallos` BIGINT NOT NULL DEFAULT 0,
                `semana_min` VARCHAR(10) NOT NULL DEFAULT '',
                `semana_max` VARCHAR(10) NOT NULL DEFAULT '',
                `anios_datos` VARCHAR(100) NOT NULL DEFAULT '',
                `actualizado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                `actualizado_por` VARCHAR(100) DEFAULT NULL,
                PRIMARY KEY (`grupo_demanda`),
                KEY `idx_tdc_anio_periodo` (`anio`, `periodo`)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1");

            // Asegurar columnas de métricas en instalaciones previas de tika_demanda_catalogo
            $colCheck = $pdo->query("SHOW COLUMNS FROM `tika_demanda_catalogo` LIKE 'filas'");
            if ($colCheck && $colCheck->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `tika_demanda_catalogo`
                    ADD COLUMN `filas` INT NOT NULL DEFAULT 0 AFTER `activo`,
                    ADD COLUMN `variedades` INT NOT NULL DEFAULT 0 AFTER `filas`,
                    ADD COLUMN `total_semanas` INT NOT NULL DEFAULT 0 AFTER `variedades`,
                    ADD COLUMN `total_tallos` BIGINT NOT NULL DEFAULT 0 AFTER `total_semanas`,
                    ADD COLUMN `semana_min` VARCHAR(10) NOT NULL DEFAULT '' AFTER `total_tallos`,
                    ADD COLUMN `semana_max` VARCHAR(10) NOT NULL DEFAULT '' AFTER `semana_min`,
                    ADD COLUMN `anios_datos` VARCHAR(100) NOT NULL DEFAULT '' AFTER `semana_max`");
            }

            // Asegurar índices por prefijo en tika_demanda
            $idxStmt = $pdo->query("SHOW INDEX FROM `tika_demanda` WHERE Key_name = 'idx_td_grupo_sem'");
            if ($idxStmt && $idxStmt->rowCount() === 0) {
                @$pdo->exec("ALTER TABLE `tika_demanda`
                    ADD INDEX `idx_td_grupo_sem` (`grupo_demanda`(80), `semana`(10)),
                    ADD INDEX `idx_td_item` (`item_demanda`(80))");
            }

            self::$schemaEnsured = true;
            self::syncCatalogo($pdo);
        } catch (\Throwable $e) {
            self::$schemaEnsured = true;
        }
    }

    /**
     * Sincroniza únicamente los grupos de `tika_demanda` que no estén aún en `tika_demanda_catalogo`
     * o que tengan `filas = 0`.
     */
    public static function syncCatalogo(?PDO $pdo = null, ?string $forzarGrupo = null): void
    {
        $pdo = $pdo ?? Database::getPdo();

        if ($forzarGrupo !== null && $forzarGrupo !== '') {
            $pendientes = [$forzarGrupo];
        } else {
            // Obtener grupos existentes en catálogo con estadísticas ya calculadas
            $catExistentes = [];
            $stmtCat = $pdo->query("SELECT `grupo_demanda`, `filas` FROM `tika_demanda_catalogo`");
            if ($stmtCat) {
                foreach ($stmtCat->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $catExistentes[$r['grupo_demanda']] = (int)$r['filas'];
                }
            }

            // Loose index scan rápido sobre idx_td_grupo_sem
            $stmtGrupos = $pdo->query("SELECT DISTINCT `grupo_demanda` FROM `tika_demanda` WHERE `grupo_demanda` IS NOT NULL AND `grupo_demanda` <> ''");
            $gruposBd = $stmtGrupos ? $stmtGrupos->fetchAll(PDO::FETCH_COLUMN) : [];

            // Eliminar del catálogo grupos que ya no existan en tika_demanda
            $gruposBdMap = array_flip(array_map('trim', $gruposBd));
            foreach ($catExistentes as $gCat => $_filas) {
                if (!isset($gruposBdMap[$gCat])) {
                    $del = $pdo->prepare("DELETE FROM `tika_demanda_catalogo` WHERE `grupo_demanda` = ?");
                    $del->execute([$gCat]);
                }
            }

            $pendientes = [];
            foreach ($gruposBd as $gRaw) {
                $g = trim((string)$gRaw);
                if ($g !== '' && (!isset($catExistentes[$g]) || $catExistentes[$g] <= 0)) {
                    $pendientes[] = $g;
                }
            }
        }

        if (empty($pendientes)) {
            return;
        }

        $stmtStats = $pdo->prepare("SELECT
                COUNT(*) AS filas,
                COUNT(DISTINCT item_demanda) AS variedades,
                COUNT(DISTINCT semana) AS total_semanas,
                COALESCE(SUM(cantidad), 0) AS total_tallos,
                MIN(semana) AS semana_min,
                MAX(semana) AS semana_max
            FROM `tika_demanda`
            WHERE `grupo_demanda` = ?");

        $stmtAnios = $pdo->prepare("SELECT DISTINCT SUBSTRING(TRIM(semana), 1, 2) AS yy
            FROM `tika_demanda`
            WHERE `grupo_demanda` = ? AND LENGTH(TRIM(semana)) >= 4");

        $stmtUpsert = $pdo->prepare("INSERT INTO `tika_demanda_catalogo`
            (`grupo_demanda`, `anio`, `periodo`, `alias`, `descripcion`, `oficial`, `activo`,
             `filas`, `variedades`, `total_semanas`, `total_tallos`, `semana_min`, `semana_max`, `anios_datos`)
            VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `filas` = VALUES(`filas`),
                `variedades` = VALUES(`variedades`),
                `total_semanas` = VALUES(`total_semanas`),
                `total_tallos` = VALUES(`total_tallos`),
                `semana_min` = VALUES(`semana_min`),
                `semana_max` = VALUES(`semana_max`),
                `anios_datos` = VALUES(`anios_datos`),
                `anio` = IF(`anio` > 0, `anio`, VALUES(`anio`)),
                `periodo` = IF(`periodo` <> '', `periodo`, VALUES(`periodo`)),
                `alias` = IF(`alias` IS NOT NULL AND `alias` <> '', `alias`, VALUES(`alias`))");

        foreach ($pendientes as $g) {
            $stmtStats->execute([$g]);
            $st = $stmtStats->fetch(PDO::FETCH_ASSOC);
            if (!$st || (int)$st['filas'] === 0) {
                continue;
            }

            $stmtAnios->execute([$g]);
            $yys = $stmtAnios->fetchAll(PDO::FETCH_COLUMN);
            $aniosArr = [];
            foreach ($yys as $yy) {
                if (ctype_digit((string)$yy)) {
                    $aniosArr[] = 2000 + (int)$yy;
                }
            }
            sort($aniosArr, SORT_NUMERIC);
            $aniosStr = implode(',', array_unique($aniosArr));

            $semMin = (string)($st['semana_min'] ?? '');
            $semMax = (string)($st['semana_max'] ?? '');
            $meta = self::inferirMetadatosGrupo($g, $semMin, $semMax);

            $stmtUpsert->execute([
                $g,
                $meta['anio'],
                $meta['periodo'],
                $meta['alias'],
                $meta['descripcion'],
                $meta['oficial'],
                (int)$st['filas'],
                (int)$st['variedades'],
                (int)$st['total_semanas'],
                (int)round((float)$st['total_tallos']),
                $semMin,
                $semMax,
                $aniosStr,
            ]);
        }

        self::$catalogoCache = null;
    }

    /**
     * Carga el mapa ligero (470 filas) de `ld_variedades` + `ld_colores` en memoria.
     *
     * @return array<string, array{flor:string, color:string}>
     */
    private static function getVariedadesMap(): array
    {
        if (self::$variedadesMap !== null) {
            return self::$variedadesMap;
        }

        self::$variedadesMap = [];
        try {
            $pdo = Database::getPdo();
            $sql = "SELECT
                        UPPER(TRIM(v.nombre)) AS nombre_norm,
                        TRIM(v.codflor) AS flor,
                        COALESCE(NULLIF(TRIM(c.orden), ''), NULLIF(TRIM(c.nombre), ''), 'E - NOVEDAD') AS color
                    FROM ld_variedades v
                    LEFT JOIN ld_colores c ON c.codigo = v.codgcol";
            $stmt = $pdo->query($sql);
            if ($stmt) {
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $nom = (string)$r['nombre_norm'];
                    if ($nom === '') {
                        continue;
                    }
                    $info = [
                        'flor'  => $r['flor'] !== '' ? (string)$r['flor'] : 'CLA',
                        'color' => (string)$r['color'],
                    ];
                    self::$variedadesMap[$nom] = $info;
                    self::$variedadesMap[str_replace(' ', '_', $nom)] = $info;
                }
            }
        } catch (\Throwable $e) {
            // Fallback vacío si ocurre error
        }

        return self::$variedadesMap;
    }

    /**
     * Resuelve Flor (`CLA` / `CM0`) y Color ordenado (`A - BLANCO`, etc.) para un `item_demanda`.
     *
     * @return array{0:string, 1:string} [flor, color]
     */
    private static function resolverFlorColor(string $item, string $rawFlor = '', string $rawColor = ''): array
    {
        $map = self::getVariedadesMap();
        $key = strtoupper(trim($item));
        if (isset($map[$key])) {
            return [$map[$key]['flor'], $map[$key]['color']];
        }
        $keySpace = str_replace('_', ' ', $key);
        if (isset($map[$keySpace])) {
            return [$map[$keySpace]['flor'], $map[$keySpace]['color']];
        }

        $uf = strtoupper(trim($rawFlor));
        $flor = ($uf === 'CM0' || strpos($uf, 'MINI') !== false || strpos($key, 'MINI') === 0) ? 'CM0' : 'CLA';
        $color = trim($rawColor) !== '' ? trim($rawColor) : 'E - NOVEDAD';
        return [$flor, $color];
    }

    /**
     * Infiere Año, Período, Alias y Descripción a partir del código de grupo y rango de semanas.
     *
     * @return array{anio:int, periodo:string, alias:string, descripcion:string, oficial:int}
     */
    public static function inferirMetadatosGrupo(string $grupo, string $semMin = '', string $semMax = ''): array
    {
        $upper = strtoupper(trim($grupo));
        $anio = 0;
        $periodo = 'Anual';
        $alias = $grupo;
        $descripcion = '';
        $oficial = 0;

        if ($upper === 'JUN24') {
            return [
                'anio'        => 2024,
                'periodo'     => 'S1-S2',
                'alias'       => 'Demanda Junio 2024',
                'descripcion' => 'Demanda histórica elaborada en junio 2024 (semanas 2401-2752)',
                'oficial'     => 1,
            ];
        }
        if ($upper === 'ABR25') {
            return [
                'anio'        => 2025,
                'periodo'     => 'S1',
                'alias'       => 'Demanda Abril 2025 (1S)',
                'descripcion' => 'Demanda histórica elaborada en abril 2025 (1er semestre 2025)',
                'oficial'     => 0,
            ];
        }
        if ($upper === 'SEP25') {
            return [
                'anio'        => 2025,
                'periodo'     => 'S2',
                'alias'       => 'Demanda Septiembre 2025 (2S)',
                'descripcion' => 'Demanda histórica elaborada en septiembre 2025 (2do semestre 2025)',
                'oficial'     => 1,
            ];
        }
        if ($upper === 'DEMANDA_PT') {
            return [
                'anio'        => 2025,
                'periodo'     => 'S1-S2',
                'alias'       => 'Demanda Presupuesto 2025 (PT)',
                'descripcion' => 'Demanda de presupuesto Tika 2025 (2516-2626)',
                'oficial'     => 0,
            ];
        }
        if (preg_match('/^DEMANDA_26V(\d+)$/i', $grupo, $m)) {
            $ver = $m[1];
            return [
                'anio'        => 2025,
                'periodo'     => 'Cierre / Pto 2026',
                'alias'       => "Demanda 2026 v{$ver}",
                'descripcion' => "Revisión v{$ver} de la demanda para el ciclo 2025-2026",
                'oficial'     => $ver === '6' ? 1 : 0,
            ];
        }
        if (strpos($upper, 'JUN24-2526_ABR24-2653_SEP25-2752') !== false) {
            preg_match('/_V(\d+)$/i', $grupo, $vm);
            $ver = $vm[1] ?? '5';
            return [
                'anio'        => 2026,
                'periodo'     => 'S1',
                'alias'       => "Consolidado 3 Períodos v{$ver} (2026-S1)",
                'descripcion' => 'Demanda empalmada por períodos (JUN24 hasta 2526, ABR25 hasta 2653, SEP25 hasta 2752)',
                'oficial'     => 0,
            ];
        }
        if (preg_match('/^DEMANDA_27-28(?:V(\d+))?(?:_(S1S2|S1|S2))?$/i', $grupo, $m)) {
            $ver = isset($m[1]) && $m[1] !== '' ? 'v' . $m[1] : 'v1';
            $sub = isset($m[2]) && $m[2] !== '' ? strtoupper($m[2]) : '';
            $per = $sub === 'S1S2' ? 'S1-S2' : ($sub !== '' ? $sub : 'S2');
            $esV8 = ($ver === 'v8');
            return [
                'anio'        => 2026,
                'periodo'     => $per,
                'alias'       => "Demanda 27-28 {$ver}" . ($sub ? " ({$sub})" : ''),
                'descripcion' => "Planeación de demanda 2026-2028 versión {$ver}" . ($sub ? " con apertura {$sub}" : ''),
                'oficial'     => $esV8 ? 1 : 0,
            ];
        }

        if (preg_match('/(202[3-9])/', $grupo, $m)) {
            $anio = (int)$m[1];
        } elseif (preg_match('/(?:^|[^0-9])(2[3-9])(?:[^0-9]|$)/', $grupo, $m)) {
            $anio = 2000 + (int)$m[1];
        } elseif (preg_match('/^(\d{2})\d{2}$/', $semMin, $m)) {
            $anio = 2000 + (int)$m[1];
        } else {
            $anio = (int)date('Y');
        }

        if (stripos($grupo, 'S1S2') !== false || stripos($grupo, 'S1-S2') !== false) {
            $periodo = 'S1-S2';
        } elseif (stripos($grupo, 'S1') !== false || stripos($grupo, '1S') !== false) {
            $periodo = 'S1';
        } elseif (stripos($grupo, 'S2') !== false || stripos($grupo, '2S') !== false) {
            $periodo = 'S2';
        } else {
            $periodo = 'S1-S2';
        }

        return [
            'anio'        => $anio,
            'periodo'     => $periodo,
            'alias'       => $alias,
            'descripcion' => $descripcion,
            'oficial'     => $oficial,
        ];
    }

    /**
     * Devuelve el catálogo de grupos de demanda desde `tika_demanda_catalogo` (lectura instantánea).
     */
    public static function getCatalogoDemandas(bool $soloActivos = false): array
    {
        self::ensureSchema();

        if (!$soloActivos && self::$catalogoCache !== null) {
            return self::$catalogoCache;
        }

        $pdo = Database::getPdo();
        $where = $soloActivos ? 'WHERE `activo` = 1 AND `filas` > 0' : 'WHERE `filas` > 0';

        $sql = "SELECT *
                FROM `tika_demanda_catalogo`
                {$where}
                ORDER BY
                    `anio` DESC,
                    `oficial` DESC,
                    CAST(`semana_max` AS UNSIGNED) DESC,
                    `grupo_demanda` DESC";

        $stmt = $pdo->query($sql);
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        $catalogo = [];
        foreach ($rows as $r) {
            $g = (string)$r['grupo_demanda'];
            $anio = (int)$r['anio'];
            $periodo = trim((string)$r['periodo']);
            $alias = trim((string)$r['alias']);
            if ($alias === '') {
                $alias = $g;
            }

            $aniosDatos = array_values(array_filter(array_map('intval', explode(',', (string)($r['anios_datos'] ?? '')))));

            $prefijo = $anio > 0 ? ($periodo !== '' ? "{$anio} · {$periodo}" : (string)$anio) : ($periodo !== '' ? $periodo : 'Sin clasificar');
            $etiqueta = "[{$prefijo}] " . ($alias !== '' && $alias !== $g ? "{$alias} ({$g})" : $g);

            $catalogo[] = [
                'grupo_demanda'     => $g,
                'anio'              => $anio,
                'periodo'           => $periodo,
                'alias'             => $alias,
                'etiqueta_corta'    => "[{$prefijo}] " . ($alias !== '' ? $alias : $g),
                'etiqueta_completa' => $etiqueta,
                'descripcion'       => (string)($r['descripcion'] ?? ''),
                'archivo_origen'    => (string)($r['archivo_origen'] ?? ''),
                'oficial'           => (int)$r['oficial'],
                'activo'            => (int)$r['activo'],
                'filas'             => (int)$r['filas'],
                'variedades'        => (int)$r['variedades'],
                'total_semanas'     => (int)$r['total_semanas'],
                'total_tallos'      => (float)$r['total_tallos'],
                'semana_min'        => (string)$r['semana_min'],
                'semana_max'        => (string)$r['semana_max'],
                'anios_datos'       => $aniosDatos,
                'actualizado_en'    => (string)($r['actualizado_en'] ?? ''),
                'actualizado_por'   => (string)($r['actualizado_por'] ?? ''),
            ];
        }

        if (!$soloActivos) {
            self::$catalogoCache = $catalogo;
        }

        return $catalogo;
    }

    public static function getGrupoPorDefecto(array $catalogo = []): string
    {
        if (empty($catalogo)) {
            $catalogo = self::getCatalogoDemandas(true);
        }
        foreach ($catalogo as $item) {
            if ((int)($item['oficial'] ?? 0) === 1 && (int)($item['activo'] ?? 1) === 1) {
                return (string)$item['grupo_demanda'];
            }
        }
        return isset($catalogo[0]['grupo_demanda']) ? (string)$catalogo[0]['grupo_demanda'] : '';
    }

    public static function saveCatalogoMetadata(array $data, ?string $usuario = null): array
    {
        self::ensureSchema();
        $grupo = trim((string)($data['grupo_demanda'] ?? ''));
        if ($grupo === '') {
            throw new RuntimeException('El identificador del grupo de demanda es obligatorio.');
        }

        $anio = (int)($data['anio'] ?? 0);
        if ($anio < 2015 || $anio > 2040) {
            throw new RuntimeException('Indique un año válido entre 2015 y 2040.');
        }

        $periodo = trim((string)($data['periodo'] ?? ''));
        if ($periodo === '') {
            throw new RuntimeException('Indique el período de la demanda (ej. S1, S2, S1-S2, Anual).');
        }

        $alias = trim((string)($data['alias'] ?? ''));
        if ($alias === '') {
            $alias = $grupo;
        }
        $descripcion = trim((string)($data['descripcion'] ?? ''));
        $oficial = !empty($data['oficial']) && in_array((string)$data['oficial'], ['1', 'true', 'si', 'on'], true) ? 1 : 0;
        $activo = !isset($data['activo']) || in_array((string)$data['activo'], ['1', 'true', 'si', 'on'], true) ? 1 : 0;

        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("UPDATE `tika_demanda_catalogo`
            SET `anio` = ?, `periodo` = ?, `alias` = ?, `descripcion` = ?, `oficial` = ?, `activo` = ?, `actualizado_por` = ?
            WHERE `grupo_demanda` = ?");
        $stmt->execute([
            $anio,
            $periodo,
            $alias,
            $descripcion,
            $oficial,
            $activo,
            $usuario ?: 'sistema',
            $grupo,
        ]);

        self::$catalogoCache = null;
        return self::getCatalogoDemandas(false);
    }

    public static function deleteGrupoDemanda(string $grupo): int
    {
        self::ensureSchema();
        $grupo = trim($grupo);
        if ($grupo === '') {
            throw new RuntimeException('Debe indicar el grupo de demanda a eliminar.');
        }

        $pdo = Database::getPdo();
        $pdo->beginTransaction();
        try {
            $stmt1 = $pdo->prepare('DELETE FROM `tika_demanda` WHERE `grupo_demanda` = ?');
            $stmt1->execute([$grupo]);
            $deleted = $stmt1->rowCount();

            $stmt2 = $pdo->prepare('DELETE FROM `tika_demanda_catalogo` WHERE `grupo_demanda` = ?');
            $stmt2->execute([$grupo]);

            $pdo->commit();
            self::$catalogoCache = null;
            return $deleted;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function listarArchivosRed(): array
    {
        $dataDir = ComparadorTika::getNetworkDataPath();
        if (!@is_dir($dataDir)) {
            return [];
        }

        $entries = @scandir($dataDir);
        if (!is_array($entries)) {
            return [];
        }

        $catalogoActual = [];
        foreach (self::getCatalogoDemandas(false) as $c) {
            $catalogoActual[$c['grupo_demanda']] = $c;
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
            if (strpos($lower, 'demanda') === false) {
                continue;
            }

            $fullPath = $dataDir . DIRECTORY_SEPARATOR . $entry;
            if (!@is_file($fullPath)) {
                continue;
            }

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
            $headerClean = array_map(static fn($h) => strtolower(trim((string)$h, " \t\n\r\0\x0B\"")), $header);
            $idx = array_flip($headerClean);

            $hasItem = isset($idx['item demanda']) || isset($idx['item_demanda']);
            $hasSemana = isset($idx['semana']);
            if (!$hasItem || !$hasSemana) {
                continue;
            }

            $gruposDetectados = [];
            if ($lower === 'compara_demandas.csv') {
                $gruposDetectados = ['JUN24', 'ABR25', 'SEP25'];
            } else {
                $colGrupo = $idx['grupo de demanda'] ?? ($idx['grupo_demanda'] ?? ($idx['origen'] ?? null));
                $gDet = '';
                if (is_array($firstRow) && $colGrupo !== null) {
                    $gDet = trim((string)($firstRow[$colGrupo] ?? ''));
                }
                if ($gDet === '') {
                    $gDet = (string)pathinfo($entry, PATHINFO_FILENAME);
                }
                $gruposDetectados = [$gDet];
            }

            $mtime = (int)(@filemtime($fullPath) ?: 0);
            $sizeKb = round(((int)@filesize($fullPath)) / 1024, 1);

            foreach ($gruposDetectados as $gName) {
                $meta = self::inferirMetadatosGrupo($gName);
                $cargado = isset($catalogoActual[$gName]);
                $out[] = [
                    'archivo'        => $entry,
                    'grupo'          => $gName,
                    'anio_sugerido'  => $cargado ? $catalogoActual[$gName]['anio'] : $meta['anio'],
                    'periodo_sug'    => $cargado ? $catalogoActual[$gName]['periodo'] : $meta['periodo'],
                    'alias_sugerido' => $cargado ? $catalogoActual[$gName]['alias'] : $meta['alias'],
                    'cargado'        => $cargado,
                    'fecha_archivo'  => $mtime > 0 ? date('Y-m-d H:i', $mtime) : '',
                    'mtime'          => $mtime,
                    'size_kb'        => $sizeKb,
                ];
            }
        }

        usort($out, static fn(array $a, array $b): int => ($b['mtime'] <=> $a['mtime']) ?: strnatcasecmp($a['archivo'], $b['archivo']));
        return $out;
    }

    public static function importarCsvDemanda(string $filePath, array $metaOpciones = []): array
    {
        if (!is_file($filePath)) {
            throw new RuntimeException("No se encontró el archivo CSV de demanda: {$filePath}");
        }

        self::ensureSchema();
        $pdo = Database::getPdo();
        $varMap = self::getVariedadesMap();

        $fh = @fopen($filePath, 'r');
        if ($fh === false) {
            throw new RuntimeException("No se pudo abrir el archivo CSV: {$filePath}");
        }
        $bom = fread($fh, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($fh);
        }

        $header = fgetcsv($fh);
        if (!is_array($header) || empty($header)) {
            fclose($fh);
            throw new RuntimeException('El archivo CSV está vacío o no tiene encabezados válidos.');
        }

        $headerNorm = array_map(static fn($h) => strtolower(trim((string)$h, " \t\n\r\0\x0B\"")), $header);
        $idx = array_flip($headerNorm);

        $colItem = $idx['item demanda'] ?? ($idx['item_demanda'] ?? null);
        $colSemana = $idx['semana'] ?? null;
        $colCant = $idx['cantidad'] ?? ($idx['tallos'] ?? null);

        if ($colItem === null || $colSemana === null || $colCant === null) {
            fclose($fh);
            throw new RuntimeException('El CSV debe contener al menos las columnas Item Demanda, Semana y Cantidad (o Tallos).');
        }

        $colFlor = $idx['flor'] ?? null;
        $colColor = $idx['color'] ?? null;
        $colTipo = $idx['tipo'] ?? null;
        $colMercado = $idx['mercado'] ?? null;
        $colSubmercado = $idx['submercado'] ?? null;
        $colSemEnr = $idx['semana enraizamiento'] ?? ($idx['semana_enraizamiento'] ?? null);
        $colFecha = $idx['fecha'] ?? null;
        $colCantEnr = $idx['cantidad para enraizar'] ?? ($idx['cantidad_enraizar'] ?? null);
        $colPrecio = $idx['precio'] ?? null;
        $colGrupo = $idx['grupo de demanda'] ?? ($idx['grupo_demanda'] ?? ($idx['origen'] ?? null));

        $grupoOverride = trim((string)($metaOpciones['grupo_override'] ?? ''));
        $filtroOrigen = trim((string)($metaOpciones['filtro_origen'] ?? ''));
        $defaultGroup = (string)pathinfo((string)($metaOpciones['archivo_origen'] ?? $filePath), PATHINFO_FILENAME);

        $rowsByGrupo = [];
        $statsByGrupo = [];

        while (($row = fgetcsv($fh)) !== false) {
            $item = trim((string)($row[$colItem] ?? ''));
            $semana = trim((string)($row[$colSemana] ?? ''));
            if ($item === '' || $semana === '' || !preg_match('/^\d{4}$/', $semana)) {
                continue;
            }

            $grupoFila = $colGrupo !== null ? trim((string)($row[$colGrupo] ?? '')) : '';
            if ($filtroOrigen !== '' && strcasecmp($grupoFila, $filtroOrigen) !== 0) {
                continue;
            }

            $grupo = $grupoOverride !== '' ? $grupoOverride : ($grupoFila !== '' ? $grupoFila : $defaultGroup);
            if ($grupo === '') {
                continue;
            }

            $itemLookup = str_replace('_', ' ', strtoupper($item));
            $flor = $colFlor !== null ? trim((string)($row[$colFlor] ?? '')) : '';
            $color = $colColor !== null ? trim((string)($row[$colColor] ?? '')) : '';
            if ($flor === '' && isset($varMap[$itemLookup])) {
                $flor = $varMap[$itemLookup]['flor'] === 'CM0' ? 'MINICLAVEL' : 'CLAVEL';
            }
            if ($color === '' && isset($varMap[$itemLookup])) {
                $color = $varMap[$itemLookup]['color'];
            }
            if ($flor === '') {
                $flor = 'CLAVEL';
            }

            $tipo = $colTipo !== null ? trim((string)($row[$colTipo] ?? '')) : 'TALLOS';
            if ($tipo === '') {
                $tipo = 'TALLOS';
            }
            $submercado = $colSubmercado !== null ? trim((string)($row[$colSubmercado] ?? '')) : '';
            $mercado = $colMercado !== null ? trim((string)($row[$colMercado] ?? '')) : '';
            if ($mercado === '' && $submercado !== '') {
                $mercado = (stripos($submercado, 'FIJA') !== false) ? 'ORDEN_FIJA' : 'ORDEN_FIESTA';
            }
            $semEnr = $colSemEnr !== null ? trim((string)($row[$colSemEnr] ?? '')) : $semana;
            if ($semEnr === '') {
                $semEnr = $semana;
            }

            $fechaRaw = $colFecha !== null ? trim((string)($row[$colFecha] ?? '')) : '';
            $fecha = null;
            if ($fechaRaw !== '') {
                $fecha = strlen($fechaRaw) === 10 ? ($fechaRaw . ' 00:00:00') : $fechaRaw;
            }

            $cantidad = ComparadorTika::parseIntQty($row[$colCant] ?? '0');
            $cantidadEnr = $colCantEnr !== null ? ComparadorTika::parseIntQty($row[$colCantEnr] ?? (string)$cantidad) : $cantidad;
            $precioRaw = $colPrecio !== null ? str_replace(',', '.', trim((string)($row[$colPrecio] ?? '0'))) : '0';
            $precio = is_numeric($precioRaw) ? (float)$precioRaw : 0.0;

            $rowsByGrupo[$grupo][] = [
                $flor, $color, $item, $tipo, $mercado, $submercado,
                $semana, $semEnr, $fecha, $cantidad, $cantidadEnr, $precio, $grupo,
            ];

            $semInt = (int)$semana;
            if (!isset($statsByGrupo[$grupo])) {
                $statsByGrupo[$grupo] = [
                    'grupo'      => $grupo,
                    'filas'      => 0,
                    'total'      => 0,
                    'semana_min' => $semInt,
                    'semana_max' => $semInt,
                ];
            }
            $statsByGrupo[$grupo]['filas']++;
            $statsByGrupo[$grupo]['total'] += $cantidad;
            if ($semInt < $statsByGrupo[$grupo]['semana_min']) {
                $statsByGrupo[$grupo]['semana_min'] = $semInt;
            }
            if ($semInt > $statsByGrupo[$grupo]['semana_max']) {
                $statsByGrupo[$grupo]['semana_max'] = $semInt;
            }
        }
        fclose($fh);

        if (empty($rowsByGrupo)) {
            throw new RuntimeException('No se encontraron registros válidos de demanda en el archivo CSV.');
        }

        $columns = [
            'flor', 'color', 'item_demanda', 'tipo', 'mercado', 'submercado',
            'semana', 'semana_enraizamiento', 'fecha', 'cantidad', 'cantidad_enraizar',
            'precio', 'grupo_demanda',
        ];

        $pdo->beginTransaction();
        try {
            $stmtDel = $pdo->prepare('DELETE FROM `tika_demanda` WHERE `grupo_demanda` = ?');
            foreach ($rowsByGrupo as $grupo => $rows) {
                $stmtDel->execute([$grupo]);
                self::batchInsert($pdo, 'tika_demanda', $columns, $rows, 1000);

                $st = $statsByGrupo[$grupo];
                $inferred = self::inferirMetadatosGrupo($grupo, (string)$st['semana_min'], (string)$st['semana_max']);
                $anioMeta = !empty($metaOpciones['anio']) ? (int)$metaOpciones['anio'] : $inferred['anio'];
                $perMeta = !empty($metaOpciones['periodo']) ? trim((string)$metaOpciones['periodo']) : $inferred['periodo'];
                $aliasMeta = !empty($metaOpciones['alias']) ? trim((string)$metaOpciones['alias']) : $inferred['alias'];
                $descMeta = !empty($metaOpciones['descripcion']) ? trim((string)$metaOpciones['descripcion']) : $inferred['descripcion'];
                $oficialMeta = isset($metaOpciones['oficial']) ? ((int)$metaOpciones['oficial'] ? 1 : 0) : $inferred['oficial'];
                $archOrig = trim((string)($metaOpciones['archivo_origen'] ?? basename($filePath)));

                $stmtCat = $pdo->prepare("INSERT INTO `tika_demanda_catalogo`
                    (`grupo_demanda`, `anio`, `periodo`, `alias`, `descripcion`, `archivo_origen`, `oficial`, `activo`, `actualizado_por`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)
                    ON DUPLICATE KEY UPDATE
                        `anio` = VALUES(`anio`),
                        `periodo` = VALUES(`periodo`),
                        `alias` = VALUES(`alias`),
                        `descripcion` = IF(VALUES(`descripcion`) <> '', VALUES(`descripcion`), `descripcion`),
                        `archivo_origen` = VALUES(`archivo_origen`),
                        `oficial` = VALUES(`oficial`),
                        `actualizado_por` = VALUES(`actualizado_por`)");
                $stmtCat->execute([
                    $grupo, $anioMeta, $perMeta, $aliasMeta, $descMeta, $archOrig, $oficialMeta,
                    (string)($metaOpciones['usuario'] ?? 'sistema'),
                ]);

                self::syncCatalogo($pdo, $grupo);
            }
            $pdo->commit();
            self::$catalogoCache = null;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return array_values($statsByGrupo);
    }

    private static function batchInsert(PDO $pdo, string $table, array $columns, array $rows, int $chunkSize = 1000): void
    {
        if (empty($rows)) {
            return;
        }
        $colNames = implode(', ', array_map(static fn($c) => "`{$c}`", $columns));
        $rowPlaceholder = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';

        foreach (array_chunk($rows, $chunkSize) as $chunk) {
            $placeholders = implode(', ', array_fill(0, count($chunk), $rowPlaceholder));
            $sql = "INSERT INTO `{$table}` ({$colNames}) VALUES {$placeholders}";
            $flat = [];
            foreach ($chunk as $r) {
                foreach ($r as $val) {
                    $flat[] = $val;
                }
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($flat);
        }
    }

    /**
     * Consulta principal del Explorador / Pivote por Variedad, Flor y Color, Gráfico y KPIs.
     * Realiza consulta directa indexada sobre `tika_demanda` y cruza variedad->flor/color en memoria.
     */
    public static function getPivotData(array $rawFilters = [], string $agruparResumen = self::RESUMEN_POR_DEFECTO): array
    {
        self::ensureSchema();
        $conexion = Database::getConnection();
        if (!$conexion) {
            return self::errorResponse('No hay conexion activa a la base de datos.');
        }

        $filters = self::normalizeFilters($rawFilters);
        [$where, $types, $params] = self::buildWhere($filters);

        $filasRaw = self::fetchAll(
            $conexion,
            "SELECT
                d.grupo_demanda AS grupo_demanda,
                d.flor AS raw_flor,
                d.color AS raw_color,
                d.item_demanda AS item,
                d.mercado AS mercado,
                d.submercado AS submercado,
                d.semana AS semana,
                ROUND(SUM(d.cantidad), 2) AS cantidad
             FROM tika_demanda d
             $where
             GROUP BY d.grupo_demanda, d.flor, d.color, d.item_demanda, d.mercado, d.submercado, d.semana",
            $types,
            $params
        );

        $semanasSet = [];
        $itemsPorClave = [];
        $coloresPorClave = [];
        $gruposFlorColorPorClave = [];
        $variedadesPorFlor = [];
        $resumenAgg = [];

        $filtroFlor = array_flip($filters['flor']);
        $filtroColor = array_flip($filters['color']);

        foreach ($filasRaw as $row) {
            $item = (string)$row['item'];
            [$flor, $color] = self::resolverFlorColor($item, (string)$row['raw_flor'], (string)$row['raw_color']);

            if (!empty($filtroFlor) && !isset($filtroFlor[$flor])) {
                continue;
            }
            if (!empty($filtroColor) && !isset($filtroColor[$color])) {
                continue;
            }

            $semana = (string)$row['semana'];
            $cantidad = (float)$row['cantidad'];
            $semanasSet[$semana] = true;
            $variedadesPorFlor[$flor][$item] = true;

            $numSem = (int)substr($semana, -2);
            $esS1 = $numSem <= 26;

            $claveItem = $flor . '|' . $color . '|' . $item;
            if (!isset($itemsPorClave[$claveItem])) {
                $itemsPorClave[$claveItem] = [
                    'flor'    => $flor,
                    'color'   => $color,
                    'item'    => $item,
                    'valores' => [],
                    's1'      => 0.0,
                    's2'      => 0.0,
                    'total'   => 0.0,
                ];
            }
            $itemsPorClave[$claveItem]['valores'][$semana] = ($itemsPorClave[$claveItem]['valores'][$semana] ?? 0.0) + $cantidad;
            $itemsPorClave[$claveItem]['total'] += $cantidad;
            $itemsPorClave[$claveItem][$esS1 ? 's1' : 's2'] += $cantidad;

            $claveColor = $flor . '|' . $color;
            if (!isset($coloresPorClave[$claveColor])) {
                $coloresPorClave[$claveColor] = [
                    'flor'    => $flor,
                    'color'   => $color,
                    'valores' => [],
                    's1'      => 0.0,
                    's2'      => 0.0,
                    'total'   => 0.0,
                ];
            }
            $coloresPorClave[$claveColor]['valores'][$semana] = ($coloresPorClave[$claveColor]['valores'][$semana] ?? 0.0) + $cantidad;
            $coloresPorClave[$claveColor]['total'] += $cantidad;
            $coloresPorClave[$claveColor][$esS1 ? 's1' : 's2'] += $cantidad;

            // Serie de gráfico resumen según agrupador
            $gKey = '';
            if ($agruparResumen === 'color') {
                $gKey = $color;
            } elseif ($agruparResumen === 'flor') {
                $gKey = $flor;
            } elseif ($agruparResumen === 'flor_color') {
                $gKey = $flor . ' · ' . $color;
            } elseif ($agruparResumen === 'submercado') {
                $gKey = trim((string)$row['submercado']);
            } elseif ($agruparResumen === 'grupo_demanda') {
                $gKey = trim((string)$row['grupo_demanda']);
            } else {
                $gKey = trim((string)$row['mercado']);
            }
            if ($gKey === '') {
                $gKey = 'SIN CLASIFICAR';
            }
            $resumenAgg[$gKey][$semana] = ($resumenAgg[$gKey][$semana] ?? 0.0) + $cantidad;

            $claveGFC = $gKey . '|' . $flor . '|' . $color;
            if (!isset($gruposFlorColorPorClave[$claveGFC])) {
                $gruposFlorColorPorClave[$claveGFC] = [
                    'grupo'   => $gKey,
                    'flor'    => $flor,
                    'color'   => $color,
                    'valores' => [],
                    's1'      => 0.0,
                    's2'      => 0.0,
                    'total'   => 0.0,
                ];
            }
            $gruposFlorColorPorClave[$claveGFC]['valores'][$semana] = ($gruposFlorColorPorClave[$claveGFC]['valores'][$semana] ?? 0.0) + $cantidad;
            $gruposFlorColorPorClave[$claveGFC]['total'] += $cantidad;
            $gruposFlorColorPorClave[$claveGFC][$esS1 ? 's1' : 's2'] += $cantidad;
        }

        $semanas = array_keys($semanasSet);
        usort($semanas, [self::class, 'compararSemanas']);

        ksort($itemsPorClave, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($coloresPorClave, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($gruposFlorColorPorClave, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($resumenAgg, SORT_NATURAL | SORT_FLAG_CASE);

        $totalesPorSemana = array_fill_keys($semanas, 0.0);
        $totalGeneral = 0.0;
        $totalS1 = 0.0;
        $totalS2 = 0.0;
        $filas = [];
        $numSemanasCount = max(1, count($semanas));

        foreach ($itemsPorClave as $fila) {
            foreach ($semanas as $semana) {
                $totalesPorSemana[$semana] += $fila['valores'][$semana] ?? 0.0;
            }
            $totalGeneral += $fila['total'];
            $totalS1 += $fila['s1'];
            $totalS2 += $fila['s2'];
            $fila['promedio'] = round($fila['total'] / $numSemanasCount, 2);
            $filas[] = $fila;
        }

        foreach ($filas as &$fRef) {
            $fRef['participacion'] = $totalGeneral > 0 ? round(($fRef['total'] / $totalGeneral) * 100, 2) : 0.0;
        }
        unset($fRef);

        $resumenFlorColor = [];
        foreach ($coloresPorClave as $fc) {
            $fc['promedio'] = round($fc['total'] / $numSemanasCount, 2);
            $fc['participacion'] = $totalGeneral > 0 ? round(($fc['total'] / $totalGeneral) * 100, 2) : 0.0;
            $resumenFlorColor[] = $fc;
        }

        $resumenGrupoFlorColor = [];
        foreach ($gruposFlorColorPorClave as $gfc) {
            $gfc['promedio'] = round($gfc['total'] / $numSemanasCount, 2);
            $gfc['participacion'] = $totalGeneral > 0 ? round(($gfc['total'] / $totalGeneral) * 100, 2) : 0.0;
            $resumenGrupoFlorColor[] = $gfc;
        }

        $semanaPico = '';
        $cantidadPico = 0.0;
        foreach ($totalesPorSemana as $sem => $val) {
            if ($val > $cantidadPico) {
                $cantidadPico = $val;
                $semanaPico = (string)$sem;
            }
        }
        $promedioSemanal = !empty($semanas) ? round($totalGeneral / count($semanas), 2) : 0.0;

        $conteoVarFlor = [];
        foreach ($variedadesPorFlor as $fl => $set) {
            $conteoVarFlor[$fl] = count($set);
        }

        $resumen = [];
        foreach ($resumenAgg as $gKey => $semVals) {
            foreach ($semanas as $sem) {
                if (isset($semVals[$sem])) {
                    $resumen[$gKey][] = [
                        'semana'   => (string)$sem,
                        'cantidad' => round($semVals[$sem], 2),
                    ];
                }
            }
        }

        return [
            'ok'                    => true,
            'filters'               => $filters,
            'semanas'               => $semanas,
            'filas'                 => $filas,
            'resumenFlorColor'      => $resumenFlorColor,
            'resumenGrupoFlorColor' => $resumenGrupoFlorColor,
            'totalesPorSemana'      => $totalesPorSemana,
            'totalGeneral'          => round($totalGeneral, 2),
            'totalS1'               => round($totalS1, 2),
            'totalS2'               => round($totalS2, 2),
            'promedioSemanal'       => $promedioSemanal,
            'totalVariedades'       => count($filas),
            'variedadesPorFlor'     => $conteoVarFlor,
            'semanaPico'            => $semanaPico,
            'cantidadPico'          => round($cantidadPico, 2),
            'agrupador'             => $agruparResumen,
            'gruposResumen'         => array_keys($resumen),
            'resumen'               => $resumen,
        ];
    }

    /**
     * Compara dos grupos de demanda (A = base, B = comparado) con soporte de alineación por
     * semana exacta (`yyww`) o semana del año (`semana_iso` S01..S53).
     */
    public static function getComparacionGrupos(array $rawFilters, string $grupoA, string $grupoB): array
    {
        self::ensureSchema();
        $grupoA = trim($grupoA);
        $grupoB = trim($grupoB);
        if ($grupoA === '' || $grupoB === '') {
            return ['ok' => false, 'message' => 'Seleccione los dos grupos de demanda a comparar.'];
        }
        $anioA = trim((string)($rawFilters['anio_a'] ?? ''));
        $anioB = trim((string)($rawFilters['anio_b'] ?? ''));
        if ($grupoA === $grupoB && $anioA === $anioB) {
            return ['ok' => false, 'message' => 'Seleccione dos grupos diferentes o distintos años de datos para comparar.'];
        }

        $conexion = Database::getConnection();
        if (!$conexion) {
            return ['ok' => false, 'message' => 'No hay conexion activa a la base de datos.'];
        }

        $alineacion = trim((string)($rawFilters['alineacion'] ?? 'yyww'));
        if (!in_array($alineacion, ['yyww', 'semana_iso'], true)) {
            $alineacion = 'yyww';
        }
        $semestre = strtoupper(trim((string)($rawFilters['semestre_cmp'] ?? '')));

        $filters = self::normalizeFilters($rawFilters);
        $excludeBuild = $alineacion === 'semana_iso'
            ? ['grupo_demanda', 'anio_catalogo', 'periodo_catalogo', 'semana']
            : ['grupo_demanda', 'anio_catalogo', 'periodo_catalogo'];
        [$where, $types, $params] = self::buildWhere($filters, $excludeBuild);

        $where .= ' AND d.grupo_demanda IN (?, ?)';
        $types .= 'ss';
        $params[] = $grupoA;
        $params[] = $grupoB;

        $rows = self::fetchAll(
            $conexion,
            "SELECT
                d.grupo_demanda AS grupo,
                d.flor AS raw_flor,
                d.color AS raw_color,
                d.item_demanda AS item,
                d.mercado AS mercado,
                d.submercado AS submercado,
                d.semana AS semana,
                ROUND(SUM(d.cantidad), 2) AS cantidad
             FROM tika_demanda d
             $where
             GROUP BY d.grupo_demanda, d.flor, d.color, d.item_demanda, d.mercado, d.submercado, d.semana",
            $types,
            $params
        );

        $filtroFlor = array_flip($filters['flor']);
        $filtroColor = array_flip($filters['color']);

        $porSemana = [];
        $porFlorColor = [];
        $porItem = [];
        $porSubmercado = [];
        $totalA = 0.0;
        $totalB = 0.0;

        foreach ($rows as $row) {
            $item = (string)$row['item'];
            [$flor, $color] = self::resolverFlorColor($item, (string)$row['raw_flor'], (string)$row['raw_color']);
            if (!empty($filtroFlor) && !isset($filtroFlor[$flor])) {
                continue;
            }
            if (!empty($filtroColor) && !isset($filtroColor[$color])) {
                continue;
            }

            $gRow = (string)$row['grupo'];
            $semanaRaw = trim((string)$row['semana']);
            if (strlen($semanaRaw) < 4) {
                continue;
            }
            $anioSem = '20' . substr($semanaRaw, 0, 2);
            $numSemInt = (int)substr($semanaRaw, -2);
            $numSemStr = 'S' . str_pad((string)$numSemInt, 2, '0', STR_PAD_LEFT);

            if ($semestre === 'S1' && $numSemInt > 26) {
                continue;
            }
            if ($semestre === 'S2' && $numSemInt <= 26) {
                continue;
            }

            $lados = [];
            if ($gRow === $grupoA && ($anioA === '' || $anioA === $anioSem)) {
                $lados[] = 'a';
            }
            if ($gRow === $grupoB && ($anioB === '' || $anioB === $anioSem)) {
                $lados[] = 'b';
            }
            if (empty($lados)) {
                continue;
            }

            $mercado = (string)($row['mercado'] ?? '');
            $submercado = (string)($row['submercado'] ?? '');
            $cantidad = (float)$row['cantidad'];
            $claveSem = $alineacion === 'semana_iso' ? $numSemStr : $semanaRaw;

            foreach ($lados as $lado) {
                if (!isset($porSemana[$claveSem])) {
                    $porSemana[$claveSem] = ['semana' => $claveSem, 'a' => 0.0, 'b' => 0.0];
                }
                $porSemana[$claveSem][$lado] += $cantidad;

                $claveFC = $flor . '|' . $color;
                if (!isset($porFlorColor[$claveFC])) {
                    $porFlorColor[$claveFC] = ['flor' => $flor, 'color' => $color, 'a' => 0.0, 'b' => 0.0];
                }
                $porFlorColor[$claveFC][$lado] += $cantidad;

                $claveItem = $claveFC . '|' . $item;
                if (!isset($porItem[$claveItem])) {
                    $porItem[$claveItem] = ['flor' => $flor, 'color' => $color, 'item' => $item, 'a' => 0.0, 'b' => 0.0];
                }
                $porItem[$claveItem][$lado] += $cantidad;

                $claveSub = $mercado . '|' . $submercado;
                if (!isset($porSubmercado[$claveSub])) {
                    $porSubmercado[$claveSub] = ['mercado' => $mercado, 'submercado' => $submercado, 'a' => 0.0, 'b' => 0.0];
                }
                $porSubmercado[$claveSub][$lado] += $cantidad;

                if ($lado === 'a') {
                    $totalA += $cantidad;
                } else {
                    $totalB += $cantidad;
                }
            }
        }

        uksort($porSemana, [self::class, 'compararSemanas']);
        ksort($porFlorColor, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($porItem, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($porSubmercado, SORT_NATURAL | SORT_FLAG_CASE);

        $resumenVariedades = ['nuevas' => 0, 'eliminadas' => 0, 'suben' => 0, 'bajan' => 0, 'igual' => 0];
        foreach ($porItem as $it) {
            $va = $it['a'];
            $vb = $it['b'];
            if ($va <= 0 && $vb > 0) {
                $resumenVariedades['nuevas']++;
            } elseif ($va > 0 && $vb <= 0) {
                $resumenVariedades['eliminadas']++;
            } elseif (abs($vb - $va) < 0.01) {
                $resumenVariedades['igual']++;
            } elseif ($vb > $va) {
                $resumenVariedades['suben']++;
            } else {
                $resumenVariedades['bajan']++;
            }
        }

        $catMap = [];
        foreach (self::getCatalogoDemandas(false) as $c) {
            $catMap[$c['grupo_demanda']] = $c;
        }
        $labelA = ($catMap[$grupoA]['etiqueta_corta'] ?? $grupoA) . ($anioA !== '' ? " [Año {$anioA}]" : '');
        $labelB = ($catMap[$grupoB]['etiqueta_corta'] ?? $grupoB) . ($anioB !== '' ? " [Año {$anioB}]" : '');

        return [
            'ok'                => true,
            'grupoA'            => $grupoA,
            'grupoB'            => $grupoB,
            'labelA'            => $labelA,
            'labelB'            => $labelB,
            'alineacion'        => $alineacion,
            'semestre'          => $semestre,
            'semanas'           => array_keys($porSemana),
            'porSemana'         => array_values($porSemana),
            'porFlorColor'      => array_values($porFlorColor),
            'porItem'           => array_values($porItem),
            'porSubmercado'     => array_values($porSubmercado),
            'resumenVariedades' => $resumenVariedades,
            'totalA'            => round($totalA, 2),
            'totalB'            => round($totalB, 2),
        ];
    }

    /**
     * Comparativo Multi-Año (últimos 3 años) por Variedad, Flor+Color, Semana ISO (S01..S53) y Submercado.
     */
    public static function getComparacionMultiAnio(array $rawFilters): array
    {
        self::ensureSchema();
        $conexion = Database::getConnection();
        if (!$conexion) {
            return ['ok' => false, 'message' => 'No hay conexión activa a la base de datos.'];
        }

        $catalogo = self::getCatalogoDemandas(false);
        $catMap = [];
        foreach ($catalogo as $c) {
            $catMap[$c['grupo_demanda']] = $c;
        }

        $slots = [];
        for ($i = 1; $i <= 3; $i++) {
            $g = trim((string)($rawFilters["g{$i}"] ?? ''));
            $a = trim((string)($rawFilters["a{$i}"] ?? ''));
            if ($g !== '') {
                $catInfo = $catMap[$g] ?? null;
                $lblBase = $catInfo ? $catInfo['etiqueta_corta'] : $g;
                $lblAnio = $a !== '' ? " (Datos {$a})" : '';
                $slots[] = [
                    'idx'        => count($slots),
                    'grupo'      => $g,
                    'anio_datos' => $a,
                    'anio_cat'   => $catInfo ? $catInfo['anio'] : 0,
                    'periodo_cat'=> $catInfo ? $catInfo['periodo'] : '',
                    'label'      => $lblBase . $lblAnio,
                    'short'      => ($catInfo && $catInfo['anio'] > 0 ? $catInfo['anio'] . '·' . $catInfo['periodo'] : $g) . ($a !== '' ? " ({$a})" : ''),
                ];
            }
        }

        if (count($slots) < 2) {
            return ['ok' => false, 'message' => 'Seleccione al menos 2 demandas/años para el comparativo multi-año.'];
        }

        $semestre = strtoupper(trim((string)($rawFilters['semestre_multi'] ?? '')));
        $filters = self::normalizeFilters($rawFilters);
        [$where, $types, $params] = self::buildWhere($filters, ['grupo_demanda', 'anio_catalogo', 'periodo_catalogo', 'semana']);

        $gruposUnicos = array_values(array_unique(array_column($slots, 'grupo')));
        $placeholders = implode(',', array_fill(0, count($gruposUnicos), '?'));
        $where .= " AND d.grupo_demanda IN ({$placeholders})";
        foreach ($gruposUnicos as $gu) {
            $types .= 's';
            $params[] = $gu;
        }

        $rows = self::fetchAll(
            $conexion,
            "SELECT
                d.grupo_demanda AS grupo,
                d.flor AS raw_flor,
                d.color AS raw_color,
                d.item_demanda AS item,
                d.mercado AS mercado,
                d.submercado AS submercado,
                d.semana AS semana,
                ROUND(SUM(d.cantidad), 2) AS cantidad
             FROM tika_demanda d
             $where
             GROUP BY d.grupo_demanda, d.flor, d.color, d.item_demanda, d.mercado, d.submercado, d.semana",
            $types,
            $params
        );

        $filtroFlor = array_flip($filters['flor']);
        $filtroColor = array_flip($filters['color']);

        $numSlots = count($slots);
        $zeroSlot = static function () use ($numSlots): array {
            return [
                'totales' => array_fill(0, $numSlots, 0.0),
                's1'      => array_fill(0, $numSlots, 0.0),
                's2'      => array_fill(0, $numSlots, 0.0),
            ];
        };

        $totalesGenerales = $zeroSlot();
        $porSemanaIso = [];
        for ($w = 1; $w <= 52; $w++) {
            $wKey = 'S' . str_pad((string)$w, 2, '0', STR_PAD_LEFT);
            $porSemanaIso[$wKey] = [
                'semana'  => $wKey,
                'totales' => array_fill(0, $numSlots, 0.0),
            ];
        }
        $porVariedad = [];
        $porFlorColor = [];
        $porSubmercado = [];
        $variedadesSet = array_fill(0, $numSlots, []);

        foreach ($rows as $row) {
            $item = (string)$row['item'];
            [$flor, $color] = self::resolverFlorColor($item, (string)$row['raw_flor'], (string)$row['raw_color']);
            if (!empty($filtroFlor) && !isset($filtroFlor[$flor])) {
                continue;
            }
            if (!empty($filtroColor) && !isset($filtroColor[$color])) {
                continue;
            }

            $gRow = (string)$row['grupo'];
            $semRaw = trim((string)$row['semana']);
            if (strlen($semRaw) < 4) {
                continue;
            }
            $anioSem = '20' . substr($semRaw, 0, 2);
            $numSemInt = (int)substr($semRaw, -2);
            if ($numSemInt < 1 || $numSemInt > 53) {
                continue;
            }
            if ($semestre === 'S1' && $numSemInt > 26) {
                continue;
            }
            if ($semestre === 'S2' && $numSemInt <= 26) {
                continue;
            }

            $wKey = 'S' . str_pad((string)$numSemInt, 2, '0', STR_PAD_LEFT);
            $esS1 = $numSemInt <= 26;
            $mercado = (string)($row['mercado'] ?? '');
            $submercado = (string)($row['submercado'] ?? '');
            $cantidad = (float)$row['cantidad'];

            foreach ($slots as $sIdx => $slot) {
                if ($slot['grupo'] !== $gRow) {
                    continue;
                }
                if ($slot['anio_datos'] !== '' && $slot['anio_datos'] !== $anioSem) {
                    continue;
                }

                $totalesGenerales['totales'][$sIdx] += $cantidad;
                $totalesGenerales[$esS1 ? 's1' : 's2'][$sIdx] += $cantidad;

                if ($cantidad > 0) {
                    $variedadesSet[$sIdx][$item] = true;
                }

                if (!isset($porSemanaIso[$wKey])) {
                    $porSemanaIso[$wKey] = [
                        'semana'  => $wKey,
                        'totales' => array_fill(0, $numSlots, 0.0),
                    ];
                }
                $porSemanaIso[$wKey]['totales'][$sIdx] += $cantidad;

                $claveFC = $flor . '|' . $color;
                if (!isset($porFlorColor[$claveFC])) {
                    $porFlorColor[$claveFC] = array_merge(['flor' => $flor, 'color' => $color], $zeroSlot());
                }
                $porFlorColor[$claveFC]['totales'][$sIdx] += $cantidad;
                $porFlorColor[$claveFC][$esS1 ? 's1' : 's2'][$sIdx] += $cantidad;

                $claveItem = $claveFC . '|' . $item;
                if (!isset($porVariedad[$claveItem])) {
                    $porVariedad[$claveItem] = array_merge(['flor' => $flor, 'color' => $color, 'item' => $item], $zeroSlot());
                }
                $porVariedad[$claveItem]['totales'][$sIdx] += $cantidad;
                $porVariedad[$claveItem][$esS1 ? 's1' : 's2'][$sIdx] += $cantidad;

                $claveSub = $mercado . '|' . $submercado;
                if (!isset($porSubmercado[$claveSub])) {
                    $porSubmercado[$claveSub] = array_merge(['mercado' => $mercado, 'submercado' => $submercado], $zeroSlot());
                }
                $porSubmercado[$claveSub]['totales'][$sIdx] += $cantidad;
                $porSubmercado[$claveSub][$esS1 ? 's1' : 's2'][$sIdx] += $cantidad;
            }
        }

        ksort($porFlorColor, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($porVariedad, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($porSubmercado, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'ok'               => true,
            'slots'            => $slots,
            'semestre'         => $semestre,
            'totalesGenerales' => $totalesGenerales,
            'variedadesPorSlot'=> array_map('count', $variedadesSet),
            'porSemanaIso'     => array_values($porSemanaIso),
            'porVariedad'      => array_values($porVariedad),
            'porFlorColor'     => array_values($porFlorColor),
            'porSubmercado'    => array_values($porSubmercado),
        ];
    }

    public static function getFilterOptions(array $rawFilters = []): array
    {
        self::ensureSchema();
        $conexion = Database::getConnection();
        if (!$conexion) {
            return [
                'aniosCatalogo'    => [],
                'periodosCatalogo' => [],
                'catalogoGrupos'   => [],
                'flores'           => [],
                'colores'          => [],
                'mercados'         => [],
                'submercados'      => [],
                'gruposDemanda'    => [],
                'items'            => [],
                'semanas'          => [],
            ];
        }

        $filters = self::normalizeFilters($rawFilters);
        $catalogo = self::getCatalogoDemandas(false);

        $aniosCat = array_values(array_unique(array_filter(array_column($catalogo, 'anio'), static fn($a) => $a > 0)));
        rsort($aniosCat, SORT_NUMERIC);
        $periodosCat = array_values(array_unique(array_filter(array_column($catalogo, 'periodo'), static fn($p) => $p !== '')));
        sort($periodosCat, SORT_STRING);

        // Obtener flores y colores directamente del mapa de variedades (instantáneo)
        $varMap = self::getVariedadesMap();
        $floresSet = ['CLA' => true, 'CM0' => true];
        $coloresSet = [];
        foreach ($varMap as $info) {
            if ($info['flor'] !== '') {
                $floresSet[$info['flor']] = true;
            }
            if ($info['color'] !== '') {
                $coloresSet[$info['color']] = true;
            }
        }
        $flores = array_keys($floresSet);
        sort($flores);
        $colores = array_keys($coloresSet);
        sort($colores, SORT_NATURAL | SORT_FLAG_CASE);

        // Grupos filtrados por año/período del catálogo
        $gruposDisponibles = [];
        foreach ($catalogo as $c) {
            if (!empty($filters['anio_catalogo']) && !in_array((string)$c['anio'], $filters['anio_catalogo'], true)) {
                continue;
            }
            if (!empty($filters['periodo_catalogo']) && !in_array((string)$c['periodo'], $filters['periodo_catalogo'], true)) {
                continue;
            }
            $gruposDisponibles[] = (string)$c['grupo_demanda'];
        }

        return [
            'aniosCatalogo'    => $aniosCat,
            'periodosCatalogo' => $periodosCat,
            'catalogoGrupos'   => $catalogo,
            'flores'           => $flores,
            'colores'          => $colores,
            'mercados'         => self::getDistinct($conexion, 'd.mercado', $filters, ['mercado']),
            'submercados'      => self::getDistinct($conexion, 'd.submercado', $filters, ['submercado']),
            'gruposDemanda'    => $gruposDisponibles,
            'items'            => self::getDistinct($conexion, 'd.item_demanda', $filters, ['item']),
            'semanas'          => self::getSemanasDisponibles($conexion, $filters),
        ];
    }

    public static function getRangoSemanasPorDefecto(): array
    {
        $ahora = time();
        $desde = self::semanaIso($ahora);
        $hasta = self::semanaIso(strtotime('+' . self::SEMANAS_ADELANTE_POR_DEFECTO . ' weeks', $ahora));
        return [$desde, $hasta];
    }

    private static function semanaIso(int $timestamp): string
    {
        return substr(date('o', $timestamp), -2) . date('W', $timestamp);
    }

    public static function combinarSemanas(array $listaBase, array $extra): array
    {
        $extra = array_values(array_filter(array_map('strval', $extra), static function ($v) {
            return $v !== '';
        }));
        $todas = array_values(array_unique(array_merge(array_map('strval', $listaBase), $extra)));
        usort($todas, [self::class, 'compararSemanas']);
        return $todas;
    }

    private static function getSemanasDisponibles($conexion, array $filters): array
    {
        [$where, $types, $params] = self::buildWhere($filters, ['semana']);

        $sql = "SELECT DISTINCT d.semana AS valor
                FROM tika_demanda d
                $where
                AND d.semana IS NOT NULL AND d.semana <> ''";

        $rows = self::fetchAll($conexion, $sql, $types, $params);
        $valores = array_map(static function ($row) {
            return (string)$row['valor'];
        }, $rows);

        usort($valores, [self::class, 'compararSemanas']);
        return $valores;
    }

    private static function compararSemanas(string $a, string $b): int
    {
        if (is_numeric($a) && is_numeric($b)) {
            return $a <=> $b;
        }
        return strnatcasecmp($a, $b);
    }

    /**
     * @param string|string[] $excludeKeys
     */
    private static function getDistinct($conexion, string $columnExpr, array $filters, $excludeKeys): array
    {
        $excludeList = is_array($excludeKeys) ? $excludeKeys : [$excludeKeys];
        [$where, $types, $params] = self::buildWhere($filters, $excludeList);

        $sql = "SELECT DISTINCT $columnExpr AS valor
                FROM tika_demanda d
                $where
                AND $columnExpr IS NOT NULL AND $columnExpr <> ''
                ORDER BY valor ASC";

        $rows = self::fetchAll($conexion, $sql, $types, $params);
        return array_map(static function ($row) {
            return $row['valor'];
        }, $rows);
    }

    private static function normalizeFilters(array $raw): array
    {
        return [
            'anio_catalogo'    => self::cleanArray($raw['anio_catalogo'] ?? []),
            'periodo_catalogo' => self::cleanArray($raw['periodo_catalogo'] ?? []),
            'flor'             => self::cleanArray($raw['flor'] ?? []),
            'color'            => self::cleanArray($raw['color'] ?? []),
            'mercado'          => self::cleanArray($raw['mercado'] ?? []),
            'submercado'       => self::cleanArray($raw['submercado'] ?? []),
            'grupo_demanda'    => self::cleanArray($raw['grupo_demanda'] ?? []),
            'item'             => self::cleanArray($raw['item'] ?? []),
            'semana_desde'     => trim((string)($raw['semana_desde'] ?? '')),
            'semana_hasta'     => trim((string)($raw['semana_hasta'] ?? '')),
            'semestre_datos'   => strtoupper(trim((string)($raw['semestre_datos'] ?? ''))),
        ];
    }

    private static function cleanArray($value): array
    {
        $values = is_array($value) ? $value : ($value === '' || $value === null ? [] : [$value]);
        $limpio = [];
        foreach ($values as $v) {
            $v = trim((string)$v);
            if ($v !== '') {
                $limpio[] = $v;
            }
        }
        return array_values(array_unique($limpio));
    }

    /**
     * Construye la cláusula WHERE sobre `tika_demanda d` sin ningún JOIN costoso,
     * resolviendo los filtros de `anio_catalogo` y `periodo_catalogo` en memoria contra el catálogo.
     *
     * @param string|string[]|null $excludeKeys
     * @return array{0:string,1:string,2:array} [sql WHERE, tipos bind_param, params]
     */
    private static function buildWhere(array $filters, $excludeKeys = null): array
    {
        $excludeList = $excludeKeys === null ? [] : (is_array($excludeKeys) ? $excludeKeys : [$excludeKeys]);
        $conditions = ['1 = 1'];
        $types = '';
        $params = [];

        // Resolver anio_catalogo / periodo_catalogo a lista de grupos
        $gruposPorCat = null;
        $filtrarAnioCat = !in_array('anio_catalogo', $excludeList, true) && !empty($filters['anio_catalogo']);
        $filtrarPerCat = !in_array('periodo_catalogo', $excludeList, true) && !empty($filters['periodo_catalogo']);
        if ($filtrarAnioCat || $filtrarPerCat) {
            $gruposPorCat = [];
            foreach (self::getCatalogoDemandas(false) as $c) {
                if ($filtrarAnioCat && !in_array((string)$c['anio'], $filters['anio_catalogo'], true)) {
                    continue;
                }
                if ($filtrarPerCat && !in_array((string)$c['periodo'], $filters['periodo_catalogo'], true)) {
                    continue;
                }
                $gruposPorCat[] = (string)$c['grupo_demanda'];
            }
            if (empty($gruposPorCat)) {
                $gruposPorCat = ['__NINGUNO__'];
            }
        }

        $gruposExplicitos = (!in_array('grupo_demanda', $excludeList, true) && !empty($filters['grupo_demanda']))
            ? $filters['grupo_demanda']
            : null;

        $gruposFinal = null;
        if ($gruposPorCat !== null && $gruposExplicitos !== null) {
            $inter = array_values(array_intersect($gruposPorCat, $gruposExplicitos));
            $gruposFinal = !empty($inter) ? $inter : ['__NINGUNO__'];
        } elseif ($gruposExplicitos !== null) {
            $gruposFinal = $gruposExplicitos;
        } elseif ($gruposPorCat !== null) {
            $gruposFinal = $gruposPorCat;
        }

        if ($gruposFinal !== null) {
            $ph = implode(',', array_fill(0, count($gruposFinal), '?'));
            $conditions[] = "d.grupo_demanda IN ($ph)";
            foreach ($gruposFinal as $gVal) {
                $types .= 's';
                $params[] = $gVal;
            }
        }

        $directCols = [
            'mercado'    => 'd.mercado',
            'submercado' => 'd.submercado',
            'item'       => 'd.item_demanda',
        ];

        foreach ($directCols as $key => $column) {
            if (in_array($key, $excludeList, true) || empty($filters[$key])) {
                continue;
            }
            $placeholders = implode(',', array_fill(0, count($filters[$key]), '?'));
            $conditions[] = "$column IN ($placeholders)";
            foreach ($filters[$key] as $valor) {
                $types .= 's';
                $params[] = $valor;
            }
        }

        if (!in_array('semana', $excludeList, true)) {
            if ($filters['semana_desde'] !== '') {
                $conditions[] = 'd.semana >= ?';
                $types .= 's';
                $params[] = $filters['semana_desde'];
            }
            if ($filters['semana_hasta'] !== '') {
                $conditions[] = 'd.semana <= ?';
                $types .= 's';
                $params[] = $filters['semana_hasta'];
            }
            if (($filters['semestre_datos'] ?? '') === 'S1') {
                $conditions[] = 'CAST(SUBSTRING(TRIM(d.semana), 3, 2) AS UNSIGNED) <= 26';
            } elseif (($filters['semestre_datos'] ?? '') === 'S2') {
                $conditions[] = 'CAST(SUBSTRING(TRIM(d.semana), 3, 2) AS UNSIGNED) >= 27';
            }
        }

        return ['WHERE ' . implode(' AND ', $conditions), $types, $params];
    }

    private static function fetchAll($conexion, string $sql, string $types, array $params): array
    {
        $stmt = $conexion->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if ($types !== '' && !empty($params)) {
            $bindArgs = [$types];
            foreach ($params as $idx => $value) {
                $bindArgs[] = &$params[$idx];
            }
            call_user_func_array([$stmt, 'bind_param'], $bindArgs);
        }

        if (!$stmt->execute()) {
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();
        $rows = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $result->free();
        }
        $stmt->close();
        return $rows;
    }

    private static function errorResponse(string $message): array
    {
        return [
            'ok'               => false,
            'message'          => $message,
            'semanas'          => [],
            'filas'                 => [],
            'resumenFlorColor'      => [],
            'resumenGrupoFlorColor' => [],
            'totalesPorSemana'      => [],
            'totalGeneral'     => 0,
            'totalS1'          => 0,
            'totalS2'          => 0,
            'promedioSemanal'  => 0,
            'totalVariedades'  => 0,
            'variedadesPorFlor'=> [],
            'semanaPico'       => '',
            'cantidadPico'     => 0,
            'agrupador'        => self::RESUMEN_POR_DEFECTO,
            'gruposResumen'    => [],
            'resumen'          => [],
        ];
    }
}
