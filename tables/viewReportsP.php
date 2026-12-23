<?php
// Traer conexión
require("../funciones/conexion.php");

$errores = [];
$exitosas = 0;
$enTransaccion = false;

$limpiarResultados = function (mysqli $conn): void {
    while ($conn->more_results() && $conn->next_result()) {
        if ($res = $conn->store_result()) {
            $res->free();
        }
    }
};

// ============================================================================
// DEFINICIÓN DE CONSULTAS SQL (sin program_add_pto)
// ============================================================================
$columnasDestino = "(fecha, finca, bloque, producto, variedad, `año`, temporada, tipo, fecha_pico, tipo_siembra, maquilador, valor)";

$consultas = [
    // ------------------------------------------------------------------------
    // SIEMBRAS TEÓRICAS - PROGRAMF (usa fecha_siembra)
    // ------------------------------------------------------------------------
    'TeoSiembra' => "
        INSERT INTO viewsowing {$columnasDestino}
        SELECT
            a.fecha_siembra AS fecha,
            a.finca,
            a.bloque,
            COALESCE(NULLIF(v.producto, ''), a.producto) AS producto,
            a.variedad,
            COALESCE(b.`año`, a.programa) AS `año`,
            a.temporada_obj AS temporada,
            'TEO_SIEMBRA' AS tipo,
            COALESCE(b.fecha_pico, a.fecha_pico) AS fecha_pico,
            IF(a.ciclo = 1, '1PICO', 'CONTINUA') AS tipo_siembra,
            '' AS maquilador,
            SUM(a.plantas) AS valor
        FROM programf AS a
        LEFT JOIN seasons AS b ON b.nombre = a.temporada_obj
        LEFT JOIN varieties AS v ON v.nombre = a.variedad
        WHERE a.plantas > 0
            AND COALESCE(NULLIF(v.producto, ''), a.producto) IN ('CLAVEL', 'MINICLAVEL')
            AND a.estado = 1
            AND a.fecha_siembra IS NOT NULL
            AND a.fecha_siembra > '1900-01-01'
        GROUP BY
            a.fecha_siembra,
            a.finca,
            a.bloque,
            COALESCE(NULLIF(v.producto, ''), a.producto),
            a.variedad,
            COALESCE(b.`año`, a.programa),
            a.temporada_obj,
            COALESCE(b.fecha_pico, a.fecha_pico),
            IF(a.ciclo = 1, '1PICO', 'CONTINUA')
    ",

    // ------------------------------------------------------------------------
    // ENSARTE TEÓRICO - PROGRAM (usa fecha_ensarte)
    // ------------------------------------------------------------------------
    'TeoEnsarte' => "
        INSERT INTO viewsowing {$columnasDestino}
        SELECT
            a.fecha_ensarte AS fecha,
            '' AS finca,
            '0' AS bloque,
            COALESCE(NULLIF(v.producto, ''), a.producto) AS producto,
            a.variedad,
            COALESCE(b.`año`, a.programa) AS `año`,
            a.temporada_obj AS temporada,
            'TEO_ENSARTE' AS tipo,
            COALESCE(b.fecha_pico, a.fecha_pico) AS fecha_pico,
            a.tipo AS tipo_siembra,
            br.nombre AS maquilador,
            SUM(a.plantas) AS valor
        FROM program AS a
        LEFT JOIN seasons AS b ON b.nombre = a.temporada_obj
        LEFT JOIN varieties AS v ON v.nombre = a.variedad
        LEFT JOIN breeders AS br ON br.id = a.casa_id
        WHERE a.plantas > 0
            AND COALESCE(NULLIF(v.producto, ''), a.producto) IN ('CLAVEL', 'MINICLAVEL')
            AND a.estado = 1
            AND a.raiz = 0
            AND a.fecha_ensarte IS NOT NULL
            AND a.fecha_ensarte > '1900-01-01'
        GROUP BY
            a.fecha_ensarte,
            COALESCE(NULLIF(v.producto, ''), a.producto),
            a.variedad,
            COALESCE(b.`año`, a.programa),
            a.temporada_obj,
            COALESCE(b.fecha_pico, a.fecha_pico),
            a.tipo,
            br.nombre
    ",

    // ------------------------------------------------------------------------
    // COSECHA TEÓRICA - PROGRAM (usa fecha_cosecha)
    // ------------------------------------------------------------------------
    'TeoCosecha' => "
        INSERT INTO viewsowing {$columnasDestino}
        SELECT
            a.fecha_cosecha AS fecha,
            '' AS finca,
            '0' AS bloque,
            COALESCE(NULLIF(v.producto, ''), a.producto) AS producto,
            a.variedad,
            COALESCE(b.`año`, a.programa) AS `año`,
            a.temporada_obj AS temporada,
            'TEO_COSECHA' AS tipo,
            COALESCE(b.fecha_pico, a.fecha_pico) AS fecha_pico,
            a.tipo AS tipo_siembra,
            br.nombre AS maquilador,
            SUM(a.plantas) AS valor
        FROM program AS a
        LEFT JOIN seasons AS b ON b.nombre = a.temporada_obj
        LEFT JOIN varieties AS v ON v.nombre = a.variedad
        LEFT JOIN breeders AS br ON br.id = a.casa_id
        WHERE a.plantas > 0
            AND COALESCE(NULLIF(v.producto, ''), a.producto) IN ('CLAVEL', 'MINICLAVEL')
            AND a.estado = 1
            AND a.raiz = 0
            AND a.fecha_cosecha IS NOT NULL
            AND a.fecha_cosecha > '1900-01-01'
        GROUP BY
            a.fecha_cosecha,
            COALESCE(NULLIF(v.producto, ''), a.producto),
            a.variedad,
            COALESCE(b.`año`, a.programa),
            a.temporada_obj,
            COALESCE(b.fecha_pico, a.fecha_pico),
            a.tipo,
            br.nombre
    ",

    // ------------------------------------------------------------------------
    // SIEMBRA REAL - HPLANE (usa fecha_siembra; CONVERT para aprovechar índices)
    // ------------------------------------------------------------------------
    'Siembra' => "
        INSERT INTO viewsowing {$columnasDestino}
        SELECT
            a.fecha_siembra AS fecha,
            a.finca,
            a.bloque,
            v.producto,
            a.variedad,
            b.`año`,
            a.temporada,
            'SIEMBRA' AS tipo,
            b.fecha_pico,
            a.tipo_siembra,
            a.maquilador,
            SUM(a.plantas) AS valor
        FROM hplane AS a
        LEFT JOIN seasons AS b ON b.nombre = CONVERT(a.temporada USING latin1)
        LEFT JOIN varieties AS v ON v.nombre = CONVERT(a.variedad USING latin1)
        WHERE a.plantas > 0
            AND v.producto IN ('CLAVEL', 'MINICLAVEL')
            AND a.fecha_siembra IS NOT NULL
            AND a.fecha_siembra > '1900-01-01'
        GROUP BY
            a.fecha_siembra,
            a.finca,
            a.bloque,
            v.producto,
            a.variedad,
            b.`año`,
            a.temporada,
            b.fecha_pico,
            a.tipo_siembra,
            a.maquilador
    ",

    // ------------------------------------------------------------------------
    // ENSARTE REAL - PROGRAM (prevalece fecha teórica fecha_ensarte para medir cumplimiento;
    // fallback a fecha_ensarte_r solo si la teórica es nula/inválida)
    // ------------------------------------------------------------------------
    'Ensartes' => "
        INSERT INTO viewsowing {$columnasDestino}
        SELECT
            COALESCE(
                IF(a.fecha_ensarte > '1900-01-01', a.fecha_ensarte, NULL),
                IF(a.fecha_ensarte_r > '1900-01-01', a.fecha_ensarte_r, NULL)
            ) AS fecha,
            'PROPAGACION' AS finca,
            '0' AS bloque,
            COALESCE(NULLIF(v.producto, ''), a.producto) AS producto,
            a.variedad,
            COALESCE(b.`año`, a.programa) AS `año`,
            a.temporada_obj AS temporada,
            'ENSARTE' AS tipo,
            COALESCE(b.fecha_pico, a.fecha_pico) AS fecha_pico,
            a.tipo AS tipo_siembra,
            br.nombre AS maquilador,
            SUM(a.esquejes_ensarte) AS valor
        FROM program AS a
        LEFT JOIN seasons AS b ON b.nombre = a.temporada_obj
        LEFT JOIN varieties AS v ON v.nombre = a.variedad
        LEFT JOIN breeders AS br ON br.id = a.casa_id
        WHERE a.esquejes_ensarte > 0
            AND COALESCE(NULLIF(v.producto, ''), a.producto) IN ('CLAVEL', 'MINICLAVEL')
            AND a.estado = 1
            AND a.raiz = 0
            AND COALESCE(
                IF(a.fecha_ensarte > '1900-01-01', a.fecha_ensarte, NULL),
                IF(a.fecha_ensarte_r > '1900-01-01', a.fecha_ensarte_r, NULL)
            ) IS NOT NULL
        GROUP BY
            COALESCE(
                IF(a.fecha_ensarte > '1900-01-01', a.fecha_ensarte, NULL),
                IF(a.fecha_ensarte_r > '1900-01-01', a.fecha_ensarte_r, NULL)
            ),
            COALESCE(NULLIF(v.producto, ''), a.producto),
            a.variedad,
            COALESCE(b.`año`, a.programa),
            a.temporada_obj,
            COALESCE(b.fecha_pico, a.fecha_pico),
            a.tipo,
            br.nombre
    ",

    // ------------------------------------------------------------------------
    // COSECHA REAL - PROGRAM (prevalece fecha teórica fecha_cosecha para medir cumplimiento;
    // fallback a fecha_cosecha_r solo si la teórica es nula/inválida)
    // ------------------------------------------------------------------------
    'Cosechas' => "
        INSERT INTO viewsowing {$columnasDestino}
        SELECT
            COALESCE(
                IF(a.fecha_cosecha > '1900-01-01', a.fecha_cosecha, NULL),
                IF(a.fecha_cosecha_r > '1900-01-01', a.fecha_cosecha_r, NULL)
            ) AS fecha,
            'PROPAGACION' AS finca,
            '0' AS bloque,
            COALESCE(NULLIF(v.producto, ''), a.producto) AS producto,
            a.variedad,
            COALESCE(b.`año`, a.programa) AS `año`,
            a.temporada_obj AS temporada,
            'COSECHA' AS tipo,
            COALESCE(b.fecha_pico, a.fecha_pico) AS fecha_pico,
            a.tipo AS tipo_siembra,
            br.nombre AS maquilador,
            SUM(a.esquejes_cosecha) AS valor
        FROM program AS a
        LEFT JOIN seasons AS b ON b.nombre = a.temporada_obj
        LEFT JOIN varieties AS v ON v.nombre = a.variedad
        LEFT JOIN breeders AS br ON br.id = a.casa_id
        WHERE a.esquejes_cosecha > 0
            AND COALESCE(NULLIF(v.producto, ''), a.producto) IN ('CLAVEL', 'MINICLAVEL')
            AND a.estado = 1
            AND a.raiz = 0
            AND COALESCE(
                IF(a.fecha_cosecha > '1900-01-01', a.fecha_cosecha, NULL),
                IF(a.fecha_cosecha_r > '1900-01-01', a.fecha_cosecha_r, NULL)
            ) IS NOT NULL
        GROUP BY
            COALESCE(
                IF(a.fecha_cosecha > '1900-01-01', a.fecha_cosecha, NULL),
                IF(a.fecha_cosecha_r > '1900-01-01', a.fecha_cosecha_r, NULL)
            ),
            COALESCE(NULLIF(v.producto, ''), a.producto),
            a.variedad,
            COALESCE(b.`año`, a.programa),
            a.temporada_obj,
            COALESCE(b.fecha_pico, a.fecha_pico),
            a.tipo,
            br.nombre
    ",
];

