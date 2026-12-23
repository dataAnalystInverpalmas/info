/**
 * Reporte: Aporte por Pico vs Demanda (fuente: `compara_pto_proy_real`).
 *
 * Estructura de cada fila (decodificada desde tuplas compactas del servidor):
 *   s: semana (aass yyww)
 *   t: tipo ('PT', 'proyección', 'tika', 'AJ', 'IN', 'RE', 'demanda')
 *   l: flor ('CLA', 'CM0', ...)
 *   c: color ('ROSADO', 'BLANCO', ...)
 *   v: variedad
 *   f: finca ('001', '002', '000')
 *   b: bloque ('16', ...)
 *   o: cosecha código ('AB2715', ...)
 *   g: ncosecha agrupada ('ABR27', ...)
 *   p: pico efectivo (en tika: edad < 40 => 1, edad >= 40 => 2; demás tipos: pico físico)
 *   pStr: String(p) precalculado para filtros rápidos
 *   e: edad (entero o null)
 *   n: tallos (float)
 *   m: matas (float)
 *
 * Regla clave de negocio para `demanda`:
 *   La demanda (`t === 'demanda'`) no tiene pico (`p=0`), edad (`null`), bloque (`''`) ni cosecha (`''`),
 *   y su finca es `'000'`. Para que siempre sirva como referencia al evaluar qué variedad aporta en
 *   Pico 1 o Pico 2 (o en cierta edad/finca/bloque/cosecha), los filtros de:
 *     - pico, edad_min, edad_max, finca, bloque, cosecha, ncosecha y tipo
 *   NO excluyen los registros de `demanda` en la serie de referencia. La demanda de referencia se filtra
 *   únicamente por: Semana (o foco de semana), Flor (`l`), Color (`c`) y Variedad (`v`).
 *
 * Carga optimizada:
 *   Por defecto se cargan desde el servidor únicamente los tipos `RE` y `demanda`.
 *   Si el usuario agrega otros tipos en Filtros -> Tipo (o vacía el filtro para ver todos),
 *   se consulta automáticamente al servidor solo cuando faltan tipos por cargar en memoria.
 */
