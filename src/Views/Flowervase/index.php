<link href="scripts/vendor/fv/select2.min.css" rel="stylesheet">
<link href="scripts/vendor/fv/select2-bootstrap-5-theme.min.css" rel="stylesheet">
<style>
  #fvModal .modal-body { background: #f8fafc; padding: 1rem 1.25rem; }
  #fvModal .modal-header, #fvModal .modal-footer { padding: .6rem 1.25rem; }
  #fvModal .fv-steps .nav-link { border-radius: 50rem; font-weight: 600; color: #475569; pointer-events: none; padding: .35rem 1rem; }
  #fvModal .fv-steps .nav-link.active { background: #00796B; color: #fff; }
  #fvModal .fv-steps .nav-link.done { background: #d1fae5; color: #065f46; }
  #fvModal .fv-pane { display: none; }
  #fvModal .fv-pane.active { display: block; }
  #fvModal .select2-container { width: 100% !important; }
  #fvModal .form-label { margin-bottom: .2rem; font-size: .85rem; font-weight: 600; color: #334155; }
  #fvModal .fv-section { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: .85rem 1rem; }
  /* Paso 2: rejilla de evaluación */
  #fvModal .fv-eval-card { background: #fff; border: 2px solid #e2e8f0; border-radius: 10px; padding: .75rem; height: 100%; transition: border-color .15s; }
  #fvModal .fv-eval-card.done { border-color: #10b981; }
  #fvModal .fv-eval-card.current { border-color: #00796B; box-shadow: 0 0 0 .2rem rgba(0,121,107,.15); }
  #fvModal .fv-eval-card .fv-eval-title { font-weight: 700; font-size: .9rem; color: #17312d; margin-bottom: .5rem; }
  #fvModal .fv-eval-card .btn-group { width: 100%; }
  #fvModal .fv-eval-card .btn { flex: 1 1 0; padding: .55rem .25rem; line-height: 1.15; font-size: .8rem; }
  #fvModal .fv-eval-card .btn b { display: block; font-size: 1.15rem; }
  #fvModal .fv-eval-card .btn-check:checked + .btn { background: #00796B; border-color: #00796B; color: #fff; }
