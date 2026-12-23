<link rel="stylesheet" href="scripts/crud_tables.css?v=2">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
:root {
  --tika-bg: #f6f8f7;
  --tika-panel: #ffffff;
  --tika-fg: #17312d;
  --tika-muted: #5f6f6b;
  --tika-line: #dbe7e4;
  --tika-soft: #eef6f4;
  --tika-accent: #00796B;
  --tika-pos: #15803d;
  --tika-neg: #b91c1c;
  --tika-warn: #8a5a00;
  --tika-warn-bg: #fff4dc;
  --s1: #00796B;
  --s2: #eb6834;
  --s3: #2a78d6;
  --s4: #6250d6;
  --s5: #d55181;
  --dem: #1e293b;
  --tika-f-display: "Inter", "Segoe UI", system-ui, sans-serif;
  --tika-f-body: "Inter", "Segoe UI", system-ui, sans-serif;
}

.crud-page-header .crud-header-actions.report-actions-bar {
  margin-bottom: 0 !important;
  flex: 1 1 auto;
  justify-content: flex-end;
}
.crud-page-header .crud-page-subtitle {
  font-size: 0.85rem;
  margin-top: 0;
}

/* Selector superior de modelos en BD */
.tika-selector-bar {
  background: var(--tika-panel);
  border: 1px solid var(--tika-line);
  border-radius: 14px;
  padding: 14px 16px;
  margin-bottom: 18px;
  box-shadow: 0 6px 20px rgba(0, 77, 64, 0.04);
}
.tika-selector-bar .select2-container {
  width: 100% !important;
}
.tika-selector-bar .select2-container .select2-selection--multiple {
  border: 1px solid var(--tika-line);
  border-radius: 8px;
  min-height: 38px;
  padding: 2px 6px;
}
.tika-selector-bar .select2-container--default .select2-selection--multiple .select2-selection__choice {
  background-color: var(--tika-soft);
  border: 1px solid #b2dfdb;
  color: var(--tika-fg);
  border-radius: 6px;
  font-size: 0.82rem;
  font-weight: 600;
  padding: 2px 8px;
}
.tika-selector-bar .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
  color: var(--tika-accent);
  margin-right: 5px;
}

/* Estilos encapsulados de plantilla_comparacion.html adaptados al tema Inverpalmas */
.tika-comp-wrap {
  color: var(--tika-fg);
  font: 14.5px/1.45 var(--tika-f-body);
  display: grid;
  gap: 18px;
  padding-bottom: 36px;
  min-width: 0;
}
.tika-comp-wrap > * {
  min-width: 0;
}
.tika-comp-wrap * {
  box-sizing: border-box;
}
.tika-comp-wrap h2,
.tika-comp-wrap h3 {
  font-family: var(--tika-f-display);
  font-weight: 700;
  margin: 0;
  color: var(--tika-fg);
}
.tika-comp-wrap h2 {
  font-size: 1.05rem;
}
.tika-comp-wrap .muted {
  color: var(--tika-muted);
}
.tika-comp-wrap .num {
  font-variant-numeric: tabular-nums;
}
.tika-comp-wrap .tika-header {
  display: grid;
  gap: 12px;
}
.tika-comp-wrap .modelos {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
  gap: 10px;
}
.tika-comp-wrap .mod {
  background: var(--tika-panel);
  border: 1px solid var(--tika-line);
  border-radius: 10px;
  padding: 10px 12px;
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 4px 10px;
  align-items: center;
  box-shadow: 0 2px 8px rgba(0, 77, 64, 0.03);
  transition: transform 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease;
}
.tika-comp-wrap .mod[draggable="true"] {
  cursor: grab;
}
.tika-comp-wrap .mod.dragging {
  opacity: 0.45;
  transform: scale(0.98);
}
.tika-comp-wrap .mod.drag-over {
  border-color: var(--tika-accent);
  box-shadow: 0 0 0 2px rgba(0, 121, 107, 0.22);
}
.tika-comp-wrap .mod .drag-handle {
  color: #94a3b8;
  font-size: 1.05rem;
  cursor: grab;
  user-select: none;
  margin-left: -4px;
  margin-right: -2px;
}
.tika-selector-bar .select2-selection__choice[draggable="true"] {
  cursor: grab;
}
.tika-selector-bar .select2-selection__choice.drag-over {
  outline: 2px solid var(--tika-accent);
}
.tika-comp-wrap .mod.mod-dem {
  background: #f8fafc;
  border-style: dashed;
  border-color: #94a3b8;
}
.tika-comp-wrap .mod.off {
  opacity: 0.55;
}
.tika-comp-wrap .sw {
  width: 12px;
  height: 12px;
  border-radius: 3px;
  display: inline-block;
}
.tika-comp-wrap .sw-dem {
  width: 16px;
  height: 0;
  border-top: 3px dashed var(--dem);
  display: inline-block;
}
.tika-comp-wrap .mod .id {
  font-family: var(--tika-f-display);
  font-weight: 700;
  font-size: 1.05rem;
  display: flex;
  gap: 6px;
  align-items: center;
  flex-wrap: wrap;
}
.tika-comp-wrap .mod .mod-alias-badge {
  background: var(--tika-soft);
  border: 1px solid #b2dfdb;
  color: var(--tika-accent);
  border-radius: 6px;
  padding: 1px 7px;
  font-size: 0.92rem;
  font-weight: 800;
  letter-spacing: 0.02em;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 3px;
  transition: all 0.15s ease;
}
.tika-comp-wrap .mod .mod-alias-badge:hover {
  background: #d7f0ec;
  border-color: var(--tika-accent);
}
.tika-comp-wrap .mod .mod-real-id {
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--tika-muted);
}
.tika-comp-wrap .mod .mod-alias-input {
  width: 92px;
  min-height: 26px !important;
  height: 26px;
  padding: 2px 6px !important;
  font-size: 0.84rem !important;
  font-weight: 700;
  border: 1px solid var(--tika-accent) !important;
  border-radius: 5px;
}
.tika-comp-wrap .mod .esc {
  grid-column: 1 / -1;
  font-size: 0.78rem;
  color: var(--tika-muted);
  word-break: break-all;
  line-height: 1.3;
}
.tika-comp-wrap .mod .ctl {
  display: flex;
  gap: 14px;
  justify-content: flex-end;
  font-size: 0.85rem;
}
.tika-comp-wrap .mod label {
  display: flex;
  gap: 5px;
  align-items: center;
  cursor: pointer;
  margin-bottom: 0;
}
.tika-comp-wrap .mod .btn-inactivar-mod {
  border: 1px solid var(--tika-line);
  background: #f8fafc;
  color: var(--tika-muted);
  border-radius: 6px;
  padding: 2px 7px;
  font-size: 0.75rem;
  font-weight: 500;
  display: inline-flex;
  align-items: center;
  gap: 3px;
  cursor: pointer;
  transition: all 0.15s ease;
}
.tika-comp-wrap .mod .btn-inactivar-mod:hover {
  background: #fee2e2;
  border-color: #fca5a5;
  color: #b91c1c;
}
.tika-comp-wrap .filtros {
  position: sticky;
  top: 58px;
  z-index: 10;
  background: rgba(246, 248, 247, 0.96);
  backdrop-filter: blur(6px);
  border: 1px solid var(--tika-line);
  border-radius: 12px;
  padding: 10px 14px;
  display: flex;
  flex-wrap: wrap;
  gap: 10px 16px;
  align-items: end;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.04);
}
.tika-comp-wrap .f {
  display: grid;
  gap: 3px;
  margin-bottom: 0;
}
.tika-comp-wrap .f > span {
  font-size: 0.72rem;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--tika-muted);
  font-weight: 600;
}
.tika-comp-wrap select,
.tika-comp-wrap input[type=search],
.tika-comp-wrap input[type=text] {
  font: inherit;
  font-size: 0.9rem;
  color: var(--tika-fg);
  background: var(--tika-panel);
  border: 1px solid var(--tika-line);
  border-radius: 6px;
  padding: 5px 8px;
  min-height: 34px;
}
.tika-comp-wrap input[list] {
  width: 190px;
}
.tika-comp-wrap .seg {
  display: inline-flex;
  border: 1px solid var(--tika-line);
  border-radius: 6px;
  overflow: hidden;
  background: var(--tika-panel);
}
.tika-comp-wrap .seg button {
  font: inherit;
  font-size: 0.86rem;
  border: 0;
  background: none;
  color: var(--tika-fg);
  padding: 6px 11px;
  cursor: pointer;
  min-height: 32px;
}
.tika-comp-wrap .seg button + button {
  border-left: 1px solid var(--tika-line);
}
.tika-comp-wrap .seg button[aria-pressed="true"] {
  background: var(--tika-accent);
  color: var(--tika-panel);
  font-weight: 600;
}
.tika-comp-wrap .btn-tika {
  font: inherit;
  font-size: 0.86rem;
  border: 1px solid var(--tika-line);
  background: var(--tika-panel);
  color: var(--tika-fg);
  border-radius: 6px;
  padding: 6px 11px;
  cursor: pointer;
  min-height: 34px;
  font-weight: 500;
}
.tika-comp-wrap .btn-tika:hover {
  background: var(--tika-soft);
}
.tika-comp-wrap .panel {
  background: var(--tika-panel);
  border: 1px solid var(--tika-line);
  border-radius: 14px;
  padding: 16px;
  display: grid;
  gap: 12px;
  min-width: 0;
  box-shadow: 0 8px 24px rgba(0, 77, 64, 0.04);
}
.tika-comp-wrap .panel-head {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 16px;
  justify-content: space-between;
  align-items: center;
}
.tika-comp-wrap .scroll {
  overflow-x: auto;
  min-width: 0;
}
.tika-comp-wrap table {
  border-collapse: collapse;
  width: 100%;
  font-size: 0.88rem;
}
.tika-comp-wrap th,
.tika-comp-wrap td {
  padding: 6px 10px;
  text-align: right;
  border-bottom: 1px solid var(--tika-line);
  white-space: nowrap;
}
.tika-comp-wrap th:first-child,
.tika-comp-wrap td:first-child {
  text-align: left;
}
.tika-comp-wrap thead th {
  font-weight: 600;
  color: var(--tika-muted);
  font-size: 0.76rem;
  letter-spacing: 0.03em;
  text-transform: uppercase;
  position: sticky;
  top: 0;
  background: var(--tika-panel);
  z-index: 2;
}
.tika-comp-wrap tbody tr:hover {
  background: var(--tika-soft);
}
.tika-comp-wrap td.sub {
  padding-left: 24px;
  color: var(--tika-muted);
}
.tika-comp-wrap .pos {
  color: var(--tika-pos);
  font-weight: 600;
}
.tika-comp-wrap .neg {
  color: var(--tika-neg);
  font-weight: 600;
}
.tika-comp-wrap .pct {
  font-size: 0.78rem;
  color: var(--tika-muted);
  margin-left: 4px;
  font-weight: 400;
}
.tika-comp-wrap .notas {
  display: grid;
  gap: 6px;
  font-size: 0.85rem;
}
.tika-comp-wrap .nota {
  background: var(--tika-warn-bg);
  color: var(--tika-warn);
  border-radius: 6px;
  padding: 6px 10px;
}
.tika-comp-wrap .tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  border-bottom: 1px solid var(--tika-line);
}
.tika-comp-wrap .tabs button {
  font: inherit;
  font-family: var(--tika-f-display);
  font-weight: 500;
  font-size: 0.96rem;
  background: none;
  border: 0;
  border-bottom: 3px solid transparent;
  color: var(--tika-muted);
  padding: 8px 14px;
  cursor: pointer;
}
.tika-comp-wrap .tabs button[aria-selected="true"] {
  color: var(--tika-accent);
  border-bottom-color: var(--tika-accent);
  font-weight: 700;
}
.tika-comp-wrap .legend {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 16px;
  font-size: 0.86rem;
}
.tika-comp-wrap .legend span {
  display: inline-flex;
  gap: 6px;
  align-items: center;
}
.tika-comp-wrap .legend .sw {
  width: 14px;
  height: 3px;
  border-radius: 2px;
}
.tika-comp-wrap .chart {
  position: relative;
  min-width: 0;
}
.tika-comp-wrap .chart svg {
  display: block;
  width: 100%;
  height: auto;
  overflow: visible;
}
.tika-comp-wrap .chart text {
  fill: var(--tika-muted);
  font: 11px var(--tika-f-body);
  font-variant-numeric: tabular-nums;
}
.tika-comp-wrap .tip {
  position: absolute;
  pointer-events: none;
  background: var(--tika-panel);
  border: 1px solid var(--tika-line);
  border-radius: 8px;
  padding: 8px 10px;
  font-size: 0.84rem;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
  min-width: 190px;
  z-index: 5;
}
.tika-comp-wrap .tip b {
  font-family: var(--tika-f-display);
}
.tika-comp-wrap .tip .r {
  display: flex;
  justify-content: space-between;
  gap: 14px;
  align-items: center;
}
.tika-comp-wrap .tip .r span:first-child {
  display: inline-flex;
  gap: 6px;
  align-items: center;
}
.tika-comp-wrap details summary {
  cursor: pointer;
  color: var(--tika-accent);
  font-weight: 600;
  font-size: 0.88rem;
}
.tika-comp-wrap th.sort {
  cursor: pointer;
  user-select: none;
}
.tika-comp-wrap th.sort[aria-sort]::after {
  content: " ▾";
}
.tika-comp-wrap th.sort[aria-sort="ascending"]::after {
  content: " ▴";
}
.tika-comp-wrap tr.clic {
  cursor: pointer;
}
.tika-comp-wrap .tika-footer {
  font-size: 0.82rem;
  color: var(--tika-muted);
  display: grid;
  gap: 6px;
  background: var(--tika-panel);
  border: 1px solid var(--tika-line);
  border-radius: 12px;
  padding: 12px 16px;
}
</style>

<!-- Encabezado estándar de Reportes & Curvas -->
<div class="crud-page-header d-print-none no-print">
  <div class="crud-header-left">
    <div class="crud-header-icon">
      <span class="material-icons">compare</span>
    </div>
    <div>
      <div class="crud-page-subtitle">
        <span class="crud-page-badge">Reportes &amp; Curvas</span>
        <span class="text-muted d-none d-sm-inline">• Comparador de escenarios Tika (Esquejes, Producción, Guarde y Salvamento)</span>
      </div>
    </div>
  </div>
  <div class="crud-header-actions report-actions-bar mb-0 d-flex gap-2 align-items-center">
    <span class="small text-muted me-2" id="generado"></span>
    <button type="button" class="btn btn-sm btn-outline-secondary d-flex align-items-center" id="btnCopiarEnlace" title="Copiar enlace de esta comparación">
      <span class="material-icons me-1" style="font-size:1rem;">share</span>
      Compartir enlace
    </button>
    <button type="button" class="btn btn-sm btn-outline-teal d-flex align-items-center" id="btnAbrirImportarDemanda" data-bs-toggle="modal" data-bs-target="#modalImportarTika">
      <span class="material-icons me-1" style="font-size:1rem;">playlist_add</span>
      Cargar grupo demanda
    </button>
    <button type="button" class="btn btn-sm btn-teal d-flex align-items-center" id="btnAbrirImportarModelo" data-bs-toggle="modal" data-bs-target="#modalImportarTika">
      <span class="material-icons me-1" style="font-size:1rem;">cloud_upload</span>
      Importar modelo
    </button>
  </div>
</div>

<!-- Barra superior: Selector de modelos cargados en BD, selector de Grupo de Demanda y botón Comparar -->
<?php
  $conteoInactivos = 0;
  foreach ($modelosDisponibles as $mItem) {
      if ((int)($mItem['activo'] ?? 1) === 0) {
          $conteoInactivos++;
      }
  }
