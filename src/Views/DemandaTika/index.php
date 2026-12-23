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

    /* KPIs superiores */
    .dtk-top-kpis {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 0.75rem;
    }
    @media (max-width: 1199.98px) {
        .dtk-top-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 767.98px) {
        .dtk-top-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 479.98px) {
        .dtk-top-kpis { grid-template-columns: 1fr; }
    }

    .dtk-kpi-card {
        border: 1px solid #dbe7e4;
        border-radius: 14px;
        background: #ffffff;
        padding: 0.75rem 0.95rem;
        box-shadow: 0 4px 14px rgba(0, 77, 64, 0.04);
        display: flex;
        align-items: flex-start;
        gap: 0.7rem;
        min-width: 0;
    }
    .dtk-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #e6f4f1;
        color: #00796B;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .dtk-kpi-icon .material-icons { font-size: 1.25rem; }
    .dtk-kpi-body { min-width: 0; flex: 1; }
    .dtk-kpi-label {
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #5f6f6b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .dtk-kpi-value {
        font-size: 1.15rem;
        font-weight: 700;
        color: #17312d;
        line-height: 1.25;
        margin-top: 0.1rem;
    }
    .dtk-kpi-sub {
        font-size: 0.73rem;
        color: #64748b;
        margin-top: 0.15rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Navegación de pestañas del módulo */
    .dtk-nav-tabs {
        border-bottom: 2px solid #e2e8f0;
        gap: 0.35rem;
    }
    .dtk-nav-tabs .nav-link {
        border: none;
        border-bottom: 3px solid transparent;
        border-radius: 10px 10px 0 0;
        color: #475569;
        font-weight: 600;
        font-size: 0.88rem;
        padding: 0.6rem 1.05rem;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        transition: all 0.15s ease;
    }
    .dtk-nav-tabs .nav-link:hover {
        color: #00796B;
        background: #f1f8f7;
    }
    .dtk-nav-tabs .nav-link.active {
        color: #00796B;
        background: #e6f4f1;
        border-bottom-color: #00796B;
    }

    /* Tarjetas de sección */
    .dtk-section-card {
        border: 1px solid #e1ebe9;
        border-radius: 16px;
        background: #ffffff;
        box-shadow: 0 8px 24px rgba(0, 77, 64, 0.04);
        padding: 1rem;
        min-width: 0;
    }
    .dtk-section-title {
        font-size: 0.95rem;
        font-weight: 700;
        margin: 0;
        color: #17312d;
    }
    .dtk-agrupar-group .btn.active {
        background-color: #00796B;
        border-color: #00796B;
        color: #fff;
    }

    /* Barra rápida de Año / Período / Grupo */
    .dtk-context-bar {
        background: #f8fbfa;
        border: 1px solid #dbe7e4;
        border-radius: 14px;
        padding: 0.75rem 1rem;
    }
    .dtk-year-pill {
        cursor: pointer;
        user-select: none;
        transition: all 0.15s ease;
    }

    /* Tablas Pivote y Comparativas */
    .dtk-pivot-wrapper {
        max-height: 500px;
        overflow: auto;
        position: relative;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .dtk-pivot {
        border-collapse: separate;
        border-spacing: 0;
        white-space: nowrap;
        font-size: 0.82rem;
    }
    .dtk-pivot thead th {
        position: sticky;
        top: 0;
        background: #f1f5f9;
        color: #1e293b;
        z-index: 3;
        font-weight: 700;
        border-bottom: 2px solid #cbd5e1;
    }
    .dtk-pivot th.dtk-col-flor, .dtk-pivot td.dtk-col-flor {
        position: sticky;
        left: 0;
        z-index: 2;
        background: #f8fafc;
        min-width: 64px;
    }
    .dtk-pivot th.dtk-col-color, .dtk-pivot td.dtk-col-color {
        position: sticky;
        left: 64px;
        z-index: 2;
        background: #f8fafc;
        min-width: 135px;
        text-align: start;
    }
    .dtk-pivot th.dtk-col-item, .dtk-pivot td.dtk-col-item {
        position: sticky;
        left: 199px;
        z-index: 2;
        background: #f8fafc;
        min-width: 185px;
        text-align: start;
        font-weight: 600;
    }
    .dtk-pivot th.dtk-col-serie, .dtk-pivot td.dtk-col-serie {
        position: sticky;
        left: 0;
        z-index: 2;
        background: #f8fafc;
        min-width: 199px;
        text-align: start;
        font-weight: 600;
    }
    .dtk-pivot thead th.dtk-col-flor,
    .dtk-pivot thead th.dtk-col-color,
    .dtk-pivot thead th.dtk-col-item,
    .dtk-pivot thead th.dtk-col-serie {
        z-index: 4;
        background: #e2e8f0;
    }
    .dtk-pivot td.dtk-col-sub, .dtk-pivot th.dtk-col-sub {
        background: #f8fafc;
        font-weight: 600;
    }
    .dtk-pivot td.dtk-col-total, .dtk-pivot th.dtk-col-total {
        font-weight: 700;
        background: #eef6f4;
    }
    .dtk-pivot tfoot td {
        font-weight: 700;
        background: #e6f4f1;
        position: sticky;
        bottom: 0;
        z-index: 2;
        border-top: 2px solid #99f6e4;
    }
    .dtk-pivot tfoot td.dtk-col-flor,
    .dtk-pivot tfoot td.dtk-col-color,
    .dtk-pivot tfoot td.dtk-col-item,
    .dtk-pivot tfoot td.dtk-col-serie {
        z-index: 3;
        background: #d5ede8;
    }

    /* Píldoras de sincronización con Evolución semanal de demanda */
    .dtk-series-bar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.35rem;
        padding: 0.45rem 0.65rem;
        background: #f8fbfa;
        border: 1px solid #dbe7e4;
        border-radius: 10px;
    }
    .dtk-serie-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.76rem;
        font-weight: 600;
        padding: 0.2rem 0.55rem;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        cursor: pointer;
        user-select: none;
        transition: all 0.15s ease;
    }
    .dtk-serie-pill:hover {
        border-color: #00796B;
        background: #f1f8f7;
    }
    .dtk-serie-pill.active {
        border-color: #00796B;
        background: #e6f4f1;
        color: #0f5132;
    }
    .dtk-serie-pill.inactive {
        opacity: 0.45;
        text-decoration: line-through;
        background: #f1f5f9;
        color: #64748b;
    }
    .dtk-serie-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    /* Comparador KPIs */
    .dtk-cmp-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.65rem;
    }
    .dtk-cmp-kpi {
        border: 1px solid #e1ebe9;
        border-radius: 12px;
        padding: 0.6rem 0.85rem;
        background: #f8fbfa;
        min-width: 0;
    }
    .dtk-cmp-kpi .lbl {
        font-size: 0.72rem;
        color: #5f6f6b;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .dtk-cmp-kpi .val {
        font-size: 1.08rem;
        font-weight: 700;
        color: #17312d;
    }
    .dtk-cmp-pos { color: #15803d !important; font-weight: 600; }
    .dtk-cmp-neg { color: #b91c1c !important; font-weight: 600; }
    .dtk-cmp-table th.dtk-cmp-sortable { cursor: pointer; user-select: none; }
    .dtk-cmp-table th.dtk-cmp-sortable:hover { background: #e2e8f0; }
    .dtk-cmp-table th.dtk-col-semana, .dtk-cmp-table td.dtk-col-semana {
        position: sticky;
        left: 0;
        z-index: 2;
        background: #f8fafc;
        min-width: 85px;
    }
    .dtk-cmp-table thead th.dtk-col-semana { z-index: 4; }
    @media (max-width: 767.98px) {
        .dtk-cmp-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    /* Badges de Año y Período */
    .badge-anio-2024 { background-color: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }
    .badge-anio-2025 { background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
    .badge-anio-2026 { background-color: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
    .badge-anio-2027 { background-color: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe; }
    .badge-anio-default { background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
    .badge-periodo { background-color: #f8fafc; color: #0f766e; border: 1px solid #99f6e4; font-weight: 600; }
</style>

<!-- Page Header Banner -->
<div class="crud-page-header d-print-none no-print mb-3">
    <div class="crud-header-left">
        <div class="crud-header-icon">
            <span class="material-icons">insights</span>
        </div>
        <div>
            <div class="crud-page-subtitle">
                <span class="crud-page-badge">Producción</span>
                <span class="text-muted d-none d-sm-inline">• Demandas por Variedad (Últimos 3 Años) — Año, Período y Comparativo</span>
            </div>
        </div>
    </div>
    <div class="crud-header-actions report-actions-bar mb-0 d-flex align-items-center flex-wrap gap-2">
        <div class="filtros-aplicados"></div>
        <button type="button" class="btn btn-sm btn-outline-secondary d-flex align-items-center" id="dtkBtnExportarCsv" title="Exportar tabla visible a CSV / Excel">
            <span class="material-icons me-1" style="font-size:1rem;">download</span>
            Exportar Excel
        </button>
        <button type="button" class="btn btn-sm btn-outline-teal d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#dtkModalImportar" title="Importar archivo CSV de demanda y asignarle Año y Período">
            <span class="material-icons me-1" style="font-size:1rem;">upload_file</span>
            Importar Demanda
        </button>
        <button type="button" class="btn btn-sm btn-teal d-flex align-items-center" data-bs-toggle="offcanvas"
            data-bs-target="#dtkFiltros" aria-controls="dtkFiltros" title="Mostrar panel de filtros">
            <span class="material-icons me-1" style="font-size:1rem;">filter_list</span>
            Filtros
            <span class="badge rounded-pill bg-light text-dark ms-1 d-none filtros-badge" id="dtkBadgeFiltros">0</span>
        </button>
    </div>
</div>

<!-- Offcanvas Lateral de Filtros -->
<div class="offcanvas offcanvas-end filtros-sidebar no-print" tabindex="-1" id="dtkFiltros"
    data-bs-scroll="true" data-bs-backdrop="false" aria-labelledby="dtkFiltrosLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title d-flex align-items-center gap-2" id="dtkFiltrosLabel">
            <span class="material-icons" style="font-size: 1.2rem; color: #00796B;">filter_list</span>
            Filtros de Demanda
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>
    <div class="offcanvas-body">
        <div>
            <label class="filter-label" for="dtkFiltroAnioCat">Año de la demanda (Catálogo)</label>
            <select id="dtkFiltroAnioCat" class="form-control select2" multiple data-cuenta-filtro>
                <?php foreach ($aniosCatalogo as $anioItem): ?>
                    <option value="<?php echo (int)$anioItem; ?>"><?php echo (int)$anioItem; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="filter-label" for="dtkFiltroPeriodoCat">Período (Catálogo)</label>
            <select id="dtkFiltroPeriodoCat" class="form-control select2" multiple data-cuenta-filtro>
                <?php foreach ($periodosCatalogo as $perItem): ?>
                    <option value="<?php echo htmlspecialchars((string)$perItem); ?>"><?php echo htmlspecialchars((string)$perItem); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="filter-label" for="dtkFiltroGrupo">Grupo / Versión de demanda</label>
            <select id="dtkFiltroGrupo" class="form-control select2" multiple data-cuenta-filtro>
                <?php foreach ($catalogoGrupos as $cg): ?>
                    <option value="<?php echo htmlspecialchars($cg['grupo_demanda']); ?>"
                        <?php echo $cg['grupo_demanda'] === $grupoPorDefecto ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cg['etiqueta_completa']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text small text-muted mt-1">Por defecto se selecciona la demanda oficial vigente para evitar duplicar versiones.</div>
        </div>
        <div>
            <label class="filter-label" for="dtkFiltroFlor">Flor</label>
            <select id="dtkFiltroFlor" class="form-control select2" multiple data-cuenta-filtro>
                <?php foreach ($flores as $flor): ?>
                    <option value="<?php echo htmlspecialchars($flor); ?>"><?php echo htmlspecialchars($flor); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="filter-label" for="dtkFiltroColor">Color</label>
            <select id="dtkFiltroColor" class="form-control select2" multiple data-cuenta-filtro>
                <?php foreach ($colores as $col): ?>
                    <option value="<?php echo htmlspecialchars($col); ?>"><?php echo htmlspecialchars($col); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="filter-label" for="dtkFiltroMercado">Mercado</label>
            <select id="dtkFiltroMercado" class="form-control select2" multiple data-cuenta-filtro>
                <?php foreach ($mercados as $mercado): ?>
                    <option value="<?php echo htmlspecialchars($mercado); ?>"><?php echo htmlspecialchars($mercado); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="filter-label" for="dtkFiltroSubmercado">Submercado / Fiesta</label>
            <select id="dtkFiltroSubmercado" class="form-control select2" multiple data-cuenta-filtro>
                <?php foreach ($submercados as $submercado): ?>
                    <option value="<?php echo htmlspecialchars($submercado); ?>"><?php echo htmlspecialchars($submercado); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="filter-label" for="dtkFiltroItem">Variedad (Ítem demanda)</label>
            <select id="dtkFiltroItem" class="form-control select2" multiple data-cuenta-filtro>
                <?php foreach ($items as $item): ?>
                    <option value="<?php echo htmlspecialchars($item); ?>"><?php echo htmlspecialchars($item); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="filter-label" for="dtkFiltroSemestreDatos">Semestre de semanas</label>
            <select id="dtkFiltroSemestreDatos" class="form-select form-select-sm">
                <option value="">Todo el año (S01 - S53)</option>
                <option value="S1">1er Semestre — S1 (Sem 01 a 26)</option>
                <option value="S2">2do Semestre — S2 (Sem 27 a 53)</option>
            </select>
        </div>
        <div>
            <label class="filter-label" for="dtkFiltroSemanaDesde">Semana desde</label>
            <select id="dtkFiltroSemanaDesde" class="form-control select2-single">
                <?php foreach ($semanas as $semana): ?>
                    <option value="<?php echo htmlspecialchars($semana); ?>" <?php echo $semana === $semanaDesdeDefault ? 'selected' : ''; ?>><?php echo htmlspecialchars($semana); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="filter-label" for="dtkFiltroSemanaHasta">Semana hasta</label>
            <select id="dtkFiltroSemanaHasta" class="form-control select2-single">
                <?php foreach ($semanas as $semana): ?>
                    <option value="<?php echo htmlspecialchars($semana); ?>" <?php echo $semana === $semanaHastaDefault ? 'selected' : ''; ?>><?php echo htmlspecialchars($semana); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="filtros-footer d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="DemandaTika.limpiarFiltros()" title="Restablecer todos los filtros">
            <span class="material-icons align-middle" style="font-size: 1rem;">restart_alt</span>
            Limpiar
        </button>
        <button type="button" class="btn btn-sm btn-teal flex-fill" data-filtros-aplicar onclick="DemandaTika.aplicarFiltros()" title="Consultar con los filtros seleccionados">
            <span class="material-icons align-middle" style="font-size: 1rem;">search</span>
            Consultar
        </button>
    </div>
</div>

<div class="container-fluid px-0 pb-4">
    <!-- KPIs Superiores -->
    <div class="dtk-top-kpis mb-3">
        <div class="dtk-kpi-card">
            <div class="dtk-kpi-icon"><span class="material-icons">local_florist</span></div>
            <div class="dtk-kpi-body">
                <div class="dtk-kpi-label">Demanda Consultada</div>
                <div class="dtk-kpi-value" id="dtkKpiTotal">0</div>
                <div class="dtk-kpi-sub" id="dtkKpiTotalSub">S1: 0 • S2: 0</div>
            </div>
        </div>
        <div class="dtk-kpi-card">
            <div class="dtk-kpi-icon"><span class="material-icons">date_range</span></div>
            <div class="dtk-kpi-body">
                <div class="dtk-kpi-label">Promedio Semanal</div>
                <div class="dtk-kpi-value" id="dtkKpiPromedio">0</div>
                <div class="dtk-kpi-sub" id="dtkKpiSemanasSub">0 semanas en rango</div>
            </div>
        </div>
        <div class="dtk-kpi-card">
            <div class="dtk-kpi-icon"><span class="material-icons">category</span></div>
            <div class="dtk-kpi-body">
                <div class="dtk-kpi-label">Variedades con Demanda</div>
                <div class="dtk-kpi-value" id="dtkKpiVariedades">0</div>
                <div class="dtk-kpi-sub" id="dtkKpiVariedadesSub">CLA: 0 • CM0: 0</div>
            </div>
        </div>
        <div class="dtk-kpi-card">
            <div class="dtk-kpi-icon"><span class="material-icons">trending_up</span></div>
            <div class="dtk-kpi-body">
                <div class="dtk-kpi-label">Semana Pico</div>
                <div class="dtk-kpi-value" id="dtkKpiPico">-</div>
                <div class="dtk-kpi-sub" id="dtkKpiPicoSub">Máximo semanal</div>
            </div>
        </div>
        <div class="dtk-kpi-card">
            <div class="dtk-kpi-icon"><span class="material-icons">inventory_2</span></div>
            <div class="dtk-kpi-body">
                <div class="dtk-kpi-label">Demandas 3 Años</div>
                <div class="dtk-kpi-value" id="dtkKpiCatalogoCount"><?php echo count($catalogoGrupos); ?> grupos</div>
                <div class="dtk-kpi-sub" id="dtkKpiCatalogoAnios">
                    Años: <?php echo !empty($aniosCatalogo) ? implode(', ', $aniosCatalogo) : 'Sin catalogar'; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Navegación de Pestañas Principales -->
    <ul class="nav nav-tabs dtk-nav-tabs mb-3 d-print-none" id="dtkMainTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-explorador-btn" data-bs-toggle="tab" data-bs-target="#dtkPaneExplorador" type="button" role="tab">
                <span class="material-icons" style="font-size:1.1rem;">grid_on</span>
                Explorador y Pivote por Variedad
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-comparativo-btn" data-bs-toggle="tab" data-bs-target="#dtkPaneComparativo" type="button" role="tab">
                <span class="material-icons" style="font-size:1.1rem;">compare_arrows</span>
                Comparativo (Grupos y 3 Años)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-catalogo-btn" data-bs-toggle="tab" data-bs-target="#dtkPaneCatalogo" type="button" role="tab">
                <span class="material-icons" style="font-size:1.1rem;">folder_special</span>
                Catálogo de Demandas (Año y Período)
                <span class="badge rounded-pill bg-secondary ms-1" id="dtkTabCatalogoBadge"><?php echo count($catalogoGrupos); ?></span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="dtkMainTabContent">
        <!-- ===================================================================== -->
        <!-- PESTAÑA 1: EXPLORADOR Y PIVOTE POR VARIEDAD                           -->
        <!-- ===================================================================== -->
        <div class="tab-pane fade show active" id="dtkPaneExplorador" role="tabpanel">
            <!-- Barra de Contexto: Selección rápida de Año, Período y Grupo de Demanda -->
            <div class="dtk-context-bar mb-3">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-2">
                        <label class="form-label small fw-semibold mb-1" for="dtkQuickAnio">Año Demanda</label>
                        <select id="dtkQuickAnio" class="form-select form-select-sm">
                            <option value="">Todos los años</option>
                            <?php foreach ($aniosCatalogo as $a): ?>
                                <option value="<?php echo (int)$a; ?>"><?php echo (int)$a; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label small fw-semibold mb-1" for="dtkQuickPeriodo">Período</label>
                        <select id="dtkQuickPeriodo" class="form-select form-select-sm">
                            <option value="">Todos los períodos</option>
                            <?php foreach ($periodosCatalogo as $p): ?>
                                <option value="<?php echo htmlspecialchars((string)$p); ?>"><?php echo htmlspecialchars((string)$p); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-semibold mb-1" for="dtkQuickGrupo">Demanda activa en vista (Año · Período — Grupo)</label>
                        <select id="dtkQuickGrupo" class="form-select form-select-sm">
                            <option value="__ALL__">Todas las demandas filtradas (acumulado)</option>
                            <?php foreach ($catalogoGrupos as $cg): ?>
                                <option value="<?php echo htmlspecialchars($cg['grupo_demanda']); ?>"
                                    data-anio="<?php echo (int)$cg['anio']; ?>"
                                    data-periodo="<?php echo htmlspecialchars($cg['periodo']); ?>"
                                    data-sem-min="<?php echo htmlspecialchars($cg['semana_min']); ?>"
                                    data-sem-max="<?php echo htmlspecialchars($cg['semana_max']); ?>"
                                    <?php echo $cg['grupo_demanda'] === $grupoPorDefecto ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cg['etiqueta_completa']); ?> — [Sem <?php echo htmlspecialchars($cg['semana_min'] . ' a ' . $cg['semana_max']); ?>]
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-3 d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" id="dtkBtnRangoCompletoGrupo" title="Ajustar semanas Desde/Hasta al rango completo de esta demanda">
                            <span class="material-icons align-middle me-1" style="font-size:0.95rem;">fit_screen</span>
                            Ver rango completo
                        </button>
                        <div id="dtkEstadoCarga" class="small text-muted align-self-center text-end flex-shrink-0">Cargando...</div>
                    </div>
                </div>
            </div>

            <!-- Gráfico de Evolución Semanal -->
            <div class="dtk-section-card mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div>
                        <h5 class="dtk-section-title">Evolución semanal de demanda</h5>
                        <div class="small text-muted" id="dtkSubtituloExplorador">Agrupado por mercado</div>
                    </div>
                    <div class="btn-group dtk-agrupar-group btn-group-sm" role="group" aria-label="Agrupar gráfico por" id="dtkAgruparGroup">
                        <?php foreach ($agruparOpciones as $clave => $etiqueta): ?>
                            <button type="button" class="btn btn-outline-secondary <?php echo $clave === $agruparPorDefecto ? 'active' : ''; ?>" data-agrupar="<?php echo htmlspecialchars($clave); ?>"><?php echo htmlspecialchars($etiqueta); ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div style="position: relative; height: 320px;">
                    <canvas id="dtkChartResumen"></canvas>
                </div>
            </div>

            <!-- Resumen por Flor y Color (Sincronizado con Evolución semanal de demanda) -->
            <div class="dtk-section-card mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div>
                        <h5 class="dtk-section-title" id="dtkTituloResumenFC">Resumen por Flor y Color</h5>
                        <div class="small text-muted" id="dtkSubtituloResumenFC">Sincronizado con Evolución semanal de demanda • Incluye S1, S2 y % de participación</div>
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <select id="dtkResumenFiltroSerie" class="form-select form-select-sm" style="width: 210px;" title="Filtrar serie de Evolución semanal de demanda (sincroniza gráfico y tabla)">
                            <option value="__ALL__">Todas las series del gráfico</option>
                        </select>
                        <select id="dtkResumenFiltroFlor" class="form-select form-select-sm" style="width: 120px;" title="Filtrar por Flor (sincroniza tabla y gráfico)">
                            <option value="">Todas (Flor)</option>
                            <option value="CLA">CLA</option>
                            <option value="CM0">CM0</option>
                        </select>
                        <div class="input-group input-group-sm" style="width: 205px;">
                            <span class="input-group-text bg-light"><span class="material-icons" style="font-size:0.95rem;">search</span></span>
                            <input type="text" id="dtkResumenBuscarFC" class="form-control" placeholder="Filtrar color o serie...">
                        </div>
                        <div class="btn-group dtk-agrupar-group btn-group-sm" role="group" aria-label="Vista de tabla resumen" id="dtkResumenVistaGroup">
                            <button type="button" class="btn btn-outline-secondary active" data-vista="agrupador_fc" id="dtkBtnVistaAgrupadorFC" title="Desglosa las filas por Flor, Color y la agrupación seleccionada en Evolución semanal de demanda">
                                Flor y Color + <span id="dtkLblVistaAgrupador">Mercado</span>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-vista="flor_color" title="Consolida por Flor y Color únicamente con las series activas en Evolución semanal de demanda">
                                Solo Flor y Color
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-vista="agrupador" id="dtkBtnVistaSoloAgrupador" title="Muestra exactamente las mismas filas que las líneas del gráfico Evolución semanal de demanda">
                                Igual al gráfico
                            </button>
                        </div>
                    </div>
                </div>
                <div class="dtk-series-bar mb-2" id="dtkResumenSeriesBar">
                    <span class="small text-muted fw-semibold me-1">Series en Evolución semanal:</span>
                    <div class="d-flex align-items-center flex-wrap gap-1" id="dtkResumenSeriesPills"></div>
                </div>
                <div class="dtk-pivot-wrapper">
                    <table class="table table-sm table-striped dtk-pivot mb-0" id="dtkTablaResumenFC">
                        <thead>
                            <tr id="dtkResumenFCHead">
                                <th class="dtk-col-flor">Flor</th>
                                <th class="dtk-col-color">Color</th>
                                <th class="dtk-col-sub text-end">S1</th>
                                <th class="dtk-col-sub text-end">S2</th>
                                <th class="dtk-col-sub text-end">Prom. Sem</th>
                                <th class="dtk-col-total text-end">Total</th>
                                <th class="dtk-col-sub text-end">% Part.</th>
                            </tr>
                        </thead>
                        <tbody id="dtkResumenFCBody">
                            <tr><td colspan="7" class="text-center text-muted">Sin datos</td></tr>
                        </tbody>
                        <tfoot>
                            <tr id="dtkResumenFCFoot">
                                <td class="dtk-col-flor">Total</td>
                                <td class="dtk-col-color"></td>
                                <td class="dtk-col-sub text-end" data-foot="s1">0</td>
                                <td class="dtk-col-sub text-end" data-foot="s2">0</td>
                                <td class="dtk-col-sub text-end" data-foot="prom">0</td>
                                <td class="dtk-col-total text-end" data-foot="total">0</td>
                                <td class="dtk-col-sub text-end" data-foot="part">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Pivote de Demanda por Variedad (Ítem) -->
            <div class="dtk-section-card mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div>
                        <h5 class="dtk-section-title">Pivote de demanda por Variedad (Ítem)</h5>
                        <div class="small text-muted" id="dtkConteoVariedadesPivote">0 variedades</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="input-group input-group-sm" style="width: 250px;">
                            <span class="input-group-text bg-light"><span class="material-icons" style="font-size:1rem;">search</span></span>
                            <input type="text" id="dtkBuscarVariedadPivote" class="form-control" placeholder="Filtrar variedad o color...">
                        </div>
                    </div>
                </div>
                <div class="dtk-pivot-wrapper">
                    <table class="table table-sm table-striped dtk-pivot mb-0" id="dtkTablaPivote">
                        <thead>
                            <tr id="dtkPivoteHead">
                                <th class="dtk-col-flor">Flor</th>
                                <th class="dtk-col-color">Color</th>
                                <th class="dtk-col-item">Variedad (Ítem)</th>
                                <th class="dtk-col-sub text-end">S1</th>
                                <th class="dtk-col-sub text-end">S2</th>
                                <th class="dtk-col-sub text-end">Prom. Sem</th>
                                <th class="dtk-col-total text-end">Total</th>
                                <th class="dtk-col-sub text-end">% Part.</th>
                            </tr>
                        </thead>
                        <tbody id="dtkPivoteBody">
                            <tr><td colspan="8" class="text-center text-muted">Sin datos</td></tr>
                        </tbody>
                        <tfoot>
                            <tr id="dtkPivoteFoot">
                                <td class="dtk-col-flor">Total</td>
                                <td class="dtk-col-color"></td>
                                <td class="dtk-col-item"></td>
                                <td class="dtk-col-sub text-end" data-foot="s1">0</td>
                                <td class="dtk-col-sub text-end" data-foot="s2">0</td>
                                <td class="dtk-col-sub text-end" data-foot="prom">0</td>
                                <td class="dtk-col-total text-end" data-foot="total">0</td>
                                <td class="dtk-col-sub text-end" data-foot="part">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- PESTAÑA 2: COMPARATIVO (ENTRE GRUPOS Y MULTI-AÑO 3 AÑOS)              -->
        <!-- ===================================================================== -->
        <div class="tab-pane fade" id="dtkPaneComparativo" role="tabpanel">
            <div class="dtk-section-card mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-2 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-icons" style="color:#00796B;">compare_arrows</span>
                        <div>
                            <h5 class="dtk-section-title mb-0">Módulo Comparativo de Demandas por Variedad</h5>
                            <div class="small text-muted">Compare versiones/grupos de demanda (A vs B) o analice los últimos 3 años alineados por semana y período</div>
                        </div>
                    </div>
                    <div class="btn-group dtk-agrupar-group btn-group-sm" role="group" id="dtkCmpModoGroup">
                        <button type="button" class="btn btn-outline-secondary active" data-modo="grupos">
                            <span class="material-icons align-middle me-1" style="font-size:0.95rem;">difference</span>
                            Comparar 2 Grupos (A vs B)
                        </button>
                        <button type="button" class="btn btn-outline-secondary" data-modo="multi_anio">
                            <span class="material-icons align-middle me-1" style="font-size:0.95rem;">timeline</span>
                            Comparativo 3 Años (Multi-Año)
                        </button>
                    </div>
                </div>

                <!-- CONTROLES MODO 1: GRUPO A vs GRUPO B -->
                <div id="dtkCmpPanelGrupos">
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-12 col-lg-3">
                            <label class="form-label small fw-semibold mb-1" for="dtkCmpGrupoA">Grupo A (Base — Año · Período)</label>
                            <select id="dtkCmpGrupoA" class="form-control dtk-cmp-select">
                                <option value=""></option>
                                <?php foreach ($catalogoGrupos as $idx => $cg): ?>
                                    <option value="<?php echo htmlspecialchars($cg['grupo_demanda']); ?>"
                                        data-anios="<?php echo htmlspecialchars(implode(',', $cg['anios_datos'])); ?>"
                                        <?php echo $idx === min(1, count($catalogoGrupos) - 1) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cg['etiqueta_completa']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-lg-1">
                            <label class="form-label small fw-semibold mb-1" for="dtkCmpAnioA" title="Filtrar un año específico dentro del Grupo A">Año A</label>
                            <select id="dtkCmpAnioA" class="form-select form-select-sm">
                                <option value="">Todos</option>
                                <option value="2024">2024</option>
                                <option value="2025">2025</option>
                                <option value="2026">2026</option>
                                <option value="2027">2027</option>
                                <option value="2028">2028</option>
                            </select>
                        </div>
                        <div class="col-6 col-lg-auto d-flex justify-content-center">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="dtkCmpSwap" title="Intercambiar Grupo A y Grupo B">
                                <span class="material-icons align-middle" style="font-size:1rem;">swap_horiz</span>
                            </button>
                        </div>
                        <div class="col-12 col-lg-3">
                            <label class="form-label small fw-semibold mb-1" for="dtkCmpGrupoB">Grupo B (Comparar — Año · Período)</label>
                            <select id="dtkCmpGrupoB" class="form-control dtk-cmp-select">
                                <option value=""></option>
                                <?php foreach ($catalogoGrupos as $idx => $cg): ?>
                                    <option value="<?php echo htmlspecialchars($cg['grupo_demanda']); ?>"
                                        data-anios="<?php echo htmlspecialchars(implode(',', $cg['anios_datos'])); ?>"
                                        <?php echo $idx === 0 ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cg['etiqueta_completa']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-lg-1">
                            <label class="form-label small fw-semibold mb-1" for="dtkCmpAnioB" title="Filtrar un año específico dentro del Grupo B">Año B</label>
                            <select id="dtkCmpAnioB" class="form-select form-select-sm">
                                <option value="">Todos</option>
                                <option value="2024">2024</option>
                                <option value="2025">2025</option>
                                <option value="2026">2026</option>
                                <option value="2027">2027</option>
                                <option value="2028">2028</option>
                            </select>
                        </div>
                        <div class="col-6 col-lg-2">
                            <label class="form-label small fw-semibold mb-1" for="dtkCmpAlineacion">Alineación de semanas</label>
                            <select id="dtkCmpAlineacion" class="form-select form-select-sm">
                                <option value="yyww">Semana exacta (YYWW)</option>
                                <option value="semana_iso">Semana del año (S01-S53)</option>
                            </select>
                        </div>
                        <div class="col-6 col-lg-1">
                            <label class="form-label small fw-semibold mb-1" for="dtkCmpSemestre">Período</label>
                            <select id="dtkCmpSemestre" class="form-select form-select-sm">
                                <option value="">Anual</option>
                                <option value="S1">S1 (01-26)</option>
                                <option value="S2">S2 (27-53)</option>
                            </select>
                        </div>
                        <div class="col-6 col-lg-auto">
                            <button type="button" class="btn btn-sm btn-teal w-100" id="dtkCmpBtn">
                                <span class="material-icons align-middle" style="font-size:1rem;">compare_arrows</span>
                                Comparar
                            </button>
                        </div>
                    </div>
                </div>

                <!-- CONTROLES MODO 2: COMPARATIVO MULTI-AÑO (ÚLTIMOS 3 AÑOS) -->
                <div id="dtkCmpPanelMultiAnio" class="d-none">
                    <div class="row g-2 align-items-end mb-3">
                        <?php for ($slotIdx = 1; $slotIdx <= 3; $slotIdx++): ?>
                            <div class="col-12 col-lg-3">
                                <label class="form-label small fw-semibold mb-1">
                                    Demanda / Año <?php echo $slotIdx; ?>
                                </label>
                                <div class="d-flex gap-1">
                                    <select id="dtkMultiGrupo<?php echo $slotIdx; ?>" class="form-select form-select-sm flex-grow-1">
                                        <option value="">-- Ninguno --</option>
                                        <?php foreach ($catalogoGrupos as $cg): ?>
                                            <option value="<?php echo htmlspecialchars($cg['grupo_demanda']); ?>"
                                                data-anio-cat="<?php echo (int)$cg['anio']; ?>">
                                                <?php echo htmlspecialchars($cg['etiqueta_corta']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="dtkMultiAnio<?php echo $slotIdx; ?>" class="form-select form-select-sm" style="width: 92px;" title="Año de semanas a evaluar dentro de este grupo">
                                        <option value="">Auto</option>
                                        <option value="2024">2024</option>
                                        <option value="2025">2025</option>
                                        <option value="2026">2026</option>
                                        <option value="2027">2027</option>
                                        <option value="2028">2028</option>
                                    </select>
                                </div>
                            </div>
                        <?php endfor; ?>
                        <div class="col-6 col-lg-2">
                            <label class="form-label small fw-semibold mb-1" for="dtkMultiSemestre">Período de semanas</label>
                            <select id="dtkMultiSemestre" class="form-select form-select-sm">
                                <option value="">Anual (S1 + S2)</option>
                                <option value="S1">1er Semestre (S1: 01-26)</option>
                                <option value="S2">2do Semestre (S2: 27-53)</option>
                            </select>
                        </div>
                        <div class="col-6 col-lg-1">
                            <button type="button" class="btn btn-sm btn-teal w-100" id="dtkMultiBtn">
                                <span class="material-icons align-middle" style="font-size:1rem;">analytics</span>
                                Comparar
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Barra de Nivel de Desglose y Filtros de Tabla Comparativa -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div class="small text-muted" id="dtkCmpEstado">Seleccione los parámetros y pulse Comparar.</div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <div class="input-group input-group-sm" style="width: 210px;">
                            <span class="input-group-text bg-light"><span class="material-icons" style="font-size:0.95rem;">search</span></span>
                            <input type="text" id="dtkCmpBuscar" class="form-control" placeholder="Buscar variedad / color...">
                        </div>
                        <select id="dtkCmpFiltroEstadoVar" class="form-select form-select-sm" style="width: 155px;" title="Filtrar por cambio">
                            <option value="">Todos los ítems</option>
                            <option value="suben">Aumentan (+)</option>
                            <option value="bajan">Disminuyen (-)</option>
                            <option value="nuevas">Nuevas variedades</option>
                            <option value="eliminadas">Eliminadas (0 en B)</option>
                        </select>
                        <div class="btn-group dtk-agrupar-group btn-group-sm" role="group" aria-label="Nivel de comparación" id="dtkCmpNivelGroup">
                            <button type="button" class="btn btn-outline-secondary active" data-nivel="item">Variedad (Ítem)</button>
                            <button type="button" class="btn btn-outline-secondary" data-nivel="flor_color">Flor y Color</button>
                            <button type="button" class="btn btn-outline-secondary" data-nivel="semana">Semana</button>
                            <button type="button" class="btn btn-outline-secondary" data-nivel="submercado">Submercado</button>
                        </div>
                    </div>
                </div>

                <!-- KPIs del Comparativo -->
                <div class="dtk-cmp-kpis mb-3" id="dtkCmpKpis"></div>

                <!-- Gráfico Comparativo -->
                <div style="position: relative; height: 300px;" class="mb-3">
                    <canvas id="dtkChartComparar"></canvas>
                </div>

                <!-- Tabla Comparativa -->
                <div class="dtk-pivot-wrapper">
                    <table class="table table-sm table-striped dtk-pivot dtk-cmp-table mb-0" id="dtkTablaComparar">
                        <thead><tr id="dtkCmpHead"></tr></thead>
                        <tbody id="dtkCmpBody">
                            <tr><td class="text-center text-muted">Sin datos</td></tr>
                        </tbody>
                        <tfoot><tr id="dtkCmpFoot"></tr></tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- PESTAÑA 3: CATÁLOGO DE DEMANDAS (IDENTIFICACIÓN DE AÑO Y PERÍODO)     -->
        <!-- ===================================================================== -->
        <div class="tab-pane fade" id="dtkPaneCatalogo" role="tabpanel">
            <div class="dtk-section-card mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="dtk-section-title mb-0">
                            <span class="material-icons align-middle me-1" style="font-size:1.15rem;color:#00796B;">folder_special</span>
                            Catálogo de Demandas Usadas (Clasificación por Año y Período)
                        </h5>
                        <div class="small text-muted">Administre las versiones de demanda de los últimos 3 años, identifique su Año y Período (S1, S2, Anual) y marque las oficiales.</div>
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <select id="dtkCatFiltroAnio" class="form-select form-select-sm" style="width: 140px;">
                            <option value="">Todos los años</option>
                            <?php foreach ($aniosCatalogo as $a): ?>
                                <option value="<?php echo (int)$a; ?>">Año <?php echo (int)$a; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="dtkCatFiltroPeriodo" class="form-select form-select-sm" style="width: 150px;">
                            <option value="">Todos los períodos</option>
                            <?php foreach ($periodosCatalogo as $p): ?>
                                <option value="<?php echo htmlspecialchars((string)$p); ?>"><?php echo htmlspecialchars((string)$p); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-sm btn-outline-teal d-flex align-items-center" id="dtkBtnCargarHistorico3Anios" title="Sincronizar desde la carpeta de red las demandas históricas de 2024, 2025 y 2026">
                            <span class="material-icons me-1" style="font-size:1rem;">history</span>
                            Sincronizar Histórico 3 Años (Red)
                        </button>
                        <button type="button" class="btn btn-sm btn-teal d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#dtkModalImportar">
                            <span class="material-icons me-1" style="font-size:1rem;">add_circle_outline</span>
                            Importar CSV de Demanda
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" id="dtkTablaCatalogo">
                        <thead class="table-light">
                            <tr>
                                <th>Año</th>
                                <th>Período</th>
                                <th>Nombre / Etiqueta</th>
                                <th>Código Grupo BD</th>
                                <th>Rango Semanas</th>
                                <th>Años en Datos</th>
                                <th class="text-end">Variedades</th>
                                <th class="text-end">Registros</th>
                                <th class="text-end">Total Tallos</th>
                                <th class="text-center">Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="dtkCatalogoBody"></tbody>
                    </table>
                </div>
            </div>

            <!-- Archivos disponibles en Carpeta de Red -->
            <div class="dtk-section-card">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div>
                        <h5 class="dtk-section-title mb-0">
                            <span class="material-icons align-middle me-1" style="font-size:1.1rem;color:#00796B;">lan</span>
                            Archivos de Demanda Detectados en Red
                        </h5>
                        <div class="small text-muted">
                            Ruta: <code><?php echo htmlspecialchars($rutaDatosRed); ?></code>
                        </div>
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 320px; overflow: auto;">
                    <table class="table table-sm table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Archivo CSV en Red</th>
                                <th>Grupo / Origen</th>
                                <th>Año Sugerido</th>
                                <th>Período Sugerido</th>
                                <th>Fecha Modificación</th>
                                <th class="text-end">Tamaño</th>
                                <th class="text-center">En BD</th>
                                <th class="text-end">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="dtkArchivosRedBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: EDITAR AÑO, PERÍODO Y ETIQUETA DE UN GRUPO DE DEMANDA              -->
<!-- ========================================================================= -->
<div class="modal fade" id="dtkModalEditarMeta" tabindex="-1" aria-labelledby="dtkModalEditarMetaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="dtkFormEditarMeta">
            <div class="modal-header">
                <h5 class="modal-title d-flex align-items-center gap-2" id="dtkModalEditarMetaLabel">
                    <span class="material-icons" style="color:#00796B;">edit_calendar</span>
                    Identificar Año y Período de Demanda
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Código del Grupo en BD</label>
                    <input type="text" class="form-control form-control-sm bg-light" id="dtkMetaGrupo" name="grupo_demanda" readonly>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold" for="dtkMetaAnio">Año de Uso / Planeación *</label>
                        <input type="number" class="form-control form-control-sm" id="dtkMetaAnio" name="anio" min="2020" max="2035" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold" for="dtkMetaPeriodo">Período *</label>
                        <input type="text" class="form-control form-control-sm" id="dtkMetaPeriodo" name="periodo" list="dtkPeriodosList" placeholder="Ej. S1, S2, S1-S2, Anual" required>
                        <datalist id="dtkPeriodosList">
                            <option value="S1">1er Semestre (S1)</option>
                            <option value="S2">2do Semestre (S2)</option>
                            <option value="S1-S2">Ambos Semestres (S1-S2)</option>
                            <option value="Anual">Anual</option>
                            <option value="T1">Trimestre 1 (T1)</option>
                            <option value="T2">Trimestre 2 (T2)</option>
                            <option value="T3">Trimestre 3 (T3)</option>
                            <option value="T4">Trimestre 4 (T4)</option>
                        </datalist>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="dtkMetaAlias">Nombre / Etiqueta Visible *</label>
                    <input type="text" class="form-control form-control-sm" id="dtkMetaAlias" name="alias" maxlength="150" placeholder="Ej. Demanda Oficial 2026-S2" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="dtkMetaDescripcion">Descripción / Notas</label>
                    <textarea class="form-control form-control-sm" id="dtkMetaDescripcion" name="descripcion" rows="2" placeholder="Observaciones sobre esta versión de demanda..."></textarea>
                </div>
                <div class="d-flex gap-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="dtkMetaOficial" name="oficial" value="1">
                        <label class="form-check-label small fw-semibold" for="dtkMetaOficial">Demanda Oficial del Año/Período</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="dtkMetaActivo" name="activo" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="dtkMetaActivo">Activo</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-sm btn-teal" id="dtkBtnGuardarMeta">
                    <span class="material-icons align-middle me-1" style="font-size:1rem;">save</span>
                    Guardar Clasificación
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: IMPORTAR DEMANDA DESDE CARPETA DE RED O ARCHIVO CSV                -->
<!-- ========================================================================= -->
<div class="modal fade" id="dtkModalImportar" tabindex="-1" aria-labelledby="dtkModalImportarLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" id="dtkFormImportar" enctype="multipart/form-data">
            <div class="modal-header">
                <h5 class="modal-title d-flex align-items-center gap-2" id="dtkModalImportarLabel">
                    <span class="material-icons" style="color:#00796B;">upload_file</span>
                    Importar Demanda y Asignar Año / Período
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="btn-group w-100 mb-3 dtk-agrupar-group" role="group">
                    <button type="button" class="btn btn-outline-secondary active" data-imp-origen="red" id="dtkImpTabRed">
                        <span class="material-icons align-middle me-1" style="font-size:1rem;">lan</span>
                        Desde Carpeta de Red
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-imp-origen="archivo" id="dtkImpTabArchivo">
                        <span class="material-icons align-middle me-1" style="font-size:1rem;">upload</span>
                        Subir Archivo CSV
                    </button>
                </div>
                <input type="hidden" id="dtkImpAccion" name="accion" value="importar_red">
                <input type="hidden" id="dtkImpFiltroOrigen" name="filtro_origen" value="">

                <div id="dtkImpSeccionRed" class="mb-3">
                    <label class="form-label small fw-semibold" for="dtkImpSelectRed">Archivo CSV en Red (<?php echo htmlspecialchars($rutaDatosRed); ?>)</label>
                    <select id="dtkImpSelectRed" name="archivo" class="form-select form-select-sm">
                        <option value="">-- Seleccione un archivo CSV de red --</option>
                        <?php foreach ($archivosRed as $ar): ?>
                            <option value="<?php echo htmlspecialchars($ar['archivo']); ?>"
                                data-grupo="<?php echo htmlspecialchars($ar['grupo']); ?>"
                                data-anio="<?php echo (int)$ar['anio_sugerido']; ?>"
                                data-periodo="<?php echo htmlspecialchars($ar['periodo_sug']); ?>"
                                data-alias="<?php echo htmlspecialchars($ar['alias_sugerido']); ?>"
                                data-origen="<?php echo $ar['archivo'] === 'compara_demandas.csv' ? htmlspecialchars($ar['grupo']) : ''; ?>">
                                <?php echo htmlspecialchars($ar['archivo'] . ' → Grupo: ' . $ar['grupo'] . ' [' . $ar['anio_sugerido'] . ' · ' . $ar['periodo_sug'] . ']' . ($ar['cargado'] ? ' (Ya en BD)' : '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="dtkImpSeccionArchivo" class="mb-3 d-none">
                    <label class="form-label small fw-semibold" for="dtkImpFileInput">Seleccionar Archivo CSV de Demanda</label>
                    <input type="file" id="dtkImpFileInput" name="csv_demanda" class="form-control form-control-sm" accept=".csv,text/csv">
                    <div class="form-text small">Acepta exportaciones de Tika (Item Demanda, Semana, Cantidad/Tallos) y consolidados históricos.</div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold" for="dtkImpAnio">Año de la Demanda *</label>
                        <input type="number" class="form-control form-control-sm" id="dtkImpAnio" name="anio" min="2020" max="2035" value="<?php echo (int)date('Y'); ?>" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold" for="dtkImpPeriodo">Período *</label>
                        <input type="text" class="form-control form-control-sm" id="dtkImpPeriodo" name="periodo" list="dtkPeriodosList" value="S1-S2" placeholder="S1, S2, S1-S2, Anual" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold" for="dtkImpGrupoOverride">Código Grupo (Opcional)</label>
                        <input type="text" class="form-control form-control-sm" id="dtkImpGrupoOverride" name="grupo_override" placeholder="Autodetectar del CSV">
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold" for="dtkImpAlias">Nombre / Etiqueta Visible</label>
                        <input type="text" class="form-control form-control-sm" id="dtkImpAlias" name="alias" placeholder="Ej. Demanda Oficial 2026-S2">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold" for="dtkImpDescripcion">Notas / Descripción</label>
                        <input type="text" class="form-control form-control-sm" id="dtkImpDescripcion" name="descripcion" placeholder="Observaciones opcionales">
                    </div>
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="dtkImpOficial" name="oficial" value="1">
                    <label class="form-check-label small fw-semibold" for="dtkImpOficial">Marcar como Demanda Oficial de ese Año/Período</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-sm btn-teal" id="dtkBtnEjecutarImportacion">
                    <span class="material-icons align-middle me-1" style="font-size:1rem;">cloud_upload</span>
                    Importar y Catalogar
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    window.DTK_INITIAL_CATALOG = <?php echo json_encode($catalogoGrupos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    window.DTK_INITIAL_RED = <?php echo json_encode($archivosRed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    window.DTK_DEFAULT_GRUPO = <?php echo json_encode($grupoPorDefecto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<script src="scripts/demanda_tika.js?v=7"></script>
