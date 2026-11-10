/* Registro de Floreros - asistente en 3 pasos (Bootstrap 5 + select2) */
(function () {
  'use strict';

  const state = { step: 1, fvId: 0, tallos: 0, evalItems: [], evals: {}, evalSavedFor: 0, causas: [], busy: false };
  const $modal = () => $('#fvModal');

  const url = (p) => (window.getEndpointUrl ? window.getEndpointUrl(p) : p);
  const esc = (t) => $('<i>').text(t).html();

  function showError(msg) {
    $('#fvAlert').text(msg).toggleClass('d-none', !msg);
    if (msg) $('#fvModal .modal-body').scrollTop(0);
  }

  function initSelect2($el, placeholder) {
    if ($el.hasClass('select2-hidden-accessible')) $el.select2('destroy');
    $el.select2({
      theme: 'bootstrap-5',
      placeholder: placeholder,
      allowClear: false,
      width: '100%',
      dropdownParent: $modal(),
      language: { noResults: () => 'Sin resultados', searching: () => 'Buscando…' }
    });
  }

  function loadSelect($el, endpoint, placeholder, data) {
    return $.post(url(endpoint), data || {}).then(function (html) {
      $el.html('<option value=""></option>' + String(html).replace(/<option value="">[^<]*<\/option>/, ''));
      initSelect2($el, placeholder);
      $el.val('').trigger('change.select2');
    });
  }

  function goTo(step) {
    state.step = step;
    $('.fv-pane').removeClass('active');
    $('#step-' + step).addClass('active');
    $('#fvSteps .nav-link').each(function () {
      const n = +$(this).data('step');
      $(this).toggleClass('active', n === step).toggleClass('done', n < step);
    });
    $('#fvPrev').toggleClass('invisible', step === 1);
    $('#fvNext').toggleClass('d-none', step === 3).text(step === 1 ? 'Guardar y continuar' : 'Siguiente');
    $('#fvFinish').toggleClass('d-none', step !== 3);
    showError('');
    $('#fvModal .modal-body').scrollTop(0);
  }

  function setBusy(b) {
    state.busy = b;
    $('#fvNext, #fvFinish, #fvPrev, #guardaCausa').prop('disabled', b);
  }

  function resetForm() {
    state.fvId = 0; state.tallos = 0; state.evals = {}; state.evalSavedFor = 0; state.causas = [];
    $('#fvModal input[type=text], #fvModal input[type=number], #fvModal textarea').val('');
    $('#grupo').prop('checked', false);
    $('#simulacion').prop('checked', true);
    $('#fecha_corte, #fecha').val('');
    ['tipo', 'origen', 'flor', 'causa'].forEach((id) => $('#' + id).val('').trigger('change.select2'));
    $('#variedad').html('<option value=""></option>').val('').trigger('change.select2');
    renderEvaluaciones(); renderCausas();
    goTo(1);
  }

  /* ---------- Paso 1: guardar florero ---------- */
  function guardaDatos() {
    const d = {
      fecha_corte: $('#fecha_corte').val(),
      fecha: $('#fecha').val(),
      grupo: $('#grupo').is(':checked') ? 1 : 0,
      gdescripcion: $('#gdescripcion').val(),
      tipo: $('#tipo').val(),
      producto: $('#flor').val(),
      variedad: $('#variedad').val(),
      origen: $('#origen').val(),
      tallos: $('#tallos').val(),
      pmax: $('#pmax').val(),
      pcorte: $('#pcorte').val(),
      pempaque: $('#pempaque').val(),
      pflorero: $('#pflorero').val(),
      guarde: $('#guarde').val(),
      simulacion: $('#simulacion').is(':checked') ? 1 : 0,
      petalos: $('#petalos').val(),
      comentario: $('#comentario').val()
    };
    if (!d.fecha || !d.tipo || !d.producto || !d.variedad || !d.origen || !(+d.tallos > 0) || !(+d.pmax > 0) || !(+d.pflorero > 0)) {
      showError('Hay campos obligatorios vacíos. Complete: Fecha florero, Tipo, Origen, Producto, Variedad, Total tallos, Punto máximo apertura y Punto florero.');
      return;
    }
    const fueraRango = [['pmax', 'Punto máx. apertura'], ['pcorte', 'Punto corte'], ['pempaque', 'Punto empaque'], ['pflorero', 'Punto florero'], ['guarde', 'Días de guarde']]
      .filter(([k]) => +d[k] > 127).map(([, n]) => n);
    if (fueraRango.length) { showError('Valor demasiado alto (máximo 127) en: ' + fueraRango.join(', ') + '.'); return; }
    if (d.comentario.length > 1000) { showError('Comentarios finales: máximo 1000 caracteres.'); return; }
    setBusy(true);
    $.ajax({ url: url('ajax/fv_addRecord.php'), type: 'POST', data: d, dataType: 'json' })
      .done(function (r) {
        if (!r.ok) { showError(r.message || 'No se pudo guardar el florero.'); return; }
        state.fvId = r.id;
        state.tallos = parseInt(d.tallos, 10) || 0;
        state.evals = {}; state.evalSavedFor = 0; state.causas = [];
        renderEvaluaciones(); renderCausas();
        $('.fv-florero-label').text('Variedad: ' + r.variedad + ' · Fecha florero: ' + r.fecha_florero);
        $('#causaMeta').text(state.tallos);
        readRecordsFV();
        goTo(2);
      })
      .fail(function (x) { showError('Error de comunicación con el servidor (' + (x.status || 'sin respuesta') + '). El florero no se guardó.'); })
      .always(function () { setBusy(false); });
  }

  /* ---------- Paso 2: evaluaciones (rejilla, un clic por ítem) ---------- */
  function buildEvalGrid() {
    $('#evalGrid').html(state.evalItems.map((it, i) => `
      <div class="col-md-6 col-xl-4">
        <div class="fv-eval-card" data-idx="${i}">
          <div class="fv-eval-title">${esc(it.nombre)}</div>
          <div class="btn-group" role="group">
            ${it.opciones.map((o) => `
              <input type="radio" class="btn-check" name="ev_${i}" id="ev_${i}_${o.puntaje}" value="${o.puntaje}" autocomplete="off">
              <label class="btn btn-outline-secondary" for="ev_${i}_${o.puntaje}"><b>${o.puntaje}</b>${esc(o.descripcion)}</label>`).join('')}
          </div>
        </div>
      </div>`).join(''));
    $('#evalTotal').text(state.evalItems.length);
  }

  const evalCount = () => Object.keys(state.evals).length;
  const firstPending = () => state.evalItems.findIndex((it) => !(it.nombre in state.evals));

  function renderEvaluaciones() {
    state.evalItems.forEach((it, i) => {
      const v = state.evals[it.nombre];
      $(`input[name=ev_${i}]`).prop('checked', false);
      if (v !== undefined) $(`#ev_${i}_${v}`).prop('checked', true);
      $(`.fv-eval-card[data-idx=${i}]`).toggleClass('done', v !== undefined);
    });
    const cur = firstPending();
    $('.fv-eval-card').removeClass('current');
    if (cur >= 0) $(`.fv-eval-card[data-idx=${cur}]`).addClass('current');
    $('#evalCount').text(evalCount());
  }

  function setEval(idx, valor) {
    const it = state.evalItems[idx];
    if (!it || !it.opciones.some((o) => o.puntaje === valor)) return;
    state.evals[it.nombre] = valor;
    state.evalSavedFor = 0;
    showError('');
    renderEvaluaciones();
  }

  function guardaEvaluaciones() {
    if (evalCount() < state.evalItems.length) {
      showError('Debe evaluar todos los ítems antes de continuar. Evaluados: ' + evalCount() + ' de ' + state.evalItems.length + '.');
      return;
    }
    if (state.evalSavedFor === state.fvId) { goTo(3); return; }
    setBusy(true);
    $.ajax({ url: url('ajax/fv_addEvaluations.php'), type: 'POST', dataType: 'json', data: { fv_id: state.fvId, evals: state.evals } })
      .done(function (r) {
        if (!r.ok) { showError(r.message || 'No se pudieron guardar las evaluaciones.'); return; }
        state.evalSavedFor = state.fvId;
        goTo(3);
      })
      .fail(function () { showError('Error de comunicación con el servidor.'); })
      .always(function () { setBusy(false); });
  }

  /* ---------- Paso 3: causas ---------- */
  const sumCausas = () => state.causas.reduce((s, c) => s + c.cantidad, 0);

  function renderCausas() {
    $('#tablaCausas').html(state.causas.map((c) =>
      `<tr><td>${esc(c.causa)}</td><td>${c.dias}</td><td>${c.cantidad}</td><td></td></tr>`).join(''));
    $('#causaTotal').text(sumCausas());
    $('#causaMeta').text(state.tallos);
  }

  function guardaCausa() {
    const causa = $('#causa').val();
    const dias = $('#dias').val();
    const cantidad = parseInt($('#cantidad').val(), 10) || 0;
    if (!causa || dias === '' || cantidad < 1) { showError('Complete todos los campos: causa, días y cantidad de tallos.'); return; }
    const restantes = state.tallos - sumCausas();
    if (cantidad > restantes) { showError('No puede superar el total de tallos del florero (' + state.tallos + '). Puede registrar como máximo ' + restantes + ' tallo(s) más.'); return; }
    setBusy(true);
    $.ajax({ url: url('ajax/fv_addCauses.php'), type: 'POST', dataType: 'json', data: { fv_id: state.fvId, causa: causa, dias: dias, cantidad: cantidad } })
      .done(function (r) {
        if (!r.ok) { showError(r.message || 'No se pudo guardar la causa.'); return; }
        showError('');
        state.causas.push({ causa: causa, dias: parseInt(dias, 10), cantidad: cantidad });
        renderCausas();
        $('#causa').val('').trigger('change.select2');
        $('#dias, #cantidad').val('');
      })
      .fail(function () { showError('Error de comunicación con el servidor.'); })
      .always(function () { setBusy(false); });
  }

  function finalizar() {
    if (sumCausas() !== state.tallos) {
      showError('El total de tallos en causas (' + sumCausas() + ') debe ser igual al total de tallos del florero (' + state.tallos + ').');
      return;
    }
    bootstrap.Modal.getOrCreateInstance(document.getElementById('fvModal')).hide();
    if (window.showAppToast) window.showAppToast('Florero registrado correctamente', 'success', 'Floreros');
    readRecordsFV();
  }

  /* ---------- Inicialización ---------- */
  $(function () {
    readRecordsFV();

    loadSelect($('#tipo'), 'ajax/fv_fetchKinds.php', 'Seleccione tipo');
    loadSelect($('#origen'), 'ajax/fv_fetchOrigen.php', 'Seleccione origen');
    loadSelect($('#flor'), 'ajax/fv_fetchProductos.php', 'Seleccione producto');
    loadSelect($('#causa'), 'ajax/fv_fetchCauses.php', 'Seleccione causa');
    $.getJSON(url('ajax/fv_fetchEvalGrid.php')).done(function (items) {
      state.evalItems = Array.isArray(items) ? items : [];
      buildEvalGrid();
      renderEvaluaciones();
    });
    initSelect2($('#variedad'), 'Seleccione variedad');

    $('#flor').on('change', function () {
      const v = this.value;
      $('#variedad').html('<option value=""></option>');
      if (!v) { $('#variedad').val('').trigger('change.select2'); return; }
      loadSelect($('#variedad'), 'ajax/fetchVarieties.php', 'Seleccione variedad', { get_option: v });
    });

    $('#evalGrid').on('change', '.btn-check', function () {
      setEval(+$(this).closest('.fv-eval-card').data('idx'), +this.value);
    });

    // Paso 2: las teclas 1/2/3 califican el primer ítem pendiente; Enter continúa
    $(document).on('keydown', function (e) {
      if (state.step !== 2 || !$modal().hasClass('show') || e.ctrlKey || e.altKey || e.metaKey) return;
      if ($(e.target).is('input[type=text], input[type=number], textarea, select')) return;
      const n = parseInt(e.key, 10);
      if (n >= 1 && n <= 9) {
        const idx = firstPending();
        if (idx >= 0) { e.preventDefault(); setEval(idx, n); }
      } else if (e.key === 'Enter' && !state.busy) {
        e.preventDefault(); guardaEvaluaciones();
      }
    });

    $('#grupo').on('change', function () {
      if (!this.checked) $('#gdescripcion').val('');
      else $('#gdescripcion').val('Se agrupará con el florero registrado anteriormente.');
    });

    $('#fvNext').on('click', function () {
      if (state.busy) return;
      if (state.step === 1) return guardaDatos();
      if (state.step === 2) return guardaEvaluaciones();
    });
    $('#fvPrev').on('click', function () { if (!state.busy && state.step > 1) goTo(state.step - 1); });
    $('#fvFinish').on('click', function () { if (!state.busy) finalizar(); });
    $('#guardaCausa').on('click', guardaCausa);

    $modal().on('show.bs.modal', resetForm);
  });
})();

/* ---------- Listado (usado por el HTML devuelto por FVreadRecord.php) ---------- */
function readRecordsFV() {
  $.get('ajax/FVreadRecord.php', {}, function (data) {
    $('#records_content_fv').html(data);
  });
}

function DeleteFV(id) {
  if (confirm('¿Está seguro, realmente desea eliminar el registro?')) {
    $.post('ajax/FVdeleteDetails.php', { id: id }, function () { readRecordsFV(); });
  }
}
