-- ============================================================================
-- Migración: Optimización del proceso Generar Informes Siembras (table=14)
-- Tabla afectada: viewsowing, greenhouses, hplane, plane
-- Procedimientos: actualizar_gh_id, borrar_e_insertar_hplane_ultimas_15_semanas
-- ============================================================================

-- 1. Ampliar capacidad de viewsowing.valor (evita overflow en DECIMAL(10,4) >= 1,000,000)
ALTER TABLE viewsowing MODIFY COLUMN valor DECIMAL(14,4) DEFAULT NULL;

-- 2. Índices de consulta y mantenimiento (idempotentes mediante procedimiento temporal)
DROP PROCEDURE IF EXISTS sp_migracion_indices_viewreportsp;
DELIMITER $$
CREATE PROCEDURE sp_migracion_indices_viewreportsp()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'viewsowing' AND INDEX_NAME = 'idx_viewsowing_tipo_fecha'
    ) THEN
        ALTER TABLE viewsowing ADD INDEX idx_viewsowing_tipo_fecha (tipo, fecha);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'viewsowing' AND INDEX_NAME = 'idx_viewsowing_temporada_variedad'
    ) THEN
        ALTER TABLE viewsowing ADD INDEX idx_viewsowing_temporada_variedad (temporada, variedad);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'greenhouses' AND INDEX_NAME = 'idx_gh_lookup'
    ) THEN
        ALTER TABLE greenhouses ADD INDEX idx_gh_lookup (finca_id, bloque, nave, cama, tabla);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hplane' AND INDEX_NAME = 'idx_hplane_fecha_siembra'
    ) THEN
        ALTER TABLE hplane ADD INDEX idx_hplane_fecha_siembra (fecha_siembra);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'plane' AND INDEX_NAME = 'idx_plane_fecha_siembra'
    ) THEN
        ALTER TABLE plane ADD INDEX idx_plane_fecha_siembra (fecha_siembra);
    END IF;
END $$
DELIMITER ;

CALL sp_migracion_indices_viewreportsp();
DROP PROCEDURE IF EXISTS sp_migracion_indices_viewreportsp;

-- 3. Optimización de actualizar_gh_id (elimina full scan anidado y solo actualiza cambios)
DROP PROCEDURE IF EXISTS actualizar_gh_id;
DELIMITER $$
CREATE DEFINER=`root`@`%` PROCEDURE `actualizar_gh_id`()
BEGIN
    UPDATE plane p
    LEFT JOIN farms f ON f.nombre = p.finca
    LEFT JOIN greenhouses g
        ON g.finca_id = f.id
       AND g.bloque = p.bloque
       AND g.nave = p.nave
       AND g.cama = p.cama
       AND g.tabla = p.tabla
    SET p.gh_id = g.id
    WHERE NOT (p.gh_id <=> g.id);
END $$
DELIMITER ;

-- 4. Transaccionalidad y protección contra NULLs en borrar_e_insertar_hplane_ultimas_15_semanas
DROP PROCEDURE IF EXISTS borrar_e_insertar_hplane_ultimas_15_semanas;
DELIMITER $$
CREATE DEFINER=`root`@`%` PROCEDURE `borrar_e_insertar_hplane_ultimas_15_semanas`()
BEGIN
    DECLARE lunes_inicio DATE;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET lunes_inicio = DATE_SUB(
        DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY),
        INTERVAL 15 WEEK
    );

    START TRANSACTION;

    DELETE FROM hplane
    WHERE fecha_siembra >= lunes_inicio;

    INSERT INTO hplane (
        finca,
        bloque,
        variedad,
        temporada,
        variedad_rem,
        temporada_rem,
        tipo_siembra,
        fecha_siembra,
        plantas,
        maquilador
    )
    SELECT
        finca,
        bloque,
        variedad,
        temporada,
        COALESCE(variedad_reem, ''),
        COALESCE(cosecha_reem, ''),
        COALESCE(tipo_siembra, ''),
        fecha_siembra,
        plantas,
        origen
    FROM plane
    WHERE fecha_siembra >= lunes_inicio;

    COMMIT;
END $$
DELIMITER ;