</style>
<div class="container-fluid px-3 px-lg-4 py-3">
  <!-- Encabezado de la página -->
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-2 border-bottom">
    <div class="mb-2 mb-md-0">
      <h3 class="fw-bold text-dark mb-0 d-flex align-items-center" style="font-size: 1.35rem; color: #17312d;">
        <span class="material-icons me-2" style="font-size: 1.6rem; color: #00796B;">local_florist</span>
        Registro de Floreros
      </h3>
      <p class="text-muted small mb-0 mt-1">Control diario, apertura de tallos, evaluación de vida en florero y causas de descarte</p>
    </div>
    <div>
      <button type="button" class="btn btn-brand-green d-flex align-items-center shadow-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#fvModal" style="border-radius: 8px; font-weight: 600;">
        <span class="material-icons me-1" style="font-size: 1.2rem;">add_circle</span>
        Nuevo Florero
      </button>
    </div>
  </div>

  <!-- Contenedor del listado -->
  <div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body p-3">
      <div class="table-responsive">
        <div id="records_content_fv"></div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="fvModal" tabindex="-1" aria-labelledby="fvModalLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-fullscreen">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="fvModalLabel">Registro de floreros</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <ul class="nav nav-pills justify-content-center gap-2 mb-3 fv-steps" id="fvSteps">
          <li class="nav-item"><span class="nav-link active" data-step="1">1. Florero</span></li>
          <li class="nav-item"><span class="nav-link" data-step="2">2. Evaluación</span></li>
          <li class="nav-item"><span class="nav-link" data-step="3">3. Causas</span></li>
        </ul>
        <div id="fvAlert" class="alert alert-danger d-none py-2" role="alert"></div>

        <!-- PASO 1 -->
        <div class="fv-pane active" id="step-1">
          <div class="fv-section">
            <div class="row g-3">
              <div class="col-6 col-md-3 col-xl-2"><label class="form-label" for="fecha_corte">Fecha corte</label><input type="date" id="fecha_corte" class="form-control"></div>
              <div class="col-6 col-md-3 col-xl-2"><label class="form-label" for="fecha">Fecha florero <span class="text-danger">*</span></label><input type="date" id="fecha" class="form-control"></div>
              <div class="col-md-6 col-xl-3"><label class="form-label" for="tipo">Tipo <span class="text-danger">*</span></label><select id="tipo" class="form-select"></select></div>
              <div class="col-md-6 col-xl-3"><label class="form-label" for="origen">Origen <span class="text-danger">*</span></label><select id="origen" class="form-select"></select></div>
              <div class="col-md-6 col-xl-2 d-flex align-items-end"><div class="form-check mb-2"><input type="checkbox" id="simulacion" class="form-check-input" checked><label for="simulacion" class="form-check-label">Simulación de viaje</label></div></div>

              <div class="col-md-4"><label class="form-label" for="flor">Producto <span class="text-danger">*</span></label><select id="flor" class="form-select"></select></div>
              <div class="col-md-6"><label class="form-label" for="variedad">Variedad <span class="text-danger">*</span></label><select id="variedad" class="form-select"><option value=""></option></select></div>
              <div class="col-md-2"><label class="form-label" for="petalos">N° pétalos <span class="text-muted fw-normal">(opcional)</span></label><input type="number" min="0" max="65535" step="1" inputmode="numeric" id="petalos" class="form-control"></div>

              <div class="col-6 col-md-4 col-xl-2"><label class="form-label" for="tallos">Total tallos <span class="text-danger">*</span></label><input type="number" min="1" inputmode="numeric" id="tallos" class="form-control"></div>
              <div class="col-6 col-md-4 col-xl-2"><label class="form-label" for="guarde">Días de guarde</label><input type="number" min="0" inputmode="numeric" id="guarde" max="127" class="form-control"></div>
              <div class="col-6 col-md-4 col-xl-2"><label class="form-label" for="pmax">Punto máx. apertura <span class="text-danger">*</span></label><input type="number" min="1" inputmode="numeric" id="pmax" max="127" class="form-control"></div>
              <div class="col-6 col-md-4 col-xl-2"><label class="form-label" for="pcorte">Punto corte</label><input type="number" min="1" inputmode="numeric" id="pcorte" max="127" class="form-control"></div>
              <div class="col-6 col-md-4 col-xl-2"><label class="form-label" for="pempaque">Punto empaque</label><input type="number" min="1" inputmode="numeric" id="pempaque" max="127" class="form-control"></div>
              <div class="col-6 col-md-4 col-xl-2"><label class="form-label" for="pflorero">Punto florero <span class="text-danger">*</span></label><input type="number" min="1" inputmode="numeric" id="pflorero" max="127" class="form-control"></div>

              <div class="col-md-4">
                <div class="form-check mb-1"><input type="checkbox" id="grupo" class="form-check-input"><label for="grupo" class="form-check-label">Agrupar con anterior</label></div>
                <textarea rows="2" id="gdescripcion" class="form-control" placeholder="Descripción del grupo" readonly></textarea>
              </div>
              <div class="col-md-8"><label class="form-label" for="comentario">Comentarios finales</label><textarea rows="2" id="comentario" class="form-control" maxlength="1000"></textarea></div>
            </div>
          </div>
        </div>

        <!-- PASO 2 -->
        <div class="fv-pane" id="step-2">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <span class="badge text-bg-secondary fv-florero-label"></span>
            <span class="small text-muted">Haga clic en una opción por ítem, o use las teclas <kbd>1</kbd> <kbd>2</kbd> <kbd>3</kbd>. Evaluados: <strong id="evalCount">0</strong> / <strong id="evalTotal">0</strong></span>
          </div>
          <div class="row g-3" id="evalGrid"></div>
        </div>

        <!-- PASO 3 -->
        <div class="fv-pane" id="step-3">
          <div class="row g-4">
            <div class="col-md-6">
              <div class="mb-3"><span class="badge text-bg-secondary fv-florero-label"></span></div>
              <div class="mb-3"><label class="form-label" for="causa">Causa</label><select id="causa" class="form-select"></select></div>
              <div class="mb-3"><label class="form-label" for="dias">Días</label><input type="number" min="0" id="dias" class="form-control"></div>
              <div class="mb-3"><label class="form-label" for="cantidad">Tallos</label><input type="number" min="1" id="cantidad" class="form-control"></div>
              <button type="button" class="btn btn-brand-green" id="guardaCausa">Agregar causa</button>
            </div>
            <div class="col-md-6">
              <table class="table table-sm table-striped align-middle"><thead><tr><th>Causa</th><th>Días</th><th>Tallos</th><th></th></tr></thead><tbody id="tablaCausas"></tbody></table>
              <div class="small text-muted">Tallos asignados: <strong id="causaTotal">0</strong> / <strong id="causaMeta">0</strong></div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer justify-content-between">
        <button type="button" class="btn btn-outline-secondary" id="fvPrev">Atrás</button>
        <div>
          <button type="button" class="btn btn-brand-green" id="fvNext">Guardar y continuar</button>
          <button type="button" class="btn btn-brand-green d-none" id="fvFinish">Finalizar</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="scripts/vendor/fv/select2.min.js"></script>
<script src="scripts/scriptsFV.js?v=5"></script>