$totalConsultas = count($consultas);

// ============================================================================
// EJECUCIÓN CONTROLADA (SPs + RECARGA ATÓMICA EN TRANSACCIÓN)
// ============================================================================
try {
    // 1. Actualizar gh_id en plane
    if (!$conexion->query("CALL actualizar_gh_id()")) {
        throw new RuntimeException("Error en CALL actualizar_gh_id(): " . $conexion->error);
    }
    $limpiarResultados($conexion);

    // 2. Sincronizar hplane (últimas 15 semanas)
    if (!$conexion->query("CALL borrar_e_insertar_hplane_ultimas_15_semanas()")) {
        throw new RuntimeException("Error en CALL borrar_e_insertar_hplane_ultimas_15_semanas(): " . $conexion->error);
    }
    $limpiarResultados($conexion);

    // 3. Recarga atómica de viewsowing (DELETE + INSERTs dentro de transacción InnoDB)
    if (!$conexion->begin_transaction()) {
        throw new RuntimeException("No se pudo iniciar transacción: " . $conexion->error);
    }
    $enTransaccion = true;

    if (!$conexion->query("DELETE FROM viewsowing")) {
        throw new RuntimeException("Error al limpiar viewsowing: " . $conexion->error);
    }

    foreach ($consultas as $nombre => $sql) {
        if (!$conexion->query($sql)) {
            throw new RuntimeException("Error en {$nombre}: " . $conexion->error);
        }
        $exitosas++;
    }

    if (!$conexion->commit()) {
        throw new RuntimeException("Error al confirmar transacción: " . $conexion->error);
    }
    $enTransaccion = false;
} catch (Throwable $e) {
    if ($enTransaccion) {
        $conexion->rollback();
    }
    $errores[] = $e->getMessage();
}

// ============================================================================
// CIERRE DE CONEXIÓN
// ============================================================================
$conexion->close();

// ============================================================================
// MENSAJE DE RESULTADO (HTTP 500 si hubo error para que AJAX lo detecte)
// ============================================================================
if (count($errores) > 0) {
    if (!headers_sent()) {
        http_response_code(500);
    }
    $mensaje = "✗ Proceso abortado (rollback aplicado). Consultas exitosas: {$exitosas}/{$totalConsultas}\n";
    $mensaje .= "Errores encontrados:\n" . implode("\n", $errores);
    error_log($mensaje);
    echo $mensaje;
} else {
    $mensaje = "✓ Proceso completado exitosamente: viewsowing actualizada ({$exitosas}/{$totalConsultas} consultas ejecutadas)";
    error_log($mensaje);
    echo $mensaje . "\n";
}
