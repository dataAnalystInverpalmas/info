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

    .ppr-card {
        border: 1px solid #e1ebe9;
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 10px 30px rgba(0, 77, 64, .05);
        padding: 1rem;
        min-width: 0;
        margin-bottom: 1rem;
    }

    .ppr-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .5rem;
        margin-bottom: .75rem;
    }

    .ppr-card-title {
        font-size: .95rem;
        font-weight: 700;
        margin: 0;
        color: #17312d;
    }

    .ppr-card-sub {
        font-size: .75rem;
        color: #6b7c78;
    }

    .ppr-toolbar {
        background: #fff;
        border: 1px solid #e1ebe9;
        border-radius: 14px;
        padding: .65rem .85rem;
        margin-bottom: 1rem;
        display: flex;
        flex-wrap: wrap;
        gap: .75rem 1.25rem;
        align-items: center;
    }

    .ppr-toolbar .ppr-tb-group {
        display: flex;
        align-items: center;
        gap: .4rem;
    }

    .ppr-toolbar .ppr-tb-label {
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #6b7c78;
    }

    .ppr-seg .btn.active {
        background-color: #00796B;
        border-color: #00796B;
        color: #fff;
    }

    .ppr-kpis {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: .75rem;
        margin-bottom: 1rem;
    }

    .ppr-kpi {
        background: #fff;
        border: 1px solid #e1ebe9;
        border-left: 5px solid #00796B;
        border-radius: 14px;
        padding: .7rem .9rem;
        transition: transform .15s ease, box-shadow .15s ease;
    }

    .ppr-kpi.ppr-clickable {
        cursor: pointer;
    }

    .ppr-kpi.ppr-clickable:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 77, 64, .12);
    }

    .ppr-kpi.ppr-off {
        opacity: .42;
    }

    .ppr-kpi-label {
        font-size: .7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #6b7c78;
    }

    .ppr-kpi-value {
        font-size: 1.32rem;
        font-weight: 800;
        color: #17312d;
        line-height: 1.2;
        margin-top: .15rem;
    }

    .ppr-kpi-help {
        font-size: .72rem;
        color: #6b7c78;
        margin-top: .15rem;
    }

    .ppr-tbl-wrap {
        max-height: 460px;
        overflow: auto;
        position: relative;
    }

    .ppr-tbl {
        border-collapse: separate;
        border-spacing: 0;
        white-space: nowrap;
        font-size: .8rem;
    }

    .ppr-tbl thead th {
        position: sticky;
        top: 0;
        background: #f8fafc;
        z-index: 3;
        cursor: pointer;
        user-select: none;
        border-bottom: 2px solid #dee2e6;
    }

    .ppr-tbl thead th.ppr-sorted::after {
        content: ' \25B2';
        font-size: .6rem;
    }

    .ppr-tbl thead th.ppr-sorted.ppr-desc::after {
        content: ' \25BC';
    }

    .ppr-tbl td, .ppr-tbl th {
        padding: .32rem .55rem;
    }

    .ppr-tbl .ppr-sticky {
        position: sticky;
        left: 0;
        background: #f8fafc;
        z-index: 2;
        min-width: 150px;
        text-align: left;
    }

    .ppr-tbl thead th.ppr-sticky {
        z-index: 4;
    }

    .ppr-tbl tfoot td {
        position: sticky;
        bottom: 0;
        background: #eef6f4;
        font-weight: 700;
        z-index: 2;
    }

    .ppr-tbl tr.ppr-row-click {
        cursor: pointer;
    }

    .ppr-tbl tr.ppr-row-click:hover td {
        background-color: #eef6f4 !important;
    }

    .ppr-tbl tr.ppr-row-hidden td {
        opacity: .4;
        text-decoration: line-through;
    }

    .ppr-tbl td.ppr-total, .ppr-tbl th.ppr-total {
        font-weight: 700;
        background: #eef6f4;
    }

    .ppr-tbl td.ppr-demanda, .ppr-tbl th.ppr-demanda {
        font-weight: 700;
        background: #fef3c7;
        color: #92400e;
    }

    .ppr-tbl .ppr-focus {
        box-shadow: inset 0 0 0 2px #f97316;
    }

    .ppr-pos {
        color: #15803d;
        font-weight: 600;
    }

    .ppr-neg {
        color: #b91c1c;
        font-weight: 600;
    }

    .ppr-dot {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        margin-right: .4rem;
    }

    .ppr-badge-pico {
        display: inline-block;
        padding: .1rem .45rem;
        border-radius: 999px;
        font-size: .7rem;
        font-weight: 700;
    }

    .ppr-pico-1 { background: #dcfce7; color: #166534; }
    .ppr-pico-2 { background: #dbeafe; color: #1e40af; }
    .ppr-pico-3 { background: #f3e8ff; color: #6b21a8; }
    .ppr-pico-0 { background: #f1f5f9; color: #475569; }

    .ppr-chip {
        display: inline-flex;
        align-items: center;
        background: #fff3e0;
        color: #9a3412;
        border: 1px solid #fdba74;
        border-radius: 999px;
        padding: .15rem .65rem;
        font-size: .75rem;
        font-weight: 600;
        cursor: pointer;
    }

    .ppr-chip .material-icons {
        font-size: .95rem;
        margin-left: .25rem;
    }

    .ppr-ref-banner {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        padding: .5rem .85rem;
        font-size: .78rem;
        color: #334155;
        margin-bottom: .85rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .5rem;
    }

    .ppr-loading {
        position: relative;
    }

    .ppr-loading::after {
        content: '';
        position: absolute;
        inset: 0;
        background: rgba(255, 255, 255, .65);
        border-radius: 18px;
        z-index: 10;
    }

    #pprFiltros .select2-container {
        width: 100% !important;
    }
</style>

<!-- Encabezado de página -->
<div class="crud-page-header d-print-none no-print">
    <div class="crud-header-left">
        <div class="crud-header-icon">
            <span class="material-icons">stacked_bar_chart</span>
        </div>
        <div>
            <div class="crud-page-subtitle">
                <span class="crud-page-badge">Producción</span>
                <span class="text-muted d-none d-sm-inline">• Aporte por Pico y Edad vs Demanda de Referencia (`compara_pto_proy_real`)</span>
            </div>
        </div>
    </div>
    <div class="crud-header-actions report-actions-bar mb-0">
        <div class="filtros-aplicados"></div>
        <button type="button" class="btn btn-sm btn-teal d-flex align-items-center" data-bs-toggle="offcanvas"
            data-bs-target="#pprFiltros" aria-controls="pprFiltros" title="Mostrar filtros">
            <span class="material-icons me-1" style="font-size:1rem;">filter_list</span>
            Filtros
            <span class="badge rounded-pill bg-light text-dark ms-1 d-none filtros-badge">0</span>
        </button>
    </div>
</div>

<!-- Panel lateral Offcanvas de Filtros (Bootstrap 5) -->
<div class="offcanvas offcanvas-end filtros-sidebar no-print" tabindex="-1" id="pprFiltros"
    data-bs-scroll="true" data-bs-backdrop="false" aria-labelledby="pprFiltrosLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="pprFiltrosLabel">
            <span class="material-icons" style="font-size: 1.2rem; color: #00796B;">filter_list</span>
            Filtros del Reporte
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>
    <div class="offcanvas-body">
        <div class="row g-2">
            <div class="col-6">
                <label class="filter-label" for="pprSemanaDesde">Semana desde</label>
                <select id="pprSemanaDesde" class="form-select form-select-sm ppr-single">
                    <?php foreach ($semanas as $s): ?>
                        <option value="<?php echo htmlspecialchars((string)$s); ?>" <?php echo (string)$s === (string)$semanaDesdeDefault ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars((string)$s); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="filter-label" for="pprSemanaHasta">Semana hasta</label>
                <select id="pprSemanaHasta" class="form-select form-select-sm ppr-single">
                    <?php foreach ($semanas as $s): ?>
                        <option value="<?php echo htmlspecialchars((string)$s); ?>" <?php echo (string)$s === (string)$semanaHastaDefault ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars((string)$s); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="filter-label" for="pprFTipo">Tipo (Escenario)</label>
            <select id="pprFTipo" class="form-select ppr-ms" multiple data-cuenta-filtro>
                <?php
                $tiposDefList = isset($tiposDefault) && is_array($tiposDefault) ? $tiposDefault : ['RE', 'demanda'];
                foreach (($tipos ?? []) as $tp):
                    $tpStr = (string)$tp;
                    $isSel = in_array($tpStr, $tiposDefList, true);
                ?>
                    <option value="<?php echo htmlspecialchars($tpStr); ?>" <?php echo $isSel ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($tpStr); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="text-muted" style="font-size: 0.7rem;">Por defecto carga <b>RE</b> y <b>demanda</b> para carga rápida; agrega otros tipos o vacía el campo para ver todos.</small>
        </div>

        <div>
            <label class="filter-label" for="pprFPico">Pico (En Tika: &lt;40 sem = Pico 1, &ge;40 sem = Pico 2)</label>
            <select id="pprFPico" class="form-select ppr-ms" multiple data-cuenta-filtro></select>
        </div>

        <div class="row g-2">
            <div class="col-6">
                <label class="filter-label" for="pprEdadMin">Edad mín. (sem)</label>
                <input type="number" id="pprEdadMin" class="form-control form-control-sm" placeholder="Ej. 16" data-cuenta-filtro>
            </div>
            <div class="col-6">
                <label class="filter-label" for="pprEdadMax">Edad máx. (sem)</label>
                <input type="number" id="pprEdadMax" class="form-control form-control-sm" placeholder="Ej. 70" data-cuenta-filtro>
            </div>
        </div>

        <div>
            <label class="filter-label" for="pprFFlor">Flor</label>
            <select id="pprFFlor" class="form-select ppr-ms" multiple data-cuenta-filtro></select>
        </div>

        <div>
            <label class="filter-label" for="pprFColor">Color</label>
            <select id="pprFColor" class="form-select ppr-ms" multiple data-cuenta-filtro></select>
        </div>

        <div>
            <label class="filter-label" for="pprFVariedad">Variedad</label>
            <select id="pprFVariedad" class="form-select ppr-ms" multiple data-cuenta-filtro></select>
        </div>

        <div class="row g-2">
            <div class="col-6">
                <label class="filter-label" for="pprFFinca">Finca</label>
                <select id="pprFFinca" class="form-select ppr-ms" multiple data-cuenta-filtro></select>
            </div>
            <div class="col-6">
                <label class="filter-label" for="pprFBloque">Bloque</label>
                <select id="pprFBloque" class="form-select ppr-ms" multiple data-cuenta-filtro></select>
            </div>
        </div>

        <div>
            <label class="filter-label" for="pprFNcosecha">Cosecha agrupada (`ncosecha`, ej. ABR27)</label>
            <select id="pprFNcosecha" class="form-select ppr-ms" multiple data-cuenta-filtro></select>
        </div>

        <div>
            <label class="filter-label" for="pprFCosecha">Cosecha código (`cosecha`, ej. AB2715)</label>
            <select id="pprFCosecha" class="form-select ppr-ms" multiple data-cuenta-filtro></select>
        </div>
    </div>
    <div class="filtros-footer d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" id="pprBtnLimpiar" title="Limpiar todos los filtros">
            <span class="material-icons align-middle" style="font-size: 1rem;">restart_alt</span>
            Limpiar
        </button>
        <button type="button" class="btn btn-sm btn-teal flex-fill" id="pprBtnCargar" title="Cargar rango de semanas">
            <span class="material-icons align-middle" style="font-size: 1rem;">sync</span>
            Cargar rango
        </button>
    </div>
</div>

<!-- Contenido Principal -->
<div class="container-fluid px-0 pb-4">
    <div class="row g-3">
        <div class="col-12" id="pprMainCol">

            <!-- Barra de estado y chips de foco -->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <div id="pprEstado" class="small text-muted">Cargando información...</div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div id="pprChips"></div>
                    <div class="d-flex align-items-center gap-1">
                        <label for="pprSemanaFocoSelect" class="small fw-semibold text-muted mb-0">Foco Semana:</label>
                        <select id="pprSemanaFocoSelect" class="form-select form-select-sm" style="width: auto; min-width: 130px;">
                            <option value="">Todas las del rango</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Nota explicativa sobre Demanda de Referencia y Regla de Pico -->
            <div class="ppr-ref-banner">
                <div>
                    <span class="material-icons align-middle me-1" style="font-size: 1rem; color: #00796B;">info</span>
                    <strong>Referencia de Demanda:</strong> La serie <code>demanda</code> no tiene pico, edad, bloque ni cosecha; se mantiene siempre visible filtrada por <em>Semana, Flor, Color y Variedad</em>. En <code>tika</code> el pico se asigna por edad (<code>&lt; 40</code> sem = <b>Pico 1</b>, <code>&ge; 40</code> sem = <b>Pico 2</b>).
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="small fw-bold text-muted">Tipo a evaluar vs Demanda:</span>
                    <select id="pprTipoFoco" class="form-select form-select-sm" style="width: auto; font-weight: 600; color: #00796B;"></select>
                </div>
            </div>

            <!-- Tarjetas KPI -->
            <div class="ppr-kpis" id="pprKpis"></div>

            <!-- Barra de herramientas del gráfico principal -->
            <div class="ppr-toolbar">
                <div class="ppr-tb-group">
                    <span class="ppr-tb-label">Series por</span>
                    <div class="btn-group btn-group-sm ppr-seg" id="pprSegSerie">
                        <button type="button" class="btn btn-outline-secondary active" data-v="tipo">Tipo vs Demanda</button>
                        <button type="button" class="btn btn-outline-secondary" data-v="pico">Pico (del Tipo activo)</button>
                        <button type="button" class="btn btn-outline-secondary" data-v="flor">Flor</button>
                        <button type="button" class="btn btn-outline-secondary" data-v="color">Color</button>
                        <button type="button" class="btn btn-outline-secondary" data-v="variedad">Variedad</button>
                        <button type="button" class="btn btn-outline-secondary" data-v="finca">Finca</button>
                        <button type="button" class="btn btn-outline-secondary" data-v="ncosecha">NCosecha</button>
                    </div>
                </div>
                <div class="ppr-tb-group">
                    <span class="ppr-tb-label">Gráfico</span>
                    <div class="btn-group btn-group-sm ppr-seg" id="pprSegGraf">
                        <button type="button" class="btn btn-outline-secondary active" data-v="line">Líneas</button>
                        <button type="button" class="btn btn-outline-secondary" data-v="bar">Barras</button>
                        <button type="button" class="btn btn-outline-secondary" data-v="stack">Apiladas + Demanda</button>
                    </div>
                </div>
                <div class="ppr-tb-group">
                    <span class="ppr-tb-label">Top</span>
                    <select id="pprTopN" class="form-select form-select-sm" style="width:auto;">
                        <option value="5">5</option>
                        <option value="8">8</option>
                        <option value="12" selected>12</option>
                        <option value="20">20</option>
                        <option value="0">Todas</option>
                    </select>
                </div>
                <div class="ppr-tb-group">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="pprIncluirDemandaLine" checked>
                        <label class="form-check-label small fw-semibold" for="pprIncluirDemandaLine">Línea de Demanda</label>
                    </div>
                </div>
                <div class="ppr-tb-group ms-auto">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="pprBtnPng">
                        <span class="material-icons" style="font-size:1rem;vertical-align:middle;">image</span> PNG
                    </button>
                </div>
            </div>

            <!-- BLOQUE A: Gráfico de Evolución Semanal -->
            <div class="ppr-card">
                <div class="ppr-card-head">
                    <h5 class="ppr-card-title" id="pprChartTitle">Evolución semanal de tallos por Tipo vs Demanda</h5>
                    <span class="ppr-card-sub">Haz clic en cualquier semana del gráfico (ej. 2715) para fijarla como foco en las tablas de aporte por Pico y Edad</span>
                </div>
                <div style="position:relative;height:360px;">
                    <canvas id="pprChartSemanal"></canvas>
                </div>
            </div>

            <!-- BLOQUE B: Matriz de Aporte por Variedad / Dimensión en Pico 1, Pico 2 vs Demanda -->
            <div class="ppr-card">
                <div class="ppr-card-head">
                    <div>
                        <h5 class="ppr-card-title" id="pprAporteTitle">Aporte por Variedad en Pico 1 y Pico 2 vs Demanda</h5>
                        <span class="ppr-card-sub" id="pprAporteSub">Muestra qué variedades aportan en cada pico, sus edades y cómo cubren la demanda de referencia</span>
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <label class="small mb-0 fw-bold" for="pprDimAporte">Agrupar por:</label>
                        <select id="pprDimAporte" class="form-select form-select-sm" style="width:auto;">
                            <option value="variedad" selected>Variedad</option>
                            <option value="color">Color</option>
                            <option value="flor">Flor</option>
                            <option value="finca">Finca</option>
                            <option value="ncosecha">NCosecha (Mes)</option>
                            <option value="cosecha">Cosecha (Código)</option>
                            <option value="semana">Semana (aass)</option>
                        </select>
                        <input type="search" id="pprBuscarAporte" class="form-control form-control-sm" placeholder="Filtrar fila..." style="width:160px;">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="pprCsvAporte">
                            <span class="material-icons" style="font-size:1rem;vertical-align:middle;">download</span> CSV
                        </button>
                    </div>
                </div>
                <div class="ppr-tbl-wrap">
                    <table class="table table-sm table-hover ppr-tbl mb-0" id="pprTblAporte"></table>
                </div>
            </div>

            <!-- BLOQUE C: Curva de Aporte por Edad (Semanas) y Resumen Multi-Tipo -->
            <div class="row g-3">
                <div class="col-12 col-xl-6">
                    <div class="ppr-card h-100">
                        <div class="ppr-card-head">
                            <div>
                                <h5 class="ppr-card-title" id="pprEdadChartTitle">Curva de aporte por Edad (semanas)</h5>
                                <span class="ppr-card-sub">Tallos aportados según la edad del cultivo (clic en una barra filtra esa edad)</span>
                            </div>
                            <div class="btn-group btn-group-sm ppr-seg" id="pprSegEdadModo">
                                <button type="button" class="btn btn-outline-secondary active" data-v="pico">Por Pico (Tipo foco)</button>
                                <button type="button" class="btn btn-outline-secondary" data-v="tipo">Por Tipo</button>
                            </div>
                        </div>
                        <div style="position:relative;height:320px;">
                            <canvas id="pprChartEdad"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-6">
                    <div class="ppr-card h-100">
                        <div class="ppr-card-head">
                            <div>
                                <h5 class="ppr-card-title">Comparativo general entre todos los Tipos vs Demanda</h5>
                                <span class="ppr-card-sub">Total tallos por escenario y diferencia frente a la Demanda</span>
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="pprCsvTipos">
                                <span class="material-icons" style="font-size:1rem;vertical-align:middle;">download</span> CSV
                            </button>
                        </div>
                        <div class="ppr-tbl-wrap" style="max-height:320px;">
                            <table class="table table-sm table-striped ppr-tbl mb-0" id="pprTblTipos"></table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pivote Semanal -->
            <div class="ppr-card mt-3">
                <div class="ppr-card-head">
                    <h5 class="ppr-card-title" id="pprPivotTitle">Pivote semanal</h5>
                    <div>
                        <span class="ppr-card-sub me-2">Clic en una fila oculta/muestra la serie en el gráfico · clic en columna fija semana foco</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="pprCsvPivot">
                            <span class="material-icons" style="font-size:1rem;vertical-align:middle;">download</span> CSV
                        </button>
                    </div>
                </div>
                <div class="ppr-tbl-wrap">
                    <table class="table table-sm ppr-tbl mb-0" id="pprTblPivot"></table>
                </div>
            </div>

            <!-- Tabla de Detalle (con Edad, Pico, Cosecha, NCosecha, Bloque, Matas y Tallos) -->
            <div class="ppr-card">
                <div class="ppr-card-head">
                    <div>
                        <h5 class="ppr-card-title">Detalle por Variedad, Edad, Pico, Finca, Bloque y Cosecha</h5>
                        <span class="ppr-card-sub">Incluye registros de oferta filtrados y registros de demanda de referencia</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <input type="search" id="pprBuscarDetalle" class="form-control form-control-sm" placeholder="Buscar en detalle..." style="width:200px;">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="pprCsvDetalle">
                            <span class="material-icons" style="font-size:1rem;vertical-align:middle;">download</span> CSV
                        </button>
                    </div>
                </div>
                <div class="ppr-tbl-wrap">
                    <table class="table table-sm table-striped ppr-tbl mb-0" id="pprTblDetalle"></table>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <small class="text-muted" id="pprDetalleInfo"></small>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" id="pprPrev">&laquo;</button>
                        <button type="button" class="btn btn-outline-secondary" id="pprNext">&raquo;</button>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    (function() {
        var loc = window.location.pathname;
        var subDirMatch = loc.match(/^(.*\/info\/)/i);
        var base = subDirMatch ? subDirMatch[1] : '';
        window.PPR_CONFIG = {
            endpoint: base + 'ajax/compara_pto_proy_real.php',
            semanaActual: <?php echo json_encode((string)$semanaActual); ?>,
            tiposCatalogo: <?php echo json_encode(array_values($tipos ?? [])); ?>,
            tiposDefault: <?php echo json_encode(array_values($tiposDefault ?? ['RE', 'demanda'])); ?>
        };
    })();
</script>
<script src="scripts/compara_pto_proy_real.js?v=2"></script>
