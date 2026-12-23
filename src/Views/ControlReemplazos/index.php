<?php
/**
 * Vista: Reporte de Control de Siembras de Reemplazo
 * Control de cumplimiento:
 *  - Nivel 1 (Objetivo): Misma Variedad
 *  - Nivel 2 (Segunda instancia): Mismo Color (otra variedad)
 *  - Consolidado: Cumplimiento de Color Total (Nivel 1 + Nivel 2)
 *  - Desviación: Diferente Color
 */
$anios               = $opciones['anios'] ?? [];
$anioDefault         = (int)($opciones['anio_default'] ?? date('Y'));
$fincas              = $opciones['fincas'] ?? [];
$bloques             = $opciones['bloques'] ?? [];
$flores              = $opciones['flores'] ?? [];
$coloresAnteriores   = $opciones['colores_anteriores'] ?? [];
$coloresNuevos       = $opciones['colores_nuevos'] ?? [];
$variedadesAnteriores= $opciones['variedades_anteriores'] ?? [];
$variedadesNuevas    = $opciones['variedades_nuevas'] ?? [];
$maquiladores        = $opciones['maquiladores'] ?? [];
?>
<link rel="stylesheet" href="scripts/crud_tables.css?v=2">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
    .cr-wrapper {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
    }

    .cr-btn-teal {
        background-color: #00796B !important;
        border-color: #00796B !important;
        color: #ffffff !important;
        font-weight: 600 !important;
    }
    .cr-btn-teal:hover {
        background-color: #005b4f !important;
        border-color: #005b4f !important;
        color: #ffffff !important;
    }

    /* Barra de controles rápidos */
    .cr-toolbar {
        background: #ffffff;
        border: 1px solid #e2ebe9;
        border-radius: 14px;
        padding: 0.75rem 1rem;
        margin-bottom: 1rem;
        box-shadow: 0 4px 14px rgba(0, 77, 64, 0.04);
    }

    .cr-toolbar-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        display: block;
        margin-bottom: 0.25rem;
    }

    .cr-seg .btn.active {
        background-color: #00796B;
        border-color: #00796B;
        color: #ffffff;
    }

    /* KPI Cards */
    .cr-kpi-card {
        background: #ffffff;
        border: 1px solid #e2ebe9;
        border-radius: 14px;
        padding: 1rem 1.1rem;
        height: 100%;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }

    .cr-kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        bottom: 0;
        width: 5px;
        background: var(--kpi-accent, #00796B);
    }

    .cr-kpi-card.cr-clickable {
        cursor: pointer;
    }
    .cr-kpi-card.cr-clickable:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
    }
    .cr-kpi-card.cr-active-filter {
        box-shadow: 0 0 0 2px var(--kpi-accent, #00796B), 0 8px 20px rgba(15, 23, 42, 0.1);
    }

    .cr-kpi-title {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
    }

    .cr-kpi-value {
        font-size: 1.75rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
        margin: 0.25rem 0;
    }

    .cr-kpi-sub {
        font-size: 0.78rem;
        color: #475569;
    }

    .cr-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .cr-progress {
        height: 7px;
        border-radius: 999px;
        background-color: #f1f5f9;
        overflow: hidden;
        margin-top: 0.55rem;
    }

    /* Tarjetas de gráficas y pestañas */
    .cr-card {
        background: #ffffff;
        border: 1px solid #e2ebe9;
        border-radius: 16px;
        box-shadow: 0 6px 22px rgba(0, 77, 64, 0.04);
        margin-bottom: 1.1rem;
    }

    .cr-card-header {
        padding: 0.9rem 1.15rem 0.65rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .cr-card-title {
        font-size: 0.94rem;
        font-weight: 700;
        color: #17312d;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }

    .cr-card-sub {
        font-size: 0.76rem;
        color: #64748b;
    }

    /* Barra segmentada horizontal (semaforización inline) */
    .cr-stacked-bar {
        display: flex;
        height: 10px;
        border-radius: 999px;
        overflow: hidden;
        background: #f1f5f9;
        min-width: 110px;
    }
    .cr-stacked-bar .seg-mv { background: #10B981; }
    .cr-stacked-bar .seg-mc { background: #F59E0B; }
    .cr-stacked-bar .seg-dc { background: #EF4444; }

    /* Swatches de color de flor */
    .cr-color-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.78rem;
        font-weight: 600;
        color: #1e293b;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 0.14rem 0.55rem 0.14rem 0.38rem;
        white-space: nowrap;
    }

    .cr-color-dot {
        width: 11px;
        height: 11px;
        border-radius: 50%;
        border: 1px solid rgba(15, 23, 42, 0.22);
        flex-shrink: 0;
    }

    /* Badges de cumplimiento */
    .cr-badge-mv {
        background-color: #dcfce7 !important;
        color: #166534 !important;
        border: 1px solid #86efac;
    }
    .cr-badge-mc {
        background-color: #fef3c7 !important;
        color: #92400e !important;
        border: 1px solid #fcd34d;
    }
    .cr-badge-dc {
        background-color: #fee2e2 !important;
        color: #991b1b !important;
        border: 1px solid #fca5a5;
    }
    .cr-badge-sd {
        background-color: #f1f5f9 !important;
        color: #475569 !important;
        border: 1px solid #cbd5e1;
    }

    /* Chips de filtros activos */
    .cr-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        background: #e6f4f1;
        color: #004D40;
        border: 1px solid #99d5cc;
        border-radius: 999px;
        padding: 0.18rem 0.6rem;
        font-size: 0.74rem;
        font-weight: 600;
        cursor: pointer;
    }
    .cr-chip:hover {
        background: #ccebe5;
    }

    /* Tabs modernas */
    .cr-tabs .nav-link {
        color: #475569;
        font-weight: 600;
        font-size: 0.84rem;
        border: none;
        border-bottom: 3px solid transparent;
        padding: 0.7rem 1rem;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }
    .cr-tabs .nav-link:hover {
        color: #00796B;
        border-bottom-color: #b2dfdb;
    }
    .cr-tabs .nav-link.active {
        color: #00796B;
        background: transparent;
        border-bottom-color: #00796B;
    }

    /* Offcanvas de filtros */
    .cr-offcanvas.offcanvas {
        --bs-offcanvas-width: 340px;
    }
    .cr-offcanvas .select2-container {
        width: 100% !important;
    }
    .cr-offcanvas .select2-container--default .select2-selection--multiple {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        min-height: 36px;
        padding: 2px 4px;
    }

    .cr-table-compact th {
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #475569;
        white-space: nowrap;
        background: #f8fafc;
    }
    .cr-table-compact td {
        font-size: 0.82rem;
        vertical-align: middle;
    }

    .cr-clickable-row {
        cursor: pointer;
    }
    .cr-clickable-row:hover td {
        background-color: #f0fdfa !important;
    }

    /* Loading overlay */
    .cr-loading-overlay {
        position: fixed;
        inset: 0;
        background: rgba(255, 255, 255, 0.55);
        z-index: 1080;
        display: none;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(2px);
    }
    .cr-loading-overlay.show {
        display: flex;
    }
</style>

<div class="cr-wrapper">
    <!-- Loading Overlay -->
    <div id="crLoading" class="cr-loading-overlay" aria-hidden="true">
        <div class="bg-white border shadow-sm rounded-4 px-4 py-3 d-flex align-items-center gap-3">
            <div class="spinner-border text-success spinner-border-sm" role="status"></div>
            <span class="fw-semibold text-dark small">Calculando indicadores de reemplazo...</span>
        </div>
    </div>

    <!-- Page Header Banner -->
    <div class="crud-page-header d-print-none">
        <div class="crud-header-left">
            <div class="crud-header-icon">
                <span class="material-icons">published_with_changes</span>
            </div>
            <div>
                <h1 class="crud-page-title">Control de Siembras de Reemplazo</h1>
                <div class="crud-page-subtitle">
                    <span class="crud-page-badge">Indicadores hplane</span>
                    <span class="text-muted d-none d-sm-inline">• Cumplimiento por Misma Variedad y Mismo Color</span>
                </div>
            </div>
        </div>
        <div class="crud-header-actions">
            <button type="button" id="crBtnExportCsv" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 fw-semibold">
                <span class="material-icons" style="font-size: 1rem;">file_download</span>
                Exportar CSV
            </button>
            <button type="button" class="btn cr-btn-teal btn-sm d-inline-flex align-items-center gap-1"
                    data-bs-toggle="offcanvas" data-bs-target="#crFiltros" aria-controls="crFiltros">
                <span class="material-icons" style="font-size: 1rem;">tune</span>
                Filtros Avanzados
                <span id="crFiltrosBadge" class="badge rounded-pill bg-light text-dark ms-1 d-none">0</span>
            </button>
        </div>
    </div>

    <!-- Barra de Controles Rápidos -->
    <div class="cr-toolbar">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="cr-toolbar-label" for="crQuickAnio">Año</label>
                <select id="crQuickAnio" class="form-select form-select-sm">
                    <option value="">Todos los años</option>
                    <?php foreach ($anios as $anio): ?>
                        <option value="<?php echo (int)$anio; ?>" <?php echo ((int)$anio === $anioDefault) ? 'selected' : ''; ?>>
                            <?php echo (int)$anio; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="cr-toolbar-label" for="crQuickFinca">Finca</label>
                <select id="crQuickFinca" class="form-select form-select-sm">
                    <option value="">Todas las fincas</option>
                    <?php foreach ($fincas as $finca): ?>
                        <option value="<?php echo htmlspecialchars((string)$finca); ?>">
                            <?php echo htmlspecialchars((string)$finca); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="cr-toolbar-label" for="crQuickFlor">Flor</label>
                <select id="crQuickFlor" class="form-select form-select-sm">
                    <option value="">Todas</option>
                    <?php foreach ($flores as $flor): ?>
                        <?php $florLabel = $flor === 'CLA' ? 'CLA - Clavel' : ($flor === 'CM0' ? 'CM0 - Miniclavel' : $flor); ?>
                        <option value="<?php echo htmlspecialchars((string)$flor); ?>">
                            <?php echo htmlspecialchars((string)$florLabel); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <span class="cr-toolbar-label">Base de Indicadores</span>
                <div class="btn-group btn-group-sm w-100 cr-seg" role="group" aria-label="Base de cálculo">
                    <button type="button" class="btn btn-outline-secondary active" data-metric="plantas">
                        Plantas
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-metric="registros">
                        Siembras / Reg.
                    </button>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <span class="cr-toolbar-label">Agrupación Temporal</span>
                <div class="btn-group btn-group-sm w-100 cr-seg" role="group" aria-label="Agrupación temporal">
                    <button type="button" class="btn btn-outline-secondary active" data-group="mes">Mes</button>
                    <button type="button" class="btn btn-outline-secondary" data-group="semana">Semana</button>
                    <button type="button" class="btn btn-outline-secondary" data-group="anio">Año</button>
                </div>
            </div>
        </div>
        <!-- Chips de filtros activos -->
        <div id="crActiveChips" class="d-flex flex-wrap align-items-center gap-2 mt-2 d-none"></div>
    </div>

    <!-- KPI Cards Grid -->
    <div class="row g-3 mb-3">
        <!-- 1. Total Reemplazos -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="cr-kpi-card cr-clickable" data-kpi-estado="" style="--kpi-accent: #0f766e;" title="Clic para mostrar todos los estados">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="cr-kpi-title">Total Reemplazos</div>
                        <div class="cr-kpi-value" id="kpiTotalMain">0</div>
                        <div class="cr-kpi-sub" id="kpiTotalSub">0 registros</div>
                    </div>
                    <div class="cr-kpi-icon" style="background: #e6f4f1; color: #00796B;">
                        <span class="material-icons">yard</span>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center small text-muted">
                    <span id="kpiRangoFechas">Sin datos</span>
                    <span id="kpiSinDatoBadge" class="badge rounded-pill cr-badge-sd d-none"></span>
                </div>
            </div>
        </div>

        <!-- 2. Objetivo 1: Misma Variedad -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="cr-kpi-card cr-clickable" data-kpi-estado="MISMA_VARIEDAD" style="--kpi-accent: #10B981;" title="Clic para filtrar solo Misma Variedad">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="cr-kpi-title">1° Misma Variedad</div>
                        <div class="cr-kpi-value text-success" id="kpiMvPct">0.0%</div>
                        <div class="cr-kpi-sub" id="kpiMvSub">0 plantas • 0 reg.</div>
                    </div>
                    <div class="cr-kpi-icon" style="background: #dcfce7; color: #15803d;">
                        <span class="material-icons">verified</span>
                    </div>
                </div>
                <div class="cr-progress">
                    <div id="kpiMvBar" class="progress-bar bg-success" style="width: 0%;"></div>
                </div>
            </div>
        </div>

        <!-- 3. Objetivo 2: Mismo Color (Otra Variedad) -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="cr-kpi-card cr-clickable" data-kpi-estado="MISMO_COLOR" style="--kpi-accent: #F59E0B;" title="Clic para filtrar solo Mismo Color (otra variedad)">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="cr-kpi-title">2° Mismo Color (Otra Var.)</div>
                        <div class="cr-kpi-value" style="color: #b45309;" id="kpiMcPct">0.0%</div>
                        <div class="cr-kpi-sub" id="kpiMcSub">0 plantas • 0 reg.</div>
                    </div>
                    <div class="cr-kpi-icon" style="background: #fef3c7; color: #b45309;">
                        <span class="material-icons">palette</span>
                    </div>
                </div>
                <div class="cr-progress">
                    <div id="kpiMcBar" class="progress-bar bg-warning" style="width: 0%;"></div>
                </div>
            </div>
        </div>

        <!-- 4. Consolidado: Cumplimiento Total (Variedad o Color) -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="cr-kpi-card" style="--kpi-accent: #00796B; background: linear-gradient(135deg, #ffffff 0%, #f0fdfa 100%);">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="cr-kpi-title">Cumplimiento Color Total</div>
                        <div class="cr-kpi-value" style="color: #00695c;" id="kpiCumpPct">0.0%</div>
                        <div class="cr-kpi-sub" id="kpiCumpSub">Var. + Mismo Color</div>
                    </div>
                    <div class="cr-kpi-icon" style="background: #ccfbf1; color: #0f766e;">
                        <span class="material-icons">track_changes</span>
                    </div>
                </div>
                <div class="cr-progress">
                    <div id="kpiCumpBar" class="progress-bar" style="width: 0%; background-color: #00796B;"></div>
                </div>
            </div>
        </div>

        <!-- 5. Desviación: Diferente Color -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="cr-kpi-card cr-clickable" data-kpi-estado="DIFERENTE_COLOR" style="--kpi-accent: #EF4444;" title="Clic para filtrar solo Cambio de Color">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="cr-kpi-title">Cambio de Color</div>
                        <div class="cr-kpi-value text-danger" id="kpiDcPct">0.0%</div>
                        <div class="cr-kpi-sub" id="kpiDcSub">0 plantas • 0 reg.</div>
                    </div>
                    <div class="cr-kpi-icon" style="background: #fee2e2; color: #b91c1c;">
                        <span class="material-icons">warning_amber</span>
                    </div>
                </div>
                <div class="cr-progress">
                    <div id="kpiDcBar" class="progress-bar bg-danger" style="width: 0%;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sección de Gráficas Analíticas -->
    <div class="row g-3 mb-3">
        <!-- Evolución Temporal -->
        <div class="col-12 col-lg-8">
            <div class="cr-card h-100 mb-0">
                <div class="cr-card-header">
                    <div>
                        <h2 class="cr-card-title">
                            <span class="material-icons text-success" style="font-size: 1.15rem;">stacked_bar_chart</span>
                            Evolución del Cumplimiento de Reemplazos
                        </h2>
                        <div class="cr-card-sub">Volumen apilado por categoría y línea de % Cumplimiento Total (Misma Variedad + Mismo Color)</div>
                    </div>
                    <span id="crChartEvoLabel" class="badge rounded-pill bg-light text-dark border">Por Mes</span>
                </div>
                <div class="p-3">
                    <div style="position: relative; height: 300px;">
                        <canvas id="crChartEvolucion"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Distribución y Comparativo por Finca -->
        <div class="col-12 col-lg-4">
            <div class="cr-card h-100 mb-0 d-flex flex-column">
                <div class="cr-card-header">
                    <div>
                        <h2 class="cr-card-title">
                            <span class="material-icons text-success" style="font-size: 1.15rem;">donut_large</span>
                            Distribución y Fincas
                        </h2>
                        <div class="cr-card-sub">Participación global y desempeño por finca</div>
                    </div>
                </div>
                <div class="p-3 flex-grow-1 d-flex flex-column justify-content-between gap-3">
                    <div style="position: relative; height: 175px;">
                        <canvas id="crChartDona"></canvas>
                    </div>
                    <div id="crFincasResumen" class="border-top pt-2">
                        <!-- Renderizado dinámico por JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sección Tabular con Pestañas Bootstrap 5 -->
    <div class="cr-card">
        <div class="px-3 pt-2 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <ul class="nav nav-tabs cr-tabs border-bottom-0" id="crMainTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tab-colores-btn" data-bs-toggle="tab" data-bs-target="#tab-colores" type="button" role="tab">
                        <span class="material-icons" style="font-size: 1.05rem;">palette</span>
                        Resumen por Color
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-bloques-btn" data-bs-toggle="tab" data-bs-target="#tab-bloques" type="button" role="tab">
                        <span class="material-icons" style="font-size: 1.05rem;">domain</span>
                        Por Finca y Bloque
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-transiciones-btn" data-bs-toggle="tab" data-bs-target="#tab-transiciones" type="button" role="tab">
                        <span class="material-icons" style="font-size: 1.05rem;">swap_horiz</span>
                        Matriz de Reemplazos
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-detalle-btn" data-bs-toggle="tab" data-bs-target="#tab-detalle" type="button" role="tab">
                        <span class="material-icons" style="font-size: 1.05rem;">table_rows</span>
                        Detalle de Siembras
                        <span id="crTabDetalleCount" class="badge rounded-pill bg-secondary ms-1">0</span>
                    </button>
                </li>
            </ul>
            <div class="small text-muted pb-2 pb-md-0">
                <span class="material-icons align-middle" style="font-size: 0.95rem;">info</span>
                Haz clic en una fila de Color o Bloque para filtrar el detalle
            </div>
        </div>

        <div class="tab-content p-3">
            <!-- TAB 1: Resumen por Color -->
            <div class="tab-pane fade show active" id="tab-colores" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle cr-table-compact mb-0" id="tablaResumenColor">
                        <thead>
                            <tr>
                                <th>Color</th>
                                <th class="text-end">Plantas Salen</th>
                                <th class="text-end">Plantas Entran</th>
                                <th class="text-end">Balance Neto</th>
                                <th class="text-end">Misma Variedad</th>
                                <th class="text-end">Mismo Color (Otra Var.)</th>
                                <th class="text-end">Cambio de Color</th>
                                <th class="text-end">% Cumpl. Color</th>
                                <th style="min-width: 130px;">Distribución</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyResumenColor"></tbody>
                        <tfoot id="tfootResumenColor" class="table-light fw-bold"></tfoot>
                    </table>
                </div>
            </div>

            <!-- TAB 2: Resumen por Finca y Bloque -->
            <div class="tab-pane fade" id="tab-bloques" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle cr-table-compact mb-0" id="tablaResumenBloque">
                        <thead>
                            <tr>
                                <th>Finca</th>
                                <th class="text-center">Bloque</th>
                                <th class="text-end">Reg.</th>
                                <th class="text-end">Total Plantas</th>
                                <th class="text-end">Misma Variedad</th>
                                <th class="text-end">Mismo Color</th>
                                <th class="text-end">Cambio Color</th>
                                <th class="text-end">% Cumpl. Color</th>
                                <th style="min-width: 130px;">Distribución</th>
                                <th class="text-center">Última Siembra</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyResumenBloque"></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: Matriz de Transiciones -->
            <div class="tab-pane fade" id="tab-transiciones" role="tabpanel">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="small text-muted">
                        Agrupación de los reemplazos más frecuentes (Variedad Anterior → Variedad Sembrada).
                    </div>
                    <div class="btn-group btn-group-sm cr-seg" role="group" id="crTransFilterGroup">
                        <button type="button" class="btn btn-outline-secondary active" data-trans-filter="CAMBIOS">Solo Cambios de Variedad</button>
                        <button type="button" class="btn btn-outline-secondary" data-trans-filter="DIFERENTE_COLOR">Solo Cambios de Color</button>
                        <button type="button" class="btn btn-outline-secondary" data-trans-filter="TODOS">Todos</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle cr-table-compact mb-0" id="tablaTransiciones">
                        <thead>
                            <tr>
                                <th>Flor</th>
                                <th>Variedad Reemplazada</th>
                                <th>Color Anterior</th>
                                <th class="text-center"></th>
                                <th>Variedad Sembrada</th>
                                <th>Color Nuevo</th>
                                <th>Cumplimiento</th>
                                <th class="text-end">Registros</th>
                                <th class="text-end">Plantas</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyTransiciones"></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 4: Detalle de Siembras (DataTables Bootstrap 5) -->
            <div class="tab-pane fade" id="tab-detalle" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-sm align-middle cr-table-compact w-100" id="tablaDetalleReemplazos">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Sem.</th>
                                <th>Finca</th>
                                <th class="text-center">Blq.</th>
                                <th class="text-center">Flor</th>
                                <th>Variedad Reemplazada</th>
                                <th>Color Ant.</th>
                                <th>Temp. Ant.</th>
                                <th>Variedad Sembrada</th>
                                <th>Color Nuevo</th>
                                <th>Temp. Nueva</th>
                                <th class="text-end">Plantas</th>
                                <th>Maquilador</th>
                                <th class="text-center">Cumplimiento</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Offcanvas Lateral de Filtros Avanzados (Bootstrap 5) -->
<div class="offcanvas offcanvas-end cr-offcanvas" tabindex="-1" id="crFiltros" aria-labelledby="crFiltrosLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold d-flex align-items-center gap-2 text-dark" id="crFiltrosLabel">
            <span class="material-icons text-success">filter_list</span>
            Filtros Avanzados
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column gap-3">
        <div class="row g-2">
            <div class="col-6">
                <label class="form-label small fw-semibold mb-1" for="crFechaDesde">Fecha Desde</label>
                <input type="date" id="crFechaDesde" class="form-control form-control-sm">
            </div>
            <div class="col-6">
                <label class="form-label small fw-semibold mb-1" for="crFechaHasta">Fecha Hasta</label>
                <input type="date" id="crFechaHasta" class="form-control form-control-sm">
            </div>
        </div>

        <div>
            <label class="form-label small fw-semibold mb-1" for="crFilterEstado">Estado de Cumplimiento</label>
            <select id="crFilterEstado" class="form-select form-select-sm cr-select2" multiple>
                <option value="MISMA_VARIEDAD">1° Misma Variedad</option>
                <option value="MISMO_COLOR">2° Mismo Color (Otra Variedad)</option>
                <option value="DIFERENTE_COLOR">Cambio de Color</option>
                <option value="SIN_DATO_ANTERIOR">Sin Dato Anterior</option>
            </select>
        </div>

        <div>
            <label class="form-label small fw-semibold mb-1" for="crFilterBloque">Bloque</label>
            <select id="crFilterBloque" class="form-select form-select-sm cr-select2" multiple>
                <?php foreach ($bloques as $bloque): ?>
                    <option value="<?php echo htmlspecialchars((string)$bloque); ?>">Bloque <?php echo htmlspecialchars((string)$bloque); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="form-label small fw-semibold mb-1" for="crFilterColorAnt">Color Anterior (Reemplazado)</label>
            <select id="crFilterColorAnt" class="form-select form-select-sm cr-select2" multiple>
                <?php foreach ($coloresAnteriores as $col): ?>
                    <option value="<?php echo htmlspecialchars((string)$col); ?>"><?php echo htmlspecialchars((string)$col); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="form-label small fw-semibold mb-1" for="crFilterColorNuevo">Color Nuevo (Sembrado)</label>
            <select id="crFilterColorNuevo" class="form-select form-select-sm cr-select2" multiple>
                <?php foreach ($coloresNuevos as $col): ?>
                    <option value="<?php echo htmlspecialchars((string)$col); ?>"><?php echo htmlspecialchars((string)$col); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="form-label small fw-semibold mb-1" for="crFilterVarAnt">Variedad Reemplazada</label>
            <select id="crFilterVarAnt" class="form-select form-select-sm cr-select2" multiple>
                <?php foreach ($variedadesAnteriores as $var): ?>
                    <option value="<?php echo htmlspecialchars((string)$var); ?>"><?php echo htmlspecialchars((string)$var); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="form-label small fw-semibold mb-1" for="crFilterVarNueva">Variedad Sembrada</label>
            <select id="crFilterVarNueva" class="form-select form-select-sm cr-select2" multiple>
                <?php foreach ($variedadesNuevas as $var): ?>
                    <option value="<?php echo htmlspecialchars((string)$var); ?>"><?php echo htmlspecialchars((string)$var); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="form-label small fw-semibold mb-1" for="crFilterMaquilador">Maquilador</label>
            <select id="crFilterMaquilador" class="form-select form-select-sm cr-select2" multiple>
                <?php foreach ($maquiladores as $maq): ?>
                    <option value="<?php echo htmlspecialchars((string)$maq); ?>"><?php echo htmlspecialchars((string)$maq); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="p-3 border-top bg-light d-flex gap-2">
        <button type="button" id="crBtnLimpiarFiltros" class="btn btn-outline-secondary btn-sm flex-fill fw-semibold">
            Limpiar todo
        </button>
        <button type="button" id="crBtnAplicarFiltros" class="btn cr-btn-teal btn-sm flex-fill" data-bs-dismiss="offcanvas">
            Aplicar filtros
        </button>
    </div>
</div>

<script src="scripts/control_reemplazos.js?v=1"></script>