?>
<div class="tika-selector-bar d-print-none">
  <div class="row g-2 align-items-end">
    <div class="col-12 col-lg-6">
      <label for="tikaModelosSelect" class="form-label small fw-bold text-uppercase mb-1 d-flex justify-content-between align-items-center" style="color: var(--tika-muted); letter-spacing: 0.04em;">
        <span>Modelos cargados para comparar</span>
        <a href="#modalImportarTika" data-bs-toggle="modal" id="linkGestionarModelos" class="text-decoration-none fw-semibold d-inline-flex align-items-center" style="color: var(--tika-accent); font-size: 0.72rem; text-transform: none;">
          <span class="material-icons me-1" style="font-size: 0.9rem;">tune</span>
          <span>Gestionar activos / inactivos</span>
          <span id="badgeConteoInactivos" class="badge rounded-pill bg-secondary ms-1" style="font-size: 0.68rem; <?php echo $conteoInactivos > 0 ? '' : 'display:none;'; ?>">
            <?php echo $conteoInactivos; ?> inactivo<?php echo $conteoInactivos === 1 ? '' : 's'; ?>
          </span>
        </a>
      </label>
      <select id="tikaModelosSelect" class="form-select" multiple="multiple">
        <?php
          // Renderizar primero los modelos seleccionados en el orden exacto solicitado y luego el resto de activos
          $modelosActivosMap = [];
          foreach ($modelosDisponibles as $m) {
              if ((int)($m['activo'] ?? 1) === 1) {
                  $modelosActivosMap[(int)$m['id']] = $m;
              }
          }
          $modelosOrdenSelect = [];
          foreach ($modelosSeleccionados as $selId) {
              $selIdInt = (int)$selId;
              if (isset($modelosActivosMap[$selIdInt])) {
                  $modelosOrdenSelect[] = $modelosActivosMap[$selIdInt];
                  unset($modelosActivosMap[$selIdInt]);
              }
          }
          foreach ($modelosActivosMap as $mRest) {
              $modelosOrdenSelect[] = $mRest;
          }
        ?>
        <?php foreach ($modelosOrdenSelect as $m): ?>
          <?php
            $sel = in_array((int)$m['id'], $modelosSeleccionados, true) ? 'selected' : '';
            $aliasTxt = trim((string)($m['alias'] ?? ''));
            $labelOpt = (int)$m['id'] . ($aliasTxt !== '' ? " [{$aliasTxt}]" : '') . ' — ' . (string)$m['escenario'] . ' (' . (string)$m['fecha'] . ')';
          ?>
          <option value="<?php echo (int)$m['id']; ?>" <?php echo $sel; ?>>
            <?php echo htmlspecialchars($labelOpt); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-sm-8 col-lg-4">
      <label for="tikaDemandaSelect" class="form-label small fw-bold text-uppercase mb-1 d-flex justify-content-between align-items-center" style="color: var(--tika-muted); letter-spacing: 0.04em;">
        <span>Grupo de demanda (vs Prod / Salv)</span>
        <a href="#modalImportarTika" data-bs-toggle="modal" id="linkCargarDemandaRapido" class="text-decoration-none fw-semibold" style="color: var(--tika-accent); font-size: 0.72rem; text-transform: none;">+ Cargar nuevo</a>
      </label>
      <select id="tikaDemandaSelect" class="form-select" style="min-height: 38px;">
        <?php if (!empty($gruposDemanda)): ?>
          <?php foreach ($gruposDemanda as $gd): ?>
            <?php $selDem = ((string)$gd['grupo'] === (string)($grupoDemandaSeleccionado ?? '')) ? 'selected' : ''; ?>
            <option value="<?php echo htmlspecialchars((string)$gd['grupo']); ?>" <?php echo $selDem; ?>>
              <?php
                $rangoSem = ($gd['semana_min'] > 0 && $gd['semana_max'] > 0) ? " ({$gd['semana_min']}–{$gd['semana_max']})" : '';
                echo htmlspecialchars((string)$gd['grupo'] . $rangoSem . ' · ' . number_format((int)$gd['total'], 0, ',', '.') . ' tallos');
              ?>
            </option>
          <?php endforeach; ?>
        <?php else: ?>
          <option value="<?php echo htmlspecialchars((string)($grupoDemandaSeleccionado ?? 'demanda_27-28v4')); ?>" selected>
            <?php echo htmlspecialchars((string)($grupoDemandaSeleccionado ?? 'demanda_27-28v4')); ?>
          </option>
        <?php endif; ?>
      </select>
    </div>
    <div class="col-12 col-sm-4 col-lg-2 d-flex gap-2">
      <button type="button" class="btn btn-teal flex-grow-1 fw-semibold d-flex align-items-center justify-content-center" id="btnCompararModelos" style="min-height: 38px;">
        <span class="material-icons me-1" style="font-size: 1.15rem;">sync_alt</span>
        Comparar
      </button>
    </div>
  </div>
  <div id="tikaEstadoCarga" class="small text-muted mt-1" style="display:none;"></div>
</div>

<!-- Contenedor principal del Comparador (plantilla_comparacion.html integrada) -->
<div class="tika-comp-wrap" id="tikaCompWrap">
  <div class="tika-header">
    <div class="modelos" id="modelos"></div>
  </div>

  <div class="filtros" id="filtros">
    <label class="f"><span>Semana desde</span><select id="sIni"></select></label>
    <label class="f"><span>Semana hasta</span><select id="sFin"></select></label>
    <div class="f"><span>Flor</span><div class="seg" id="flor"></div></div>
    <label class="f"><span>Color</span><select id="color"></select></label>
    <label class="f"><span>Finca</span><select id="finca"></select></label>
    <label class="f"><span>Variedad</span><input type="text" id="variedad" list="listaVar" placeholder="Todas" autocomplete="off"></label>
    <datalist id="listaVar"></datalist>
    <button class="btn-tika" id="limpiar" type="button">Quitar filtros</button>
  </div>

  <section class="panel">
    <div class="panel-head"><h2>Resumen</h2><span class="muted" id="resBase"></span></div>
    <div class="scroll"><table id="tResumen"></table></div>
    <div class="notas" id="notas"></div>
  </section>

  <section class="panel">
    <div class="tabs" role="tablist" id="tabs"></div>
    <div class="panel-head">
      <div class="legend" id="leyenda"></div>
      <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center">
        <span id="subCtl"></span>
        <div class="seg" id="modo">
          <button type="button" data-v="val" aria-pressed="true">Valores</button>
          <button type="button" data-v="dif" aria-pressed="false">Diferencia vs base</button>
          <button type="button" data-v="dem" aria-pressed="false" id="btnModoDem">Diferencia vs demanda</button>
        </div>
      </div>
    </div>
    <div class="chart" id="chart"></div>
    <details><summary>Ver tabla por semana</summary><div class="scroll" style="max-height:420px;overflow-y:auto"><table id="tSemana"></table></div></details>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h2 id="desTit">Desglose</h2>
      <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">
        <label class="f"><span>Agrupar por</span><select id="dim"></select></label>
        <label class="f"><span>Buscar</span><input type="search" id="buscar" placeholder="Filtrar filas"></label>
      </div>
    </div>
    <p class="muted" style="margin:0;font-size:.86rem">Usa la misma métrica y filtros de la pestaña activa. Haz clic en una variedad para filtrar toda la página.</p>
    <div class="scroll" style="max-height:560px;overflow-y:auto"><table id="tDes"></table></div>
  </section>

  <div class="tika-footer">
    <div>Producción = suma de proy1-3 (tallos por semana de producción); "Nuevas siembras" son las filas cuyo origen es el escenario y "Existentes" las de origen Planeado. % Flor guardada = Guarde / Producción proyectada; % Bajas + pérdidas = (Bajas + Pérdidas en guarde) / Producción proyectada. Demanda (<code>informes.tika_demanda</code>) y Salvamento son globales y no filtran por finca.</div>
  </div>
</div>

