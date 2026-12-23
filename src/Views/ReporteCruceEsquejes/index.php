<link rel="stylesheet" href="scripts/crud_tables.css?v=2">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
    .crud-page-header .crud-header-actions.report-actions-bar {
        margin-bottom: 0 !important;
        flex: 1 1 auto;
        justify-content: flex-end;
    }

    .crud-page-header .crud-page-subtitle {
        font-size: 0.85rem;
        margin-top: 0;
    }

    .input-filter {
        height: 36px;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 0.82rem !important;
        padding: 0.375rem 0.65rem;
        color: #1e293b;
        background-color: #ffffff;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .input-filter:focus {
        border-color: #00796B !important;
        box-shadow: 0 0 0 0.2rem rgba(0, 121, 107, 0.15) !important;
        outline: none;
    }

    /* Barra rápida de parámetros principales arriba de los KPIs */
    .cruce-toolbar-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 0.9rem 1.15rem;
        margin-bottom: 1.15rem;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.025);
    }

    .cruce-toolbar-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 0.25rem;
        display: block;
    }

    /* Estilos Select2 dentro del Offcanvas */
    #cruceEsquejesFiltros .select2-container {
        width: 100% !important;
    }

    #cruceEsquejesFiltros .select2-container--default .select2-selection--multiple {
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        min-height: 36px !important;
        padding: 2px 6px !important;
        cursor: text;
    }

    #cruceEsquejesFiltros .select2-container--default.select2-container--focus .select2-selection--multiple {
        border-color: #00796B !important;
        box-shadow: 0 0 0 0.2rem rgba(0, 121, 107, 0.15) !important;
        outline: 0;
    }

    #cruceEsquejesFiltros .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #e8f5e9 !important;
        border: 1px solid #c8e6c9 !important;
        color: #1b5e20 !important;
        border-radius: 6px !important;
        padding: 1px 7px !important;
        font-size: 0.74rem !important;
        font-weight: 600 !important;
        margin: 2px 3px 2px 0 !important;
    }

    #cruceEsquejesFiltros .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #2e7d32 !important;
        margin-right: 4px !important;
        font-weight: bold;
        border: none !important;
    }

    .select2-dropdown {
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12) !important;
        font-size: 0.82rem !important;
        z-index: 1060 !important;
    }

    /* Tarjetas KPI */
    .reportes-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
        margin-bottom: 1.25rem;
    }

    .reportes-kpi {
        padding: 1.05rem 1.2rem;
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .reportes-kpi:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(0, 77, 64, 0.08);
    }

    .reportes-kpi-label {
        color: #64748b;
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 700;
    }

    .reportes-kpi-icon-wrap {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .reportes-kpi-value {
        display: block;
        margin-top: 0.3rem;
        font-size: 1.75rem;
        line-height: 1.15;
        font-weight: 800;
        color: #0f172a;
    }

    .reportes-kpi-help {
        display: block;
        margin-top: 0.35rem;
        color: #64748b;
        font-size: 0.76rem;
    }

    /* Gráficos y Contenedores */
    .reportes-charts-grid {
        display: grid;
        grid-template-columns: 1.45fr 1fr;
        gap: 1rem;
        margin-bottom: 1.25rem;
    }

    .reportes-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03);
        padding: 1.2rem;
        min-width: 0;
        margin-bottom: 1.25rem;
    }

    .reportes-card h4 {
        margin: 0 0 0.75rem;
        font-size: 0.96rem;
        font-weight: 700;
        color: #0f172a;
    }

    .reportes-chart-wrap {
        position: relative;
        height: 295px;
    }

    /* Pestañas estilo corporativo */
    .cruce-nav-tabs {
        border-bottom: 2px solid #e2e8f0;
        gap: 0.35rem;
    }

    .cruce-nav-tabs .nav-link {
        border: none;
        border-bottom: 3px solid transparent;
        color: #64748b;
        font-weight: 600;
        font-size: 0.85rem;
        padding: 0.65rem 1rem;
        border-radius: 8px 8px 0 0;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }

    .cruce-nav-tabs .nav-link:hover {
        color: #00796B;
        background-color: #f8fafc;
    }

    .cruce-nav-tabs .nav-link.active {
        color: #00796B;
        border-bottom-color: #00796B;
        background-color: #f0fdf4;
        font-weight: 700;
    }

    .cruce-rule-pill {
        background-color: #f0fdfa;
        border: 1px solid #ccfbf1;
        color: #0f766e;
        border-radius: 8px;
        padding: 0.45rem 0.75rem;
        font-size: 0.78rem;
    }

    @media (max-width: 991.98px) {
        .reportes-kpi-grid,
        .reportes-charts-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .reportes-kpi-grid,
        .reportes-charts-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- Encabezado Principal -->
<div class="crud-page-header d-print-none no-print">
    <div class="crud-header-left">
        <div class="crud-header-icon">
            <span class="material-icons">compare_arrows</span>
        </div>
        <div>
            <div class="crud-page-subtitle">
                <span class="crud-page-badge">Propagación &bull; Siembras</span>
                <span class="text-muted d-none d-sm-inline">&bull; Cruce de Esquejes: Programado (`program`) vs. Recibido Maquilador (`EMV`) vs. Sembrado (`hplane`)</span>
            </div>
        </div>
    </div>
    <div class="crud-header-actions report-actions-bar mb-0">
        <span class="report-banner-status me-2" id="cruceEstado"></span>
        <button type="button" class="btn btn-sm btn-outline-success d-flex align-items-center me-1" onclick="ReporteCruceEsquejes.exportarCsvActivo()" title="Exportar tabla activa a Excel (CSV)">
            <span class="material-icons me-1" style="font-size:1.05rem;">download</span>
            Exportar Excel
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary d-flex align-items-center me-1" id="cruceFullscreenBtn" onclick="ReporteCruceEsquejes.toggleFullscreen()" title="Pantalla completa">
            <span class="material-icons" id="cruceFullscreenIcon" style="font-size:1.15rem;">fullscreen</span>
        </button>
        <button type="button" class="btn btn-sm btn-teal d-flex align-items-center" data-bs-toggle="offcanvas"
            data-bs-target="#cruceEsquejesFiltros" aria-controls="cruceEsquejesFiltros" title="Mostrar filtros avanzados">
            <span class="material-icons me-1" style="font-size:1rem;">filter_list</span>
            Filtros Avanzados
            <span class="badge rounded-pill bg-light text-dark ms-1 d-none" id="cruceFiltrosBadge">0</span>
        </button>
    </div>
</div>

<!-- Barra Rápida de Parámetros de Cruce (Programa, Rango Fechas hplane, Métrica EMV y Desfase) -->
<div class="cruce-toolbar-card d-print-none">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label class="cruce-toolbar-label" for="cePrograma">Programa / Maquila</label>
            <select id="cePrograma" class="form-select input-filter">
                <?php foreach (($filtrosOpciones['programas'] ?? ['2026', '2025']) as $prog): ?>
                    <option value="<?php echo htmlspecialchars((string)$prog); ?>" <?php echo ((int)$prog === 2026) ? 'selected' : ''; ?>>
                        Programa <?php echo htmlspecialchars((string)$prog); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="cruce-toolbar-label" for="ceFechaIni">Siembra Desde (hplane)</label>
            <input type="date" id="ceFechaIni" class="form-control input-filter" value="<?php echo htmlspecialchars($fechaIniDefault ?? '2026-01-01'); ?>">
        </div>
        <div class="col-6 col-md-2">
            <label class="cruce-toolbar-label" for="ceFechaFin">Siembra Hasta (hplane)</label>
            <input type="date" id="ceFechaFin" class="form-control input-filter" value="<?php echo htmlspecialchars($fechaFinDefault ?? '2026-12-31'); ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="cruce-toolbar-label" for="ceMetricaEmv">Métrica Maquilador (EMV)</label>
            <select id="ceMetricaEmv" class="form-select input-filter">
                <option value="total_con_adicional" selected>Total Recibido + Adicionales (Fact+Rep+Exc+Adic)</option>
                <option value="cantidad_recibida">Cantidad Recibida (Sin Adicionales antiguos)</option>
                <option value="facturado">Solo Facturado (Excluir Rep/Exc/Adic)</option>
            </select>
        </div>
        <div class="col-6 col-md-1">
            <label class="cruce-toolbar-label" for="ceDesfaseSem" title="Semanas de anticipación con que el maquilador envía el esqueje sin raíz (raiz=0)">Desfase s/r</label>
            <select id="ceDesfaseSem" class="form-select input-filter">
                <option value="6" selected>+6 sem</option>
                <option value="5">+5 sem</option>
                <option value="4">+4 sem</option>
                <option value="0">0 sem</option>
            </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button type="button" class="btn btn-sm btn-teal flex-fill d-flex align-items-center justify-content-center" style="height: 36px; border-radius: 8px;" onclick="ReporteCruceEsquejes.cargarDatos()">
                <span class="material-icons me-1" style="font-size: 1.05rem;">sync</span>
                Actualizar Cruce
            </button>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center justify-content-between mt-2 pt-2 border-top gap-2">
        <div class="cruce-rule-pill d-inline-flex align-items-center gap-2">
            <span class="material-icons" style="font-size: 1.05rem;">info_outline</span>
            <span>
                <strong>Regla de alineación:</strong> Envíos sin raíz (<code>raiz=0</code>, ej. Agrodex) se proyectan <strong>+6 semanas</strong> a su semana de siembra; envíos con raíz (<code>raiz=1</code>, ej. Cunday/Propagar) usan su misma semana. La ventana de <strong>&plusmn;1 semana</strong> concilia los despachos quincenales.
            </span>
        </div>
    </div>
</div>

<!-- Offcanvas Lateral de Filtros Avanzados -->
<div class="offcanvas offcanvas-end filtros-sidebar no-print" tabindex="-1" id="cruceEsquejesFiltros"
    data-bs-scroll="true" data-bs-backdrop="false" aria-labelledby="cruceEsquejesFiltrosLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="cruceEsquejesFiltrosLabel">
            <span class="material-icons" style="font-size: 1.2rem; color: #00796B;">filter_list</span>
            Filtros de Cruce
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>
    <div class="offcanvas-body">
        <!-- 1. Maquilador -->
        <div>
            <label class="filter-label" for="ceFiltroMaquilador">Maquilador / Proveedor</label>
            <select id="ceFiltroMaquilador" class="form-control select2-cruce" multiple data-placeholder="Todos">
                <?php foreach (($filtrosOpciones['maquiladores'] ?? []) as $maq): ?>
                    <option value="<?php echo htmlspecialchars($maq); ?>"><?php echo htmlspecialchars($maq); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- 2. Tipo de Raíz -->
        <div>
            <label class="filter-label" for="ceFiltroRaiz">Tipo de Esqueje (Raíz)</label>
            <select id="ceFiltroRaiz" class="form-control select2-cruce" multiple data-placeholder="Todos (Con y Sin Raíz)">
                <?php foreach (($filtrosOpciones['raices'] ?? ['SIN RAÍZ', 'CON RAÍZ']) as $rz): ?>
                    <option value="<?php echo htmlspecialchars($rz); ?>"><?php echo htmlspecialchars($rz); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- 3. Flor -->
        <div>
            <label class="filter-label" for="ceFiltroFlor">Flor / Producto</label>
            <select id="ceFiltroFlor" class="form-control select2-cruce" multiple data-placeholder="Todas">
                <?php foreach (($filtrosOpciones['flores'] ?? []) as $flor): ?>
                    <option value="<?php echo htmlspecialchars($flor); ?>"><?php echo htmlspecialchars($flor); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- 4. Variedad -->
        <div>
            <label class="filter-label" for="ceFiltroVariedad">Variedad</label>
            <select id="ceFiltroVariedad" class="form-control select2-cruce" multiple data-placeholder="Todas">
                <?php foreach (($filtrosOpciones['variedades'] ?? []) as $var): ?>
                    <option value="<?php echo htmlspecialchars($var); ?>"><?php echo htmlspecialchars($var); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- 5. Estado Conciliación Quincenal -->
        <div>
            <label class="filter-label" for="ceFiltroEstado">Estado Conciliación (&plusmn;1 sem)</label>
            <select id="ceFiltroEstado" class="form-control select2-cruce" multiple data-placeholder="Todos los estados">
                <?php foreach (($filtrosOpciones['estados'] ?? []) as $est): ?>
                    <option value="<?php echo htmlspecialchars($est); ?>"><?php echo htmlspecialchars($est); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- 6. Finca (para hplane) -->
        <div>
            <label class="filter-label" for="ceFiltroFinca">Finca (filtra Sembrado hplane)</label>
            <select id="ceFiltroFinca" class="form-control select2-cruce" multiple data-placeholder="Todas las fincas">
                <?php foreach (($filtrosOpciones['fincas'] ?? []) as $finca): ?>
                    <option value="<?php echo htmlspecialchars($finca); ?>"><?php echo htmlspecialchars($finca); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- 7. Color -->
        <div>
            <label class="filter-label" for="ceFiltroColor">Color</label>
            <select id="ceFiltroColor" class="form-control select2-cruce" multiple data-placeholder="Todos">
                <?php foreach (($filtrosOpciones['colores'] ?? []) as $color): ?>
                    <option value="<?php echo htmlspecialchars($color); ?>"><?php echo htmlspecialchars($color); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="filtros-footer d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="ReporteCruceEsquejes.limpiarFiltros()">
            <span class="material-icons align-middle" style="font-size: 1rem;">restart_alt</span>
            Limpiar
        </button>
        <button type="button" class="btn btn-sm btn-teal flex-fill" onclick="ReporteCruceEsquejes.cargarDatos()">
            <span class="material-icons align-middle" style="font-size: 1rem;">search</span>
            Aplicar
        </button>
    </div>
</div>

<!-- Contenedor Principal -->
<div class="container-fluid px-0 pb-4" id="cruceMainContainer">
    <!-- Tarjetas KPI -->
    <div class="reportes-kpi-grid" id="cruceKpiGrid">
        <div class="reportes-kpi">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="reportes-kpi-label">Programado (program)</span>
                <div class="reportes-kpi-icon-wrap" style="background-color:#f1f5f9; color:#475569;">
                    <span class="material-icons" style="font-size:1.25rem;">event_note</span>
                </div>
            </div>
            <strong class="reportes-kpi-value">—</strong>
            <span class="reportes-kpi-help">Cargando...</span>
        </div>
        <div class="reportes-kpi">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="reportes-kpi-label">Recibido Maquilador</span>
                <div class="reportes-kpi-icon-wrap" style="background-color:#e3f2fd; color:#1565C0;">
                    <span class="material-icons" style="font-size:1.25rem;">local_shipping</span>
                </div>
            </div>
            <strong class="reportes-kpi-value">—</strong>
            <span class="reportes-kpi-help">Cargando...</span>
        </div>
        <div class="reportes-kpi">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="reportes-kpi-label">Sembrado Real (hplane)</span>
                <div class="reportes-kpi-icon-wrap" style="background-color:#e0f2f1; color:#00796B;">
                    <span class="material-icons" style="font-size:1.25rem;">yard</span>
                </div>
            </div>
            <strong class="reportes-kpi-value">—</strong>
            <span class="reportes-kpi-help">Cargando...</span>
        </div>
        <div class="reportes-kpi">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="reportes-kpi-label">Balance Neto</span>
                <div class="reportes-kpi-icon-wrap" style="background-color:#fef3c7; color:#d97706;">
                    <span class="material-icons" style="font-size:1.25rem;">balance</span>
                </div>
            </div>
            <strong class="reportes-kpi-value">—</strong>
            <span class="reportes-kpi-help">Cargando...</span>
        </div>
    </div>

    <!-- Gráficos Comparativos -->
    <div class="reportes-charts-grid">
        <div class="reportes-card mb-0">
            <h4>Evolución por Semana ISO de Siembra (yyww) — Programado vs. Recibido (+6 sem s/raíz) vs. Sembrado</h4>
            <div class="reportes-chart-wrap">
                <canvas id="cruceChartSemanal"></canvas>
            </div>
        </div>
        <div class="reportes-card mb-0">
            <h4>Consolidado por Maquilador (Programado vs. Recibido vs. Sembrado)</h4>
            <div class="reportes-chart-wrap">
                <canvas id="cruceChartMaquilador"></canvas>
            </div>
        </div>
    </div>

    <!-- Pestañas de Tablas de Conciliación -->
    <div class="reportes-card">
        <ul class="nav nav-tabs cruce-nav-tabs mb-3" id="cruceTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-semanal-btn" data-bs-toggle="tab" data-bs-target="#tab-semanal-pane" type="button" role="tab">
                    <span class="material-icons" style="font-size: 1.1rem;">date_range</span>
                    1. Cruce Semanal por Variedad (Tolerancia &plusmn;1 Semana)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-variedad-btn" data-bs-toggle="tab" data-bs-target="#tab-variedad-pane" type="button" role="tab">
                    <span class="material-icons" style="font-size: 1.1rem;">local_florist</span>
                    2. Consolidado Anual por Variedad
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-resumen-sem-btn" data-bs-toggle="tab" data-bs-target="#tab-resumen-sem-pane" type="button" role="tab">
                    <span class="material-icons" style="font-size: 1.1rem;">calendar_view_week</span>
                    3. Resumen Global por Semana ISO (yyww)
                </button>
            </li>
        </ul>

        <div class="tab-content" id="cruceTabContent">
            <!-- Pestaña 1: Cruce Semanal con Tolerancia ±1 semana -->
            <div class="tab-pane fade show active" id="tab-semanal-pane" role="tabpanel">
                <p class="text-muted small mb-2">
                    Muestra cada variedad alineada en su <strong>Semana ISO de Siembra (yyww)</strong>. Las columnas <em>Recibido Ventana (&plusmn;1s)</em> y <em>Prog. Ventana (&plusmn;1s)</em> suman la semana anterior, actual y siguiente para conciliar los envíos quincenales del maquilador.
                </p>
                <div class="table-responsive">
                    <table id="cruceTablaSemanal" class="table table-striped table-hover w-100">
                        <thead><tr></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- Pestaña 2: Consolidado Anual por Variedad -->
            <div class="tab-pane fade" id="tab-variedad-pane" role="tabpanel">
                <p class="text-muted small mb-2">
                    Auditoría acumulada en todo el programa/rango por <strong>Variedad</strong>: compara el presupuesto total (<code>program</code>), todo lo despachado por el maquilador (con su desglose en Facturado y Reposición/Excedente/Adicional) y el total sembrado en finca (<code>hplane</code>).
                </p>
                <div class="table-responsive">
                    <table id="cruceTablaVariedad" class="table table-striped table-hover w-100">
                        <thead><tr></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- Pestaña 3: Resumen Global por Semana ISO -->
            <div class="tab-pane fade" id="tab-resumen-sem-pane" role="tabpanel">
                <p class="text-muted small mb-2">
                    Consolidado macro semana a semana de esquejes programados, recibidos (alineados a fecha de siembra) y sembrados.
                </p>
                <div class="table-responsive">
                    <table id="cruceTablaResumenSem" class="table table-striped table-hover w-100">
                        <thead><tr></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const ReporteCruceEsquejes = (function () {
    let chartSemanal = null;
    let chartMaquilador = null;
    let actualizandoFiltros = false;
    let ultimoPayload = null;

    const SELECTS_FILTRO = {
        maquilador:          { id: '#ceFiltroMaquilador', opciones: 'maquiladores' },
        raiz:                { id: '#ceFiltroRaiz',       opciones: 'raices' },
        flor:                { id: '#ceFiltroFlor',       opciones: 'flores' },
        variedad:            { id: '#ceFiltroVariedad',   opciones: 'variedades' },
        estado_conciliacion: { id: '#ceFiltroEstado',     opciones: 'estados' },
        finca:               { id: '#ceFiltroFinca',      opciones: 'fincas' },
        color:               { id: '#ceFiltroColor',      opciones: 'colores' }
    };

    const KPI_STYLE = {
        programado: { icon: 'event_note',     color: '#475569', bg: '#f1f5f9' },
        recibido:   { icon: 'local_shipping', color: '#1565C0', bg: '#e3f2fd' },
        sembrado:   { icon: 'yard',           color: '#00796B', bg: '#e0f2f1' },
        balance:    { icon: 'balance',        color: '#d97706', bg: '#fef3c7' }
    };

    function init() {
        $('.select2-cruce').each(function () {
            $(this).select2({
                width: '100%',
                placeholder: $(this).data('placeholder') || 'Todos',
                allowClear: true,
                dropdownParent: $(this).closest('.offcanvas, body'),
                language: {
                    noResults: () => 'Sin resultados',
                    searching: () => 'Buscando...'
                }
            });
        });

        // Al cambiar el año de programa, sincronizar automáticamente el rango de fechas de hplane a ese año calendario
        $('#cePrograma').on('change', function () {
            const prog = $(this).val();
            if (prog && /^\d{4}$/.test(prog)) {
                $('#ceFechaIni').val(`${prog}-01-01`);
                $('#ceFechaFin').val(`${prog}-12-31`);
            }
            actualizarOpcionesFiltros();
            cargarDatos();
        });

        $('#ceMetricaEmv, #ceDesfaseSem, #ceFechaIni, #ceFechaFin').on('change', function () {
            cargarDatos();
        });

        $('#ceFiltroMaquilador, #ceFiltroRaiz, #ceFiltroFlor, #ceFiltroVariedad, #ceFiltroEstado, #ceFiltroFinca, #ceFiltroColor')
            .on('change', function () {
                if (actualizandoFiltros) return;
                actualizarBadgeFiltros();
                actualizarOpcionesFiltros();
            });

        // Redibujar DataTables al cambiar de pestaña Bootstrap 5
        document.querySelectorAll('#cruceTabs button[data-bs-toggle="tab"]').forEach((tabEl) => {
            tabEl.addEventListener('shown.bs.tab', () => {
                $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
            });
        });

        const opcionesChart = {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                yAxes: [{ ticks: { beginAtZero: true } }]
            }
        };

        chartSemanal = new Chart(document.getElementById('cruceChartSemanal').getContext('2d'), {
            type: 'line',
            data: { labels: [], datasets: [] },
            options: opcionesChart
        });

        chartMaquilador = new Chart(document.getElementById('cruceChartMaquilador').getContext('2d'), {
            type: 'bar',
            data: { labels: [], datasets: [] },
            options: opcionesChart
        });

        cargarDatos();
    }

    function getMultiVal(selector) {
        let val = $(selector).val();
        if (!val) return [];
        if (!Array.isArray(val)) val = [val];
        return val.filter((item) => item !== null && item !== undefined && String(item).trim() !== '');
    }

    function construirFiltros() {
        return {
            programa:            $('#cePrograma').val() || '2026',
            fecha_ini:           ($('#ceFechaIni').val() || '').trim(),
            fecha_fin:           ($('#ceFechaFin').val() || '').trim(),
            metrica_emv:         $('#ceMetricaEmv').val() || 'cantidad_recibida',
            desfase_semanas:     $('#ceDesfaseSem').val() || '6',
            maquilador:          getMultiVal('#ceFiltroMaquilador'),
            raiz:                getMultiVal('#ceFiltroRaiz'),
            flor:                getMultiVal('#ceFiltroFlor'),
            variedad:            getMultiVal('#ceFiltroVariedad'),
            estado_conciliacion: getMultiVal('#ceFiltroEstado'),
            finca:               getMultiVal('#ceFiltroFinca'),
            color:               getMultiVal('#ceFiltroColor')
        };
    }

    function actualizarBadgeFiltros() {
        const f = construirFiltros();
        const total = f.maquilador.length + f.raiz.length + f.flor.length + f.variedad.length +
                      f.estado_conciliacion.length + f.finca.length + f.color.length;
        const badge = document.getElementById('cruceFiltrosBadge');
        if (!badge) return;
        if (total > 0) {
            badge.textContent = String(total);
            badge.classList.remove('d-none');
        } else {
            badge.classList.add('d-none');
        }
    }

    function setEstado(texto, tipo) {
        const el = document.getElementById('cruceEstado');
        if (!el) return;
        el.textContent = texto || '';
        el.className = 'report-banner-status me-2' + (tipo ? ' text-' + tipo : ' text-muted');
    }

    function cargarDatos() {
        setEstado('Consultando cruce...', 'muted');
        actualizarBadgeFiltros();
        const filtros = construirFiltros();

        $.ajax({
            url: 'ajax/reporte_cruce_esquejes.php',
            method: 'GET',
            data: filtros,
            dataType: 'json'
        }).done(function (data) {
            setEstado('', '');
            ultimoPayload = data;
            pintarKpis(data.kpis || []);
            pintarGraficos(data.chartSemanal || null, data.chartMaquilador || null);
            pintarTabla('#cruceTablaSemanal', data.tablaSemanal || null, [[0, 'asc'], [3, 'asc']]);
            pintarTabla('#cruceTablaVariedad', data.tablaVariedad || null, [[4, 'desc']]);
            pintarTabla('#cruceTablaResumenSem', data.tablaResumenSem || null, [[0, 'asc']]);
        }).fail(function () {
            setEstado('Error al consultar el cruce', 'danger');
            if (window.showAppToast) {
                window.showAppToast('No se pudo cargar el cruce de esquejes.', 'danger', 'Error');
            }
        });
    }

    function actualizarOpcionesFiltros() {
        const filtros = construirFiltros();
        filtros.accion = 'opciones';
        $.ajax({
            url: 'ajax/reporte_cruce_esquejes.php',
            method: 'GET',
            data: filtros,
            dataType: 'json'
        }).done(function (opciones) {
            actualizandoFiltros = true;
            Object.keys(SELECTS_FILTRO).forEach(function (clave) {
                const cfg = SELECTS_FILTRO[clave];
                const $select = $(cfg.id);
                let seleccionActual = $select.val() || [];
                if (!Array.isArray(seleccionActual)) seleccionActual = [seleccionActual];
                const disponibles = (opciones[cfg.opciones] || []).map(String);
                const nuevaSeleccion = seleccionActual.filter((v) => disponibles.includes(String(v)));

                $select.empty();
                disponibles.forEach(function (valor) {
                    $select.append(new Option(valor, valor, false, nuevaSeleccion.includes(valor)));
                });
                $select.val(nuevaSeleccion).trigger('change.select2');
            });
            actualizandoFiltros = false;
        }).fail(function () {
            actualizandoFiltros = false;
        });
    }

    function pintarKpis(kpis) {
        const grid = document.getElementById('cruceKpiGrid');
        if (!grid || !kpis.length) return;
        grid.innerHTML = kpis.map(function (kpi) {
            const cfg = KPI_STYLE[kpi.key] || KPI_STYLE.programado;
            return `<div class="reportes-kpi">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="reportes-kpi-label">${kpi.label}</span>
                    <div class="reportes-kpi-icon-wrap" style="background-color:${cfg.bg}; color:${cfg.color};">
                        <span class="material-icons" style="font-size:1.25rem;">${cfg.icon}</span>
                    </div>
                </div>
                <strong class="reportes-kpi-value">${kpi.value}</strong>
                <span class="reportes-kpi-help">${kpi.sub || ''}</span>
            </div>`;
        }).join('');
    }

    function pintarGraficos(dataSemanal, dataMaquilador) {
        if (dataSemanal && chartSemanal) {
            chartSemanal.data.labels = dataSemanal.labels || [];
            chartSemanal.data.datasets = dataSemanal.datasets || [];
            chartSemanal.update();
        }
        if (dataMaquilador && chartMaquilador) {
            chartMaquilador.data.labels = dataMaquilador.labels || [];
            chartMaquilador.data.datasets = dataMaquilador.datasets || [];
            chartMaquilador.update();
        }
    }

    function renderBadgeConciliacion(estado) {
        if (!estado) return '—';
        let color = 'secondary';
        if (estado === 'EXACTO') {
            color = 'success';
        } else if (estado.indexOf('±1 SEM') !== -1) {
            color = 'info text-dark';
        } else if (estado.indexOf('FALTANTE') !== -1 || estado.indexOf('PENDIENTE') !== -1) {
            color = 'danger';
        } else if (estado.indexOf('EXCEDENTE') !== -1 || estado.indexOf('ADICIONAL') !== -1) {
            color = 'warning text-dark';
        }
        return `<span class="badge rounded-pill bg-${color}">${estado}</span>`;
    }

    function fmtNum(val, conSigno = false) {
        const n = Math.round(Number(val) || 0);
        const formatted = n.toLocaleString('es-CO');
        if (!conSigno) return formatted;
        if (n > 0) return `<span class="text-success fw-semibold">+${formatted}</span>`;
        if (n < 0) return `<span class="text-danger fw-semibold">${formatted}</span>`;
        return `<span class="text-muted">0</span>`;
    }

    function pintarTabla(tableSel, tableData, defaultOrder) {
        if (!tableData || !tableData.columns) return;

        if ($.fn.DataTable.isDataTable(tableSel)) {
            $(tableSel).DataTable().destroy();
        }
        $(tableSel + ' thead').empty();
        $(tableSel + ' tbody').empty();

        const colsNumerics = ['programado', 'recibido_activo', 'facturado', 'otros_emv', 'sembrado', 'rec_ventana_3sem', 'prog_ventana_3sem', 'num_variedades'];
        const colsDiff = ['dif_rec_prog', 'dif_sem_rec', 'dif_sem_prog'];
        const colsPct = ['cump_rec_prog_pct', 'cump_sem_rec_pct'];

        $(tableSel).DataTable({
            data: tableData.rows || [],
            order: defaultOrder || [[0, 'asc']],
            pageLength: 25,
            columns: tableData.columns.map(function (c) {
                const col = { data: c.data, title: c.title };
                if (colsNumerics.includes(c.data)) {
                    col.className = 'text-end';
                    col.render = (data, type) => type === 'display' ? fmtNum(data, false) : Number(data) || 0;
                } else if (colsDiff.includes(c.data)) {
                    col.className = 'text-end';
                    col.render = (data, type) => type === 'display' ? fmtNum(data, true) : Number(data) || 0;
                } else if (colsPct.includes(c.data)) {
                    col.className = 'text-end';
                    col.render = (data, type) => {
                        if (data === null || data === undefined) return type === 'display' ? '<span class="text-muted">N/D</span>' : -1;
                        if (type !== 'display') return Number(data);
                        const v = Number(data);
                        const cls = (v >= 90 && v <= 115) ? 'text-success fw-bold' : (v < 90 ? 'text-danger fw-bold' : 'text-primary fw-bold');
                        return `<span class="${cls}">${v}%</span>`;
                    };
                } else if (c.data === 'estado_conciliacion') {
                    col.render = (data, type) => type === 'display' ? renderBadgeConciliacion(data) : data;
                } else if (c.data === 'raiz_label' || c.data === 'raices') {
                    col.render = (data, type) => {
                        if (type !== 'display') return data;
                        if (String(data).includes('CON RAÍZ') && !String(data).includes('SIN RAÍZ')) {
                            return `<span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">${data}</span>`;
                        }
                        return `<span class="badge rounded-pill bg-light text-dark border">${data}</span>`;
                    };
                }
                return col;
            }),
            language: { url: 'https://cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json' }
        });
    }

    function limpiarFiltros() {
        actualizandoFiltros = true;
        Object.keys(SELECTS_FILTRO).forEach(function (clave) {
            $(SELECTS_FILTRO[clave].id).val(null).trigger('change.select2');
        });
        actualizandoFiltros = false;
        actualizarBadgeFiltros();
        actualizarOpcionesFiltros();
        cargarDatos();
    }

    function exportarCsvActivo() {
        if (!ultimoPayload) return;
        let tabla = ultimoPayload.tablaSemanal;
        let nombre = 'cruce_esquejes_semanal';

        if (document.getElementById('tab-variedad-btn').classList.contains('active')) {
            tabla = ultimoPayload.tablaVariedad;
            nombre = 'cruce_esquejes_consolidado_variedad';
        } else if (document.getElementById('tab-resumen-sem-btn').classList.contains('active')) {
            tabla = ultimoPayload.tablaResumenSem;
            nombre = 'cruce_esquejes_resumen_semanal';
        }

        if (!tabla || !tabla.rows || !tabla.rows.length) {
            if (window.showAppToast) window.showAppToast('No hay filas para exportar.', 'warning', 'Exportar');
            return;
        }

        const headers = tabla.columns.map((c) => `"${String(c.title).replace(/"/g, '""')}"`).join(';');
        const lines = tabla.rows.map((row) => {
            return tabla.columns.map((c) => {
                const val = row[c.data] !== null && row[c.data] !== undefined ? row[c.data] : '';
                return `"${String(val).replace(/"/g, '""')}"`;
            }).join(';');
        });

        const csvContent = '\uFEFF' + [headers].concat(lines).join('\r\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${nombre}_${$('#cePrograma').val() || '2026'}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    function toggleFullscreen() {
        const container = document.getElementById('cruceMainContainer') || document.documentElement;
        if (!document.fullscreenElement) {
            if (container.requestFullscreen) container.requestFullscreen();
        } else {
            if (document.exitFullscreen) document.exitFullscreen();
        }
    }

    return {
        init,
        cargarDatos,
        limpiarFiltros,
        exportarCsvActivo,
        toggleFullscreen
    };
})();

document.addEventListener('DOMContentLoaded', ReporteCruceEsquejes.init);
</script>