var ComparaPtoProyReal = (function () {
    'use strict';

    var DIMS = {
        tipo: 't',
        pico: 'pStr',
        flor: 'l',
        color: 'c',
        variedad: 'v',
        finca: 'f',
        bloque: 'b',
        ncosecha: 'g',
        cosecha: 'o',
        semana: 's'
    };

    var DIM_LABEL = {
        tipo: 'Tipo',
        pico: 'Pico',
        flor: 'Flor',
        color: 'Color',
        variedad: 'Variedad',
        finca: 'Finca',
        bloque: 'Bloque',
        ncosecha: 'NCosecha',
        cosecha: 'Cosecha',
        semana: 'Semana'
    };

    var FILTROS_SELECT = {
        tipo: '#pprFTipo',
        pico: '#pprFPico',
        flor: '#pprFFlor',
        color: '#pprFColor',
        variedad: '#pprFVariedad',
        finca: '#pprFFinca',
        bloque: '#pprFBloque',
        ncosecha: '#pprFNcosecha',
        cosecha: '#pprFCosecha'
    };

    var FILTER_KEYS = ['tipo', 'pico', 'flor', 'color', 'variedad', 'finca', 'bloque', 'ncosecha', 'cosecha'];
    var CASCADE_KEYS = ['pico', 'flor', 'color', 'variedad', 'finca', 'bloque', 'ncosecha', 'cosecha'];
    var DEMAND_FILTER_KEYS = ['flor', 'color', 'variedad'];

    var TIPO_COLORS = {
        'demanda': '#dc2626',
        'PT': '#00796B',
        'tika': '#2563eb',
        'proyección': '#9333ea',
        'AJ': '#f97316',
        'IN': '#0891b2',
        'RE': '#15803d'
    };

    var PICO_COLORS = {
        '1': '#16a34a',
        '2': '#2563eb',
        '3': '#9333ea',
        '0': '#64748b'
    };

    var PALETA = ['#00796B', '#2563eb', '#f97316', '#9333ea', '#0891b2', '#ca8a04', '#db2777', '#4d7c0f', '#475569', '#dc2626'];

    // Formateadores cacheados (evitan instanciar Intl en cada celda/comparación)
    var numFormatter = (typeof Intl !== 'undefined' && Intl.NumberFormat)
        ? new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 })
        : null;
    var pctFormatter = (typeof Intl !== 'undefined' && Intl.NumberFormat)
        ? new Intl.NumberFormat('es-CO', { maximumFractionDigits: 1 })
        : null;
    var naturalCollator = (typeof Intl !== 'undefined' && Intl.Collator)
        ? new Intl.Collator('es', { numeric: true })
        : null;

    var rows = [];
    var rowsOferta = [];
    var rowsDemanda = [];
    var semanasDisponibles = [];

    var tiposCatalogo = [];
    var tiposDefault = ['RE', 'demanda'];
    var loadedTipos = null; // null => todos los tipos cargados; objeto {tipo: true} => subconjunto cargado
    var loadedRange = '';
    var currentXhr = null;

    var F = {
        tipo: [],
        pico: [],
        flor: [],
        color: [],
        variedad: [],
        finca: [],
        bloque: [],
        ncosecha: [],
        cosecha: []
    };
    var FMap = {};
    var activeFilterKeys = [];

    var edadMin = null;
    var edadMax = null;

    var serieDim = 'tipo';
    var tipoGrafico = 'line';
    var topN = 12;
    var incluirDemandaLine = true;
    var edadModo = 'pico';
    var tipoFoco = 'RE';
    var focoSemana = null;
    var focoEdad = null;
    var hidden = {};

    var busquedaAporte = '';
    var busquedaDetalle = '';
    var detallePag = 0;
    var DETALLE_TAM = 100;

    var chartSemanal = null;
    var chartEdad = null;
    var suprimir = false;
    var colorCache = {};
    var colorCount = 0;
    var tablas = {};
    var sorts = {};
    var defaults = { desde: '', hasta: '' };
    var renderCtx = null;

    // ---------- Utilidades ----------
    var ESC_MAP = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
    function esc(v) {
        if (v === null || v === undefined) return '';
        var s = String(v);
        if (s.indexOf('&') === -1 && s.indexOf('<') === -1 && s.indexOf('>') === -1 && s.indexOf('"') === -1 && s.indexOf("'") === -1) {
            return s;
        }
        return s.replace(/[&<>"']/g, function (c) { return ESC_MAP[c]; });
    }

    function fmt(n) {
        n = Number(n);
        if (!isFinite(n)) return '';
        return numFormatter ? numFormatter.format(n) : n.toLocaleString('es-CO', { maximumFractionDigits: 0 });
    }

    function pct(n) {
        if (n === null || !isFinite(n)) return '—';
        return (pctFormatter ? pctFormatter.format(n) : n.toLocaleString('es-CO', { maximumFractionDigits: 1 })) + '%';
    }

    function natural(a, b) {
        var sa = (a === null || a === undefined) ? '' : String(a);
        var sb = (b === null || b === undefined) ? '' : String(b);
        return naturalCollator ? naturalCollator.compare(sa, sb) : sa.localeCompare(sb, 'es', { numeric: true });
    }

    function debounce(fn, wait) {
        var timer = null;
        return function () {
            var ctx = this, args = arguments;
            if (timer) clearTimeout(timer);
            timer = setTimeout(function () {
                timer = null;
                fn.apply(ctx, args);
            }, wait);
        };
    }

    function picoLabel(p) {
        var s = String(p);
        if (s === '1') return 'Pico 1';
        if (s === '2') return 'Pico 2';
        if (s === '3') return 'Pico 3';
        return 'Pico 0 / Sin pico';
    }

    function colorFor(dim, name) {
        var sName = String(name);
        if (sName === 'Otros') return '#94a3b8';
        if (sName === 'demanda' || sName === 'Demanda (Ref.)') return '#dc2626';
        if (dim === 'tipo' && TIPO_COLORS[sName]) return TIPO_COLORS[sName];
        if (dim === 'pico') {
            var numP = sName.replace(/[^0-9]/g, '');
            if (PICO_COLORS[numP]) return PICO_COLORS[numP];
        }
        var k = dim + '|' + sName;
        if (!colorCache[k]) {
            var i = colorCount++;
            colorCache[k] = i < PALETA.length ? PALETA[i] : 'hsl(' + Math.round((i * 137.508) % 360) + ',62%,45%)';
        }
        return colorCache[k];
    }

    function alpha(c, a) {
        if (c.charAt(0) === '#') {
            var n = parseInt(c.slice(1), 16);
            return 'rgba(' + (n >> 16) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + a + ')';
        }
        return c.replace('hsl(', 'hsla(').replace(')', ',' + a + ')');
    }

    // ---------- Indexación de filtros activos ----------
    function syncFilterMaps() {
        FMap = {};
        activeFilterKeys = [];
        for (var i = 0; i < FILTER_KEYS.length; i++) {
            var k = FILTER_KEYS[i];
            var arr = F[k];
            if (arr && arr.length) {
                var map = Object.create(null);
                for (var j = 0; j < arr.length; j++) {
                    map[arr[j]] = true;
                }
                FMap[k] = map;
                activeFilterKeys.push(k);
            }
        }
    }

    function necesitaRecargarTipos() {
        var rangoActual = ($('#pprSemanaDesde').val() || '') + '|' + ($('#pprSemanaHasta').val() || '');
        if (loadedRange && rangoActual !== loadedRange) {
            return true;
        }
        if (loadedTipos === null) {
            return false; // Todos los tipos ya están en memoria
        }
        if (!F.tipo.length) {
            return true; // Usuario vació Tipo => necesita cargar todos los tipos
        }
        for (var i = 0; i < F.tipo.length; i++) {
            if (!loadedTipos[F.tipo[i]]) {
                return true;
            }
        }
        return false;
    }

    // ---------- Filtrado Oferta vs Demanda de Referencia ----------
    function filtrarOferta(excluir, opts) {
        opts = opts || {};
        var useFocoSem = !!(opts.focoSemana && focoSemana !== null);
        var useFocoEdad = !!(opts.focoEdad && focoEdad !== null);
        var checkEdad = (excluir !== 'edad') && (edadMin !== null || edadMax !== null || useFocoEdad);

        var keys = [];
        for (var i = 0; i < activeFilterKeys.length; i++) {
            var k = activeFilterKeys[i];
            if (k !== excluir) keys.push(k);
        }
        var nKeys = keys.length;
        var out = [];

        for (var idx = 0, len = rowsOferta.length; idx < len; idx++) {
            var r = rowsOferta[idx];
            if (useFocoSem && r.s !== focoSemana) continue;
            if (checkEdad) {
                if (edadMin !== null && (r.e === null || r.e < edadMin)) continue;
                if (edadMax !== null && (r.e === null || r.e > edadMax)) continue;
                if (useFocoEdad && r.e !== focoEdad) continue;
            }
            var ok = true;
            for (var j = 0; j < nKeys; j++) {
                var fk = keys[j];
                if (!FMap[fk][r[DIMS[fk]]]) {
                    ok = false;
                    break;
                }
            }
            if (ok) out.push(r);
        }
        return out;
    }

    function filtrarDemandaRef(excluir, opts) {
        opts = opts || {};
        var useFocoSem = !!(opts.focoSemana && focoSemana !== null);
        var fFlor = (excluir !== 'flor') ? FMap.flor : null;
        var fColor = (excluir !== 'color') ? FMap.color : null;
        var fVar = (excluir !== 'variedad') ? FMap.variedad : null;
        var out = [];

        for (var idx = 0, len = rowsDemanda.length; idx < len; idx++) {
            var r = rowsDemanda[idx];
            if (useFocoSem && r.s !== focoSemana) continue;
            if (fFlor && !fFlor[r.l]) continue;
            if (fColor && !fColor[r.c]) continue;
            if (fVar && !fVar[r.v]) continue;
            out.push(r);
        }
        return out;
    }

    // ---------- Opciones en cascada en UNA sola pasada ----------
    function calcularOpcionesCascada() {
        var sets = {};
        for (var i = 0; i < CASCADE_KEYS.length; i++) {
            sets[CASCADE_KEYS[i]] = Object.create(null);
        }
        var tiposEnOferta = Object.create(null);

        var nAct = activeFilterKeys.length;
        var hasEdad = (edadMin !== null || edadMax !== null);

        // 1 pasada sobre rowsOferta
        for (var idx = 0, len = rowsOferta.length; idx < len; idx++) {
            var r = rowsOferta[idx];
            if (hasEdad) {
                if (edadMin !== null && (r.e === null || r.e < edadMin)) continue;
                if (edadMax !== null && (r.e === null || r.e > edadMax)) continue;
            }
            var failCount = 0;
            var failedKey = null;
            for (var j = 0; j < nAct; j++) {
                var fk = activeFilterKeys[j];
                if (!FMap[fk][r[DIMS[fk]]]) {
                    failCount++;
                    failedKey = fk;
                    if (failCount > 1) break;
                }
            }
            if (failCount === 0) {
                if (r.t !== '') tiposEnOferta[r.t] = true;
                for (var c = 0; c < CASCADE_KEYS.length; c++) {
                    var ck = CASCADE_KEYS[c];
                    var val = r[DIMS[ck]];
                    if (val !== '') sets[ck][val] = true;
                }
            } else if (failCount === 1) {
                if (failedKey === 'tipo') {
                    if (r.t !== '') tiposEnOferta[r.t] = true;
                } else {
                    var fval = r[DIMS[failedKey]];
                    if (fval !== '') sets[failedKey][fval] = true;
                }
            }
        }

        // 1 pasada sobre rowsDemanda (aporta opciones para flor, color, variedad)
        var dAct = [];
        for (var d = 0; d < DEMAND_FILTER_KEYS.length; d++) {
            if (FMap[DEMAND_FILTER_KEYS[d]]) dAct.push(DEMAND_FILTER_KEYS[d]);
        }
        var nDAct = dAct.length;

        for (var di = 0, dlen = rowsDemanda.length; di < dlen; di++) {
            var rd = rowsDemanda[di];
            var dfail = 0;
            var dfailedKey = null;
            for (var dj = 0; dj < nDAct; dj++) {
                var dfk = dAct[dj];
                if (!FMap[dfk][rd[DIMS[dfk]]]) {
                    dfail++;
                    dfailedKey = dfk;
                    if (dfail > 1) break;
                }
            }
            if (dfail === 0) {
                if (rd.l !== '') sets.flor[rd.l] = true;
                if (rd.c !== '') sets.color[rd.c] = true;
                if (rd.v !== '') sets.variedad[rd.v] = true;
            } else if (dfail === 1) {
                var dv = rd[DIMS[dfailedKey]];
                if (dv !== '') sets[dfailedKey][dv] = true;
            }
        }

        return { sets: sets, tiposEnOferta: tiposEnOferta };
    }

    function poblarSelect($select, valores, seleccionados, labelFn) {
        var el = $select[0];
        if (!el) return;
        var selMap = Object.create(null);
        for (var i = 0; i < seleccionados.length; i++) {
            selMap[seleccionados[i]] = true;
        }
        var frag = document.createDocumentFragment();
        for (var j = 0; j < valores.length; j++) {
            var v = valores[j];
            var lbl = labelFn ? labelFn(v) : v;
            frag.appendChild(new Option(lbl, v, false, !!selMap[v]));
        }
        el.innerHTML = '';
        el.appendChild(frag);
    }

    function actualizarOpciones() {
        syncFilterMaps();

        // Depurar selecciones en cascada (sin podar F.tipo para mantener el catálogo completo siempre accesible)
        var calc = null;
        for (var pasada = 0; pasada < 2; pasada++) {
            calc = calcularOpcionesCascada();
            var cambio = false;
            for (var i = 0; i < CASCADE_KEYS.length; i++) {
                var k = CASCADE_KEYS[i];
                if (!F[k].length) continue;
                var setK = calc.sets[k];
                var nuevo = [];
                for (var j = 0; j < F[k].length; j++) {
                    if (setK[F[k][j]]) nuevo.push(F[k][j]);
                }
                if (nuevo.length !== F[k].length) {
                    F[k] = nuevo;
                    cambio = true;
                }
            }
            if (!cambio) break;
            syncFilterMaps();
        }

        suprimir = true;

        // 1. Tipo: siempre mostrar el catálogo completo para que el usuario pueda añadir cualquier escenario
        var tiposOptsSet = Object.create(null);
        var tiposOpts = [];
        for (var ti = 0; ti < tiposCatalogo.length; ti++) {
            var tc = tiposCatalogo[ti];
            if (!tiposOptsSet[tc]) {
                tiposOptsSet[tc] = true;
                tiposOpts.push(tc);
            }
        }
        Object.keys(calc.tiposEnOferta).forEach(function (t) {
            if (!tiposOptsSet[t]) {
                tiposOptsSet[t] = true;
                tiposOpts.push(t);
            }
        });
        if (rowsDemanda.length && !tiposOptsSet['demanda']) {
            tiposOpts.push('demanda');
        }
        poblarSelect($(FILTROS_SELECT.tipo), tiposOpts, F.tipo);
        $(FILTROS_SELECT.tipo).trigger('change.select2');

        // 2. Resto de filtros en cascada
        for (var ci = 0; ci < CASCADE_KEYS.length; ci++) {
            var ck = CASCADE_KEYS[ci];
            var vals = Object.keys(calc.sets[ck]).sort(natural);
            poblarSelect(
                $(FILTROS_SELECT[ck]),
                vals,
                F[ck],
                ck === 'pico' ? function (v) { return v + ' (' + picoLabel(v) + ')'; } : null
            );
            $(FILTROS_SELECT[ck]).trigger('change.select2');
        }

        // 3. Selector de Semana Foco
        var $focoSel = $('#pprSemanaFocoSelect');
        var focoEl = $focoSel[0];
        if (focoEl) {
            var fragSem = document.createDocumentFragment();
            fragSem.appendChild(new Option('Todas las del rango (' + semanasDisponibles.length + ')', ''));
            for (var si = 0; si < semanasDisponibles.length; si++) {
                var sw = semanasDisponibles[si];
                fragSem.appendChild(new Option('Semana ' + sw, sw, false, focoSemana === sw));
            }
            focoEl.innerHTML = '';
            focoEl.appendChild(fragSem);
        }

        // 4. Selector de Tipo Foco (para evaluar vs Demanda)
        var tiposOferta = Object.keys(calc.tiposEnOferta).sort(natural);
        if (F.tipo.length) {
            var tiposFiltrados = F.tipo.filter(function (t) { return t !== 'demanda'; });
            if (tiposFiltrados.length) {
                tiposOferta = tiposFiltrados;
            }
        }
        if (tiposOferta.indexOf(tipoFoco) === -1) {
            if (tiposOferta.indexOf('RE') !== -1) tipoFoco = 'RE';
            else if (tiposOferta.indexOf('PT') !== -1) tipoFoco = 'PT';
            else tipoFoco = tiposOferta[0] || 'RE';
        }
        var $tf = $('#pprTipoFoco');
        poblarSelect($tf, tiposOferta, [tipoFoco]);

        suprimir = false;
        actualizarContadorBadge();
    }

    function leerFiltros() {
        for (var i = 0; i < FILTER_KEYS.length; i++) {
            var k = FILTER_KEYS[i];
            F[k] = ($(FILTROS_SELECT[k]).val() || []).map(String);
        }
        var eMinStr = $('#pprEdadMin').val();
        var eMaxStr = $('#pprEdadMax').val();
        edadMin = (eMinStr !== '' && eMinStr !== null && !isNaN(Number(eMinStr))) ? Number(eMinStr) : null;
        edadMax = (eMaxStr !== '' && eMaxStr !== null && !isNaN(Number(eMaxStr))) ? Number(eMaxStr) : null;
        syncFilterMaps();
    }

    function actualizarContadorBadge() {
        var count = 0;
        for (var i = 0; i < FILTER_KEYS.length; i++) {
            if (F[FILTER_KEYS[i]].length) count++;
        }
        if (edadMin !== null) count++;
        if (edadMax !== null) count++;
        var $badge = $('.filtros-badge');
        if (count > 0) {
            $badge.text(count).removeClass('d-none');
        } else {
            $badge.text('0').addClass('d-none');
        }
    }

    function onFiltro() {
        if (suprimir) return;
        leerFiltros();
        detallePag = 0;
        if (necesitaRecargarTipos()) {
            cargar();
            return;
        }
        actualizarOpciones();
        render();
    }

    var onFiltroDebounced = debounce(onFiltro, 160);

    // ---------- Decodificación y Carga desde servidor ----------
    function decodificarFilas(resp) {
        var rawRows = (resp && resp.rows) || [];
        var isTuples = (resp && resp.format === 'tuples');
        var len = rawRows.length;

        rows = new Array(len);
        rowsOferta = [];
        rowsDemanda = [];
        var semSet = Object.create(null);

        for (var i = 0; i < len; i++) {
            var item = rawRows[i];
            var obj;
            if (isTuples) {
                var pVal = Number(item[9] || 0);
                obj = {
                    s: String(item[0]),
                    t: String(item[1]),
                    l: String(item[2]),
                    c: String(item[3]),
                    v: String(item[4]),
                    f: String(item[5]),
                    b: String(item[6]),
                    o: String(item[7]),
                    g: String(item[8]),
                    p: pVal,
                    pStr: String(pVal),
                    e: item[10] !== null && item[10] !== undefined ? Number(item[10]) : null,
                    n: Number(item[11] || 0),
                    m: Number(item[12] || 0)
                };
            } else {
                var pObj = Number(item.p || 0);
                obj = {
                    s: String(item.s),
                    t: String(item.t),
                    l: String(item.l),
                    c: String(item.c),
                    v: String(item.v),
                    f: String(item.f),
                    b: String(item.b),
                    o: String(item.o),
                    g: String(item.g),
                    p: pObj,
                    pStr: String(pObj),
                    e: item.e !== null && item.e !== undefined ? Number(item.e) : null,
                    n: Number(item.n || 0),
                    m: Number(item.m || 0)
                };
            }
            rows[i] = obj;
            semSet[obj.s] = true;
            if (obj.t === 'demanda') {
                rowsDemanda.push(obj);
            } else {
                rowsOferta.push(obj);
            }
        }
        semanasDisponibles = Object.keys(semSet).sort(natural);
    }

    function cargar() {
        if (currentXhr && currentXhr.readyState !== 4) {
            currentXhr.abort();
        }

        leerFiltros();
        var semDesde = $('#pprSemanaDesde').val() || '';
        var semHasta = $('#pprSemanaHasta').val() || '';

        var reqData = {
            semana_desde: semDesde,
            semana_hasta: semHasta
        };

        var labelTipos;
        if (F.tipo.length > 0) {
            reqData.tipos = F.tipo;
            labelTipos = F.tipo.join(', ');
        } else {
            reqData.tipos_all = '1';
            labelTipos = 'Todos los tipos';
        }

        setEstado('muted', 'Consultando ' + labelTipos + '...');
        $('#pprMainCol').addClass('ppr-loading');
        var t0 = performance.now ? performance.now() : Date.now();

        currentXhr = $.ajax({
            url: window.PPR_CONFIG.endpoint,
            method: 'GET',
            dataType: 'json',
            data: reqData
        }).done(function (resp) {
            if (!resp || resp.ok !== true) {
                rows = [];
                rowsOferta = [];
                rowsDemanda = [];
                semanasDisponibles = [];
                setEstado('warning', (resp && resp.message) || 'No se pudo cargar la información.');
            } else {
                decodificarFilas(resp);
                loadedRange = String(resp.semana_desde) + '|' + String(resp.semana_hasta);
                if (resp.tipos_cargados === null || resp.tipos_cargados === undefined) {
                    loadedTipos = null;
                } else {
                    loadedTipos = Object.create(null);
                    for (var i = 0; i < resp.tipos_cargados.length; i++) {
                        loadedTipos[String(resp.tipos_cargados[i])] = true;
                    }
                }
                var dtSec = (((performance.now ? performance.now() : Date.now()) - t0) / 1000).toFixed(2);
                var tiposTxt = loadedTipos === null ? 'Todos los tipos' : Object.keys(loadedTipos).join(', ');
                setEstado(
                    'muted',
                    fmt(rows.length) + ' grupos cargados en ' + dtSec + 's · Semanas ' + esc(resp.semana_desde) + '–' + esc(resp.semana_hasta) + ' · Tipos: ' + tiposTxt
                );
            }

            if (focoSemana !== null && semanasDisponibles.indexOf(focoSemana) === -1) {
                focoSemana = null;
            }
            detallePag = 0;
            actualizarOpciones();
            render();
        }).fail(function (jqXHR, textStatus) {
            if (textStatus === 'abort') return;
            setEstado('danger', 'Error al conectar con el servidor.');
        }).always(function () {
            $('#pprMainCol').removeClass('ppr-loading');
        });
    }

    function setEstado(tipo, texto) {
        $('#pprEstado')
            .attr('class', 'small text-' + (tipo === 'danger' ? 'danger' : tipo === 'warning' ? 'warning' : 'muted'))
            .text(texto);
    }

    // ---------- Contexto compartido para evitar refiltrados redundantes ----------
    function construirContexto() {
        var ofertaAll = filtrarOferta(null, { focoEdad: true });
        var ofertaFoco = (focoSemana === null)
            ? ofertaAll
            : ofertaAll.filter(function (r) { return r.s === focoSemana; });
        var ofertaSinEdadFoco = (focoEdad === null)
            ? ofertaFoco
            : filtrarOferta(null, { focoSemana: true });
        var ofertaAllTiposFoco = F.tipo.length
            ? filtrarOferta('tipo', { focoSemana: true, focoEdad: true })
            : ofertaFoco;
        var demandaAll = filtrarDemandaRef(null);
        var demandaFoco = (focoSemana === null)
            ? demandaAll
            : demandaAll.filter(function (r) { return r.s === focoSemana; });

        return {
            ofertaAll: ofertaAll,
            ofertaFoco: ofertaFoco,
            ofertaSinEdadFoco: ofertaSinEdadFoco,
            ofertaAllTiposFoco: ofertaAllTiposFoco,
            demandaAll: demandaAll,
            demandaFoco: demandaFoco
        };
    }

    // ---------- Render General ----------
    function render() {
        renderCtx = construirContexto();
        renderChips();
        renderKpis(renderCtx);
        renderChartSemanal(renderCtx);
        renderAportePorPico(renderCtx);
        renderChartEdad(renderCtx);
        renderResumenTipos(renderCtx);
        renderPivot(renderCtx);
        renderDetalle(renderCtx);
    }

    function renderChips() {
        var html = '';
        if (focoSemana !== null) {
            html += '<span class="ppr-chip me-1" id="pprChipSemana" title="Quitar foco de semana">Semana foco: ' + esc(focoSemana) + '<span class="material-icons">close</span></span>';
        }
        if (focoEdad !== null) {
            html += '<span class="ppr-chip me-1" id="pprChipEdad" title="Quitar foco de edad">Edad foco: ' + esc(focoEdad) + ' sem<span class="material-icons">close</span></span>';
        }
        $('#pprChips').html(html);
    }

    // ---------- KPIs ----------
    function renderKpis(ctx) {
        ctx = ctx || renderCtx || construirContexto();
        var oferta = ctx.ofertaFoco;
        var demanda = ctx.demandaFoco;

        var totalDemanda = 0;
        for (var di = 0; di < demanda.length; di++) totalDemanda += demanda[di].n;

        var totalTipoFoco = 0, p1Foco = 0, p2Foco = 0, pOtrosFoco = 0;
        for (var i = 0; i < oferta.length; i++) {
            var r = oferta[i];
            if (r.t !== tipoFoco) continue;
            totalTipoFoco += r.n;
            if (r.p === 1) p1Foco += r.n;
            else if (r.p === 2) p2Foco += r.n;
            else pOtrosFoco += r.n;
        }

        var diffFoco = totalTipoFoco - totalDemanda;
        var cobPct = totalDemanda > 0 ? (totalTipoFoco / totalDemanda) * 100 : null;
        var scopeLabel = focoSemana ? ('Semana ' + focoSemana) : 'Rango activo';

        var html = '';
        // 1. Demanda Referencia
        html += kpi(
            'Demanda (Referencia)',
            fmt(totalDemanda),
            scopeLabel + ' · Sin filtro de pico/edad',
            '#dc2626',
            '',
            false,
            false
        );

        // 2. Tipo Foco Total vs Demanda
        html += kpi(
            'Total ' + esc(tipoFoco),
            fmt(totalTipoFoco),
            (cobPct !== null ? ('Cobertura: ' + pct(cobPct) + ' (' + (diffFoco >= 0 ? '+' : '') + fmt(diffFoco) + ')') : 'Tallos en filtro'),
            colorFor('tipo', tipoFoco),
            '',
            false,
            false
        );

        // 3. Aporte Pico 1 del Tipo Foco
        var pctP1Dem = totalDemanda > 0 ? pct((p1Foco / totalDemanda) * 100) + ' de demanda' : '';
        var pctP1Tot = totalTipoFoco > 0 ? pct((p1Foco / totalTipoFoco) * 100) + ' de ' + esc(tipoFoco) : '';
        html += kpi(
            esc(tipoFoco) + ' · Pico 1',
            fmt(p1Foco),
            [pctP1Tot, pctP1Dem].filter(Boolean).join(' · ') || 'Tallos Pico 1',
            PICO_COLORS['1'],
            'data-pico="1"',
            true,
            F.pico.length > 0 && !FMap.pico['1']
        );

        // 4. Aporte Pico 2 del Tipo Foco
        var pctP2Dem = totalDemanda > 0 ? pct((p2Foco / totalDemanda) * 100) + ' de demanda' : '';
        var pctP2Tot = totalTipoFoco > 0 ? pct((p2Foco / totalTipoFoco) * 100) + ' de ' + esc(tipoFoco) : '';
        html += kpi(
            esc(tipoFoco) + ' · Pico 2',
            fmt(p2Foco),
            [pctP2Tot, pctP2Dem].filter(Boolean).join(' · ') || 'Tallos Pico 2',
            PICO_COLORS['2'],
            'data-pico="2"',
            true,
            F.pico.length > 0 && !FMap.pico['2']
        );

        // 5. Tarjetas rápidas por cada Tipo disponible en la oferta cargada
        var porTipo = Object.create(null);
        var allTipos = ctx.ofertaAllTiposFoco;
        for (var ti = 0; ti < allTipos.length; ti++) {
            var rt = allTipos[ti];
            porTipo[rt.t] = (porTipo[rt.t] || 0) + rt.n;
        }

        Object.keys(porTipo).sort(natural).forEach(function (t) {
            if (t === tipoFoco) return;
            var val = porTipo[t];
            var cob = totalDemanda > 0 ? pct((val / totalDemanda) * 100) + ' vs Dem.' : 'Tallos';
            var activo = (F.tipo.length === 0 || !!(FMap.tipo && FMap.tipo[t]));
            html += kpi(
                'Tipo · ' + esc(t),
                fmt(val),
                cob + ' (clic para evaluar)',
                colorFor('tipo', t),
                'data-tipo-foco="' + esc(t) + '"',
                true,
                !activo
            );
        });

        $('#pprKpis').html(html);
    }

    function kpi(label, value, help, color, attrs, clickable, off) {
        return '<div class="ppr-kpi ' + (clickable ? 'ppr-clickable ' : '') + (off ? 'ppr-off' : '') + '" style="border-left-color:' + color + '" ' + (attrs || '') + '>' +
            '<div class="ppr-kpi-label">' + label + '</div>' +
            '<div class="ppr-kpi-value">' + value + '</div>' +
            '<div class="ppr-kpi-help">' + help + '</div>' +
            '</div>';
    }

    // ---------- Plugins Chart.js ----------
    var pluginFondo = {
        beforeDraw: function (ch) {
            var c = ch.chart.ctx;
            c.save();
            c.globalCompositeOperation = 'destination-over';
            c.fillStyle = '#fff';
            c.fillRect(0, 0, ch.chart.width, ch.chart.height);
            c.restore();
        }
    };

    var pluginFocoSemana = {
        afterDraw: function (ch) {
            if (focoSemana === null) return;
            var idx = ch.data.labels.indexOf(focoSemana);
            var scale = ch.scales['x-axis-0'];
            if (idx < 0 || !scale) return;
            var x = scale.getPixelForValue(null, idx);
            var area = ch.chartArea;
            var c = ch.chart.ctx;
            c.save();
            c.strokeStyle = '#f97316';
            c.lineWidth = 2.5;
            c.setLineDash([5, 4]);
            c.beginPath();
            c.moveTo(x, area.top);
            c.lineTo(x, area.bottom);
            c.stroke();
            c.restore();
        }
    };

    // ---------- BLOQUE A: Gráfico de Evolución Semanal ----------
    function renderChartSemanal(ctx) {
        ctx = ctx || renderCtx || construirContexto();
        var rsOferta = ctx.ofertaAll;
        var filterByTipoFoco = (serieDim !== 'tipo' && !F.tipo.length);
        var rsDemanda = ctx.demandaAll;

        var xsSet = Object.create(null);
        var mapa = Object.create(null);
        var dimProp = DIMS[serieDim];

        for (var i = 0; i < rsOferta.length; i++) {
            var r = rsOferta[i];
            if (filterByTipoFoco && r.t !== tipoFoco) continue;
            var x = r.s;
            xsSet[x] = true;
            var key = serieDim === 'pico' ? picoLabel(r.p) : (r[dimProp] || 'Sin dato');
            var s = mapa[key];
            if (!s) {
                s = mapa[key] = { name: key, byX: Object.create(null), total: 0 };
            }
            s.byX[x] = (s.byX[x] || 0) + r.n;
            s.total += r.n;
        }

        var demByX = Object.create(null);
        var totalDem = 0;
        for (var di = 0; di < rsDemanda.length; di++) {
            var rd = rsDemanda[di];
            xsSet[rd.s] = true;
            demByX[rd.s] = (demByX[rd.s] || 0) + rd.n;
            totalDem += rd.n;
        }

        var xs = Object.keys(xsSet).sort(natural);
        var series = Object.keys(mapa).map(function (k) { return mapa[k]; }).sort(function (a, b) { return b.total - a.total; });

        if (topN > 0 && series.length > topN) {
            var otros = { name: 'Otros', byX: Object.create(null), total: 0 };
            for (var si = topN; si < series.length; si++) {
                var sx = series[si];
                otros.total += sx.total;
                var bxKeys = Object.keys(sx.byX);
                for (var bi = 0; bi < bxKeys.length; bi++) {
                    var xk = bxKeys[bi];
                    otros.byX[xk] = (otros.byX[xk] || 0) + sx.byX[xk];
                }
            }
            series = series.slice(0, topN).concat([otros]);
        }

        var stack = tipoGrafico === 'stack';
        var esBarra = tipoGrafico === 'bar' || stack;

        var subTipo = serieDim === 'tipo' ? 'Tipos activos' : ('Tipo ' + tipoFoco + ' por ' + DIM_LABEL[serieDim]);
        $('#pprChartTitle').text('Evolución semanal de tallos · ' + subTipo + (incluirDemandaLine ? ' vs Demanda de referencia' : ''));

        var datasets = series.map(function (s) {
            var color = colorFor(serieDim, s.name);
            var data = xs.map(function (x) { return Math.round(s.byX[x] || 0); });
            var ds = {
                label: s.name,
                data: data,
                hidden: !!hidden[s.name],
                borderColor: color,
                backgroundColor: esBarra ? alpha(color, 0.82) : color
            };
            if (!esBarra) {
                ds.fill = false;
                ds.tension = 0.22;
                ds.pointRadius = 2.5;
                ds.pointHoverRadius = 5;
                ds.borderWidth = 2.2;
            } else if (stack) {
                ds.stack = 'oferta';
            }
            return ds;
        });

        if (incluirDemandaLine && totalDem > 0) {
            datasets.unshift({
                type: 'line',
                label: 'Demanda (Ref.)',
                data: xs.map(function (x) { return Math.round(demByX[x] || 0); }),
                hidden: !!hidden['Demanda (Ref.)'],
                borderColor: '#dc2626',
                backgroundColor: 'rgba(220, 38, 38, 0.08)',
                borderWidth: 2.8,
                borderDash: [6, 4],
                pointRadius: 3,
                pointHoverRadius: 6,
                fill: false,
                tension: 0.15
            });
        }

        if (chartSemanal) chartSemanal.destroy();
        chartSemanal = new Chart(document.getElementById('pprChartSemanal'), {
            type: esBarra ? 'bar' : 'line',
            data: { labels: xs, datasets: datasets },
            plugins: [pluginFondo, pluginFocoSemana],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 180 },
                hover: { mode: 'index', intersect: false },
                legend: {
                    position: 'bottom',
                    onClick: function (e, item) {
                        var n = datasets[item.datasetIndex].label;
                        hidden[n] = !hidden[n];
                        renderChartSemanal();
                        renderPivot();
                    }
                },
                tooltips: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function (ti, d) {
                            return ' ' + d.datasets[ti.datasetIndex].label + ': ' + fmt(ti.yLabel);
                        }
                    }
                },
                onClick: function (evt) {
                    var els = chartSemanal.getElementsAtXAxis(evt);
                    if (!els.length) return;
                    setFocoSemana(chartSemanal.data.labels[els[0]._index]);
                },
                scales: {
                    xAxes: [{
                        stacked: stack,
                        scaleLabel: { display: true, labelString: 'Semana (aass)' }
                    }],
                    yAxes: [{
                        stacked: stack,
                        ticks: { beginAtZero: true, callback: function (v) { return fmt(v); } },
                        scaleLabel: { display: true, labelString: 'Tallos' }
                    }]
                }
            }
        });
    }

    function setFocoSemana(sem) {
        var val = (sem === '' || sem === null) ? null : String(sem);
        focoSemana = (focoSemana === val) ? null : val;
        suprimir = true;
        $('#pprSemanaFocoSelect').val(focoSemana || '');
        suprimir = false;
        detallePag = 0;
        render();
    }

    function setFocoEdad(ed) {
        var val = (ed === '' || ed === null || ed === undefined) ? null : Number(ed);
        focoEdad = (focoEdad === val) ? null : val;
        detallePag = 0;
        render();
    }

    // ---------- BLOQUE B: Matriz de Aporte por Variedad / Dimensión en Pico 1 y Pico 2 vs Demanda ----------
    function renderAportePorPico(ctx) {
        ctx = ctx || renderCtx || construirContexto();
        var dim = $('#pprDimAporte').val() || 'variedad';
        var dimProp = DIMS[dim];
        var rsOferta = ctx.ofertaFoco;
        var rsDemanda = ctx.demandaFoco;

        var scopeText = focoSemana ? ('Semana ' + focoSemana) : ('Rango ' + ($('#pprSemanaDesde').val() || '') + '–' + ($('#pprSemanaHasta').val() || ''));
        $('#pprAporteTitle').text('Aporte por ' + DIM_LABEL[dim] + ' en Pico 1 y Pico 2 vs Demanda · Tipo: ' + tipoFoco + ' (' + scopeText + ')');

        var mapa = Object.create(null);
        function ensureItem(key, flor, color) {
            var it = mapa[key];
            if (!it) {
                it = mapa[key] = {
                    _key: key,
                    flor: flor || '',
                    color: color || '',
                    p1: 0,
                    p2: 0,
                    p3: 0,
                    p0: 0,
                    total_oferta: 0,
                    matas: 0,
                    demanda: 0,
                    e1_min: null, e1_max: null,
                    e2_min: null, e2_max: null,
                    cosechasSet: Object.create(null)
                };
            }
            return it;
        }

        for (var i = 0; i < rsOferta.length; i++) {
            var r = rsOferta[i];
            if (r.t !== tipoFoco) continue;
            var k = r[dimProp] || 'Sin dato';
            var item = ensureItem(k, r.l, r.c);
            if (!item.flor && r.l) item.flor = r.l;
            if (!item.color && r.c) item.color = r.c;

            if (r.p === 1) {
                item.p1 += r.n;
                if (r.e !== null) {
                    if (item.e1_min === null || r.e < item.e1_min) item.e1_min = r.e;
                    if (item.e1_max === null || r.e > item.e1_max) item.e1_max = r.e;
                }
            } else if (r.p === 2) {
                item.p2 += r.n;
                if (r.e !== null) {
                    if (item.e2_min === null || r.e < item.e2_min) item.e2_min = r.e;
                    if (item.e2_max === null || r.e > item.e2_max) item.e2_max = r.e;
                }
            } else if (r.p === 3) {
                item.p3 += r.n;
            } else {
                item.p0 += r.n;
            }

            item.total_oferta += r.n;
            item.matas += r.m;
            if (r.g) item.cosechasSet[r.g] = true;
            else if (r.o) item.cosechasSet[r.o] = true;
        }

        var dimEnDemanda = (dim === 'variedad' || dim === 'color' || dim === 'flor' || dim === 'semana');
        var totalDemandaGlobal = 0;
        for (var di = 0; di < rsDemanda.length; di++) {
            var rd = rsDemanda[di];
            totalDemandaGlobal += rd.n;
            if (!dimEnDemanda) continue;
            var dk = rd[dimProp] || 'Sin dato';
            var dItem = ensureItem(dk, rd.l, rd.c);
            dItem.demanda += rd.n;
        }

        var keys = Object.keys(mapa);
        var lista = [];
        var q = busquedaAporte ? busquedaAporte.toLowerCase() : '';

        for (var li = 0; li < keys.length; li++) {
            var it = mapa[keys[li]];
            it.edad_p1 = it.e1_min !== null ? (it.e1_min === it.e1_max ? (it.e1_min + ' sem') : (it.e1_min + '–' + it.e1_max + ' sem')) : '—';
            it.edad_p2 = it.e2_min !== null ? (it.e2_min === it.e2_max ? (it.e2_min + ' sem') : (it.e2_min + '–' + it.e2_max + ' sem')) : '—';
            var cosList = Object.keys(it.cosechasSet).sort(natural);
            it.cosechas = cosList.length > 3 ? (cosList.slice(0, 3).join(', ') + ' (+' + (cosList.length - 3) + ')') : (cosList.join(', ') || '—');
            it.pct_p1 = it.total_oferta > 0 ? (it.p1 / it.total_oferta) * 100 : null;
            it.pct_p2 = it.total_oferta > 0 ? (it.p2 / it.total_oferta) * 100 : null;
            it.diff = dimEnDemanda ? (it.total_oferta - it.demanda) : null;
            it.cobertura = (dimEnDemanda && it.demanda > 0) ? (it.total_oferta / it.demanda) * 100 : null;

            if (q && (it._key + ' ' + it.flor + ' ' + it.color + ' ' + it.cosechas).toLowerCase().indexOf(q) === -1) {
                continue;
            }
            lista.push(it);
        }

        var totP1 = 0, totP2 = 0, totP3 = 0, totP0 = 0, totOf = 0, totDem = 0;
        for (var ti = 0; ti < lista.length; ti++) {
            var it2 = lista[ti];
            totP1 += it2.p1;
            totP2 += it2.p2;
            totP3 += it2.p3;
            totP0 += it2.p0;
            totOf += it2.total_oferta;
            totDem += it2.demanda;
        }
        if (!dimEnDemanda) {
            totDem = totalDemandaGlobal;
        }

        var cols = [
            { key: '_key', title: DIM_LABEL[dim], sticky: true }
        ];
        if (dim === 'variedad') {
            cols.push({ key: 'flor', title: 'Flor' });
            cols.push({ key: 'color', title: 'Color' });
        }
        cols.push(
            { key: 'p1', title: 'Pico 1 (Tallos)', num: true },
            { key: 'edad_p1', title: 'Edad P1' },
            { key: 'p2', title: 'Pico 2 (Tallos)', num: true },
            { key: 'edad_p2', title: 'Edad P2' }
        );
        if (totP3 > 0) cols.push({ key: 'p3', title: 'Pico 3', num: true });
        if (totP0 > 0) cols.push({ key: 'p0', title: 'Pico 0 / Otros', num: true });

        cols.push(
            { key: 'pct_p1', title: '% P1', num: true, pct: true },
            { key: 'pct_p2', title: '% P2', num: true, pct: true },
            { key: 'total_oferta', title: 'Total ' + tipoFoco, num: true, total: true },
            { key: 'demanda', title: 'Demanda (Ref.)', num: true, demanda: true },
            { key: 'diff', title: 'Δ (' + tipoFoco + ' − Dem.)', num: true, signed: true },
            { key: 'cobertura', title: 'Cobertura %', num: true, pct: true },
            { key: 'cosechas', title: 'Cosechas' }
        );

        var footer = {
            _key: 'Total (' + lista.length + ')',
            flor: '',
            color: '',
            p1: totP1,
            edad_p1: '',
            p2: totP2,
            edad_p2: '',
            p3: totP3,
            p0: totP0,
            pct_p1: totOf > 0 ? (totP1 / totOf) * 100 : null,
            pct_p2: totOf > 0 ? (totP2 / totOf) * 100 : null,
            total_oferta: totOf,
            demanda: totDem,
            diff: totOf - totDem,
            cobertura: totDem > 0 ? (totOf / totDem) * 100 : null,
            cosechas: ''
        };

        if (!sorts.pprTblAporte) {
            sorts.pprTblAporte = { key: 'total_oferta', desc: true };
        }

        renderTabla('pprTblAporte', cols, lista, {
            footer: footer,
            rowClass: function () { return 'ppr-row-click'; },
            onRow: function (r) {
                if (FILTROS_SELECT[dim]) {
                    F[dim] = (F[dim].length === 1 && F[dim][0] === r._key) ? [] : [r._key];
                    actualizarOpciones();
                    render();
                } else if (dim === 'semana') {
                    setFocoSemana(r._key);
                }
            }
        });
    }

    // ---------- BLOQUE C1: Gráfico por Edad ----------
    function renderChartEdad(ctx) {
        ctx = ctx || renderCtx || construirContexto();
        var rs = ctx.ofertaSinEdadFoco;
        var porPico = (edadModo === 'pico');

        var edadesSet = Object.create(null);
        var seriesMap = Object.create(null);

        for (var i = 0; i < rs.length; i++) {
            var r = rs[i];
            if (porPico && r.t !== tipoFoco) continue;
            if (r.e === null || r.e < 0 || r.e > 130) continue;
            var ed = r.e;
            edadesSet[ed] = true;
            var sKey = porPico ? picoLabel(r.p) : r.t;
            var s = seriesMap[sKey];
            if (!s) {
                s = seriesMap[sKey] = { name: sKey, byE: Object.create(null), total: 0 };
            }
            s.byE[ed] = (s.byE[ed] || 0) + r.n;
            s.total += r.n;
        }

        var edades = Object.keys(edadesSet).map(Number).sort(function (a, b) { return a - b; });
        var series = Object.keys(seriesMap).map(function (k) { return seriesMap[k]; }).sort(function (a, b) { return natural(a.name, b.name); });

        var scopeText = focoSemana ? ('Semana ' + focoSemana) : 'Rango activo';
        $('#pprEdadChartTitle').text('Curva de aporte por Edad (semanas) · ' + (porPico ? ('Picos de ' + tipoFoco) : 'Por Tipo') + ' (' + scopeText + ')');

        var datasets = series.map(function (s) {
            var col = colorFor(edadModo, s.name);
            return {
                label: s.name,
                data: edades.map(function (e) { return Math.round(s.byE[e] || 0); }),
                backgroundColor: alpha(col, 0.8),
                borderColor: col,
                borderWidth: 1
            };
        });

        if (chartEdad) chartEdad.destroy();
        chartEdad = new Chart(document.getElementById('pprChartEdad'), {
            type: 'bar',
            data: { labels: edades.map(String), datasets: datasets },
            plugins: [pluginFondo],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 180 },
                legend: { position: 'bottom' },
                tooltips: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        title: function (items) { return items.length ? ('Edad: ' + items[0].xLabel + ' semanas') : ''; },
                        label: function (ti, d) { return ' ' + d.datasets[ti.datasetIndex].label + ': ' + fmt(ti.yLabel) + ' tallos'; }
                    }
                },
                onClick: function (evt) {
                    var els = chartEdad.getElementsAtXAxis(evt);
                    if (!els.length) return;
                    var edClicked = Number(chartEdad.data.labels[els[0]._index]);
                    setFocoEdad(edClicked);
                },
                scales: {
                    xAxes: [{
                        stacked: porPico,
                        scaleLabel: { display: true, labelString: 'Edad (semanas)' }
                    }],
                    yAxes: [{
                        stacked: porPico,
                        ticks: { beginAtZero: true, callback: function (v) { return fmt(v); } },
                        scaleLabel: { display: true, labelString: 'Tallos' }
                    }]
                }
            }
        });
    }

    // ---------- BLOQUE C2: Tabla Comparativa Todos los Tipos vs Demanda ----------
    function renderResumenTipos(ctx) {
        ctx = ctx || renderCtx || construirContexto();
        var rsOferta = ctx.ofertaAllTiposFoco;
        var rsDemanda = ctx.demandaFoco;

        var totalDemanda = 0;
        for (var di = 0; di < rsDemanda.length; di++) totalDemanda += rsDemanda[di].n;

        var mapa = Object.create(null);
        for (var i = 0; i < rsOferta.length; i++) {
            var r = rsOferta[i];
            var item = mapa[r.t];
            if (!item) {
                item = mapa[r.t] = {
                    tipo: r.t,
                    p1: 0,
                    p2: 0,
                    p_otros: 0,
                    total: 0,
                    matas: 0
                };
            }
            if (r.p === 1) item.p1 += r.n;
            else if (r.p === 2) item.p2 += r.n;
            else item.p_otros += r.n;
            item.total += r.n;
            item.matas += r.m;
        }

        var data = Object.keys(mapa).map(function (t) {
            var it = mapa[t];
            it.demanda = totalDemanda;
            it.diff = it.total - totalDemanda;
            it.cobertura = totalDemanda > 0 ? (it.total / totalDemanda) * 100 : null;
            return it;
        });

        var cols = [
            { key: 'tipo', title: 'Tipo', sticky: true, dot: function (r) { return colorFor('tipo', r.tipo); } },
            { key: 'p1', title: 'Pico 1', num: true },
            { key: 'p2', title: 'Pico 2', num: true },
            { key: 'p_otros', title: 'Pico 0/3', num: true },
            { key: 'total', title: 'Total Tallos', num: true, total: true },
            { key: 'demanda', title: 'Demanda (Ref.)', num: true, demanda: true },
            { key: 'diff', title: 'Δ vs Demanda', num: true, signed: true },
            { key: 'cobertura', title: 'Cobertura %', num: true, pct: true }
        ];

        if (!sorts.pprTblTipos) {
            sorts.pprTblTipos = { key: 'total', desc: true };
        }

        renderTabla('pprTblTipos', cols, data, {
            rowClass: function (r) { return 'ppr-row-click' + (r.tipo === tipoFoco ? ' table-active fw-bold' : ''); },
            onRow: function (r) {
                tipoFoco = r.tipo;
                $('#pprTipoFoco').val(tipoFoco);
                render();
            }
        });
    }

    // ---------- Pivote Semanal ----------
    function renderPivot(ctx) {
        ctx = ctx || renderCtx || construirContexto();
        var rsOferta = ctx.ofertaAll;
        var filterByTipoFoco = (serieDim !== 'tipo' && !F.tipo.length);
        var rsDemanda = ctx.demandaAll;

        var xsSet = Object.create(null);
        var mapa = Object.create(null);
        var dimProp = DIMS[serieDim];

        for (var i = 0; i < rsOferta.length; i++) {
            var r = rsOferta[i];
            if (filterByTipoFoco && r.t !== tipoFoco) continue;
            xsSet[r.s] = true;
            var k = serieDim === 'pico' ? picoLabel(r.p) : (r[dimProp] || 'Sin dato');
            var s = mapa[k];
            if (!s) {
                s = mapa[k] = { name: k, byX: Object.create(null), total: 0, isDem: false };
            }
            s.byX[r.s] = (s.byX[r.s] || 0) + r.n;
            s.total += r.n;
        }

        var demRow = { name: 'Demanda (Ref.)', byX: Object.create(null), total: 0, isDem: true };
        for (var di = 0; di < rsDemanda.length; di++) {
            var rd = rsDemanda[di];
            xsSet[rd.s] = true;
            demRow.byX[rd.s] = (demRow.byX[rd.s] || 0) + rd.n;
            demRow.total += rd.n;
        }

        var xs = Object.keys(xsSet).sort(natural);
        var series = Object.keys(mapa).map(function (k) { return mapa[k]; }).sort(function (a, b) { return b.total - a.total; });

        $('#pprPivotTitle').text('Pivote semanal por ' + DIM_LABEL[serieDim].toLowerCase() + ' vs Demanda');

        var max = 0, totalesX = Object.create(null), totalGeneral = 0;
        for (var si = 0; si < series.length; si++) {
            var sr = series[si];
            for (var xi = 0; xi < xs.length; xi++) {
                var xk = xs[xi];
                var v = sr.byX[xk] || 0;
                if (v > max) max = v;
                totalesX[xk] = (totalesX[xk] || 0) + v;
            }
            totalGeneral += sr.total;
        }

        var cols = [
            { key: '_name', title: DIM_LABEL[serieDim], sticky: true, dot: function (r) { return colorFor(serieDim, r._name); } }
        ];
        for (var cj = 0; cj < xs.length; cj++) {
            cols.push({ key: 'x_' + xs[cj], title: xs[cj], num: true });
        }
        cols.push({ key: '_total', title: 'Total', num: true, total: true });

        var allSeries = demRow.total > 0 ? [demRow].concat(series) : series;
        var data = allSeries.map(function (s) {
            var o = { _name: s.name, _total: s.total, _isDem: s.isDem };
            for (var j = 0; j < xs.length; j++) {
                var xw = xs[j];
                o['x_' + xw] = s.byX[xw] || 0;
            }
            return o;
        });

        var footer = { _name: 'Total Oferta', _total: totalGeneral };
        for (var fj = 0; fj < xs.length; fj++) {
            footer['x_' + xs[fj]] = totalesX[xs[fj]] || 0;
        }

        renderTabla('pprTblPivot', cols, data, {
            footer: footer,
            focoCol: focoSemana !== null ? 'x_' + focoSemana : null,
            rowClass: function (r) {
                return 'ppr-row-click' + (hidden[r._name] ? ' ppr-row-hidden' : '') + (r._isDem ? ' table-warning fw-bold' : '');
            },
            cellStyle: function (c, r) {
                if (c.total || !max || r._isDem) return '';
                var v = r[c.key];
                return v ? 'background:' + alpha('#00796B', Math.min(0.5, (v / max) * 0.5)) : '';
            },
            onRow: function (r) {
                hidden[r._name] = !hidden[r._name];
                renderChartSemanal();
                renderPivot();
            }
        });
    }

    // ---------- Detalle ----------
    var DETALLE_COLS = [
        { key: 's', title: 'Semana' },
        { key: 't', title: 'Tipo', dot: function (r) { return colorFor('tipo', r.t); } },
        { key: 'p', title: 'Pico', badgePico: true },
        { key: 'e', title: 'Edad (sem)', num: true },
        { key: 'l', title: 'Flor' },
        { key: 'c', title: 'Color' },
        { key: 'v', title: 'Variedad' },
        { key: 'f', title: 'Finca' },
        { key: 'b', title: 'Bloque' },
        { key: 'g', title: 'NCosecha' },
        { key: 'o', title: 'Cosecha' },
        { key: 'm', title: 'Matas', num: true },
        { key: 'n', title: 'Tallos', num: true, total: true }
    ];

    function renderDetalle(ctx, soloPagina) {
        if (soloPagina && tablas.pprTblDetalle) {
            var cached = tablas.pprTblDetalle;
            var totalLen = cached.rows.length;
            var maxP = Math.max(0, Math.ceil(totalLen / DETALLE_TAM) - 1);
            if (detallePag > maxP) detallePag = maxP;
            var dDesde = detallePag * DETALLE_TAM;
            renderTabla('pprTblDetalle', cached.cols, cached.rows, {
                footer: cached.footer,
                paginar: { desde: dDesde, hasta: dDesde + DETALLE_TAM },
                yaOrdenado: true
            });
            actualizarDetalleInfo(totalLen, dDesde);
            return;
        }

        ctx = ctx || renderCtx || construirContexto();
        var rsOferta = ctx.ofertaFoco;
        var rsDemanda = ctx.demandaFoco;

        var rs;
        var totalTallos = 0, totalMatas = 0;

        if (busquedaDetalle) {
            var q = busquedaDetalle.toLowerCase();
            rs = [];
            for (var i = 0; i < rsOferta.length; i++) {
                var ro = rsOferta[i];
                if ((ro.s + ' ' + ro.t + ' ' + ro.l + ' ' + ro.c + ' ' + ro.v + ' ' + ro.f + ' ' + ro.b + ' ' + ro.g + ' ' + ro.o + ' ' + (ro.e !== null ? ro.e : '')).toLowerCase().indexOf(q) !== -1) {
                    rs.push(ro);
                    totalTallos += ro.n;
                    totalMatas += ro.m;
                }
            }
            for (var j = 0; j < rsDemanda.length; j++) {
                var rd = rsDemanda[j];
                if ((rd.s + ' ' + rd.t + ' ' + rd.l + ' ' + rd.c + ' ' + rd.v + ' ' + rd.f).toLowerCase().indexOf(q) !== -1) {
                    rs.push(rd);
                }
            }
        } else {
            for (var k = 0; k < rsOferta.length; k++) {
                totalTallos += rsOferta[k].n;
                totalMatas += rsOferta[k].m;
            }
            rs = rsOferta.concat(rsDemanda);
        }

        var maxPag = Math.max(0, Math.ceil(rs.length / DETALLE_TAM) - 1);
        if (detallePag > maxPag) detallePag = maxPag;

        if (!sorts.pprTblDetalle) {
            sorts.pprTblDetalle = { key: 'n', desc: true };
        }

        var desde = detallePag * DETALLE_TAM;
        renderTabla('pprTblDetalle', DETALLE_COLS, rs, {
            footer: { s: 'Total Oferta (excl. Demanda)', m: totalMatas, n: totalTallos },
            paginar: { desde: desde, hasta: desde + DETALLE_TAM }
        });

        actualizarDetalleInfo(rs.length, desde);
    }

    function actualizarDetalleInfo(totalLen, desde) {
        $('#pprDetalleInfo').text(
            totalLen
                ? ('Mostrando ' + fmt(Math.min(totalLen, desde + 1)) + '–' + fmt(Math.min(totalLen, desde + DETALLE_TAM)) + ' de ' + fmt(totalLen) + ' registros')
                : 'Sin registros'
        );
    }

    // ---------- Renderizador Genérico de Tablas ----------
    function renderTabla(id, cols, data, opts) {
        opts = opts || {};
        var st = sorts[id];
        var lista = opts.yaOrdenado ? data : data.slice();

        if (st && !opts.yaOrdenado) {
            var sortKey = st.key;
            var sortDesc = st.desc;
            var esNumCol = false;
            for (var ci = 0; ci < cols.length; ci++) {
                if (cols[ci].key === sortKey) {
                    esNumCol = !!cols[ci].num;
                    break;
                }
            }
            lista.sort(function (a, b) {
                if (a._isDem && !b._isDem) return -1;
                if (!a._isDem && b._isDem) return 1;
                var va = a[sortKey], vb = b[sortKey], r;
                if (esNumCol || typeof va === 'number' || typeof vb === 'number') {
                    r = (va === null || va === undefined ? -Infinity : va) - (vb === null || vb === undefined ? -Infinity : vb);
                } else {
                    r = natural(va, vb);
                }
                return sortDesc ? -r : r;
            });
        }

        tablas[id] = { cols: cols, rows: lista, footer: opts.footer };

        var parts = ['<thead><tr>'];
        for (var hi = 0; hi < cols.length; hi++) {
            var ch = cols[hi];
            var cls = (ch.sticky ? 'ppr-sticky ' : '') +
                (ch.num ? 'text-end ' : '') +
                (ch.total ? 'ppr-total ' : '') +
                (ch.demanda ? 'ppr-demanda ' : '') +
                (st && st.key === ch.key ? 'ppr-sorted ' + (st.desc ? 'ppr-desc' : '') : '');
            parts.push('<th class="', cls, '" data-key="', esc(ch.key), '">', esc(ch.title), '</th>');
        }
        parts.push('</tr></thead><tbody>');

        var pag = opts.paginar;
        var inicio = pag ? pag.desde : 0;
        var fin = pag ? Math.min(lista.length, pag.hasta) : lista.length;

        for (var i = inicio; i < fin; i++) {
            var r = lista[i];
            var rc = opts.rowClass ? opts.rowClass(r) : '';
            parts.push('<tr class="', esc(rc), '" data-i="', i, '">');
            for (var j = 0; j < cols.length; j++) {
                var c = cols[j];
                var v = r[c.key];
                var txt = '';
                var cCls = (c.sticky ? 'ppr-sticky ' : '') +
                    (c.num ? 'text-end ' : '') +
                    (c.total ? 'ppr-total ' : '') +
                    (c.demanda ? 'ppr-demanda ' : '');
                var style = '';

                if (c.badgePico) {
                    var pVal = Number(v || 0);
                    txt = '<span class="ppr-badge-pico ppr-pico-' + pVal + '">' + esc(picoLabel(pVal)) + '</span>';
                } else if (c.num) {
                    if (v === null || v === undefined || v === '') {
                        txt = '—';
                    } else if (c.pct) {
                        txt = (c.signed && v > 0 ? '+' : '') + pct(v);
                    } else {
                        txt = (c.signed && v > 0 ? '+' : '') + fmt(v);
                    }
                    if (c.signed && v !== null && v !== undefined) {
                        cCls += v > 0 ? 'ppr-pos ' : v < 0 ? 'ppr-neg ' : '';
                    }
                    if (opts.cellStyle) {
                        style = opts.cellStyle(c, r) || '';
                    }
                } else {
                    txt = (v === null || v === undefined || v === '') ? '—' : esc(v);
                    if (c.dot) {
                        txt = '<span class="ppr-dot" style="background:' + c.dot(r) + '"></span>' + txt;
                    }
                }
                if (opts.focoCol && opts.focoCol === c.key) {
                    cCls += 'ppr-focus ';
                }
                parts.push('<td class="', cCls, '"', style ? (' style="' + style + '"') : '', '>', txt, '</td>');
            }
            parts.push('</tr>');
        }

        if (!lista.length) {
            parts.push('<tr><td colspan="', cols.length, '" class="text-center text-muted py-3">Sin datos para los filtros seleccionados</td></tr>');
        }
        parts.push('</tbody>');

        if (opts.footer) {
            parts.push('<tfoot><tr>');
            for (var fi = 0; fi < cols.length; fi++) {
                var cf = cols[fi];
                var fv = opts.footer[cf.key], ftxt = '';
                if (cf.num && fv !== null && fv !== undefined && fv !== '') {
                    ftxt = cf.pct ? (cf.signed && fv > 0 ? '+' : '') + pct(fv) : (cf.signed && fv > 0 ? '+' : '') + fmt(fv);
                } else if (fv !== undefined && fv !== null) {
                    ftxt = esc(fv);
                }
                parts.push('<td class="', (cf.sticky ? 'ppr-sticky ' : ''), (cf.num ? 'text-end ' : ''), (cf.demanda ? 'ppr-demanda ' : ''), '">', ftxt, '</td>');
            }
            parts.push('</tr></tfoot>');
        }

        var $t = $('#' + id);
        if ($t[0]) {
            $t[0].innerHTML = parts.join('');
        }
        $t.data('onRow', opts.onRow || null);
    }

    // ---------- Exportación CSV ----------
    function exportarCsv(id, nombre) {
        var t = tablas[id];
        if (!t) return;
        var linea = function (vals) {
            return vals.map(function (v) {
                return '"' + String(v === null || v === undefined ? '' : v).replace(/"/g, '""') + '"';
            }).join(';');
        };
        var out = [linea(t.cols.map(function (c) { return c.title; }))];
        t.rows.forEach(function (r) {
            out.push(linea(t.cols.map(function (c) {
                var v = r[c.key];
                return typeof v === 'number' ? String(Math.round(v * 100) / 100).replace('.', ',') : v;
            })));
        });
        var blob = new Blob(['\ufeff' + out.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = nombre + '.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }

    // ---------- Inicialización y Eventos ----------
    function segmento(id, cb) {
        $(id + ' button').on('click', function () {
            $(id + ' button').removeClass('active');
            $(this).addClass('active');
            cb($(this).data('v'));
        });
    }

    function limpiar() {
        suprimir = true;
        for (var i = 0; i < FILTER_KEYS.length; i++) {
            var k = FILTER_KEYS[i];
            F[k] = (k === 'tipo') ? tiposDefault.slice() : [];
            $(FILTROS_SELECT[k]).val(F[k]).trigger('change.select2');
        }
        edadMin = null;
        edadMax = null;
        focoSemana = null;
        focoEdad = null;
        tipoFoco = tiposDefault.indexOf('RE') !== -1 ? 'RE' : (tiposDefault[0] || 'RE');
        hidden = {};
        busquedaAporte = '';
        busquedaDetalle = '';
        $('#pprEdadMin, #pprEdadMax, #pprBuscarAporte, #pprBuscarDetalle').val('');
        $('#pprSemanaDesde').val(defaults.desde).trigger('change.select2');
        $('#pprSemanaHasta').val(defaults.hasta).trigger('change.select2');
        suprimir = false;
        syncFilterMaps();
        cargar();
    }

    function init() {
        var cfg = window.PPR_CONFIG || {};
        if (Array.isArray(cfg.tiposCatalogo)) {
            tiposCatalogo = cfg.tiposCatalogo.map(String);
        }
        if (Array.isArray(cfg.tiposDefault) && cfg.tiposDefault.length) {
            tiposDefault = cfg.tiposDefault.map(String);
        }

        // Inicializar Select2
        $('.ppr-ms').select2({
            width: '100%',
            placeholder: 'Todos',
            allowClear: true,
            dropdownParent: $('#pprFiltros')
        });
        $('.ppr-single').select2({
            width: '100%',
            dropdownParent: $('#pprFiltros')
        });

        defaults.desde = $('#pprSemanaDesde').val() || '';
        defaults.hasta = $('#pprSemanaHasta').val() || '';

        // Asegurar filtro por defecto (RE y demanda) seleccionado en Tipo
        suprimir = true;
        var valInicialTipo = ($(FILTROS_SELECT.tipo).val() || []).map(String);
        if (!valInicialTipo.length && tiposDefault.length) {
            poblarSelect($(FILTROS_SELECT.tipo), tiposCatalogo.length ? tiposCatalogo : tiposDefault, tiposDefault);
            $(FILTROS_SELECT.tipo).trigger('change.select2');
        }
        suprimir = false;
        leerFiltros();

        if (F.tipo.indexOf('RE') !== -1) {
            tipoFoco = 'RE';
        }

        $('.ppr-ms').on('change', onFiltro);
        $('#pprEdadMin, #pprEdadMax').on('change', onFiltro).on('input', onFiltroDebounced);
        $('#pprBtnCargar').on('click', cargar);
        $('#pprBtnLimpiar').on('click', limpiar);

        $('#pprSemanaFocoSelect').on('change', function () {
            if (suprimir) return;
            focoSemana = this.value ? String(this.value) : null;
            detallePag = 0;
            render();
        });

        $('#pprTipoFoco').on('change', function () {
            if (suprimir) return;
            tipoFoco = String(this.value || 'RE');
            render();
        });

        segmento('#pprSegSerie', function (v) {
            serieDim = v;
            renderChartSemanal();
            renderPivot();
        });
        segmento('#pprSegGraf', function (v) {
            tipoGrafico = v;
            renderChartSemanal();
        });
        segmento('#pprSegEdadModo', function (v) {
            edadModo = v;
            renderChartEdad();
        });

        $('#pprTopN').on('change', function () {
            topN = parseInt(this.value, 10);
            renderChartSemanal();
        });
        $('#pprIncluirDemandaLine').on('change', function () {
            incluirDemandaLine = this.checked;
            renderChartSemanal();
        });

        $('#pprDimAporte').on('change', function () {
            delete sorts.pprTblAporte;
            renderAportePorPico();
        });
        $('#pprBuscarAporte').on('input', debounce(function () {
            busquedaAporte = this.value.trim();
            renderAportePorPico();
        }, 150));
        $('#pprBuscarDetalle').on('input', debounce(function () {
            busquedaDetalle = this.value.trim();
            detallePag = 0;
            renderDetalle();
        }, 150));

        $('#pprPrev').on('click', function () {
            if (detallePag > 0) {
                detallePag--;
                renderDetalle(null, true);
            }
        });
        $('#pprNext').on('click', function () {
            detallePag++;
            renderDetalle(null, true);
        });

        $('#pprBtnPng').on('click', function () {
            var a = document.createElement('a');
            a.href = document.getElementById('pprChartSemanal').toDataURL('image/png');
            a.download = 'aporte_pico_vs_demanda.png';
            a.click();
        });

        $('#pprCsvAporte').on('click', function () { exportarCsv('pprTblAporte', 'aporte_por_pico_vs_demanda'); });
        $('#pprCsvTipos').on('click', function () { exportarCsv('pprTblTipos', 'resumen_tipos_vs_demanda'); });
        $('#pprCsvPivot').on('click', function () { exportarCsv('pprTblPivot', 'pivote_semanal_pico_demanda'); });
        $('#pprCsvDetalle').on('click', function () { exportarCsv('pprTblDetalle', 'detalle_compara_pto_proy_real'); });

        // Ordenar tablas al hacer clic en encabezados
        $(document).on('click', '.ppr-tbl thead th', function () {
            var $tbl = $(this).closest('table');
            var id = $tbl.attr('id');
            var key = String($(this).data('key') || '');

            if (id === 'pprTblPivot' && key.indexOf('x_') === 0) {
                setFocoSemana(key.slice(2));
                return;
            }

            var s = sorts[id];
            sorts[id] = {
                key: key,
                desc: s && s.key === key ? !s.desc : (key !== '_key' && key !== '_name' && key !== 's' && key !== 'tipo')
            };

            if (id === 'pprTblAporte') renderAportePorPico();
            else if (id === 'pprTblTipos') renderResumenTipos();
            else if (id === 'pprTblPivot') renderPivot();
            else if (id === 'pprTblDetalle') { detallePag = 0; renderDetalle(); }
        });

        // Clic en fila de tabla
        $(document).on('click', '.ppr-tbl tbody tr[data-i]', function () {
            var $t = $(this).closest('table');
            var fn = $t.data('onRow');
            var t = tablas[$t.attr('id')];
            if (fn && t) {
                fn(t.rows[$(this).data('i')]);
            }
        });

        // Quitar chips de foco
        $(document).on('click', '#pprChipSemana', function () { setFocoSemana(null); });
        $(document).on('click', '#pprChipEdad', function () { setFocoEdad(null); });

        // Clic en tarjetas KPI de Pico o Tipo
        $(document).on('click', '.ppr-kpi[data-pico]', function () {
            var p = String($(this).data('pico'));
            F.pico = (F.pico.length === 1 && F.pico[0] === p) ? [] : [p];
            actualizarOpciones();
            render();
        });
        $(document).on('click', '.ppr-kpi[data-tipo-foco]', function () {
            var t = String($(this).data('tipo-foco'));
            tipoFoco = t;
            $('#pprTipoFoco').val(tipoFoco);
            render();
        });

        cargar();
    }

    return { init: init };
})();

document.addEventListener('DOMContentLoaded', ComparaPtoProyReal.init);