<!-- Modal Administración: Importar Modelo Tika -->
<div class="modal fade" id="modalImportarTika" tabindex="-1" aria-labelledby="modalImportarTikaLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold d-flex align-items-center" id="modalImportarTikaLabel">
          <span class="material-icons text-success me-2">cloud_upload</span>
          Importar Modelos y Demanda Tika a Base de Datos
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <!-- Navegación por pestañas: Red vs Subida de CSV vs Grupo de Demanda -->
        <ul class="nav nav-tabs mb-3" id="importarTikaTabs" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link active fw-semibold" id="tab-red-btn" data-bs-toggle="tab" data-bs-target="#tabImportarRed" type="button" role="tab">
              <span class="material-icons align-middle me-1" style="font-size:1rem;">lan</span>
              Modelo desde Red
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="tab-csv-btn" data-bs-toggle="tab" data-bs-target="#tabImportarCsv" type="button" role="tab">
              <span class="material-icons align-middle me-1" style="font-size:1rem;">upload_file</span>
              Subir 6 CSV (Modelo)
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="tab-demanda-btn" data-bs-toggle="tab" data-bs-target="#tabImportarDemanda" type="button" role="tab">
              <span class="material-icons align-middle me-1" style="font-size:1rem;">playlist_add</span>
              Cargar Grupo de Demanda
            </button>
          </li>
        </ul>

        <div class="tab-content">
          <!-- Pestaña 1: Ruta de Red (Modelo) -->
          <div class="tab-pane fade show active" id="tabImportarRed" role="tabpanel">
            <div class="alert <?php echo $redDisponible ? 'alert-success' : 'alert-warning'; ?> py-2 px-3 small d-flex align-items-center mb-3">
              <span class="material-icons me-2" style="font-size:1.2rem;"><?php echo $redDisponible ? 'check_circle' : 'warning'; ?></span>
              <div>
                Ruta de red configurada: <code><?php echo htmlspecialchars($rutaRed); ?>\&lt;ID&gt;</code>
                <?php if ($redDisponible): ?>
                  <span class="badge rounded-pill bg-success ms-1">Accesible</span>
                <?php else: ?>
                  <span class="badge rounded-pill bg-warning text-dark ms-1">No detectada (use la pestaña Subir 6 CSV)</span>
                <?php endif; ?>
              </div>
            </div>

            <form id="formImportarRed">
              <div class="mb-3">
                <label class="form-label small fw-semibold" for="inputIdsRed">ID(s) de modelo a importar o reimportar</label>
                <div class="input-group">
                  <input type="text" class="form-control" id="inputIdsRed" name="ids" placeholder="Ej: 557, 556, 555" required>
                  <button type="submit" class="btn btn-success fw-semibold d-flex align-items-center" id="btnSubmitRed">
                    <span class="material-icons me-1" style="font-size:1.1rem;">download_for_offline</span>
                    Importar desde Red
                  </button>
                </div>
                <div class="form-text">Puede ingresar uno o varios IDs numéricos separados por coma o espacio. Reimportar un modelo reemplaza sus datos dentro de una transacción.</div>
              </div>
            </form>
          </div>

          <!-- Pestaña 2: Formulario de Subida de los 6 CSV -->
          <div class="tab-pane fade" id="tabImportarCsv" role="tabpanel">
            <form id="formImportarCsv" enctype="multipart/form-data">
              <input type="hidden" name="modo" value="archivos">
              <div class="row g-3 mb-3">
                <div class="col-12 col-sm-4">
                  <label class="form-label small fw-semibold" for="inputModeloIdCsv">ID del Modelo (numérico)</label>
                  <input type="number" min="1" step="1" class="form-control" id="inputModeloIdCsv" name="modelo_id" placeholder="Ej: 557" required>
                </div>
                <div class="col-12 col-sm-8">
                  <label class="form-label small fw-semibold" for="inputArchivosMulti">Seleccionar los 6 archivos CSV</label>
                  <input type="file" class="form-control" id="inputArchivosMulti" name="archivos[]" accept=".csv" multiple>
                  <div class="form-text">Seleccione juntos o uno por uno: <code>esquejes_futuros.csv</code>, <code>proy1.csv</code>, <code>proy2.csv</code>, <code>proy3.csv</code>, <code>guarde.csv</code> (o <code>granel.csv</code>) y <code>salvamento.csv</code>.</div>
                  <div id="csvFilesStatus" class="small mt-1" style="display:none;"></div>
                </div>
              </div>

              <button type="submit" class="btn btn-success fw-semibold d-flex align-items-center" id="btnSubmitCsv">
                <span class="material-icons me-1" style="font-size:1.1rem;">cloud_upload</span>
                Subir e Importar Modelo
              </button>
            </form>
          </div>

          <!-- Pestaña 3: Cargar Grupo de Demanda (tika_demanda) -->
          <div class="tab-pane fade" id="tabImportarDemanda" role="tabpanel">
            <div class="p-3 rounded border bg-light mb-3">
              <div class="fw-semibold small mb-2 d-flex align-items-center">
                <span class="material-icons me-1 text-success" style="font-size:1.1rem;">folder_shared</span>
                Opción 1: Importar desde carpeta de datos en red (<code><?php echo htmlspecialchars((string)($rutaDatosRed ?? '')); ?></code>)
              </div>
              <?php if (!empty($archivosDemandaRed)): ?>
                <form id="formImportarDemandaRed">
                  <div class="input-group">
                    <select class="form-select" id="selectArchivoDemandaRed" name="archivo" required>
                      <?php
                        $gruposCargadosMap = [];
                        foreach (($gruposDemanda ?? []) as $gdItem) {
                            $gruposCargadosMap[(string)$gdItem['grupo']] = true;
                        }
                      ?>
                      <?php foreach ($archivosDemandaRed as $ad): ?>
                        <?php $yaEnBd = !empty($gruposCargadosMap[(string)$ad['grupo']]); ?>
                        <option value="<?php echo htmlspecialchars((string)$ad['archivo']); ?>">
                          <?php
                            echo htmlspecialchars((string)$ad['grupo'] . ' — ' . (string)$ad['archivo'] . ' (' . (string)$ad['fecha'] . ')' . ($yaEnBd ? ' [Ya en BD - Actualizar]' : ' [Nuevo]'));
                          ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-success fw-semibold d-flex align-items-center" id="btnSubmitDemandaRed">
                      <span class="material-icons me-1" style="font-size:1.1rem;">download_for_offline</span>
                      Cargar desde Red
                    </button>
                  </div>
                  <div class="form-text">Importa el archivo CSV seleccionado hacia <code>tika_demanda</code> ignorando la fila final de sumatoria.</div>
                </form>
              <?php else: ?>
                <div class="small text-muted">No se detectaron archivos CSV de demanda en la carpeta de red o no está accesible. Use la Opción 2 para subir el archivo CSV.</div>
              <?php endif; ?>
            </div>

            <div class="p-3 rounded border">
              <div class="fw-semibold small mb-2 d-flex align-items-center">
                <span class="material-icons me-1 text-primary" style="font-size:1.1rem;">upload_file</span>
                Opción 2: Subir archivo CSV de Demanda desde su equipo
              </div>
              <form id="formImportarDemandaArchivo" enctype="multipart/form-data">
                <div class="row g-2 align-items-end">
                  <div class="col-12 col-sm-7">
                    <label class="form-label small fw-semibold mb-1" for="inputCsvDemanda">Archivo CSV exportado de Tika Demanda</label>
                    <input type="file" class="form-control" id="inputCsvDemanda" name="csv_demanda" accept=".csv" required>
                  </div>
                  <div class="col-12 col-sm-5">
                    <label class="form-label small fw-semibold mb-1" for="inputGrupoDemandaOverride">Nombre grupo (opcional)</label>
                    <input type="text" class="form-control" id="inputGrupoDemandaOverride" name="grupo_demanda" placeholder="Usa columna 'Grupo de demanda'">
                  </div>
                </div>
                <div class="form-text mb-2">Columnas esperadas: <code>Flor</code>, <code>Color</code>, <code>Item Demanda</code>, <code>Semana</code>, <code>Cantidad</code>, <code>Grupo de demanda</code>.</div>
                <button type="submit" class="btn btn-success fw-semibold d-flex align-items-center" id="btnSubmitDemandaArchivo">
                  <span class="material-icons me-1" style="font-size:1.1rem;">cloud_upload</span>
                  Subir y Cargar Grupo de Demanda
                </button>
              </form>
            </div>

            <!-- Tabla de grupos de demanda ya cargados en BD -->
            <div class="d-flex justify-content-between align-items-center mt-3 mb-1">
              <h6 class="fw-bold mb-0 small">Grupos de Demanda cargados en <code>tika_demanda</code></h6>
            </div>
            <div class="table-responsive" style="max-height: 170px;">
              <table class="table table-sm table-hover align-middle mb-0" id="tablaDemandasCargadas">
                <thead class="table-light">
                  <tr>
                    <th>Grupo de demanda</th>
                    <th class="text-center">Semanas</th>
                    <th class="text-end">Filas</th>
                    <th class="text-end">Total tallos</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach (($gruposDemanda ?? []) as $gd): ?>
                    <tr>
                      <td class="fw-bold small"><?php echo htmlspecialchars((string)$gd['grupo']); ?></td>
                      <td class="text-center font-monospace small"><?php echo (int)$gd['semana_min'] . '–' . (int)$gd['semana_max']; ?></td>
                      <td class="text-end font-monospace small"><?php echo number_format((int)$gd['filas'], 0, ',', '.'); ?></td>
                      <td class="text-end font-monospace small fw-semibold"><?php echo number_format((int)$gd['total'], 0, ',', '.'); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Resultado de validación de la importación recién ejecutada -->
        <div id="importResultBox" class="mt-3" style="display:none;"></div>

        <!-- Tabla de modelos ya cargados en BD con sus totales y control de Activo/Inactivo -->
        <hr class="my-3" id="seccionModelosCargados">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
          <div>
            <h6 class="fw-bold mb-0">Modelos cargados en Base de Datos</h6>
            <span class="small text-muted">Desactive los modelos que no desea mostrar en el selector para comparar</span>
          </div>
          <div class="btn-group btn-group-sm" role="group" aria-label="Filtrar modelos por estado" id="filtroEstadoModelosTabla">
            <button type="button" class="btn btn-outline-secondary active" data-filtro-estado="todos">Todos</button>
            <button type="button" class="btn btn-outline-secondary" data-filtro-estado="activos">Activos</button>
            <button type="button" class="btn btn-outline-secondary" data-filtro-estado="inactivos">Inactivos</button>
          </div>
        </div>
        <div class="table-responsive" style="max-height: 280px;">
          <table class="table table-sm table-hover align-middle mb-0" id="tablaModelosCargados">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th style="width: 125px;">Alias</th>
                <th>Escenario</th>
                <th class="text-center">Visible al comparar</th>
                <th class="text-end">Esquejes</th>
                <th class="text-end">Producción</th>
                <th class="text-end">Guarde</th>
                <th class="text-end">Salvamento</th>
                <th>Cargado</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($modelosDisponibles as $m): ?>
                <?php $esActivo = (int)($m['activo'] ?? 1) === 1; ?>
                <tr data-modelo-id="<?php echo (int)$m['id']; ?>" data-activo="<?php echo $esActivo ? '1' : '0'; ?>" class="<?php echo $esActivo ? '' : 'table-light text-muted'; ?>">
                  <td class="fw-bold"><?php echo (int)$m['id']; ?></td>
                  <td>
                    <input type="text"
                           class="form-control form-control-sm js-input-alias-modelo py-0 px-2"
                           style="height: 26px; font-size: 0.78rem; font-weight: 600;"
                           maxlength="50"
                           data-id="<?php echo (int)$m['id']; ?>"
                           value="<?php echo htmlspecialchars(trim((string)($m['alias'] ?? ''))); ?>"
                           placeholder="Auto (M1, M2…)"
                           title="Escriba un alias personalizado (ej. M1, Base) o deje vacío para usar M1, M2, M3 automático">
                  </td>
                  <td class="small text-truncate" style="max-width: 220px;" title="<?php echo htmlspecialchars((string)$m['escenario']); ?>">
                    <?php echo htmlspecialchars((string)$m['escenario']); ?>
                  </td>
                  <td class="text-center">
                    <div class="form-check form-switch d-inline-flex align-items-center gap-1 mb-0">
                      <input class="form-check-input js-toggle-activo-modelo" type="checkbox" role="switch"
                             id="swMod<?php echo (int)$m['id']; ?>"
                             data-id="<?php echo (int)$m['id']; ?>"
                             <?php echo $esActivo ? 'checked' : ''; ?>
                             style="cursor: pointer;">
                      <label class="form-check-label small" for="swMod<?php echo (int)$m['id']; ?>" style="cursor: pointer;">
                        <span class="badge rounded-pill <?php echo $esActivo ? 'bg-success' : 'bg-secondary'; ?>">
                          <?php echo $esActivo ? 'Activo' : 'Inactivo'; ?>
                        </span>
                      </label>
                    </div>
                  </td>
                  <td class="text-end font-monospace small"><?php echo number_format((int)$m['esquejes'], 0, ',', '.'); ?></td>
                  <td class="text-end font-monospace small"><?php echo number_format((int)$m['produccion'], 0, ',', '.'); ?></td>
                  <td class="text-end font-monospace small"><?php echo number_format((int)$m['guarde'], 0, ',', '.'); ?></td>
                  <td class="text-end font-monospace small"><?php echo number_format((int)$m['salvamento'], 0, ',', '.'); ?></td>
                  <td class="small text-muted"><?php echo htmlspecialchars((string)$m['fecha']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  let DATOS = <?php echo !empty($datosIniciales) ? json_encode($datosIniciales, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : 'null'; ?>;
  const COLORES = ["--s1","--s2","--s3","--s4","--s5"];
  const fmt = new Intl.NumberFormat("es-CO",{maximumFractionDigits:0});
  const fmtPct = new Intl.NumberFormat("es-CO",{style:"percent",maximumFractionDigits:1,signDisplay:"exceptZero"});
  const fmtPctVal = new Intl.NumberFormat("es-CO",{style:"percent",minimumFractionDigits:2,maximumFractionDigits:2});
  const fmtPctAxis = new Intl.NumberFormat("es-CO",{style:"percent",maximumFractionDigits:1});
  const fmtPp = new Intl.NumberFormat("es-CO",{minimumFractionDigits:2,maximumFractionDigits:2,signDisplay:"exceptZero"});
  const fmtPpAxis = new Intl.NumberFormat("es-CO",{maximumFractionDigits:1,signDisplay:"exceptZero"});
  const $id = id => document.getElementById(id);
  const esc = s => String(s).replace(/[&<>"]/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]));
  const cssVar = v => getComputedStyle(document.documentElement).getPropertyValue(v).trim();

  const apiUrl = path => (typeof window.getEndpointUrl === "function") ? window.getEndpointUrl(path) : path;

  const st = {
    modelos:[],
    infoVar:{},
    demanda:null,
    verDem:true,
    usarAlias:true,
    activos:new Set(),
    base:null,
    tab:"esq",
    modo:"val",
    bpTipo:"all",
    bpModo:"val",
    flor:"",
    color:"",
    finca:"",
    variedad:"",
    sIni:null,
    sFin:null,
    sub:{},
    dim:"Variedad",
    orden:{col:1,asc:false}
  };

  // Filas: esq [s,v,f,ciclo,q] · prod [s,v,f,nuevo,q] · guarde [s,v,f,nsg,q,perd,bajas] · salv [s,v,submercado,q] · demanda.rows [s,v,q]
  const BASE_KEYS = ["esq","prod","guarde","salv"];
  const DS = {
    esq:{label:"Esquejes", titulo:"Esquejes a sembrar por semana de siembra", unidad:"esquejes", finca:true, conDemanda:false,
      sub:{name:"Ciclo", opts:m=>["1","2"], test:(r,m,v)=>String(r[3])===v},
      dims:{Variedad:(r,m)=>m.vars[r[1]], Flor:(r,m)=>m.vflor[r[1]], Color:(r,m)=>m.vcolor[r[1]], Finca:(r,m)=>m.fincas[r[2]], Ciclo:r=>"Ciclo "+r[3]}},
    prod:{label:"Producción", titulo:"Producción proyectada (tallos) por semana de producción", unidad:"tallos", finca:true, conDemanda:true,
      sub:{name:"Origen", opts:()=>[["0","Siembras existentes"],["1","Nuevas siembras"]], test:(r,m,v)=>String(r[3])===v},
      dims:{Variedad:(r,m)=>m.vars[r[1]], Flor:(r,m)=>m.vflor[r[1]], Color:(r,m)=>m.vcolor[r[1]], Finca:(r,m)=>m.fincas[r[2]], Origen:r=>r[3]?"Nuevas siembras":"Siembras existentes"}},
    guarde:{label:"Guarde", titulo:"Inventario en guarde (tallos) por semana", unidad:"tallos", finca:true, conDemanda:false,
      sub:{name:"NSG", opts:m=>m.nsg, test:(r,m,v)=>m.nsg[r[3]]===v},
      dims:{Variedad:(r,m)=>m.vars[r[1]], Flor:(r,m)=>m.vflor[r[1]], Color:(r,m)=>m.vcolor[r[1]], Finca:(r,m)=>m.fincas[r[2]], NSG:(r,m)=>m.nsg[r[3]]}},
    pct_guarde:{label:"% Flor guardada", titulo:"Porcentaje de flor guardada (Guarde / Producción proyectada) por semana", unidad:"%", finca:true, conDemanda:false, sourceKey:"guarde",
      sub:{name:"NSG", opts:m=>m.nsg, test:(r,m,v)=>m.nsg[r[3]]===v},
      dims:{Variedad:(r,m)=>m.vars[r[1]], Flor:(r,m)=>m.vflor[r[1]], Color:(r,m)=>m.vcolor[r[1]], Finca:(r,m)=>m.fincas[r[2]], NSG:(r,m)=>m.nsg[r[3]]}},
    bajas_perd:{label:"Bajas + pérdidas", titulo:"Bajas + pérdidas en guarde por semana", unidad:"tallos", finca:true, conDemanda:false, sourceKey:"guarde",
      sub:{name:"NSG", opts:m=>m.nsg, test:(r,m,v)=>m.nsg[r[3]]===v},
      dims:{Variedad:(r,m)=>m.vars[r[1]], Flor:(r,m)=>m.vflor[r[1]], Color:(r,m)=>m.vcolor[r[1]], Finca:(r,m)=>m.fincas[r[2]], NSG:(r,m)=>m.nsg[r[3]]}},
    salv:{label:"Salvamento", titulo:"Salvamento (tallos) por semana", unidad:"tallos", finca:false, conDemanda:true, qi:3,
      sub:{name:"Submercado", opts:m=>m.subs, test:(r,m,v)=>m.subs[r[2]]===v},
      dims:{Variedad:(r,m)=>m.vars[r[1]], Flor:(r,m)=>m.vflor[r[1]], Color:(r,m)=>m.vcolor[r[1]], Submercado:(r,m)=>m.subs[r[2]]}},
  };
  try{
    const t=localStorage.getItem("tika.tab"); if(t && DS[t]) st.tab=t;
    const ua=localStorage.getItem("tika.usarAlias"); if(ua!==null) st.usarAlias = ua !== "0";
  }catch(e){}

  const sourceKeyOf = k => DS[k]?.sourceKey || k;
  const esTabPct = k => k==="pct_guarde" || (k==="bajas_perd" && st.bpModo==="pct");
  const bpTipoLabel = () => st.bpTipo==="bajas" ? "Bajas" : (st.bpTipo==="perd" ? "Pérdidas" : "Bajas + pérdidas");
  const tituloTab = k => {
    if(k==="pct_guarde"){
      const nsgSel = st.sub.pct_guarde ? ` (${st.sub.pct_guarde})` : "";
      return `Porcentaje de flor guardada${nsgSel} (Guarde / Producción proyectada) por semana`;
    }
    if(k==="bajas_perd"){
      const lbl = bpTipoLabel();
      return st.bpModo==="pct"
        ? `% ${lbl} sobre producción proyectada por semana`
        : `${lbl} en guarde (tallos) por semana`;
    }
    return DS[k]?.titulo || "";
  };
  const qOf = (k,r) => {
    if(k==="salv") return r[3];
    if(k==="bajas_perd"){
      if(st.bpTipo==="bajas") return r[6]||0;
      if(st.bpTipo==="perd") return r[5]||0;
      return (r[5]||0) + (r[6]||0);
    }
    return r[4];
  };

  function prepararModelo(m){
    m.id = String(m.id);
    m.alias = String(m.alias || "").trim();
    m.vflor = m.vars.map(v => (st.infoVar[v]||[])[0] || "SIN FLOR");
    m.vcolor = m.vars.map(v => (st.infoVar[v]||[])[1] || "SIN COLOR");
    m.cob = {};
    for(const k of BASE_KEYS){ let a=Infinity,b=-Infinity; for(const r of m[k]){ if(r[0]<a)a=r[0]; if(r[0]>b)b=r[0]; } m.cob[k]=[a,b]; }
    m.cob.pct_guarde = [Math.max(m.cob.guarde[0], m.cob.prod[0]), Math.min(m.cob.guarde[1], m.cob.prod[1])];
    m.cob.bajas_perd = m.cob.guarde;
    return m;
  }

  function prepararDemanda(dem){
    if(!dem || !Array.isArray(dem.rows)){
      st.demanda = null;
      return;
    }
    const vars = Array.isArray(dem.vars) ? dem.vars : [];
    const vflor = vars.map(v => (st.infoVar[v]||[])[0] || "SIN FLOR");
    const vcolor = vars.map(v => (st.infoVar[v]||[])[1] || "SIN COLOR");
    let a=Infinity, b=-Infinity;
    for(const r of dem.rows){
      if(r[0]<a) a=r[0];
      if(r[0]>b) b=r[0];
    }
    st.demanda = {
      grupo: dem.grupo || "demanda_27-28v4",
      vars,
      vflor,
      vcolor,
      rows: dem.rows,
      cob: [a, b]
    };
  }

  function agregarModelos(lista, info, demanda){
    Object.assign(st.infoVar, info||{});
    if(demanda !== undefined){
      prepararDemanda(demanda);
    } else if(st.demanda){
      prepararDemanda(st.demanda);
    }
    for(const m of lista){
      m.id = String(m.id);
      const i = st.modelos.findIndex(x=>x.id===m.id);
      if(i>=0) st.modelos[i]=m; else st.modelos.push(m);
      prepararModelo(m); st.activos.add(m.id);
    }
    st.modelos.forEach(prepararModelo);
    if(!st.base || !st.modelos.some(m=>m.id===st.base)) st.base = st.modelos[0]?.id;
    construirControles(); render();
  }
  window.agregarModelos = agregarModelos;

  const activos = () => st.modelos.filter(m=>st.activos.has(m.id));
  const colorDe = m => cssVar(COLORES[st.modelos.indexOf(m) % COLORES.length]);
  const autoAliasDe = m => "M" + (Math.max(0, st.modelos.indexOf(m)) + 1);
  const labelDe = m => {
    if (!m) return "";
    if (!st.usarAlias) return String(m.id);
    const custom = String(m.alias || "").trim();
    return custom !== "" ? custom : autoAliasDe(m);
  };
  const tituloDe = m => m ? `${labelDe(m)} · Modelo #${m.id} (${m.escenario})` : "";
  const tieneDemanda = () => Boolean(st.demanda && st.demanda.rows && st.demanda.rows.length > 0);
  const usaDemandaTab = k => Boolean(DS[k]?.conDemanda && tieneDemanda() && st.verDem);

  function sincronizarOrdenModelosUI() {
    const idsOrden = st.modelos.map(m => String(m.id));
    if (idsOrden.length && window.history && window.history.replaceState) {
      const url = new URL(window.location.href);
      url.searchParams.set("modelos", idsOrden.join(","));
      window.history.replaceState({}, "", url.toString());
    }
    const selEl = $id("tikaModelosSelect");
    if (selEl && window.jQuery) {
      const $sel = $(selEl);
      idsOrden.forEach(idStr => {
        const opt = selEl.querySelector(`option[value="${CSS.escape ? CSS.escape(idStr) : idStr}"]`);
        if (opt) selEl.appendChild(opt);
      });
      // Mover las opciones no seleccionadas al final para que las seleccionadas queden primero en el orden exacto
      Array.from(selEl.options).forEach(opt => {
        if (!idsOrden.includes(String(opt.value))) {
          selEl.appendChild(opt);
        }
      });
      $sel.trigger("change.select2");
    }
  }

  function moverModelo(modId, delta) {
    const idx = st.modelos.findIndex(m => m.id === String(modId));
    if (idx < 0) return;
    const targetIdx = idx + delta;
    if (targetIdx < 0 || targetIdx >= st.modelos.length) return;
    const [item] = st.modelos.splice(idx, 1);
    st.modelos.splice(targetIdx, 0, item);
    sincronizarOrdenModelosUI();
    construirControles();
    render();
  }

  function reordenarModelo(fromId, toId) {
    if (!fromId || !toId || String(fromId) === String(toId)) return;
    const fromIdx = st.modelos.findIndex(m => m.id === String(fromId));
    const toIdx = st.modelos.findIndex(m => m.id === String(toId));
    if (fromIdx < 0 || toIdx < 0 || fromIdx === toIdx) return;
    const [item] = st.modelos.splice(fromIdx, 1);
    st.modelos.splice(toIdx, 0, item);
    sincronizarOrdenModelosUI();
    construirControles();
    render();
  }

  // ---------- filtros ----------
  function pasa(k, r, m, conSub){
    if(r[0]<st.sIni || r[0]>st.sFin) return false;
    if(st.flor && m.vflor[r[1]]!==st.flor) return false;
    if(st.color && m.vcolor[r[1]]!==st.color) return false;
    if(st.variedad && m.vars[r[1]]!==st.variedad) return false;
    if(st.finca && DS[k].finca && m.fincas[r[2]]!==st.finca) return false;
    if(conSub && st.sub[k] && !DS[k].sub.test(r,m,st.sub[k])) return false;
    return true;
  }

  function pasaDem(r){
    const d = st.demanda;
    if(!d) return false;
    if(r[0]<st.sIni || r[0]>st.sFin) return false;
    if(st.flor && d.vflor[r[1]]!==st.flor) return false;
    if(st.color && d.vcolor[r[1]]!==st.color) return false;
    if(st.variedad && d.vars[r[1]]!==st.variedad) return false;
    return true;
  }

  function sumDem(){
    if(!tieneDemanda()) return 0;
    let t=0;
    for(const r of st.demanda.rows) if(pasaDem(r)) t+=r[2];
    return t;
  }

  function semanasTodas(){
    const s=new Set(); for(const m of st.modelos) for(const k of BASE_KEYS) for(const r of m[k]) s.add(r[0]);
    return [...s].sort((a,b)=>a-b);
  }

  function construirControles(){
    const demCard = tieneDemanda() ? `
      <div class="mod mod-dem ${st.verDem?"":"off"}">
        <div class="id"><span class="sw-dem"></span>Demanda</div>
        <div class="ctl">
          <label title="Mostrar línea y columnas de demanda al comparar Producción y Salvamento">
            <input type="checkbox" id="chkVerDem" ${st.verDem?"checked":""}> Mostrar en Prod / Salv
          </label>
        </div>
        <div class="esc">Grupo: <b>${esc(st.demanda.grupo)}</b> · Compara contra Producción y Salvamento</div>
      </div>` : "";

    $id("modelos").innerHTML = st.modelos.map(m=>`
      <div class="mod ${st.activos.has(m.id)?"":"off"}" draggable="${st.modelos.length > 1 ? "true" : "false"}" data-mod-card="${esc(m.id)}" title="${st.modelos.length > 1 ? "Arrastre la tarjeta para cambiar el orden" : ""}">
        <div class="id">
          ${st.modelos.length > 1 ? `<span class="material-icons drag-handle" title="Arrastrar para ordenar">drag_indicator</span>` : ""}
          <span class="sw" style="background:${colorDe(m)}"></span>
          <span class="mod-alias-badge" data-edit-alias="${esc(m.id)}" title="Clic para personalizar el alias del modelo ${esc(m.id)} (vacío = ${esc(autoAliasDe(m))} automático)">
            <span>${esc(labelDe(m))}</span>
            <span class="material-icons" style="font-size:0.78rem;opacity:0.75;">edit</span>
          </span>
          <span class="mod-real-id" title="ID real del modelo en Base de Datos">#${esc(m.id)}</span>
        </div>
        <div class="ctl">
          <label><input type="checkbox" data-act="${esc(m.id)}" ${st.activos.has(m.id)?"checked":""}> Incluir</label>
          <label><input type="radio" name="base" data-base="${esc(m.id)}" ${st.base===m.id?"checked":""}> Base</label>
          <button type="button" class="btn-inactivar-mod" data-inactivar="${esc(m.id)}" title="Marcar modelo ${esc(m.id)} como inactivo para que no se muestre al cargar">
            <span class="material-icons" style="font-size:0.9rem;">visibility_off</span>
            <span>Inactivar</span>
          </button>
        </div>
        <div class="esc">${esc(m.escenario)}</div>
      </div>`).join("") + demCard;

    let draggedModId = null;
    $id("modelos").querySelectorAll("[data-mod-card]").forEach(card => {
      card.addEventListener("dragstart", (ev) => {
        if (ev.target && (ev.target.tagName === "INPUT" || ev.target.closest("button"))) {
          ev.preventDefault();
          return;
        }
        draggedModId = card.getAttribute("data-mod-card");
        card.classList.add("dragging");
        if (ev.dataTransfer) {
          ev.dataTransfer.effectAllowed = "move";
          ev.dataTransfer.setData("text/plain", draggedModId || "");
        }
      });
      card.addEventListener("dragend", () => {
        draggedModId = null;
        $id("modelos").querySelectorAll("[data-mod-card]").forEach(c => c.classList.remove("dragging", "drag-over"));
      });
      card.addEventListener("dragover", (ev) => {
        if (!draggedModId) return;
        const targetId = card.getAttribute("data-mod-card");
        if (targetId && targetId !== draggedModId) {
          ev.preventDefault();
          if (ev.dataTransfer) ev.dataTransfer.dropEffect = "move";
          card.classList.add("drag-over");
        }
      });
      card.addEventListener("dragleave", (ev) => {
        if (!card.contains(ev.relatedTarget)) {
          card.classList.remove("drag-over");
        }
      });
      card.addEventListener("drop", (ev) => {
        ev.preventDefault();
        card.classList.remove("drag-over");
        const targetId = card.getAttribute("data-mod-card");
        const fromId = draggedModId || (ev.dataTransfer ? ev.dataTransfer.getData("text/plain") : "");
        if (fromId && targetId && fromId !== targetId) {
          reordenarModelo(fromId, targetId);
        }
      });
    });

    $id("modelos").querySelectorAll("[data-edit-alias]").forEach(badge => {
      badge.onclick = (ev) => {
        ev.stopPropagation();
        const modId = badge.getAttribute("data-edit-alias");
        const m = st.modelos.find(x => x.id === modId);
        if (!m) return;
        const autoLbl = autoAliasDe(m);
        const inp = document.createElement("input");
        inp.type = "text";
        inp.maxLength = 50;
        inp.className = "mod-alias-input";
        inp.value = m.alias || "";
        inp.placeholder = autoLbl;
        inp.title = `Escriba un alias y presione Enter (vacío = ${autoLbl})`;
        badge.replaceWith(inp);
        inp.focus();
        inp.select();

        let done = false;
        const commit = async (cancel = false) => {
          if (done) return;
          done = true;
          if (!cancel) {
            const nuevo = inp.value.trim();
            if (nuevo !== (m.alias || "")) {
              await guardarAliasModeloApi(m.id, nuevo);
              return;
            }
          }
          construirControles();
          render();
        };

        inp.addEventListener("keydown", e => {
          if (e.key === "Enter") { e.preventDefault(); commit(false); }
          else if (e.key === "Escape") { e.preventDefault(); commit(true); }
        });
        inp.addEventListener("blur", () => commit(false));
      };
    });

    $id("modelos").querySelectorAll("[data-act]").forEach(el=>el.onchange=()=>{
      el.checked ? st.activos.add(el.dataset.act) : st.activos.delete(el.dataset.act);
      if(!st.activos.size){ st.activos.add(el.dataset.act); el.checked=true; }
      if(!st.activos.has(st.base)) st.base=[...st.activos][0];
      construirControles(); render(); });
    $id("modelos").querySelectorAll("[data-base]").forEach(el=>el.onchange=()=>{ st.base=el.dataset.base; st.activos.add(st.base); construirControles(); render(); });
    $id("modelos").querySelectorAll("[data-inactivar]").forEach(el=>el.onclick=()=>{
      const modId = el.dataset.inactivar;
      if (modId) {
        cambiarEstadoModeloApi(modId, false, el);
      }
    });

    const chkDem = $id("chkVerDem");
    if(chkDem){
      chkDem.onchange = () => {
        st.verDem = chkDem.checked;
        if(!st.verDem && st.modo==="dem") st.modo="val";
        construirControles();
        render();
      };
    }

    const sem = semanasTodas();
    if(st.sIni==null || !sem.includes(st.sIni)){ st.sIni=sem[0]; }
    if(st.sFin==null || !sem.includes(st.sFin)){ st.sFin=sem[sem.length-1]; }
    const opt = v => sem.map(s=>`<option value="${s}" ${s===v?"selected":""}>${s}</option>`).join("");
    $id("sIni").innerHTML=opt(st.sIni); $id("sFin").innerHTML=opt(st.sFin);

    const flores=[...new Set([...st.modelos.flatMap(m=>m.vflor), ...(st.demanda?.vflor||[])])].filter(f=>f&&f!=="SIN FLOR").sort();
    $id("flor").innerHTML = [["","Todas"],...flores.map(f=>[f,f[0]+f.slice(1).toLowerCase()])].map(([v,l])=>`<button type="button" data-v="${esc(v)}" aria-pressed="${st.flor===v}">${esc(l)}</button>`).join("");
    $id("flor").querySelectorAll("button").forEach(b=>b.onclick=()=>{ st.flor=b.dataset.v; construirControles(); render(); });

    const colores=[...new Set([...st.modelos.flatMap(m=>m.vcolor), ...(st.demanda?.vcolor||[])])].filter(c=>c&&c!=="SIN COLOR").sort();
    $id("color").innerHTML = `<option value="">Todos</option>`+colores.map(c=>`<option value="${esc(c)}" ${c===st.color?"selected":""}>${esc(c)}</option>`).join("");

    const fincas=[...new Set(st.modelos.flatMap(m=>m.fincas))].sort();
    $id("finca").innerHTML = `<option value="">Todas</option>`+fincas.map(f=>`<option ${f===st.finca?"selected":""}>${esc(f)}</option>`).join("");

    const todasVars=[...new Set([...st.modelos.flatMap(m=>m.vars), ...(st.demanda?.vars||[])])].sort();
    $id("listaVar").innerHTML = todasVars.map(v=>`<option value="${esc(v)}">`).join("");
    $id("variedad").value = st.variedad;

    $id("tabs").innerHTML = Object.entries(DS).map(([k,d])=>`<button role="tab" type="button" data-k="${k}" aria-selected="${st.tab===k}">${d.label}</button>`).join("");
    $id("tabs").querySelectorAll("button").forEach(b=>b.onclick=()=>{
      st.tab=b.dataset.k;
      try{localStorage.setItem("tika.tab",st.tab)}catch(e){}
      if(!DS[st.tab].dims[st.dim]) st.dim="Variedad";
      if(st.modo==="dem" && !usaDemandaTab(st.tab)) st.modo="val";
      construirControles(); render();
    });

    const d=DS[st.tab];
    const subParts=[];
    if(d.sub){
      let subs=[...new Map(st.modelos.flatMap(m=>d.sub.opts(m).map(o=>Array.isArray(o)?o:[o,o]))).entries()];
      subParts.push(`<label class="f"><span>${d.sub.name}</span><select id="subSel"><option value="">Todos</option>${subs.map(([v,l])=>`<option value="${esc(v)}" ${st.sub[st.tab]===v?"selected":""}>${esc(l)}</option>`).join("")}</select></label>`);
    }
    if(st.tab==="bajas_perd"){
      subParts.push(`<label class="f"><span>Tipo</span><select id="bpTipoSel"><option value="all" ${st.bpTipo==="all"?"selected":""}>Bajas + pérdidas</option><option value="bajas" ${st.bpTipo==="bajas"?"selected":""}>Solo bajas</option><option value="perd" ${st.bpTipo==="perd"?"selected":""}>Solo pérdidas</option></select></label>`);
      subParts.push(`<div class="f"><span>Unidad</span><div class="seg" id="bpModoSeg"><button type="button" data-v="val" aria-pressed="${st.bpModo==="val"}">Tallos</button><button type="button" data-v="pct" aria-pressed="${st.bpModo==="pct"}">% s/ Prod.</button></div></div>`);
    }
    $id("subCtl").innerHTML = `<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">${subParts.join("")}</div>`;
    if($id("subSel")) $id("subSel").onchange=e=>{ st.sub[st.tab]=e.target.value; render(); };
    if($id("bpTipoSel")) $id("bpTipoSel").onchange=e=>{ st.bpTipo=e.target.value; render(); };
    if($id("bpModoSeg")){
      $id("bpModoSeg").querySelectorAll("button").forEach(b=>b.onclick=()=>{
        st.bpModo=b.dataset.v;
        construirControles();
        renderSerie();
        renderDesglose();
      });
    }
    $id("dim").innerHTML = Object.keys(d.dims).map(x=>`<option ${x===st.dim?"selected":""}>${x}</option>`).join("");

    const btnModoDem = $id("btnModoDem");
    if(btnModoDem){
      btnModoDem.hidden = !usaDemandaTab(st.tab);
    }
    if(st.modo==="dem" && !usaDemandaTab(st.tab)) st.modo="val";
    $id("modo").querySelectorAll("button").forEach(b=>b.setAttribute("aria-pressed", b.dataset.v===st.modo));
  }

  $id("sIni").onchange=e=>{ st.sIni=+e.target.value; if(st.sIni>st.sFin){st.sFin=st.sIni; $id("sFin").value=st.sFin;} render(); };
  $id("sFin").onchange=e=>{ st.sFin=+e.target.value; if(st.sFin<st.sIni){st.sIni=st.sFin; $id("sIni").value=st.sIni;} render(); };
  $id("color").onchange=e=>{ st.color=e.target.value; render(); };
  $id("finca").onchange=e=>{ st.finca=e.target.value; render(); };
  $id("variedad").onchange=e=>{
    const v=e.target.value.trim().toUpperCase();
    const existe = st.modelos.some(m=>m.vars.includes(v)) || Boolean(st.demanda?.vars?.includes(v));
    st.variedad = existe ? v : "";
    e.target.value=st.variedad;
    render();
  };
  $id("limpiar").onclick=()=>{ const s=semanasTodas(); Object.assign(st,{flor:"",color:"",finca:"",variedad:"",sIni:s[0],sFin:s[s.length-1],sub:{},bpTipo:"all"}); construirControles(); render(); };
  $id("modo").querySelectorAll("button").forEach(b=>b.onclick=()=>{ st.modo=b.dataset.v; construirControles(); renderSerie(); });
  $id("dim").onchange=e=>{ st.dim=e.target.value; renderDesglose(); };
  $id("buscar").oninput=()=>renderDesglose();

  // ---------- celdas de diferencia ----------
  function difCelda(v,b){
    const d=v-b; const cls=d>0?"pos":d<0?"neg":"";
    const p = b ? `<span class="pct">${fmtPct.format(d/b)}</span>` : "";
    return `<td class="num ${cls}">${d>0?"+":""}${fmt.format(d)}${p}</td>`;
  }

  function difPctCelda(v,b){
    if(v==null || b==null) return `<td class="muted">–</td>`;
    let d=v-b;
    if(Math.abs(d)<1e-12) d=0;
    const cls=d>0?"pos":d<0?"neg":"";
    return `<td class="num ${cls}">${fmtPp.format(d*100)} pp</td>`;
  }

  // ---------- resumen ----------
  function renderResumen(){
    const ms=activos(), base=st.modelos.find(m=>m.id===st.base)||ms[0], otros=ms.filter(m=>m!==base), orden=ms;
    if(!base) return;
    const sum=(k,m,f)=>{ let t=0; for(const r of m[k]) if(pasa(k,r,m,false)&&(!f||f(r))) t+=qOf(k,r); return t; };
    const sumBajas=m=>{ let t=0; for(const r of m.guarde) if(pasa("guarde",r,m,false)) t+=(r[6]||0); return t; };
    const sumPerd=m=>{ let t=0; for(const r of m.guarde) if(pasa("guarde",r,m,false)) t+=r[5]; return t; };
    const conDem = tieneDemanda() && st.verDem;
    const valDem = conDem ? sumDem() : 0;

    const filas=[
      {n:"Esquejes a sembrar", f:m=>sum("esq",m)},
    ];
    if(conDem){
      filas.push({n:`Demanda (${st.demanda.grupo})`, f:()=>valDem, isDem:true});
    }
    filas.push(
      {n:"Producción proyectada", f:m=>sum("prod",m)},
      {n:"de siembras existentes", f:m=>sum("prod",m,r=>!r[3]), sub:1},
      {n:"de nuevas siembras", f:m=>sum("prod",m,r=>r[3]), sub:1}
    );
    if(conDem){
      filas.push({n:"Δ Producción − Demanda", f:m=>sum("prod",m), vsDem:valDem, sub:1});
    }
    filas.push(
      {n:"Guarde (inventario)", f:m=>sum("guarde",m)},
      {n:"% flor guardada / producción proyectada", f:m=>{ const p=sum("prod",m); return p>0 ? sum("guarde",m)/p : null; }, sub:1, isPct:true},
      {n:"bajas en guarde", f:sumBajas, sub:1},
      {n:"pérdidas en guarde", f:sumPerd, sub:1},
      {n:"bajas + pérdidas en guarde", f:m=>sumBajas(m)+sumPerd(m), sub:1},
      {n:"% bajas + pérdidas / producción proyectada", f:m=>{ const p=sum("prod",m); return p>0 ? (sumBajas(m)+sumPerd(m))/p : null; }, sub:1, isPct:true},
      {n:"Salvamento", f:m=>sum("salv",m)}
    );
    if(conDem){
      filas.push({n:"Δ Salvamento − Demanda", f:m=>sum("salv",m), vsDem:valDem, sub:1});
    }
    filas.push(
      {n:"Variedades con esquejes", f:m=>{const s=new Set(); for(const r of m.esq) if(pasa("esq",r,m,false)&&r[4]>0) s.add(r[1]); return s.size;}}
    );

    const cab = `<thead><tr><th>Indicador</th>${orden.map(m=>`<th title="${esc(tituloDe(m))}"><span class="sw" style="background:${colorDe(m)};margin-right:6px"></span>${esc(labelDe(m))} <span class="muted" style="font-weight:400;text-transform:none">(#${esc(m.id)})</span>${m===base?" (base)":""}</th>`).join("")}${otros.map(m=>`<th title="Diferencia ${esc(tituloDe(m))} menos ${esc(tituloDe(base))}">Δ ${esc(labelDe(m))} − ${esc(labelDe(base))}</th>`).join("")}</tr></thead>`;
    const cuerpo = filas.map(row=>{
      const vb=row.f(base);
      const valsOrden=orden.map(row.f);
      const vs=otros.map(row.f);
      if(row.isDem){
        return `<tr style="background:#f8fafc;font-weight:600"><td><span class="sw-dem" style="margin-right:6px;vertical-align:middle"></span>${esc(row.n)}</td>${orden.map(()=>`<td class="num">${fmt.format(valDem)}</td>`).join("")}${otros.map(()=>`<td class="muted">–</td>`).join("")}</tr>`;
      }
      if(row.vsDem !== undefined){
        return `<tr><td class="sub">${esc(row.n)}</td>${valsOrden.map(v=>difCelda(v,row.vsDem)).join("")}${vs.map(v=>difCelda(v-row.vsDem,vb-row.vsDem)).join("")}</tr>`;
      }
      if(row.isPct){
        return `<tr><td class="${row.sub?"sub":""}">${esc(row.n)}</td>${valsOrden.map(v=>v==null?`<td class="muted">–</td>`:`<td class="num">${fmtPctVal.format(v)}</td>`).join("")}${vs.map(v=>difPctCelda(v,vb)).join("")}</tr>`;
      }
      return `<tr><td class="${row.sub?"sub":""}">${esc(row.n)}</td>${valsOrden.map(v=>`<td class="num">${fmt.format(v)}</td>`).join("")}${vs.map(v=>difCelda(v,vb)).join("")}</tr>`;
    }).join("");
    $id("tResumen").innerHTML = cab+"<tbody>"+cuerpo+"</tbody>";
    $id("resBase").textContent = `Semanas ${st.sIni}–${st.sFin}`+(st.flor?` · ${st.flor}`:"")+(st.color?` · ${st.color}`:"")+(st.finca?` · ${st.finca}`:"")+(st.variedad?` · ${st.variedad}`:"");

    const notas=[];
    for(const k of BASE_KEYS){
      const cs=ms.map(m=>[m,Math.max(m.cob[k][0],st.sIni),Math.min(m.cob[k][1],st.sFin)]);
      const ini=Math.max(...cs.map(c=>c[1])), fin=Math.min(...cs.map(c=>c[2]));
      const dif=cs.filter(c=>c[1]!==ini||c[2]!==fin);
      if(dif.length || cs.some(c=>c[1]!==cs[0][1]||c[2]!==cs[0][2]))
        notas.push([`${DS[k].label}: ${cs.map(([m,a,b])=>`${labelDe(m)} (#${m.id}) tiene datos ${a}–${b}`).join(", ")}. Para comparar parejo usa ${ini}–${fin}.`, ini, fin]);
    }
    $id("notas").innerHTML = notas.map(([n,a,b])=>`<div class="nota">${esc(n)} <button class="btn-tika" type="button" data-r="${a},${b}" style="min-height:26px;padding:2px 8px;margin-left:6px">Usar ${a}–${b}</button></div>`).join("");
    $id("notas").querySelectorAll("[data-r]").forEach(b=>b.onclick=()=>{ [st.sIni,st.sFin]=b.dataset.r.split(",").map(Number); construirControles(); render(); });
  }

  // ---------- series semanales ----------
  function series(k){
    const ms=activos(), sem=new Set(), srcKey=sourceKeyOf(k), isPct=esTabPct(k);

    if(isPct){
      const porModelo = ms.map(m=>{
        const mpNum=new Map(), mpDen=new Map();
        for(const r of m[srcKey]) if(pasa(k,r,m,true)){ mpNum.set(r[0],(mpNum.get(r[0])||0)+qOf(k,r)); }
        for(const r of m.prod) if(pasa("prod",r,m,false)){ mpDen.set(r[0],(mpDen.get(r[0])||0)+r[4]); }
        return [m,mpNum,mpDen];
      });
      for(const m of ms) for(const r of m[srcKey]) if(r[0]>=st.sIni&&r[0]<=st.sFin) sem.add(r[0]);

      const semanas=[...sem].sort((a,b)=>a-b);
      const ser = porModelo.map(([m,mpNum,mpDen])=>{
        const cob=m.cob[k]||m.cob[srcKey];
        let totNum=0, totDen=0;
        const nums=[], dens=[], vals=[];
        for(const s of semanas){
          if(s<cob[0] || s>cob[1]){
            nums.push(null); dens.push(null); vals.push(null);
          } else {
            const num=mpNum.get(s)||0, den=mpDen.get(s)||0;
            totNum+=num; totDen+=den;
            nums.push(num); dens.push(den);
            vals.push(den>0 ? num/den : null);
          }
        }
        return {m, vals, nums, dens, totNum, totDen, isPct:true};
      });
      return {semanas, ser, demVals:null, conDem:false, isPct:true};
    }

    const porModelo = ms.map(m=>{ const mp=new Map(); for(const r of m[srcKey]) if(pasa(k,r,m,true)){ mp.set(r[0],(mp.get(r[0])||0)+qOf(k,r)); } return [m,mp]; });
    for(const m of ms) for(const r of m[srcKey]) if(r[0]>=st.sIni&&r[0]<=st.sFin) sem.add(r[0]);

    const conDem = usaDemandaTab(k);
    const mpDem = new Map();
    if(conDem){
      for(const r of st.demanda.rows){
        if(r[0]>=st.sIni && r[0]<=st.sFin) sem.add(r[0]);
        if(pasaDem(r)) mpDem.set(r[0], (mpDem.get(r[0])||0) + r[2]);
      }
    }

    const semanas=[...sem].sort((a,b)=>a-b);
    const ser = porModelo.map(([m,mp])=>{
      const cob=m.cob[k]||m.cob[srcKey];
      return {m, vals:semanas.map(s=> s<cob[0]||s>cob[1] ? null : (mp.get(s)||0)), isPct:false};
    });
    const demVals = conDem ? semanas.map(s => s<st.demanda.cob[0]||s>st.demanda.cob[1] ? null : (mpDem.get(s)||0)) : null;
    return {semanas, ser, demVals, conDem, isPct:false};
  }

  function nice(min,max,isPct=false){
    if(isPct){
      let a0=min*100, b0=max*100;
      if(a0===b0){ b0=a0+1; }
      const span=b0-a0, step0=Math.pow(10,Math.floor(Math.log10(span/5))); const err=span/5/step0;
      const step=step0*(err>=7.5?10:err>=3.5?5:err>=1.5?2:1);
      const a=Math.floor(a0/step)*step, b=Math.ceil(b0/step)*step, t=[];
      for(let v=a; v<=b+step/2; v+=step) t.push(Math.round(v*1e6)/1e8);
      return t;
    }
    if(min===max){ max=min+1; }
    const span=max-min, step0=Math.pow(10,Math.floor(Math.log10(span/5))); const err=span/5/step0;
    const step=step0*(err>=7.5?10:err>=3.5?5:err>=1.5?2:1);
    const a=Math.floor(min/step)*step, b=Math.ceil(max/step)*step, t=[];
    for(let v=a; v<=b+step/2; v+=step) t.push(Math.round(v));
    return t;
  }
  const corto2 = v => { const a=Math.abs(v); const f=new Intl.NumberFormat("es-CO",{maximumFractionDigits:a>=1e6&&a<1e7?1:0}); return a>=1e6?f.format(v/1e6)+" M":a>=1e3?fmt.format(v/1e3)+" mil":fmt.format(v); };

  function renderSerie(){
    const k=st.tab, {semanas, ser, demVals, conDem, isPct}=series(k), base=ser.find(s=>s.m.id===st.base);
    if(!base) return;
    const modo = (st.modo==="dem" && !conDem) ? "val" : st.modo;
    const dif = modo==="dif";
    const vsDem = modo==="dem" && conDem && demVals;
    const tit = tituloTab(k);

    const baseLbl = labelDe(base.m);
    let lineas = ser.map(s=>({
      id: labelDe(s.m),
      label: `${labelDe(s.m)} (#${s.m.id})`,
      color: colorDe(s.m),
      dashed: false,
      vals: s.vals
    }));
    if(dif){
      lineas = ser.filter(s=>s!==base).map(s=>({
        id: labelDe(s.m),
        label: `${labelDe(s.m)} − ${baseLbl}`,
        color: colorDe(s.m),
        dashed: false,
        vals: s.vals.map((v,i)=>v==null||base.vals[i]==null?null:v-base.vals[i])
      }));
    } else if(vsDem){
      lineas = ser.map(s=>({
        id: labelDe(s.m),
        label: `${labelDe(s.m)} − Demanda`,
        color: colorDe(s.m),
        dashed: false,
        vals: s.vals.map((v,i)=>v==null||demVals[i]==null?null:v-demVals[i])
      }));
    } else if(conDem && demVals){
      lineas.push({
        id: "Demanda",
        label: `Demanda (${st.demanda.grupo})`,
        color: cssVar("--dem") || "#1e293b",
        dashed: true,
        vals: demVals
      });
    }

    const subtituloModo = dif
      ? ` · diferencia contra ${esc(baseLbl)}`
      : (vsDem ? ` · diferencia contra Demanda (${esc(st.demanda.grupo)})` : "");

    $id("leyenda").innerHTML = `<span class="muted">${esc(tit)}${subtituloModo}</span>` +
      lineas.map(s=>`<span><span class="${s.dashed?"sw-dem":"sw"}" style="${s.dashed?"":`background:${s.color}`}"></span>${esc(s.label||s.id)}</span>`).join("");

    const el=$id("chart"); const W=Math.max(320, el.clientWidth||900), H=Math.round(Math.min(380, Math.max(260, W*0.36)));
    const P={l:62,r:64,t:12,b:30};
    const todos=lineas.flatMap(s=>s.vals).filter(v=>v!=null);
    if(!semanas.length || !lineas.length || !todos.length){
      el.innerHTML=`<p class="muted">${dif?"Incluye al menos otro modelo además de la base para ver diferencias.":"Sin datos para estos filtros."}</p>`;
      renderTablaSemana(semanas,ser,base,demVals,conDem,isPct);
      return;
    }
    const ticks=nice(Math.min(0,...todos), Math.max(0,...todos), isPct); const y0=ticks[0], y1=ticks[ticks.length-1];
    const fmtTick = t => isPct ? (dif ? (Math.abs(t)<1e-12 ? "0 pp" : fmtPpAxis.format(t*100)+" pp") : fmtPctAxis.format(t)) : corto2(t);
    const X=i=>P.l+(semanas.length===1?0.5:i/(semanas.length-1))*(W-P.l-P.r), Y=v=>P.t+(1-(v-y0)/(y1-y0))*(H-P.t-P.b);
    const paso=Math.max(1,Math.ceil(semanas.length/Math.floor((W-P.l-P.r)/48)));
    let g=`<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="${esc(tit)}">`;
    for(const t of ticks) g+=`<line x1="${P.l}" x2="${W-P.r}" y1="${Y(t)}" y2="${Y(t)}" stroke="${cssVar(Math.abs(t)<1e-12?"--tika-muted":"--tika-line")}" stroke-width="1"/><text x="${P.l-8}" y="${Y(t)+4}" text-anchor="end">${fmtTick(t)}</text>`;
    semanas.forEach((s,i)=>{ const anio=s%100===1; if(anio) g+=`<line x1="${X(i)}" x2="${X(i)}" y1="${P.t}" y2="${H-P.b}" stroke="${cssVar("--tika-line")}" stroke-dasharray="3 3"/>`;
      if(i%paso===0||anio&&semanas.length<80) g+=`<text x="${X(i)}" y="${H-P.b+18}" text-anchor="middle" ${anio?'style="font-weight:600"':''}>${s}</text>`; });
    const fin=[];
    for(const s of lineas){
      let d="",pen=false;
      s.vals.forEach((v,i)=>{ if(v==null){pen=false;return;} d+=(pen?"L":"M")+X(i).toFixed(1)+","+Y(v).toFixed(1); pen=true; });
      g+=`<path d="${d}" fill="none" stroke="${s.color}" stroke-width="${s.dashed?2.2:2}" ${s.dashed?'stroke-dasharray="6 4"':''} stroke-linejoin="round" stroke-linecap="round"/>`;
      const li=s.vals.map((v,i)=>v==null?-1:i).filter(i=>i>=0).pop();
      if(li!=null&&li>=0){
        g+=`<circle cx="${X(li)}" cy="${Y(s.vals[li])}" r="3.5" fill="${s.color}" stroke="${cssVar("--tika-panel")}" stroke-width="2"/>`;
        fin.push({x:X(li)+7,y:Y(s.vals[li])+4,id:s.id});
      }
    }
    fin.sort((a,b)=>a.y-b.y).forEach((e,i,a)=>{ if(i&&e.y-a[i-1].y<13) e.y=a[i-1].y+13; g+=`<text x="${e.x}" y="${e.y}" style="fill:${cssVar("--tika-fg")};font-weight:600">${esc(e.id)}</text>`; });
    g+=`<line id="cruz" y1="${P.t}" y2="${H-P.b}" stroke="${cssVar("--tika-muted")}" stroke-width="1" visibility="hidden"/><g id="puntos"></g><rect x="${P.l}" y="${P.t}" width="${W-P.l-P.r}" height="${H-P.t-P.b}" fill="transparent" id="hit"/></svg><div class="tip" id="tip" hidden></div>`;
    el.innerHTML=g;
    const svg=el.querySelector("svg"), hit=$id("hit"), tip=$id("tip"), cruz=$id("cruz"), pts=$id("puntos");
    const mover=ev=>{
      const rc=svg.getBoundingClientRect(), x=(ev.clientX-rc.left)*W/rc.width;
      const i=Math.max(0,Math.min(semanas.length-1,Math.round((x-P.l)/(W-P.l-P.r)*(semanas.length-1))));
      cruz.setAttribute("x1",X(i)); cruz.setAttribute("x2",X(i)); cruz.setAttribute("visibility","visible");
      pts.innerHTML=lineas.filter(s=>s.vals[i]!=null).map(s=>`<circle cx="${X(i)}" cy="${Y(s.vals[i])}" r="4.5" fill="${s.color}" stroke="${cssVar("--tika-panel")}" stroke-width="2"/>`).join("");
      const bv=base.vals[i];
      const dv=conDem && demVals ? demVals[i] : null;
      let tipHtml = `<b>Semana ${semanas[i]}</b>`;
      if(conDem && dv!=null){
        tipHtml += `<div class="r" style="border-bottom:1px dashed var(--tika-line);padding-bottom:3px;margin-bottom:3px"><span><span class="sw-dem"></span><b>Demanda</b></span><span class="num fw-bold">${fmt.format(dv)}</span></div>`;
      }
      tipHtml += ser.map(s=>{
        const v=s.vals[i];
        const dRef = vsDem ? (v!=null&&dv!=null ? v-dv : null) : (s!==base&&v!=null&&bv!=null ? v-bv : null);
        if(isPct){
          let dAdj = dRef;
          if(dAdj!=null && Math.abs(dAdj)<1e-12) dAdj=0;
          const det = (v!=null && s.nums && s.dens) ? ` <span class="muted" style="font-size:.75rem">(${corto2(s.nums[i])} / ${corto2(s.dens[i])})</span>` : "";
          const diffStr = dAdj!=null ? ` <span class="${dAdj>0?"pos":dAdj<0?"neg":""}">(${fmtPp.format(dAdj*100)} pp)</span>` : "";
          return `<div class="r"><span><span class="sw" style="background:${colorDe(s.m)}"></span><b>${esc(labelDe(s.m))}</b> <span class="muted">(#${esc(s.m.id)})</span></span><span class="num">${v==null?"sin datos":fmtPctVal.format(v)}${diffStr}${det}</span></div>`;
        }
        return `<div class="r"><span><span class="sw" style="background:${colorDe(s.m)}"></span><b>${esc(labelDe(s.m))}</b> <span class="muted">(#${esc(s.m.id)})</span></span><span class="num">${v==null?"sin datos":fmt.format(v)}${dRef!=null?` <span class="${dRef>0?"pos":dRef<0?"neg":""}">(${dRef>0?"+":""}${fmt.format(dRef)})</span>`:""}</span></div>`;
      }).join("");
      tip.innerHTML = tipHtml;
      tip.hidden=false; const px=X(i)*rc.width/W; const tw=tip.offsetWidth;
      tip.style.left=Math.min(rc.width-tw-4, Math.max(4, px+14 + (px+14+tw>rc.width? -tw-28:0)))+"px"; tip.style.top="8px";
    };
    hit.addEventListener("pointermove",mover); hit.addEventListener("pointerdown",mover);
    hit.addEventListener("pointerleave",()=>{ tip.hidden=true; cruz.setAttribute("visibility","hidden"); pts.innerHTML=""; });
    renderTablaSemana(semanas,ser,base,demVals,conDem,isPct);
  }

  function renderTablaSemana(semanas,ser,base,demVals,conDem,isPct=false){
    const otros=ser.filter(s=>s!==base), orden=ser;
    const c=(v,title="")=>v==null?`<td class="muted">–</td>`:`<td class="num"${title?` title="${esc(title)}"`:""}>${isPct?fmtPctVal.format(v):fmt.format(v)}</td>`;
    const tot=s=>isPct ? (s.totDen>0 ? s.totNum/s.totDen : null) : s.vals.reduce((a,v)=>a+(v||0),0);
    const totTitle=s=>isPct && s.totDen!=null ? `${fmt.format(s.totNum)} / ${fmt.format(s.totDen)}` : "";
    const totDem = conDem && demVals ? demVals.reduce((a,v)=>a+(v||0),0) : 0;

    const headCols = [
      `<th>Semana</th>`,
      conDem ? `<th>Demanda</th>` : "",
      ...orden.map(s=>`<th title="${esc(tituloDe(s.m))}">${esc(labelDe(s.m))}${s===base?" (base)":""}</th>`),
      ...otros.map(s=>`<th title="Diferencia ${esc(tituloDe(s.m))} menos ${esc(tituloDe(base.m))}">Δ ${esc(labelDe(s.m))} − ${esc(labelDe(base.m))}</th>`),
      ...(conDem ? orden.map(s=>`<th title="Diferencia ${esc(tituloDe(s.m))} menos Demanda">Δ ${esc(labelDe(s.m))} − Dem</th>`) : [])
    ].join("");

    const bodyRows = semanas.map((w,i)=>{
      const dv = conDem && demVals ? demVals[i] : null;
      return `<tr>` +
        `<td class="num">${w}</td>` +
        (conDem ? c(dv) : "") +
        orden.map(s=>{
          const t = isPct && s.nums && s.dens && s.vals[i]!=null ? `${fmt.format(s.nums[i])} / ${fmt.format(s.dens[i])}` : "";
          return c(s.vals[i], t);
        }).join("") +
        otros.map(s=>{
          if(s.vals[i]==null||base.vals[i]==null) return `<td class="muted">–</td>`;
          return isPct ? difPctCelda(s.vals[i],base.vals[i]) : difCelda(s.vals[i],base.vals[i]);
        }).join("") +
        (conDem ? orden.map(s=>s.vals[i]==null||dv==null?`<td class="muted">–</td>`:difCelda(s.vals[i],dv)).join("") : "") +
      `</tr>`;
    }).join("");

    const totBase = tot(base);
    const totalRow = `<tr style="font-weight:600">` +
      `<td>Total</td>` +
      (conDem ? `<td class="num">${fmt.format(totDem)}</td>` : "") +
      orden.map(s=>c(tot(s), totTitle(s))).join("") +
      otros.map(s=>isPct ? difPctCelda(tot(s),totBase) : difCelda(tot(s),totBase)).join("") +
      (conDem ? orden.map(s=>difCelda(tot(s),totDem)).join("") : "") +
    `</tr>`;

    $id("tSemana").innerHTML=`<thead><tr>${headCols}</tr></thead><tbody>${bodyRows}${totalRow}</tbody>`;
  }

  // ---------- desglose ----------
  function renderDesglose(){
    const k=st.tab, d=DS[k], srcKey=sourceKeyOf(k), isPct=esTabPct(k), fn=d.dims[st.dim]||d.dims.Variedad, ms=activos(), base=st.modelos.find(m=>m.id===st.base)||ms[0], otros=ms.filter(m=>m!==base), orden=ms;
    if(!base) return;
    const baseIdx = Math.max(0, orden.indexOf(base));
    const otrosIdx = orden.map((_, j) => j).filter(j => j !== baseIdx);
    const esVar = st.dim==="Variedad";
    const extra = esVar ? ["Flor","Color"] : [];
    const desLabel = k==="bajas_perd" ? (isPct ? `% ${bpTipoLabel()}` : bpTipoLabel()) : d.label;
    $id("desTit").textContent=`${desLabel} por ${st.dim.toLowerCase()}`;

    if(isPct){
      const numMapa=new Map(), denMapa=new Map();
      const prodTotalPorMod = orden.map(m=>{ let t=0; for(const r of m.prod) if(pasa("prod",r,m,false)) t+=r[4]; return t; });
      const fnProd = DS.prod.dims[st.dim] || DS.prod.dims.Variedad;

      orden.forEach((m,j)=>{
        for(const r of m[srcKey]){
          if(pasa(k,r,m,true)){
            const key=fn(r,m);
            let a=numMapa.get(key);
            if(!a){ a=new Array(orden.length).fill(0); numMapa.set(key,a); }
            a[j]+=qOf(k,r);
          }
        }
        if(st.dim!=="NSG"){
          for(const r of m.prod){
            if(pasa("prod",r,m,false)){
              const key=fnProd(r,m);
              let a=denMapa.get(key);
              if(!a){ a=new Array(orden.length).fill(0); denMapa.set(key,a); }
              a[j]+=r[4];
            }
          }
        }
      });

      const allKeys = new Set([...numMapa.keys(), ...denMapa.keys()]);
      const q=$id("buscar").value.trim().toUpperCase();
      let filas=[...allKeys]
        .filter(key=>!q||String(key).toUpperCase().includes(q))
        .map(key=>{
          const nums = numMapa.get(key) || new Array(orden.length).fill(0);
          const dens = st.dim==="NSG" ? prodTotalPorMod : (denMapa.get(key) || new Array(orden.length).fill(0));
          const vals = orden.map((_,j)=>dens[j]>0 ? nums[j]/dens[j] : null);
          const baseVal = vals[baseIdx];
          const difsBase = otrosIdx.map(j => vals[j]!=null && baseVal!=null ? vals[j]-baseVal : null);
          return { key, cells:[key, ...vals, ...difsBase], nums, dens };
        });

      const cols=[
        st.dim,
        ...orden.map(m=>labelDe(m)+(m===base?" (base)":"")),
        ...otros.map(m=>`Δ ${labelDe(m)} − ${labelDe(base)}`)
      ];
      if(st.orden.col >= cols.length) st.orden.col = 1;
      const {col,asc}=st.orden;
      filas.sort((x,y)=>{
        const a=x.cells[col], b=y.cells[col];
        if(a==null && b==null) return 0;
        if(a==null) return 1;
        if(b==null) return -1;
        const r=typeof a==="string"?a.localeCompare(b):a-b;
        return asc?r:-r;
      });

      const th=cols.map((c,i)=>`<th class="sort" tabindex="0" data-c="${i}" ${i===col?`aria-sort="${asc?"ascending":"descending"}"`:""}>${esc(c)}</th>`);
      if(esVar) th.splice(1,0,...extra.map(x=>`<th>${x}</th>`));

      const totNums = orden.map((_,j)=>filas.reduce((s,f)=>s+(f.nums[j]||0),0));
      const totDens = st.dim==="NSG" ? prodTotalPorMod : orden.map((_,j)=>filas.reduce((s,f)=>s+(f.dens[j]||0),0));
      const totPcts = orden.map((_,j)=>totDens[j]>0 ? totNums[j]/totDens[j] : null);

      $id("tDes").innerHTML=`<thead><tr>${th.join("")}</tr></thead><tbody>`+filas.map(f=>{
        const iv=st.infoVar[f.key]||[];
        const baseVal = f.cells[1+baseIdx];
        return `<tr ${esVar?`class="clic" tabindex="0" data-v="${esc(f.key)}"`:""}>` +
          `<td>${esc(f.key)}</td>` +
          (esVar?`<td class="muted" style="text-align:left">${esc(iv[0]||"")}</td><td class="muted" style="text-align:left">${esc(iv[1]||"")}</td>`:"") +
          orden.map((_,j)=>{
            const v=f.cells[1+j];
            if(v==null) return `<td class="muted">–</td>`;
            return `<td class="num" title="${esc(fmt.format(f.nums[j])+" / "+fmt.format(f.dens[j]))}">${fmtPctVal.format(v)}</td>`;
          }).join("") +
          otrosIdx.map(j=>difPctCelda(f.cells[1+j],baseVal)).join("") +
        `</tr>`;
      }).join("")+
      `<tr style="font-weight:600"><td>Total (${filas.length})</td>${esVar?"<td></td><td></td>":""}${orden.map((_,j)=>totPcts[j]==null?`<td class="muted">–</td>`:`<td class="num" title="${esc(fmt.format(totNums[j])+" / "+fmt.format(totDens[j]))}">${fmtPctVal.format(totPcts[j])}</td>`).join("")}${otrosIdx.map(j=>difPctCelda(totPcts[j],totPcts[baseIdx])).join("")}</tr></tbody>`;

      $id("tDes").querySelectorAll("th.sort").forEach(h=>{ const f=()=>{ const c=+h.dataset.c; st.orden={col:c,asc:st.orden.col===c?!st.orden.asc:c===0}; renderDesglose(); }; h.onclick=f; h.onkeydown=e=>{if(e.key==="Enter")f();}; });
      $id("tDes").querySelectorAll("tr.clic").forEach(tr=>{ const f=()=>{ st.variedad=tr.dataset.v; $id("variedad").value=st.variedad; render(); window.scrollTo({top:0,behavior:"smooth"}); }; tr.onclick=f; tr.onkeydown=e=>{if(e.key==="Enter")f();}; });
      return;
    }

    const conDem = usaDemandaTab(k) && ["Variedad","Flor","Color"].includes(st.dim);
    const mapa=new Map();

    // Asegurar cada clave con [demVal (si conDem), ...modelos]
    const nCols = (conDem ? 1 : 0) + orden.length;
    const offsetMod = conDem ? 1 : 0;

    if(conDem){
      const fnDem = st.dim==="Flor" ? (r=>st.demanda.vflor[r[1]]) : (st.dim==="Color" ? (r=>st.demanda.vcolor[r[1]]) : (r=>st.demanda.vars[r[1]]));
      for(const r of st.demanda.rows){
        if(pasaDem(r)){
          const key=fnDem(r);
          let a=mapa.get(key);
          if(!a){ a=new Array(nCols).fill(0); mapa.set(key,a); }
          a[0]+=r[2];
        }
      }
    }

    orden.forEach((m,j)=>{
      for(const r of m[srcKey]){
        if(pasa(k,r,m,true)){
          const key=fn(r,m);
          let a=mapa.get(key);
          if(!a){ a=new Array(nCols).fill(0); mapa.set(key,a); }
          a[offsetMod+j]+=qOf(k,r);
        }
      }
    });

    const q=$id("buscar").value.trim().toUpperCase();
    let filas=[...mapa.entries()]
      .filter(([key])=>!q||String(key).toUpperCase().includes(q))
      .map(([key,a])=>{
        const baseVal = a[offsetMod + baseIdx];
        const difsBase = otrosIdx.map(j => a[offsetMod + j] - baseVal);
        const difsDem = conDem ? a.slice(offsetMod).map(v=>v-a[0]) : [];
        return [key, ...a, ...difsBase, ...difsDem];
      });

    const cols=[
      st.dim,
      ...(conDem ? ["Demanda"] : []),
      ...orden.map(m=>labelDe(m)+(m===base?" (base)":"")),
      ...otros.map(m=>`Δ ${labelDe(m)} − ${labelDe(base)}`),
      ...(conDem ? orden.map(m=>`Δ ${labelDe(m)} − Dem`) : [])
    ];
    if(st.orden.col >= cols.length) st.orden.col = 1;
    const {col,asc}=st.orden;
    filas.sort((x,y)=>{ const a=x[col],b=y[col]; const r=typeof a==="string"?a.localeCompare(b):a-b; return asc?r:-r; });

    const th=cols.map((c,i)=>`<th class="sort" tabindex="0" data-c="${i}" ${i===col?`aria-sort="${asc?"ascending":"descending"}"`:""}>${esc(c)}</th>`);
    if(esVar) th.splice(1,0,...extra.map(x=>`<th>${x}</th>`));

    const totDem = conDem ? filas.reduce((s,f)=>s+f[1],0) : 0;
    const totales = orden.map((_,j)=>filas.reduce((s,f)=>s+f[1+offsetMod+j],0));

    $id("tDes").innerHTML=`<thead><tr>${th.join("")}</tr></thead><tbody>`+filas.map(f=>{
      const iv=st.infoVar[f[0]]||[];
      const demVal = conDem ? f[1] : 0;
      const baseVal = f[1+offsetMod+baseIdx];
      return `<tr ${esVar?`class="clic" tabindex="0" data-v="${esc(f[0])}"`:""}>` +
        `<td>${esc(f[0])}</td>` +
        (esVar?`<td class="muted" style="text-align:left">${esc(iv[0]||"")}</td><td class="muted" style="text-align:left">${esc(iv[1]||"")}</td>`:"") +
        (conDem?`<td class="num fw-semibold">${fmt.format(demVal)}</td>`:"") +
        orden.map((_,j)=>`<td class="num">${fmt.format(f[1+offsetMod+j])}</td>`).join("") +
        otrosIdx.map(j=>difCelda(f[1+offsetMod+j],baseVal)).join("") +
        (conDem?orden.map((_,j)=>difCelda(f[1+offsetMod+j],demVal)).join(""):"") +
      `</tr>`;
    }).join("")+
    `<tr style="font-weight:600"><td>Total (${filas.length})</td>${esVar?"<td></td><td></td>":""}${conDem?`<td class="num">${fmt.format(totDem)}</td>`:""}${totales.map(v=>`<td class="num">${fmt.format(v)}</td>`).join("")}${otrosIdx.map(j=>difCelda(totales[j],totales[baseIdx])).join("")}${conDem?totales.map(v=>difCelda(v,totDem)).join(""):""}</tr></tbody>`;

    $id("tDes").querySelectorAll("th.sort").forEach(h=>{ const f=()=>{ const c=+h.dataset.c; st.orden={col:c,asc:st.orden.col===c?!st.orden.asc:c===0}; renderDesglose(); }; h.onclick=f; h.onkeydown=e=>{if(e.key==="Enter")f();}; });
    $id("tDes").querySelectorAll("tr.clic").forEach(tr=>{ const f=()=>{ st.variedad=tr.dataset.v; $id("variedad").value=st.variedad; render(); window.scrollTo({top:0,behavior:"smooth"}); }; tr.onclick=f; tr.onkeydown=e=>{if(e.key==="Enter")f();}; });
  }

  function render(){
    if(!st.modelos.length) return;
    $id("generado").textContent = DATOS?.generado ? `Datos consultados el ${DATOS.generado}` : "";
    renderResumen(); renderSerie(); renderDesglose();
  }
  let rz; window.addEventListener("resize",()=>{ clearTimeout(rz); rz=setTimeout(renderSerie,150); });

  // ---------- Carga desde API (/api/tika/comparador) y sincronización con URL ----------
  async function cargarComparacionDesdeApi(idsArray, pushHistory = true) {
    const cleanIds = (idsArray || []).map(x => String(x).trim()).filter(x => /^\d+$/.test(x));
    if (!cleanIds.length) {
      if (window.showAppToast) {
        window.showAppToast("Seleccione al menos un modelo cargado para comparar.", "warning", "Comparador Tika");
      }
      return;
    }

    const grupoDem = ($id("tikaDemandaSelect")?.value || "").trim();
    const estadoEl = $id("tikaEstadoCarga");
    const btnComp = $id("btnCompararModelos");
    if (estadoEl) {
      estadoEl.style.display = "block";
      estadoEl.textContent = `Cargando modelos ${cleanIds.join(", ")}${grupoDem ? ` vs ${grupoDem}` : ""} desde el servidor...`;
    }
    if (btnComp) btnComp.disabled = true;

    try {
      const queryIds = cleanIds.join(",");
      if (pushHistory && window.history && window.history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set("modelos", queryIds);
        if (grupoDem) {
          url.searchParams.set("demanda", grupoDem);
        }
        window.history.replaceState({}, "", url.toString());
      }

      const demParam = grupoDem ? `&demanda=${encodeURIComponent(grupoDem)}` : "";
      const resp = await fetch(apiUrl(`api/tika/comparador.php?modelos=${encodeURIComponent(queryIds)}${demParam}&_t=${Date.now()}`), {
        cache: "no-store",
        headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
      });
      const datos = await resp.json();
      if (!resp.ok || datos.ok === false) {
        throw new Error(datos.message || `Error HTTP ${resp.status}`);
      }

      DATOS = datos;
      st.modelos = [];
      st.activos.clear();
      st.base = null;
      st.sIni = null;
      st.sFin = null;
      agregarModelos(datos.modelos || [], datos.infoVar || {}, datos.demanda || null);

      if (estadoEl) {
        estadoEl.style.display = "none";
      }
    } catch (err) {
      if (estadoEl) {
        estadoEl.style.display = "block";
        estadoEl.textContent = `Error al cargar modelos: ${err.message}`;
      }
      if (window.showAppToast) {
        window.showAppToast(err.message, "danger", "Error cargando modelos");
      }
    } finally {
      if (btnComp) btnComp.disabled = false;
    }
  }

  function actualizarCatalogoDemandaUI(gruposDemanda, grupoSeleccionar = "") {
    const selDem = $id("tikaDemandaSelect");
    if (selDem && Array.isArray(gruposDemanda) && gruposDemanda.length > 0) {
      const target = grupoSeleccionar || selDem.value || gruposDemanda[0].grupo;
      selDem.innerHTML = gruposDemanda.map(g => {
        const rango = (g.semana_min > 0 && g.semana_max > 0) ? ` (${g.semana_min}–${g.semana_max})` : "";
        const label = `${g.grupo}${rango} · ${fmt.format(g.total || 0)} tallos`;
        const isSel = String(g.grupo) === String(target) ? "selected" : "";
        return `<option value="${esc(g.grupo)}" ${isSel}>${esc(label)}</option>`;
      }).join("");
    }

    const tbodyDem = document.querySelector("#tablaDemandasCargadas tbody");
    if (tbodyDem && Array.isArray(gruposDemanda)) {
      tbodyDem.innerHTML = gruposDemanda.map(g => `
        <tr>
          <td class="fw-bold small">${esc(g.grupo)}</td>
          <td class="text-center font-monospace small">${esc(g.semana_min || 0)}–${esc(g.semana_max || 0)}</td>
          <td class="text-end font-monospace small">${fmt.format(g.filas || 0)}</td>
          <td class="text-end font-monospace small fw-semibold">${fmt.format(g.total || 0)}</td>
        </tr>
      `).join("");
    }
  }

  function mostrarResultadoImportacionDemanda(res) {
    const box = $id("importResultBox");
    if (!box) return;
    const grupos = res.data?.grupos_importados || [];
    if (!grupos.length) return;

    box.innerHTML = `<div class="alert alert-success py-2 px-3 mb-2">
      <div class="fw-bold mb-1">✓ ${esc(res.message || "Grupo de demanda cargado")} — Totales en <code>tika_demanda</code>:</div>
      <div class="table-responsive">
        <table class="table table-sm table-bordered bg-white mb-0 small">
          <thead>
            <tr>
              <th>Grupo de demanda</th>
              <th class="text-center">Semanas</th>
              <th class="text-end">Filas insertadas</th>
              <th class="text-end">Total tallos</th>
            </tr>
          </thead>
          <tbody>
            ${grupos.map(g => `
              <tr>
                <td class="fw-bold">${esc(g.grupo)}</td>
                <td class="text-center font-monospace">${esc(g.semana_min)}–${esc(g.semana_max)}</td>
                <td class="text-end font-monospace">${fmt.format(g.filas)}</td>
                <td class="text-end fw-semibold font-monospace">${fmt.format(g.total)}</td>
              </tr>
            `).join("")}
          </tbody>
        </table>
      </div>
    </div>`;
    box.style.display = "block";
  }

  let filtroEstadoActual = "todos";

  function aplicarFiltroTablaModelos() {
    const rows = document.querySelectorAll("#tablaModelosCargados tbody tr");
    rows.forEach(tr => {
      const esActivo = tr.getAttribute("data-activo") === "1";
      if (filtroEstadoActual === "activos") {
        tr.style.display = esActivo ? "" : "none";
      } else if (filtroEstadoActual === "inactivos") {
        tr.style.display = !esActivo ? "" : "none";
      } else {
        tr.style.display = "";
      }
    });
  }

  function actualizarBadgeInactivos(listaModelos) {
    const badgeEl = $id("badgeConteoInactivos");
    if (!badgeEl || !Array.isArray(listaModelos)) return;
    const inactivosCount = listaModelos.filter(m => Number(m.activo ?? 1) === 0).length;
    if (inactivosCount > 0) {
      badgeEl.textContent = `${inactivosCount} inactivo${inactivosCount === 1 ? "" : "s"}`;
      badgeEl.style.display = "";
    } else {
      badgeEl.style.display = "none";
    }
  }

  function actualizarCatalogoModelosUI(listaModelos, nuevosSeleccionados = []) {
    const $sel = $('#tikaModelosSelect');
    const actuales = ($sel.val() || []).map(String);
    const unir = new Set([...actuales, ...nuevosSeleccionados.map(String)]);

    $sel.empty();
    (listaModelos || []).forEach(m => {
      if (Number(m.activo ?? 1) !== 1) return;
      const idStr = String(m.id);
      const aliasTxt = String(m.alias || '').trim();
      const text = `${m.id}${aliasTxt ? ` [${aliasTxt}]` : ''} — ${m.escenario} (${m.fecha || ''})`;
      const opt = new Option(text, idStr, unir.has(idStr), unir.has(idStr));
      $sel.append(opt);
    });
    $sel.trigger('change');

    actualizarBadgeInactivos(listaModelos || []);

    // Actualizar tabla en modal
    const tbody = document.querySelector('#tablaModelosCargados tbody');
    if (tbody) {
      tbody.innerHTML = (listaModelos || []).map(m => {
        const esActivo = Number(m.activo ?? 1) === 1;
        const aliasVal = String(m.alias || '').trim();
        return `
          <tr data-modelo-id="${esc(m.id)}" data-activo="${esActivo ? '1' : '0'}" class="${esActivo ? '' : 'table-light text-muted'}">
            <td class="fw-bold">${esc(m.id)}</td>
            <td>
              <input type="text"
                     class="form-control form-control-sm js-input-alias-modelo py-0 px-2"
                     style="height: 26px; font-size: 0.78rem; font-weight: 600;"
                     maxlength="50"
                     data-id="${esc(m.id)}"
                     value="${esc(aliasVal)}"
                     placeholder="Auto (M1, M2…)"
                     title="Escriba un alias personalizado (ej. M1, Base) o deje vacío para usar M1, M2, M3 automático">
            </td>
            <td class="small text-truncate" style="max-width: 220px;" title="${esc(m.escenario)}">${esc(m.escenario)}</td>
            <td class="text-center">
              <div class="form-check form-switch d-inline-flex align-items-center gap-1 mb-0">
                <input class="form-check-input js-toggle-activo-modelo" type="checkbox" role="switch"
                       id="swMod${esc(m.id)}"
                       data-id="${esc(m.id)}"
                       ${esActivo ? 'checked' : ''}
                       style="cursor: pointer;">
                <label class="form-check-label small" for="swMod${esc(m.id)}" style="cursor: pointer;">
                  <span class="badge rounded-pill ${esActivo ? 'bg-success' : 'bg-secondary'}">
                    ${esActivo ? 'Activo' : 'Inactivo'}
                  </span>
                </label>
              </div>
            </td>
            <td class="text-end font-monospace small">${fmt.format(m.esquejes || 0)}</td>
            <td class="text-end font-monospace small">${fmt.format(m.produccion || 0)}</td>
            <td class="text-end font-monospace small">${fmt.format(m.guarde || 0)}</td>
            <td class="text-end font-monospace small">${fmt.format(m.salvamento || 0)}</td>
            <td class="small text-muted">${esc(m.fecha || '')}</td>
          </tr>
        `;
      }).join('');
      aplicarFiltroTablaModelos();
    }
  }

  async function cambiarEstadoModeloApi(modeloId, activo, triggerEl = null) {
    const idStr = String(modeloId).trim();
    if (!idStr) return;

    if (triggerEl) triggerEl.disabled = true;

    try {
      const fd = new FormData();
      fd.append("modo", "estado_modelo");
      fd.append("modelo_id", idStr);
      fd.append("activo", activo ? "1" : "0");

      const resp = await fetch(apiUrl("api/tika/modelos.php"), {
        method: "POST",
        body: fd,
        headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
      });
      const res = await resp.json();
      if (!resp.ok || res.ok === false) {
        throw new Error(res.message || `Error HTTP ${resp.status}`);
      }

      if (res.data?.modelos) {
        actualizarCatalogoModelosUI(res.data.modelos);
      }

      // Si se marcó como inactivo y estaba cargado en la comparación actual, quitarlo si quedan más modelos
      if (!activo && st.modelos.some(m => String(m.id) === idStr)) {
        if (st.modelos.length > 1) {
          st.modelos = st.modelos.filter(m => String(m.id) !== idStr);
          st.activos.delete(idStr);
          if (!st.activos.size && st.modelos.length) {
            st.activos.add(st.modelos[0].id);
          }
          if (!st.activos.has(st.base)) {
            st.base = [...st.activos][0] || st.modelos[0]?.id || null;
          }
          if (window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set("modelos", st.modelos.map(m => m.id).join(","));
            window.history.replaceState({}, "", url.toString());
          }
          construirControles();
          render();
        }
      }

      if (window.showAppToast) {
        window.showAppToast(
          res.message || `Modelo ${idStr} marcado como ${activo ? "activo" : "inactivo"}.`,
          "success",
          "Modelos Tika"
        );
      }
    } catch (err) {
      if (triggerEl && triggerEl.classList?.contains("js-toggle-activo-modelo")) {
        triggerEl.checked = !activo;
      }
      if (window.showAppToast) {
        window.showAppToast(err.message, "danger", "Error al cambiar estado");
      }
    } finally {
      if (triggerEl) triggerEl.disabled = false;
    }
  }

  async function guardarAliasModeloApi(modeloId, alias, triggerEl = null) {
    const idStr = String(modeloId).trim();
    if (!idStr) return;

    const cleanAlias = String(alias || "").trim();
    if (triggerEl) triggerEl.disabled = true;

    try {
      const fd = new FormData();
      fd.append("modo", "alias_modelo");
      fd.append("modelo_id", idStr);
      fd.append("alias", cleanAlias);

      const resp = await fetch(apiUrl("api/tika/modelos.php"), {
        method: "POST",
        body: fd,
        headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
      });
      const res = await resp.json();
      if (!resp.ok || res.ok === false) {
        throw new Error(res.message || `Error HTTP ${resp.status}`);
      }

      const savedAlias = String(res.data?.alias ?? cleanAlias).trim();
      const modEnComparacion = st.modelos.find(m => String(m.id) === idStr);
      if (modEnComparacion) {
        modEnComparacion.alias = savedAlias;
      }

      if (res.data?.modelos) {
        actualizarCatalogoModelosUI(res.data.modelos);
      }

      construirControles();
      render();

      if (window.showAppToast) {
        window.showAppToast(
          res.message || (savedAlias ? `Alias de ${idStr} guardado como '${savedAlias}'.` : `Alias de ${idStr} restablecido a automático.`),
          "success",
          "Alias Modelo Tika"
        );
      }
    } catch (err) {
      construirControles();
      render();
      if (window.showAppToast) {
        window.showAppToast(err.message, "danger", "Error al guardar alias");
      }
    } finally {
      if (triggerEl) triggerEl.disabled = false;
    }
  }

  function mostrarResultadoImportacion(res) {
    const box = $id("importResultBox");
    if (!box) return;
    const importados = res.data?.importados || [];
    const errores = res.data?.errores || [];

    let html = "";
    if (importados.length) {
      html += `<div class="alert alert-success py-2 px-3 mb-2">
        <div class="fw-bold mb-1">✓ ${esc(res.message || 'Importación completada')} — Totales de validación:</div>
        <div class="table-responsive">
          <table class="table table-sm table-bordered bg-white mb-0 small">
            <thead>
              <tr>
                <th>Modelo</th>
                <th>Escenario</th>
                <th class="text-end">Esquejes</th>
                <th class="text-end">Producción</th>
                <th class="text-end">Guarde</th>
                <th class="text-end">Salvamento</th>
              </tr>
            </thead>
            <tbody>
              ${importados.map(m => `
                <tr>
                  <td class="fw-bold">${esc(m.id)}</td>
                  <td class="text-truncate" style="max-width:220px;">${esc(m.escenario)}</td>
                  <td class="text-end fw-semibold">${fmt.format(m.totales.esquejes)}</td>
                  <td class="text-end fw-semibold">${fmt.format(m.totales.produccion)}</td>
                  <td class="text-end fw-semibold">${fmt.format(m.totales.guarde)}</td>
                  <td class="text-end fw-semibold">${fmt.format(m.totales.salvamento)}</td>
                </tr>
              `).join("")}
            </tbody>
          </table>
        </div>
      </div>`;
    }
    if (errores.length) {
      html += `<div class="alert alert-warning py-2 px-3 mb-0 small">
        <b>Advertencias:</b> ${errores.map(e => `Modelo ${esc(e.id)}: ${esc(e.message)}`).join(" · ")}
      </div>`;
    }
    box.innerHTML = html;
    box.style.display = "block";
  }

  $(document).ready(function() {
    const $sel = $('#tikaModelosSelect');
    $sel.select2({
      placeholder: "Seleccione dos o más modelos para comparar...",
      allowClear: true,
      width: '100%'
    });
    // Preservar el orden en que el usuario agrega modelos en el selector Select2 y permitir arrastrar los tags
    const habilitarArrastreSelect2 = () => {
      const container = $sel.next(".select2-container")[0];
      if (!container) return;
      const choices = container.querySelectorAll(".select2-selection__choice");
      let dragChoiceId = null;
      choices.forEach(ch => {
        const rawText = (ch.getAttribute("title") || ch.textContent || "").trim();
        const mIdMatch = rawText.match(/(\d+)/);
        const choiceModId = $(ch).data("data")?.id || (mIdMatch ? mIdMatch[1] : "");
        if (!choiceModId) return;
        ch.setAttribute("draggable", "true");
        ch.setAttribute("data-choice-id", String(choiceModId));

        ch.ondragstart = (ev) => {
          dragChoiceId = String(choiceModId);
          if (ev.dataTransfer) {
            ev.dataTransfer.effectAllowed = "move";
            ev.dataTransfer.setData("text/plain", dragChoiceId);
          }
        };
        ch.ondragend = () => {
          dragChoiceId = null;
          choices.forEach(c => c.classList.remove("drag-over"));
        };
        ch.ondragover = (ev) => {
          if (dragChoiceId && dragChoiceId !== String(choiceModId)) {
            ev.preventDefault();
            ch.classList.add("drag-over");
          }
        };
        ch.ondragleave = () => ch.classList.remove("drag-over");
        ch.ondrop = (ev) => {
          ev.preventDefault();
          ch.classList.remove("drag-over");
          const fromId = dragChoiceId || (ev.dataTransfer ? ev.dataTransfer.getData("text/plain") : "");
          const toId = String(choiceModId);
          if (!fromId || !toId || fromId === toId) return;

          // Si ya están cargados en comparación, reordenarlos directamente
          if (st.modelos.some(m => m.id === fromId) && st.modelos.some(m => m.id === toId)) {
            reordenarModelo(fromId, toId);
          } else {
            // Reordenar <option> en el select antes de comparar
            const selEl = $sel[0];
            const opts = Array.from(selEl.options);
            const fromIdx = opts.findIndex(o => String(o.value) === fromId);
            const toIdx = opts.findIndex(o => String(o.value) === toId);
            if (fromIdx >= 0 && toIdx >= 0) {
              const [moved] = opts.splice(fromIdx, 1);
              opts.splice(toIdx, 0, moved);
              opts.forEach(o => selEl.appendChild(o));
              $sel.trigger("change.select2");
              habilitarArrastreSelect2();
            }
          }
        };
      });
    };

    $sel.on("select2:select", function(ev) {
      const id = ev.params?.data?.id;
      if (!id) return;
      const opt = this.querySelector(`option[value="${CSS.escape ? CSS.escape(String(id)) : String(id)}"]`);
      if (opt) {
        this.appendChild(opt);
        $sel.trigger("change.select2");
      }
      setTimeout(habilitarArrastreSelect2, 0);
    });
    $sel.on("change select2:unselect", () => setTimeout(habilitarArrastreSelect2, 0));
    setTimeout(habilitarArrastreSelect2, 50);

    $id("btnCompararModelos").addEventListener("click", () => {
      cargarComparacionDesdeApi($sel.val() || [], true);
    });

    const selDemEl = $id("tikaDemandaSelect");
    if (selDemEl) {
      selDemEl.addEventListener("change", () => {
        cargarComparacionDesdeApi($sel.val() || [], true);
      });
    }

    // Delegación para cambiar estado Activo/Inactivo o Alias desde la tabla de modelos cargados
    const tablaModEl = $id("tablaModelosCargados");
    if (tablaModEl) {
      tablaModEl.addEventListener("change", (ev) => {
        const chk = ev.target.closest(".js-toggle-activo-modelo");
        if (chk) {
          const modId = chk.getAttribute("data-id");
          if (modId) {
            cambiarEstadoModeloApi(modId, chk.checked, chk);
          }
          return;
        }
        const inpAlias = ev.target.closest(".js-input-alias-modelo");
        if (inpAlias) {
          const modId = inpAlias.getAttribute("data-id");
          if (modId) {
            guardarAliasModeloApi(modId, inpAlias.value, inpAlias);
          }
        }
      });
      tablaModEl.addEventListener("keydown", (ev) => {
        const inpAlias = ev.target.closest(".js-input-alias-modelo");
        if (inpAlias && ev.key === "Enter") {
          ev.preventDefault();
          inpAlias.blur();
        }
      });
    }

    // Filtro por estado (Todos / Activos / Inactivos) en la tabla del modal
    const filtroGrp = $id("filtroEstadoModelosTabla");
    if (filtroGrp) {
      filtroGrp.querySelectorAll("button[data-filtro-estado]").forEach(btn => {
        btn.addEventListener("click", () => {
          filtroGrp.querySelectorAll("button").forEach(b => b.classList.remove("active"));
          btn.classList.add("active");
          filtroEstadoActual = btn.getAttribute("data-filtro-estado") || "todos";
          aplicarFiltroTablaModelos();
        });
      });
    }

    // Al hacer clic en "Gestionar activos / inactivos", desplazar hacia la tabla dentro del modal
    const linkGestMod = $id("linkGestionarModelos");
    if (linkGestMod) {
      linkGestMod.addEventListener("click", () => {
        setTimeout(() => {
          const sec = $id("seccionModelosCargados");
          if (sec) sec.scrollIntoView({ behavior: "smooth", block: "start" });
        }, 250);
      });
    }

    const activarTabDemanda = () => {
      const tabDemBtn = $id("tab-demanda-btn");
      if (tabDemBtn && window.bootstrap && window.bootstrap.Tab) {
        bootstrap.Tab.getOrCreateInstance(tabDemBtn).show();
      } else if (tabDemBtn) {
        tabDemBtn.click();
      }
    };

    const btnAbrirDem = $id("btnAbrirImportarDemanda");
    if (btnAbrirDem) {
      btnAbrirDem.addEventListener("click", activarTabDemanda);
    }
    const linkAbrirDem = $id("linkCargarDemandaRapido");
    if (linkAbrirDem) {
      linkAbrirDem.addEventListener("click", activarTabDemanda);
    }

    // Formulario importar demanda desde carpeta de red
    const formDemRed = $id("formImportarDemandaRed");
    if (formDemRed) {
      formDemRed.addEventListener("submit", async (ev) => {
        ev.preventDefault();
        const btn = $id("btnSubmitDemandaRed");
        const archivo = ($id("selectArchivoDemandaRed")?.value || "").trim();
        if (!archivo) return;

        btn.disabled = true;
        const origHtml = btn.innerHTML;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Cargando...`;
        $id("importResultBox").style.display = "none";

        try {
          const fd = new FormData();
          fd.append("modo", "demanda_red");
          fd.append("archivo", archivo);

          const resp = await fetch(apiUrl("api/tika/importar.php?modo=demanda_red"), {
            method: "POST",
            body: fd,
            headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
          });
          const res = await resp.json();
          if (!resp.ok || res.ok === false) {
            throw new Error(res.message || `Error HTTP ${resp.status}`);
          }

          mostrarResultadoImportacionDemanda(res);
          const nuevoGrupo = res.data?.grupos_importados?.[0]?.grupo || "";
          if (res.data?.grupos_demanda) {
            actualizarCatalogoDemandaUI(res.data.grupos_demanda, nuevoGrupo);
          }
          if ($sel.val()?.length) {
            cargarComparacionDesdeApi($sel.val(), true);
          }
          if (window.showAppToast) {
            window.showAppToast(res.message, "success", "Grupo de Demanda");
          }
        } catch (err) {
          const box = $id("importResultBox");
          box.innerHTML = `<div class="alert alert-danger py-2 px-3 small mb-0"><b>Error:</b> ${esc(err.message)}</div>`;
          box.style.display = "block";
          if (window.showAppToast) {
            window.showAppToast(err.message, "danger", "Error al cargar demanda");
          }
        } finally {
          btn.disabled = false;
          btn.innerHTML = origHtml;
        }
      });
    }

    // Formulario subir archivo CSV de demanda
    const formDemArch = $id("formImportarDemandaArchivo");
    if (formDemArch) {
      formDemArch.addEventListener("submit", async (ev) => {
        ev.preventDefault();
        const btn = $id("btnSubmitDemandaArchivo");
        const fileInp = $id("inputCsvDemanda");
        if (!fileInp || !fileInp.files || !fileInp.files.length) return;

        btn.disabled = true;
        const origHtml = btn.innerHTML;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Subiendo y procesando...`;
        $id("importResultBox").style.display = "none";

        try {
          const fd = new FormData();
          fd.append("modo", "demanda_archivo");
          fd.append("csv_demanda", fileInp.files[0], fileInp.files[0].name);
          const grupoOv = ($id("inputGrupoDemandaOverride")?.value || "").trim();
          if (grupoOv) {
            fd.append("grupo_demanda", grupoOv);
          }

          const resp = await fetch(apiUrl("api/tika/importar.php?modo=demanda_archivo"), {
            method: "POST",
            body: fd,
            headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
          });
          const res = await resp.json();
          if (!resp.ok || res.ok === false) {
            throw new Error(res.message || `Error HTTP ${resp.status}`);
          }

          mostrarResultadoImportacionDemanda(res);
          fileInp.value = "";
          if ($id("inputGrupoDemandaOverride")) $id("inputGrupoDemandaOverride").value = "";

          const nuevoGrupo = res.data?.grupos_importados?.[0]?.grupo || "";
          if (res.data?.grupos_demanda) {
            actualizarCatalogoDemandaUI(res.data.grupos_demanda, nuevoGrupo);
          }
          if ($sel.val()?.length) {
            cargarComparacionDesdeApi($sel.val(), true);
          }
          if (window.showAppToast) {
            window.showAppToast(res.message, "success", "Grupo de Demanda");
          }
        } catch (err) {
          const box = $id("importResultBox");
          box.innerHTML = `<div class="alert alert-danger py-2 px-3 small mb-0"><b>Error:</b> ${esc(err.message)}</div>`;
          box.style.display = "block";
          if (window.showAppToast) {
            window.showAppToast(err.message, "danger", "Error al subir demanda");
          }
        } finally {
          btn.disabled = false;
          btn.innerHTML = origHtml;
        }
      });
    }

    $id("btnCopiarEnlace").addEventListener("click", async () => {
      try {
        await navigator.clipboard.writeText(window.location.href);
        if (window.showAppToast) {
          window.showAppToast("Enlace copiado al portapapeles.", "success", "Compartir");
        }
      } catch (e) {
        if (window.showAppToast) {
          window.showAppToast(window.location.href, "info", "Enlace para compartir");
        }
      }
    });

    // Formulario importar desde red
    $id("formImportarRed").addEventListener("submit", async (ev) => {
      ev.preventDefault();
      const btn = $id("btnSubmitRed");
      const rawIds = $id("inputIdsRed").value.trim();
      if (!rawIds) return;

      btn.disabled = true;
      const origHtml = btn.innerHTML;
      btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Importando...`;
      $id("importResultBox").style.display = "none";

      try {
        const fd = new FormData();
        fd.append("modo", "red");
        fd.append("ids", rawIds);

        const resp = await fetch(apiUrl("api/tika/importar.php"), {
          method: "POST",
          body: fd,
          headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
        });
        const res = await resp.json();
        if (!resp.ok || res.ok === false) {
          throw new Error(res.message || `Error HTTP ${resp.status}`);
        }

        mostrarResultadoImportacion(res);
        const nuevosIds = (res.data?.importados || []).map(x => x.id);
        if (res.data?.modelos) {
          actualizarCatalogoModelosUI(res.data.modelos, nuevosIds);
        }
        if (nuevosIds.length) {
          cargarComparacionDesdeApi($('#tikaModelosSelect').val() || nuevosIds, true);
        }
        if (window.showAppToast) {
          window.showAppToast(res.message, "success", "Importación Tika");
        }
      } catch (err) {
        const box = $id("importResultBox");
        box.innerHTML = `<div class="alert alert-danger py-2 px-3 small mb-0"><b>Error:</b> ${esc(err.message)}</div>`;
        box.style.display = "block";
        if (window.showAppToast) {
          window.showAppToast(err.message, "danger", "Error al importar");
        }
      } finally {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    });

    // Formulario subir 6 CSV (con acumulación inteligente y soporte para granel.csv / guarde.csv)
    const canonicalSlotFromFileName = (rawName) => {
      const b = String(rawName || "").toLowerCase().trim();
      if (b.includes("esquejes_futuros") || b.includes("equejes_futuros")) return "csv_esquejes_futuros";
      if (/(^|[^a-z0-9])proy1([^0-9]|$)/.test(b)) return "csv_proy1";
      if (/(^|[^a-z0-9])proy2([^0-9]|$)/.test(b)) return "csv_proy2";
      if (/(^|[^a-z0-9])proy3([^0-9]|$)/.test(b)) return "csv_proy3";
      if (b.includes("guarde") || b.includes("granel")) return "csv_guarde";
      if (b.includes("salvamento")) return "csv_salvamento";
      return null;
    };

    const accumulatedCsvFiles = {};
    const slotLabels = {
      csv_esquejes_futuros: "esquejes_futuros.csv",
      csv_proy1: "proy1.csv",
      csv_proy2: "proy2.csv",
      csv_proy3: "proy3.csv",
      csv_guarde: "guarde.csv / granel.csv",
      csv_salvamento: "salvamento.csv"
    };

    const refreshCsvFilesStatus = () => {
      const statusEl = $id("csvFilesStatus");
      if (!statusEl) return;

      const resolved = { ...accumulatedCsvFiles };
      const multiInput = $id("inputArchivosMulti");
      if (multiInput && multiInput.files) {
        for (const f of multiInput.files) {
          const slot = canonicalSlotFromFileName(f.name);
          if (slot) resolved[slot] = f;
        }
      }

      const count = Object.keys(resolved).length;
      if (count === 0) {
        statusEl.style.display = "none";
        return;
      }

      const badges = Object.entries(slotLabels).map(([slot, label]) => {
        const f = resolved[slot];
        return f
          ? `<span class="badge bg-success-subtle text-success border border-success-subtle me-1 mb-1">✓ ${esc(f.name)}</span>`
          : `<span class="badge bg-warning-subtle text-dark border border-warning-subtle me-1 mb-1">Falta: ${esc(label)}</span>`;
      }).join("");

      statusEl.innerHTML = `<div class="mt-1">${badges}</div>`;
      statusEl.style.display = "block";
    };

    const resetCsvSelection = () => {
      Object.keys(accumulatedCsvFiles).forEach(k => delete accumulatedCsvFiles[k]);
      const multiInput = $id("inputArchivosMulti");
      if (multiInput) multiInput.value = "";
      refreshCsvFilesStatus();
    };

    const modeloIdCsvEl = $id("inputModeloIdCsv");
    if (modeloIdCsvEl) {
      modeloIdCsvEl.addEventListener("change", () => {
        resetCsvSelection();
      });
    }

    const multiInputEl = $id("inputArchivosMulti");
    if (multiInputEl) {
      multiInputEl.addEventListener("change", () => {
        if (multiInputEl.files) {
          // Si selecciona los 6 archivos juntos, reemplazar completamente el mapa previo
          if (multiInputEl.files.length >= 6) {
            Object.keys(accumulatedCsvFiles).forEach(k => delete accumulatedCsvFiles[k]);
          }
          for (const f of multiInputEl.files) {
            const slot = canonicalSlotFromFileName(f.name);
            if (slot) accumulatedCsvFiles[slot] = f;
          }
        }
        refreshCsvFilesStatus();
      });
    }

    $id("formImportarCsv").addEventListener("submit", async (ev) => {
      ev.preventDefault();
      const btn = $id("btnSubmitCsv");
      btn.disabled = true;
      const origHtml = btn.innerHTML;
      btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Subiendo y procesando...`;
      $id("importResultBox").style.display = "none";

      try {
        const resolved = { ...accumulatedCsvFiles };
        const multiInp = $id("inputArchivosMulti");
        if (multiInp && multiInp.files) {
          for (const f of multiInp.files) {
            const slot = canonicalSlotFromFileName(f.name);
            if (slot) resolved[slot] = f;
          }
        }

        const fd = new FormData();
        fd.append("modo", "archivos");
        fd.append("modelo_id", ($id("inputModeloIdCsv")?.value || "").trim());
        for (const [slot, fileObj] of Object.entries(resolved)) {
          if (fileObj) {
            fd.append(slot, fileObj, fileObj.name);
          }
        }

        const resp = await fetch(apiUrl("api/tika/importar.php?modo=archivos"), {
          method: "POST",
          body: fd,
          headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
        });
        const res = await resp.json();
        if (!resp.ok || res.ok === false) {
          throw new Error(res.message || `Error HTTP ${resp.status}`);
        }

        mostrarResultadoImportacion(res);
        resetCsvSelection();
        const nuevosIds = (res.data?.importados || []).map(x => x.id);
        if (res.data?.modelos) {
          actualizarCatalogoModelosUI(res.data.modelos, nuevosIds);
        }
        if (nuevosIds.length) {
          cargarComparacionDesdeApi($('#tikaModelosSelect').val() || nuevosIds, true);
        }
        if (window.showAppToast) {
          window.showAppToast(res.message, "success", "Importación CSV Tika");
        }
      } catch (err) {
        const box = $id("importResultBox");
        box.innerHTML = `<div class="alert alert-danger py-2 px-3 small mb-0"><b>Error:</b> ${esc(err.message)}</div>`;
        box.style.display = "block";
        if (window.showAppToast) {
          window.showAppToast(err.message, "danger", "Error al subir CSV");
        }
      } finally {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    });

    // Carga inicial: si DATOS viene embebido del servidor, renderizar de inmediato; si no, consultar API
    const iniciales = $sel.val() || [];
    if (DATOS && Array.isArray(DATOS.modelos) && DATOS.modelos.length > 0) {
      if (iniciales.length > 0 && window.history && window.history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set("modelos", iniciales.join(","));
        window.history.replaceState({}, "", url.toString());
      }
      agregarModelos(DATOS.modelos, DATOS.infoVar || {}, DATOS.demanda || null);
    } else if (iniciales.length > 0) {
      cargarComparacionDesdeApi(iniciales, true);
    }

    <?php if (!empty($abrirModalImportar)): ?>
    const modalEl = document.getElementById('modalImportarTika');
    if (modalEl && window.bootstrap && window.bootstrap.Modal) {
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
    <?php endif; ?>
  });
})();
</script>

