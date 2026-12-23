<link rel="stylesheet" href="scripts/crud_tables.css?v=2">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .crud-filtro-sidebar .select2-container {
        width: 100% !important;
    }

    .crud-filtro-sidebar .select2-container .select2-selection--single {
        height: calc(1.5em + .75rem + 2px);
        padding: .3rem .65rem;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        display: flex;
        align-items: center;
    }

    .crud-filtro-sidebar .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 100%;
    }

    .crud-filtro-sidebar .select2-container--default .select2-selection--single .select2-selection__clear {
        margin-right: 4px;
    }

    .btn-action-duplicate {
        background: #e6f4f1;
        color: #00796B;
        border: 1px solid #b2dfdb;
        border-radius: 7px;
        font-size: 0.78rem;
        font-weight: 500;
        padding: 0.28rem 0.55rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 3px;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-action-duplicate .material-icons {
        font-size: 0.95rem;
        vertical-align: middle;
    }

    .btn-action-duplicate:hover:not(:disabled) {
        background: #00796B;
        color: #ffffff;
        border-color: #00796B;
        box-shadow: 0 2px 8px rgba(0, 121, 107, 0.25);
    }

    .btn-action-duplicate:disabled {
        background: #f1f5f9;
        color: #94a3b8;
        border-color: #e2e8f0;
        cursor: not-allowed;
        opacity: 0.65;
    }
</style>

<div class="container-fluid" style="padding-top:6px;">
    <!-- Page Header Banner -->
    <div class="crud-page-header">
        <div class="crud-header-left">
            <div class="crud-header-icon">
                <span class="material-icons">spa</span>
            </div>
            <div>
                <h4 class="crud-page-title">Labores de Siembra</h4>
                <div class="crud-page-subtitle">
                    <span class="crud-page-badge">Siembras</span>
                    <span class="text-muted d-none d-sm-inline">• Registro y control de ensartes, cosechas de esquejes y
                        bancos</span>
                </div>
            </div>
        </div>
        <div class="crud-header-actions">
            <div id="nuevo">
                <button id="btnNuevo" type="button" class="btn btn-crud-new">
                    <span class="material-icons">add</span> Nueva Labor
                </button>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Sidebar Filtros -->
        <div class="col-md-4 col-lg-3 mb-3">
            <div class="crud-filtro-sidebar">
                <div class="card mb-3">
                    <div class="card-header" id="crudFiltrosToggle" data-bs-toggle="collapse"
                        data-bs-target="#crudFiltrosBody" aria-expanded="true">
                        <span>
                            <span class="material-icons me-1"
                                style="font-size:1.05rem;vertical-align:middle;">filter_alt</span>
                            Filtros de Búsqueda
                        </span>
                        <span class="material-icons toggle-icon">expand_less</span>
                    </div>
                    <div class="card-body collapse show" id="crudFiltrosBody">
                        <div class="filter-group mb-2">
                            <label class="filter-label" for="fecha_ini">Fecha Inicial</label>
                            <input class="form-control" type="date" id="fecha_ini">
                        </div>

                        <div class="filter-group mb-2">
                            <label class="filter-label" for="fecha_fin">Fecha Final</label>
                            <input class="form-control" type="date" id="fecha_fin">
                        </div>

                        <div class="filter-group mb-2">
                            <label class="filter-label" for="tipo">Tipo de Labor</label>
                            <select id="tipo" class="form-select form-control">
                                <option value="0">Programa</option>
                                <option value="1">Reemplazo</option>
                            </select>
                        </div>

                        <div class="filter-group mb-2">
                            <label class="filter-label" for="filtro_variedad">Variedad</label>
                            <select id="filtro_variedad" class="form-select form-control">
                                <option value="">Todas</option>
                                <?php foreach ($variedades ?? [] as $v): ?>
                                    <option value="<?php echo htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-group mb-3">
                            <label class="filter-label" for="filtro_temporada">Temporada</label>
                            <select id="filtro_temporada" class="form-select form-control">
                                <option value="">Todas</option>
                                <?php foreach ($temporadas ?? [] as $t): ?>
                                    <option value="<?php echo htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button id="listar" type="button" onclick="listar()"
                            class="btn btn-brand-green w-100 d-flex align-items-center justify-content-center py-2 mb-2">
                            <span class="material-icons me-1" style="font-size: 1.1rem;">search</span> Consultar
                        </button>

                        <button id="btnLimpiarFiltros" type="button"
                            class="btn btn-outline-secondary btn-sm w-100 d-flex align-items-center justify-content-center py-1">
                            <span class="material-icons me-1" style="font-size: 1rem;">restart_alt</span> Limpiar filtros
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Table -->
        <div class="col-md-8 col-lg-9 mb-3">
            <div class="crud-table-card">
                <div class="table-responsive">
                    <table id="tablaLabores" class="display table table-striped table-hover" style="width:100%">
                        <thead class="text-center">
                            <tr>
                                <th>Id</th>
                                <th>Variedad</th>
                                <th>Temporada</th>
                                <th>Fecha Ensarte</th>
                                <th>Esquejes Ensartados</th>
                                <th>Fecha Cosecha</th>
                                <th>Esquejes Cosechados</th>
                                <th>Banco</th>
                                <th>Esquejes</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para CRUD -->
<div class="modal fade crud-modal" id="modalCRUD" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="crud-modal-header-icon me-3">
                    <span class="material-icons text-brand-green">spa</span>
                </div>
                <div>
                    <h5 class="modal-title fw-bold" id="exampleModalLabel">Labor</h5>
                    <p class="modal-subtitle text-muted mb-0">Gestión de labor de siembra</p>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="formLabors">
                <div class="modal-body">
                    <div class="row g-3 mb-2">
                        <div class="col-lg-6">
                            <label class="form-label fw-bold small text-dark" for="variedad">Variedad</label>
                            <input type="text" class="form-control" id="variedad" required>
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label fw-bold small text-dark" for="temporada_obj">Temporada</label>
                            <input type="text" class="form-control" id="temporada_obj" required>
                        </div>
                    </div>
                    <div class="row g-3 mb-2">
                        <div class="col-lg-6">
                            <label class="form-label fw-bold small text-dark" for="fecha_ensarte_r">Fecha
                                Ensarte</label>
                            <input type="date" class="form-control" id="fecha_ensarte_r">
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label fw-bold small text-dark" for="esquejes_ensarte">Esquejes
                                Ensartados</label>
                            <input type="number" class="form-control" id="esquejes_ensarte" min="0">
                        </div>
                    </div>
                    <div class="row g-3 mb-2">
                        <div class="col-lg-6">
                            <label class="form-label fw-bold small text-dark" for="fecha_cosecha_r">Fecha
                                Cosecha</label>
                            <input type="date" class="form-control" id="fecha_cosecha_r">
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label fw-bold small text-dark" for="esquejes_cosecha">Esquejes
                                Cosechados</label>
                            <input type="number" class="form-control" id="esquejes_cosecha" min="0">
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-lg-12">
                            <label class="form-label fw-bold small text-dark" for="banco">Banco</label>
                            <input type="text" class="form-control" id="banco" placeholder="Número o nombre de banco">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">
                        <span class="material-icons align-middle me-1" style="font-size: 1rem;">close</span> Cancelar
                    </button>
                    <button type="submit" id="btnGuardar" class="btn btn-brand-green btn-sm px-4">
                        <span class="material-icons align-middle me-1" style="font-size: 1rem;">save</span> Guardar
                        Datos
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal de Confirmación para Duplicar Registro -->
<div class="modal fade crud-modal" id="modalDuplicar" tabindex="-1" aria-labelledby="modalDuplicarLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="crud-modal-header-icon me-3">
                    <span class="material-icons text-brand-green">content_copy</span>
                </div>
                <div>
                    <h5 class="modal-title fw-bold" id="modalDuplicarLabel">Duplicar Registro</h5>
                    <p class="modal-subtitle text-muted mb-0">Sin duplicar la cantidad programada</p>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3 text-dark">
                    ¿Desea duplicar el siguiente registro? Se copiarán los mismos datos pero la cantidad de
                    <strong>Esquejes</strong> del nuevo registro quedará en <strong>0</strong> para no duplicar el total
                    programado.
                </p>
                <div class="p-3 bg-light rounded border small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">ID Origen:</span>
                        <strong id="dupInfoId" class="text-dark"></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Variedad:</span>
                        <strong id="dupInfoVariedad" class="text-dark"></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Temporada:</span>
                        <strong id="dupInfoTemporada" class="text-dark"></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Esquejes (Original / Copia):</span>
                        <span>
                            <strong id="dupInfoPlantas" class="text-dark"></strong>
                            <span class="text-muted mx-1">/</span>
                            <span class="badge rounded-pill bg-success">0</span>
                        </span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">
                    <span class="material-icons align-middle me-1" style="font-size: 1rem;">close</span> Cancelar
                </button>
                <button type="button" id="btnConfirmarDuplicar" class="btn btn-brand-green btn-sm px-4">
                    <span class="material-icons align-middle me-1" style="font-size: 1rem;">content_copy</span>
                    Confirmar Duplicado
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="scripts/main_ls.js?v=<?php echo filemtime(dirname(__DIR__, 2) . '/scripts/main_ls.js'); ?>"></script>