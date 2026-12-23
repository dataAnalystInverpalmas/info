const DemandaTika = (function () {
    let chartResumen = null;
    let agrupar = 'mercado';
    let ultimoPayload = null;
    let actualizandoFiltros = false;
    let defaultSemanaDesde = '';
    let defaultSemanaHasta = '';
    let defaultGrupo = window.DTK_DEFAULT_GRUPO || '';

    // Estado de sincronización entre "Evolución semanal de demanda" y "Resumen por Flor y Color"
    let resumenVistaModo = 'agrupador_fc'; // 'agrupador_fc' | 'flor_color' | 'agrupador'
    let resumenSeriesActivas = new Set();
    let ultimoAgrupadorResumen = '';

    const AGRUPADOR_TITULOS = {
        mercado: 'Mercado',
        submercado: 'Submercado',
        color: 'Color',
        flor: 'Flor',
        flor_color: 'Flor y Color',
        grupo_demanda: 'Grupo de demanda'
    };

    // Catálogo en memoria
    let catalogoGrupos = Array.isArray(window.DTK_INITIAL_CATALOG) ? window.DTK_INITIAL_CATALOG : [];
    let archivosRed = Array.isArray(window.DTK_INITIAL_RED) ? window.DTK_INITIAL_RED : [];

    // Estado del comparador
    let chartComparar = null;
    let cmpModo = 'grupos'; // 'grupos' | 'multi_anio'
    let cmpNivel = 'item';  // 'item' | 'flor_color' | 'semana' | 'submercado'
    let cmpPayload = null;
    let multiPayload = null;
    let cmpOrden = { campo: null, asc: true };
    let cmpXhr = null;

    const PALETA = ['#2563eb', '#16a34a', '#f97316', '#9333ea', '#dc2626', '#0891b2', '#ca8a04', '#db2777', '#4f46e5', '#0d9488'];

    const SELECTS_FILTRO = {
        anio_catalogo: { id: '#dtkFiltroAnioCat', opciones: 'aniosCatalogo' },
        periodo_catalogo: { id: '#dtkFiltroPeriodoCat', opciones: 'periodosCatalogo' },
        flor: { id: '#dtkFiltroFlor', opciones: 'flores' },
        color: { id: '#dtkFiltroColor', opciones: 'colores' },
        mercado: { id: '#dtkFiltroMercado', opciones: 'mercados' },
        submercado: { id: '#dtkFiltroSubmercado', opciones: 'submercados' },
        grupo_demanda: { id: '#dtkFiltroGrupo', opciones: 'gruposDemanda' },
        item: { id: '#dtkFiltroItem', opciones: 'items' }
    };

    const SELECTS_SEMANA = {
        semana_desde: { id: '#dtkFiltroSemanaDesde' },
        semana_hasta: { id: '#dtkFiltroSemanaHasta' }
    };

    function getEndpointUrl(path) {
        if (typeof window.getEndpointUrl === 'function') {
            return window.getEndpointUrl(path);
        }
        if (window.APP_BASE_URL) {
            return window.APP_BASE_URL.replace(/\/+$/, '') + '/' + path.replace(/^\/+/, '');
        }
        const loc = window.location.pathname;
        const subDirMatch = loc.match(/^(.*\/info\/)/i);
        if (subDirMatch) {
            return subDirMatch[1] + path.replace(/^\/+/, '');
        }
        return path;
    }

    function notify(msg, type, title) {
        if (typeof window.showAppToast === 'function') {
            window.showAppToast(msg, type || 'success', title || '');
        }
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function decimalFormat(value, decimals = 0) {
        const n = Number(value);
        if (!isFinite(n)) {
            return String(value);
        }
        return n.toLocaleString('es-CO', {
            minimumFractionDigits: 0,
            maximumFractionDigits: decimals
        });
    }

    function getCatalogMap() {
        const map = {};
        catalogoGrupos.forEach((c) => {
            map[c.grupo_demanda] = c;
        });
        return map;
    }

    function getGrupoLabel(grupo, modoCorto = false) {
        const map = getCatalogMap();
        if (map[grupo]) {
            return modoCorto ? map[grupo].etiqueta_corta : map[grupo].etiqueta_completa;
        }
        return grupo;
    }

    function badgeAnioClass(anio) {
        const a = Number(anio);
        if (a === 2024) return 'badge-anio-2024';
        if (a === 2025) return 'badge-anio-2025';
        if (a === 2026) return 'badge-anio-2026';
        if (a === 2027) return 'badge-anio-2027';
        return 'badge-anio-default';
    }

    function init() {
        $('.select2').each(function () {
            $(this).select2({
                width: '100%',
                placeholder: 'Todos',
                allowClear: true,
                dropdownParent: $(this).closest('.offcanvas, body')
            });
        });
        $('.select2-single').each(function () {
            $(this).select2({
                width: '100%',
                dropdownParent: $(this).closest('.offcanvas, body')
            });
        });

        defaultSemanaDesde = $('#dtkFiltroSemanaDesde').val() || '';
        defaultSemanaHasta = $('#dtkFiltroSemanaHasta').val() || '';

        $('#dtkFiltroAnioCat, #dtkFiltroPeriodoCat, #dtkFiltroFlor, #dtkFiltroColor, #dtkFiltroMercado, #dtkFiltroSubmercado, #dtkFiltroGrupo, #dtkFiltroItem, #dtkFiltroSemanaDesde, #dtkFiltroSemanaHasta')
            .on('change', onFiltroChange);

        initQuickContextBar();
        initComparador();
        initCatalogo();

        $('#dtkAgruparGroup button').on('click', function () {
            $('#dtkAgruparGroup button').removeClass('active');
            $(this).addClass('active');
            agrupar = $(this).data('agrupar');
            $('#dtkSubtituloExplorador').text('Agrupado por ' + $(this).text().toLowerCase());
            cargarDatos();
        });

        $('#dtkResumenVistaGroup button').on('click', function () {
            $('#dtkResumenVistaGroup button').removeClass('active');
            $(this).addClass('active');
            resumenVistaModo = $(this).data('vista') || 'agrupador_fc';
            if (ultimoPayload) {
                renderResumenFlorColor(ultimoPayload);
            }
        });

        $('#dtkResumenFiltroSerie').on('change', function () {
            if (!ultimoPayload) return;
            const val = $(this).val() || '__ALL__';
            const grupos = ultimoPayload.gruposResumen || [];
            if (val === '__ALL__') {
                resumenSeriesActivas = new Set(grupos);
            } else {
                resumenSeriesActivas = new Set([val]);
            }
            sincronizarVisibilidadChartResumen();
            actualizarControlesSincronizacionResumen(ultimoPayload);
            renderResumenFlorColor(ultimoPayload);
        });

        $('#dtkResumenSeriesPills').on('click', '.dtk-serie-pill', function () {
            if (!ultimoPayload) return;
            const serie = String($(this).attr('data-serie') || '');
            if (serie === '__ALL__') {
                resumenSeriesActivas = new Set(ultimoPayload.gruposResumen || []);
                sincronizarVisibilidadChartResumen();
                actualizarControlesSincronizacionResumen(ultimoPayload);
                renderResumenFlorColor(ultimoPayload);
            } else if (serie !== '') {
                toggleSerieResumen(serie);
            }
        });

        $('#dtkResumenFiltroFlor, #dtkResumenBuscarFC').on('input change', function () {
            if (!ultimoPayload) return;
            actualizarControlesSincronizacionResumen(ultimoPayload);
            renderChartResumen(ultimoPayload);
            renderResumenFlorColor(ultimoPayload);
        });

        $('#dtkBuscarVariedadPivote').on('input', function () {
            if (ultimoPayload) {
                renderPivote(ultimoPayload);
            }
        });

        $('#dtkBtnExportarCsv').on('click', exportarVistaActualCsv);

        // Redimensionar gráficos al cambiar de pestaña
        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            const target = $(e.target).attr('data-bs-target');
            if (target === '#dtkPaneExplorador' && chartResumen) {
                chartResumen.resize();
            } else if (target === '#dtkPaneComparativo') {
                if (!cmpPayload && !multiPayload) {
                    ejecutarComparacionActiva();
                } else if (chartComparar) {
                    chartComparar.resize();
                }
            }
        });

        actualizarBadgeFiltros();
        cargarDatos();
    }

    function initQuickContextBar() {
        $('#dtkQuickAnio, #dtkQuickPeriodo').on('change', function () {
            const anioSel = $('#dtkQuickAnio').val() || '';
            const perSel = $('#dtkQuickPeriodo').val() || '';
            filtrarOpcionesQuickGrupo(anioSel, perSel);

            actualizandoFiltros = true;
            $('#dtkFiltroAnioCat').val(anioSel ? [anioSel] : []).trigger('change');
            $('#dtkFiltroPeriodoCat').val(perSel ? [perSel] : []).trigger('change');
            const gVal = $('#dtkQuickGrupo').val();
            if (gVal && gVal !== '__ALL__') {
                $('#dtkFiltroGrupo').val([gVal]).trigger('change');
            } else {
                $('#dtkFiltroGrupo').val([]).trigger('change');
            }
            actualizandoFiltros = false;
            actualizarBadgeFiltros();
            cargarDatos();
        });

        $('#dtkQuickGrupo').on('change', function () {
            const gVal = $(this).val() || '';
            actualizandoFiltros = true;
            if (gVal && gVal !== '__ALL__') {
                $('#dtkFiltroGrupo').val([gVal]).trigger('change');
            } else {
                $('#dtkFiltroGrupo').val([]).trigger('change');
            }
            actualizandoFiltros = false;
            actualizarBadgeFiltros();
            cargarDatos();
        });

        $('#dtkBtnRangoCompletoGrupo').on('click', function () {
            const gVal = $('#dtkQuickGrupo').val() || '';
            const map = getCatalogMap();
            if (gVal && gVal !== '__ALL__' && map[gVal]) {
                const sMin = String(map[gVal].semana_min || '');
                const sMax = String(map[gVal].semana_max || '');
                actualizandoFiltros = true;
                if (sMin) {
                    if ($('#dtkFiltroSemanaDesde option[value="' + sMin + '"]').length === 0) {
                        $('#dtkFiltroSemanaDesde').append(new Option(sMin, sMin, false, true));
                    }
                    $('#dtkFiltroSemanaDesde').val(sMin).trigger('change');
                }
                if (sMax) {
                    if ($('#dtkFiltroSemanaHasta option[value="' + sMax + '"]').length === 0) {
                        $('#dtkFiltroSemanaHasta').append(new Option(sMax, sMax, false, true));
                    }
                    $('#dtkFiltroSemanaHasta').val(sMax).trigger('change');
                }
                actualizandoFiltros = false;
                cargarDatos();
                notify('Rango ajustado a semanas ' + sMin + ' - ' + sMax, 'info');
            } else {
                const $optsDesde = $('#dtkFiltroSemanaDesde option');
                const $optsHasta = $('#dtkFiltroSemanaHasta option');
                if ($optsDesde.length && $optsHasta.length) {
                    actualizandoFiltros = true;
                    $('#dtkFiltroSemanaDesde').val($optsDesde.first().val()).trigger('change');
                    $('#dtkFiltroSemanaHasta').val($optsHasta.last().val()).trigger('change');
                    actualizandoFiltros = false;
                    cargarDatos();
                }
            }
        });
    }

    function filtrarOpcionesQuickGrupo(anioSel, perSel) {
        const $sel = $('#dtkQuickGrupo');
        const actual = $sel.val();
        $sel.empty();
        $sel.append(new Option('Todas las demandas filtradas (acumulado)', '__ALL__'));

        let primeroValido = null;
        catalogoGrupos.forEach((cg) => {
            if (anioSel && String(cg.anio) !== String(anioSel)) return;
            if (perSel && String(cg.periodo) !== String(perSel)) return;
            if (!primeroValido) primeroValido = cg.grupo_demanda;
            const texto = `${cg.etiqueta_completa} — [Sem ${cg.semana_min} a ${cg.semana_max}]`;
            const opt = new Option(texto, cg.grupo_demanda, false, cg.grupo_demanda === actual);
            $sel.append(opt);
        });

        if (actual && $sel.find(`option[value="${actual}"]`).length > 0) {
            $sel.val(actual);
        } else if (primeroValido) {
            $sel.val(primeroValido);
        } else {
            $sel.val('__ALL__');
        }
    }

    function construirFiltros() {
        return {
            anio_catalogo: $('#dtkFiltroAnioCat').val() || [],
            periodo_catalogo: $('#dtkFiltroPeriodoCat').val() || [],
            flor: $('#dtkFiltroFlor').val() || [],
            color: $('#dtkFiltroColor').val() || [],
            mercado: $('#dtkFiltroMercado').val() || [],
            submercado: $('#dtkFiltroSubmercado').val() || [],
            grupo_demanda: $('#dtkFiltroGrupo').val() || [],
            item: $('#dtkFiltroItem').val() || [],
            semestre_datos: $('#dtkFiltroSemestreDatos').val() || '',
            semana_desde: $('#dtkFiltroSemanaDesde').val() || '',
            semana_hasta: $('#dtkFiltroSemanaHasta').val() || '',
            agrupar: agrupar
        };
    }

    function actualizarBadgeFiltros() {
        let count = 0;
        $('[data-cuenta-filtro]').each(function () {
            const v = $(this).val();
            if (Array.isArray(v) && v.length > 0) count += v.length;
        });
        if ($('#dtkFiltroSemestreDatos').val()) count++;
        const $badge = $('#dtkBadgeFiltros');
        if (count > 0) {
            $badge.text(count).removeClass('d-none');
        } else {
            $badge.text('0').addClass('d-none');
        }
    }

    function onFiltroChange() {
        if (actualizandoFiltros) return;
        actualizarBadgeFiltros();
        actualizarOpcionesFiltros();
    }

    function actualizarOpcionesFiltros() {
        const filtros = construirFiltros();
        $.ajax({
            url: getEndpointUrl('ajax/demanda_tika_filters.php'),
            method: 'GET',
            data: filtros,
            dataType: 'json'
        }).done(function (opciones) {
            actualizandoFiltros = true;

            if (Array.isArray(opciones.catalogoGrupos)) {
                catalogoGrupos = opciones.catalogoGrupos;
            }

            Object.keys(SELECTS_FILTRO).forEach(function (clave) {
                const cfg = SELECTS_FILTRO[clave];
                const $select = $(cfg.id);
                if (!$select.length) return;
                const seleccionActual = ($select.val() || []).map(String);
                const disponibles = (opciones[cfg.opciones] || []).map(String);
                const nuevaSeleccion = seleccionActual.filter((v) => disponibles.indexOf(String(v)) !== -1);

                $select.empty();
                disponibles.forEach(function (valor) {
                    const label = clave === 'grupo_demanda' ? getGrupoLabel(valor, false) : valor;
                    $select.append(new Option(label, valor, false, nuevaSeleccion.indexOf(valor) !== -1));
                });
                $select.val(nuevaSeleccion).trigger('change');
            });

            const semanasDisponibles = (opciones.semanas || []).map(String);
            Object.keys(SELECTS_SEMANA).forEach(function (clave) {
                const $select = $(SELECTS_SEMANA[clave].id);
                let actual = String($select.val() || '');
                $select.empty();
                semanasDisponibles.forEach(function (valor) {
                    $select.append(new Option(valor, valor, false, valor === actual));
                });
                if (semanasDisponibles.indexOf(actual) === -1 && semanasDisponibles.length) {
                    actual = clave === 'semana_desde' ? semanasDisponibles[0] : semanasDisponibles[semanasDisponibles.length - 1];
                }
                $select.val(actual).trigger('change');
            });

            actualizandoFiltros = false;
        }).fail(function () {
            actualizandoFiltros = false;
        });
    }

    function setStatus(type, text) {
        const el = document.getElementById('dtkEstadoCarga');
        if (!el) return;
        el.className = 'small text-end flex-shrink-0 text-' + (type === 'danger' ? 'danger' : (type === 'warning' ? 'warning' : 'muted'));
        el.textContent = text;
    }

    function renderKpisSuperiores(payload) {
        const total = payload.totalGeneral || 0;
        const s1 = payload.totalS1 || 0;
        const s2 = payload.totalS2 || 0;
        const prom = payload.promedioSemanal || 0;
        const numSem = (payload.semanas || []).length;
        const totVar = payload.totalVariedades || 0;
        const varFlor = payload.variedadesPorFlor || {};
        const semPico = payload.semanaPico || '-';
        const cantPico = payload.cantidadPico || 0;

        $('#dtkKpiTotal').text(decimalFormat(total, 0));
        $('#dtkKpiTotalSub').text(`S1: ${decimalFormat(s1, 0)} • S2: ${decimalFormat(s2, 0)}`);
        $('#dtkKpiPromedio').text(decimalFormat(prom, 0));
        $('#dtkKpiSemanasSub').text(`${numSem} semanas en el rango`);
        $('#dtkKpiVariedades').text(decimalFormat(totVar, 0));

        const partesFlor = Object.keys(varFlor).map((fl) => `${fl}: ${varFlor[fl]}`);
        $('#dtkKpiVariedadesSub').text(partesFlor.length ? partesFlor.join(' • ') : 'Sin variedades');

        $('#dtkKpiPico').text(semPico !== '' ? `Sem ${semPico}` : '-');
        $('#dtkKpiPicoSub').text(cantPico > 0 ? `${decimalFormat(cantPico, 0)} tallos` : 'Sin datos');

        const aniosUnicos = Array.from(new Set(catalogoGrupos.map((c) => c.anio).filter((a) => a > 0))).sort((a, b) => b - a);
        $('#dtkKpiCatalogoCount').text(`${catalogoGrupos.length} demandas`);
        $('#dtkKpiCatalogoAnios').text(aniosUnicos.length ? `Años: ${aniosUnicos.join(', ')}` : 'Sin clasificar');
        $('#dtkTabCatalogoBadge').text(catalogoGrupos.length);
    }

    const COLUMNAS_PIVOTE_ITEM = [
        { campo: 'flor', clase: 'dtk-col-flor' },
        { campo: 'color', clase: 'dtk-col-color' },
        { campo: 'item', clase: 'dtk-col-item' }
    ];
    const COLUMNAS_RESUMEN_FC = [
        { campo: 'flor', clase: 'dtk-col-flor' },
        { campo: 'color', clase: 'dtk-col-color' }
    ];

    function renderTablaPivote(idHead, idBody, idFoot, columnas, filas, semanas, totalesPorSemana, totalGeneral) {
        const $head = $(idHead);
        $head.find('th.dtk-semana').remove();
        const $firstSubHead = $head.find('.dtk-col-sub').first();
        semanas.forEach(function (semana) {
            $('<th class="dtk-semana text-end"></th>').text(semana).insertBefore($firstSubHead);
        });

        const $body = $(idBody);
        const totalCols = columnas.length + semanas.length + 5;

        let sumS1 = 0;
        let sumS2 = 0;
        let sumTotal = 0;
        const totSemFiltrado = {};
        semanas.forEach((s) => { totSemFiltrado[s] = 0; });

        if (filas.length === 0) {
            $body.html(`<tr><td colspan="${totalCols}" class="text-center text-muted py-3">Sin datos para los filtros seleccionados</td></tr>`);
        } else {
            let html = '';
            filas.forEach(function (fila) {
                sumS1 += fila.s1 || 0;
                sumS2 += fila.s2 || 0;
                sumTotal += fila.total || 0;

                html += '<tr>';
                columnas.forEach(function (col) {
                    html += `<td class="${col.clase}">${escapeHtml(fila[col.campo])}</td>`;
                });
                semanas.forEach(function (semana) {
                    const valor = fila.valores[semana];
                    if (valor !== undefined) {
                        totSemFiltrado[semana] += valor;
                    }
                    html += `<td class="text-end">${valor === undefined ? '' : decimalFormat(valor, 0)}</td>`;
                });
                html += `<td class="dtk-col-sub text-end">${decimalFormat(fila.s1 || 0, 0)}</td>`
                    + `<td class="dtk-col-sub text-end">${decimalFormat(fila.s2 || 0, 0)}</td>`
                    + `<td class="dtk-col-sub text-end">${decimalFormat(fila.promedio || 0, 0)}</td>`
                    + `<td class="dtk-col-total text-end">${decimalFormat(fila.total || 0, 0)}</td>`
                    + `<td class="dtk-col-sub text-end">${decimalFormat(fila.participacion || 0, 1)}%</td>`
                    + '</tr>';
            });
            $body.html(html);
        }

        const $foot = $(idFoot);
        $foot.find('td.dtk-semana').remove();
        const $firstSubFoot = $foot.find('td[data-foot="s1"]');
        semanas.forEach(function (semana) {
            $('<td class="dtk-semana text-end"></td>').text(decimalFormat(totSemFiltrado[semana] || 0, 0)).insertBefore($firstSubFoot);
        });
        const promGeneral = semanas.length > 0 ? sumTotal / semanas.length : 0;
        const pctTotal = totalGeneral > 0 ? (sumTotal / totalGeneral) * 100 : (sumTotal > 0 ? 100 : 0);

        $foot.find('td[data-foot="s1"]').text(decimalFormat(sumS1, 0));
        $foot.find('td[data-foot="s2"]').text(decimalFormat(sumS2, 0));
        $foot.find('td[data-foot="prom"]').text(decimalFormat(promGeneral, 0));
        $foot.find('td[data-foot="total"]').text(decimalFormat(sumTotal, 0));
        $foot.find('td[data-foot="part"]').text(decimalFormat(pctTotal, 1) + '%');
    }

    function renderPivote(payload) {
        const todasFilas = payload.filas || [];
        const q = ($('#dtkBuscarVariedadPivote').val() || '').trim().toLowerCase();
        const filasFiltradas = q === ''
            ? todasFilas
            : todasFilas.filter((f) =>
                String(f.item || '').toLowerCase().includes(q)
                || String(f.color || '').toLowerCase().includes(q)
                || String(f.flor || '').toLowerCase().includes(q)
            );

        $('#dtkConteoVariedadesPivote').text(
            q === ''
                ? `${todasFilas.length} variedades con demanda`
                : `Mostrando ${filasFiltradas.length} de ${todasFilas.length} variedades`
        );

        renderTablaPivote(
            '#dtkPivoteHead', '#dtkPivoteBody', '#dtkPivoteFoot',
            COLUMNAS_PIVOTE_ITEM,
            filasFiltradas,
            payload.semanas || [],
            payload.totalesPorSemana || {},
            payload.totalGeneral || 0
        );
    }

    function colorParaGrupo(idx) {
        return PALETA[idx % PALETA.length];
    }

    function formatEtiquetaSerie(grupo, agrupadorActual) {
        if (agrupadorActual === 'grupo_demanda') {
            return getGrupoLabel(grupo, true);
        }
        return String(grupo || '');
    }

    function inicializarSeriesResumen(payload) {
        const agr = payload.agrupador || agrupar || 'mercado';
        const grupos = payload.gruposResumen || [];

        if (ultimoAgrupadorResumen !== agr) {
            resumenSeriesActivas = new Set(grupos);
            ultimoAgrupadorResumen = agr;
            return;
        }

        const prevActivas = Array.from(resumenSeriesActivas).filter((g) => grupos.indexOf(g) !== -1);
        if (prevActivas.length === 0 || resumenSeriesActivas.size >= grupos.length) {
            resumenSeriesActivas = new Set(grupos);
        } else {
            resumenSeriesActivas = new Set(prevActivas);
        }
    }

    function toggleSerieResumen(grupo) {
        if (!ultimoPayload) return;
        const grupos = ultimoPayload.gruposResumen || [];
        if (resumenSeriesActivas.has(grupo)) {
            if (resumenSeriesActivas.size > 1) {
                resumenSeriesActivas.delete(grupo);
            } else {
                resumenSeriesActivas = new Set(grupos);
            }
        } else {
            resumenSeriesActivas.add(grupo);
        }
        sincronizarVisibilidadChartResumen();
        actualizarControlesSincronizacionResumen(ultimoPayload);
        renderResumenFlorColor(ultimoPayload);
    }

    function sincronizarVisibilidadChartResumen() {
        if (!chartResumen || !ultimoPayload) return;
        const grupos = ultimoPayload.gruposResumen || [];
        grupos.forEach(function (grupo, idx) {
            const oculto = !resumenSeriesActivas.has(grupo);
            if (chartResumen.data && chartResumen.data.datasets && chartResumen.data.datasets[idx]) {
                chartResumen.data.datasets[idx].hidden = oculto;
            }
            if (typeof chartResumen.getDatasetMeta === 'function') {
                const meta = chartResumen.getDatasetMeta(idx);
                if (meta) {
                    meta.hidden = oculto;
                }
            }
        });
        chartResumen.update();
    }

    function cumpleFiltroTablaResumen(row, filtroFlor, q, agr) {
        if (filtroFlor !== '' && String(row.flor || '') !== filtroFlor) {
            return false;
        }
        if (q !== '') {
            const lblGrupo = formatEtiquetaSerie(row.grupo, agr).toLowerCase();
            const match = String(row.flor || '').toLowerCase().includes(q)
                || String(row.color || '').toLowerCase().includes(q)
                || String(row.grupo || '').toLowerCase().includes(q)
                || lblGrupo.includes(q);
            if (!match) return false;
        }
        return true;
    }

    function actualizarControlesSincronizacionResumen(payload) {
        const agr = payload.agrupador || agrupar || 'mercado';
        const grupos = payload.gruposResumen || [];
        const tituloAgr = AGRUPADOR_TITULOS[agr] || 'Agrupador';

        $('#dtkLblVistaAgrupador').text(tituloAgr);
        if (agr === 'flor' || agr === 'color' || agr === 'flor_color') {
            $('#dtkBtnVistaAgrupadorFC').html('Flor y Color');
        } else {
            $('#dtkBtnVistaAgrupadorFC').html('Flor y Color + <span id="dtkLblVistaAgrupador">' + escapeHtml(tituloAgr) + '</span>');
        }
        $('#dtkBtnVistaSoloAgrupador').text('Igual al gráfico (' + tituloAgr + ')');

        const filtroFlor = ($('#dtkResumenFiltroFlor').val() || '').trim();
        const q = ($('#dtkResumenBuscarFC').val() || '').trim().toLowerCase();
        const filasGfc = Array.isArray(payload.resumenGrupoFlorColor) ? payload.resumenGrupoFlorColor : [];

        const totalesPorGrupo = {};
        grupos.forEach((g) => { totalesPorGrupo[g] = 0; });
        filasGfc.forEach((r) => {
            if (!cumpleFiltroTablaResumen(r, filtroFlor, q, agr)) return;
            totalesPorGrupo[r.grupo] = (totalesPorGrupo[r.grupo] || 0) + (r.total || 0);
        });

        // Actualizar selector desplegable de serie
        const $sel = $('#dtkResumenFiltroSerie');
        if ($sel.length) {
            $sel.empty();
            $sel.append(new Option(`Todas las series (${grupos.length})`, '__ALL__'));
            grupos.forEach((g) => {
                const lbl = `${formatEtiquetaSerie(g, agr)} (${decimalFormat(totalesPorGrupo[g] || 0, 0)})`;
                $sel.append(new Option(lbl, g));
            });
            if (resumenSeriesActivas.size === 1 && grupos.length > 1) {
                const unica = Array.from(resumenSeriesActivas)[0];
                $sel.val(unica);
            } else {
                $sel.val('__ALL__');
            }
        }

        // Actualizar píldoras interactivas de series
        const $pills = $('#dtkResumenSeriesPills');
        if ($pills.length) {
            if (grupos.length === 0) {
                $pills.html('<span class="small text-muted">Sin series disponibles</span>');
            } else {
                const todasActivas = resumenSeriesActivas.size === grupos.length;
                let html = `<span class="dtk-serie-pill ${todasActivas ? 'active' : ''}" data-serie="__ALL__" title="Mostrar todas las series en el gráfico y en la tabla">Todas (${grupos.length})</span>`;
                grupos.forEach((g, idx) => {
                    const activa = resumenSeriesActivas.has(g);
                    const color = colorParaGrupo(idx);
                    const lbl = formatEtiquetaSerie(g, agr);
                    const tot = decimalFormat(totalesPorGrupo[g] || 0, 0);
                    html += `<span class="dtk-serie-pill ${activa ? 'active' : 'inactive'}" data-serie="${escapeHtml(g)}" title="Clic para activar/ocultar en gráfico y tabla">
                        <span class="dtk-serie-dot" style="background:${color};"></span>
                        <span>${escapeHtml(lbl)}</span>
                        <span class="text-muted small">(${tot})</span>
                    </span>`;
                });
                $pills.html(html);
            }
        }
    }

    function configurarColumnasTablaResumen(idHead, idFoot, columnas) {
        const $head = $(idHead);
        $head.find('th.dtk-col-dim').remove();
        $head.find('th.dtk-col-flor, th.dtk-col-color, th.dtk-col-item, th.dtk-col-serie').remove();
        const $firstRefHead = $head.find('th').first();
        columnas.forEach(function (col) {
            const $th = $(`<th class="${col.clase} dtk-col-dim"></th>`).text(col.titulo || col.campo);
            if ($firstRefHead.length) {
                $th.insertBefore($firstRefHead);
            } else {
                $head.append($th);
            }
        });

        const $foot = $(idFoot);
        $foot.find('td.dtk-col-dim').remove();
        $foot.find('td.dtk-col-flor, td.dtk-col-color, td.dtk-col-item, td.dtk-col-serie').remove();
        const $firstRefFoot = $foot.find('td').first();
        columnas.forEach(function (col, idx) {
            const $td = $(`<td class="${col.clase} dtk-col-dim"></td>`).text(idx === 0 ? 'Total' : '');
            if ($firstRefFoot.length) {
                $td.insertBefore($firstRefFoot);
            } else {
                $foot.append($td);
            }
        });
    }

    function renderResumenFlorColor(payload) {
        const semanas = payload.semanas || [];
        const numSemanas = Math.max(1, semanas.length);
        const agr = payload.agrupador || agrupar || 'mercado';
        const tituloAgr = AGRUPADOR_TITULOS[agr] || 'Agrupador';
        const grupos = payload.gruposResumen || [];

        const filtroFlor = ($('#dtkResumenFiltroFlor').val() || '').trim();
        const q = ($('#dtkResumenBuscarFC').val() || '').trim().toLowerCase();

        // Si el backend trajo resumenGrupoFlorColor lo usamos para cruzar exactamente con lo seleccionado en Evolución semanal
        const origenGfc = Array.isArray(payload.resumenGrupoFlorColor) && payload.resumenGrupoFlorColor.length > 0
            ? payload.resumenGrupoFlorColor
            : (payload.resumenFlorColor || []).map((r) => Object.assign({ grupo: '' }, r));

        const filasFiltradasGfc = origenGfc.filter((r) => {
            if (r.grupo !== '' && grupos.length > 0 && !resumenSeriesActivas.has(r.grupo)) {
                return false;
            }
            return cumpleFiltroTablaResumen(r, filtroFlor, q, agr);
        });

        // Determinar modo efectivo y columnas
        let modoEfectivo = resumenVistaModo;
        if (modoEfectivo === 'agrupador_fc' && (agr === 'flor' || agr === 'color' || agr === 'flor_color')) {
            modoEfectivo = 'flor_color';
        }

        let columnas = COLUMNAS_RESUMEN_FC.map((c) => ({
            campo: c.campo,
            titulo: c.campo === 'flor' ? 'Flor' : 'Color',
            clase: c.clase
        }));

        const mapaAgrupado = {};

        if (modoEfectivo === 'agrupador') {
            columnas = [
                { campo: 'grupo_label', titulo: tituloAgr, clase: 'dtk-col-serie' }
            ];
            filasFiltradasGfc.forEach((r) => {
                const key = String(r.grupo || '');
                if (!mapaAgrupado[key]) {
                    mapaAgrupado[key] = {
                        grupo: key,
                        grupo_label: formatEtiquetaSerie(key, agr),
                        valores: {},
                        s1: 0,
                        s2: 0,
                        total: 0
                    };
                }
                const dest = mapaAgrupado[key];
                Object.keys(r.valores || {}).forEach((sem) => {
                    dest.valores[sem] = (dest.valores[sem] || 0) + (r.valores[sem] || 0);
                });
                dest.s1 += r.s1 || 0;
                dest.s2 += r.s2 || 0;
                dest.total += r.total || 0;
            });
        } else if (modoEfectivo === 'agrupador_fc') {
            columnas = [
                { campo: 'flor', titulo: 'Flor', clase: 'dtk-col-flor' },
                { campo: 'color', titulo: 'Color', clase: 'dtk-col-color' },
                { campo: 'grupo_label', titulo: tituloAgr, clase: 'dtk-col-item' }
            ];
            filasFiltradasGfc.forEach((r) => {
                const gLbl = formatEtiquetaSerie(r.grupo, agr);
                const key = `${r.flor}|${r.color}|${gLbl}`;
                if (!mapaAgrupado[key]) {
                    mapaAgrupado[key] = {
                        flor: r.flor,
                        color: r.color,
                        grupo: r.grupo,
                        grupo_label: gLbl,
                        valores: {},
                        s1: 0,
                        s2: 0,
                        total: 0
                    };
                }
                const dest = mapaAgrupado[key];
                Object.keys(r.valores || {}).forEach((sem) => {
                    dest.valores[sem] = (dest.valores[sem] || 0) + (r.valores[sem] || 0);
                });
                dest.s1 += r.s1 || 0;
                dest.s2 += r.s2 || 0;
                dest.total += r.total || 0;
            });
        } else {
            // 'flor_color'
            filasFiltradasGfc.forEach((r) => {
                const key = `${r.flor}|${r.color}`;
                if (!mapaAgrupado[key]) {
                    mapaAgrupado[key] = {
                        flor: r.flor,
                        color: r.color,
                        valores: {},
                        s1: 0,
                        s2: 0,
                        total: 0
                    };
                }
                const dest = mapaAgrupado[key];
                Object.keys(r.valores || {}).forEach((sem) => {
                    dest.valores[sem] = (dest.valores[sem] || 0) + (r.valores[sem] || 0);
                });
                dest.s1 += r.s1 || 0;
                dest.s2 += r.s2 || 0;
                dest.total += r.total || 0;
            });
        }

        const clavesOrdenadas = Object.keys(mapaAgrupado).sort((a, b) => a.localeCompare(b, 'es', { numeric: true, sensitivity: 'base' }));
        const filasFinales = clavesOrdenadas.map((k) => mapaAgrupado[k]);
        const totalSeleccionado = filasFinales.reduce((acc, f) => acc + (f.total || 0), 0);

        filasFinales.forEach((f) => {
            f.promedio = f.total / numSemanas;
            f.participacion = totalSeleccionado > 0 ? (f.total / totalSeleccionado) * 100 : 0;
        });

        configurarColumnasTablaResumen('#dtkResumenFCHead', '#dtkResumenFCFoot', columnas);

        const seriesTxt = grupos.length > 0
            ? `${resumenSeriesActivas.size} de ${grupos.length} series activas en ${tituloAgr}`
            : `Agrupado por ${tituloAgr}`;
        $('#dtkSubtituloResumenFC').text(
            `Sincronizado con Evolución semanal (${seriesTxt}) • ${filasFinales.length} filas • Total: ${decimalFormat(totalSeleccionado, 0)} tallos`
        );

        renderTablaPivote(
            '#dtkResumenFCHead', '#dtkResumenFCBody', '#dtkResumenFCFoot',
            columnas,
            filasFinales,
            semanas,
            payload.totalesPorSemana || {},
            totalSeleccionado
        );
    }

    function renderChartResumen(payload) {
        const canvas = document.getElementById('dtkChartResumen');
        if (!canvas) return;
        if (chartResumen) {
            chartResumen.destroy();
            chartResumen = null;
        }

        const semanas = payload.semanas || [];
        const grupos = payload.gruposResumen || [];
        const resumen = payload.resumen || {};
        const agr = payload.agrupador || agrupar || 'mercado';

        const filtroFlor = ($('#dtkResumenFiltroFlor').val() || '').trim();
        const q = ($('#dtkResumenBuscarFC').val() || '').trim().toLowerCase();
        const usarFiltroTablaEnChart = (filtroFlor !== '' || q !== '') && Array.isArray(payload.resumenGrupoFlorColor) && payload.resumenGrupoFlorColor.length > 0;

        const porGrupoSemanaFiltrado = {};
        if (usarFiltroTablaEnChart) {
            payload.resumenGrupoFlorColor.forEach(function (r) {
                if (!cumpleFiltroTablaResumen(r, filtroFlor, q, agr)) return;
                if (!porGrupoSemanaFiltrado[r.grupo]) {
                    porGrupoSemanaFiltrado[r.grupo] = {};
                }
                Object.keys(r.valores || {}).forEach(function (sem) {
                    porGrupoSemanaFiltrado[r.grupo][sem] = (porGrupoSemanaFiltrado[r.grupo][sem] || 0) + (r.valores[sem] || 0);
                });
            });
        }

        const datasets = grupos.map(function (grupo, idx) {
            const porSemana = {};
            if (usarFiltroTablaEnChart) {
                const mapSem = porGrupoSemanaFiltrado[grupo] || {};
                Object.keys(mapSem).forEach(function (sem) { porSemana[sem] = mapSem[sem]; });
            } else {
                (resumen[grupo] || []).forEach(function (row) { porSemana[row.semana] = row.cantidad; });
            }
            const color = colorParaGrupo(idx);
            const labelVisible = formatEtiquetaSerie(grupo, agr);
            return {
                label: labelVisible,
                grupoKey: grupo,
                hidden: !resumenSeriesActivas.has(grupo),
                data: semanas.map(function (semana) { return porSemana[semana] !== undefined ? porSemana[semana] : null; }),
                borderColor: color,
                backgroundColor: color,
                fill: false,
                tension: 0.25,
                pointRadius: 2.2,
                pointHoverRadius: 4,
                borderWidth: 2,
                spanGaps: true
            };
        });

        chartResumen = new Chart(canvas, {
            type: 'line',
            data: { labels: semanas, datasets: datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    display: true,
                    position: 'bottom',
                    onClick: function (e, legendItem) {
                        const idx = legendItem.datasetIndex;
                        const grupo = grupos[idx];
                        if (grupo !== undefined) {
                            toggleSerieResumen(grupo);
                        }
                    }
                },
                tooltips: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function (tooltipItem, data) {
                            const dataset = data.datasets[tooltipItem.datasetIndex];
                            return ' ' + dataset.label + ': ' + decimalFormat(tooltipItem.yLabel, 0);
                        }
                    }
                },
                scales: {
                    xAxes: [{ scaleLabel: { display: true, labelString: 'Semana' } }],
                    yAxes: [{ ticks: { beginAtZero: true }, scaleLabel: { display: true, labelString: 'Tallos demandados' } }]
                }
            }
        });
    }

    function sincronizarQuickBarDesdeFiltros() {
        const grupos = $('#dtkFiltroGrupo').val() || [];
        if (grupos.length === 1) {
            $('#dtkQuickGrupo').val(grupos[0]);
        } else if (grupos.length === 0) {
            $('#dtkQuickGrupo').val('__ALL__');
        }
    }

    function cargarDatos() {
        setStatus('muted', 'Consultando demanda...');
        sincronizarQuickBarDesdeFiltros();

        if ($('#dtkPaneComparativo').hasClass('active')) {
            ejecutarComparacionActiva();
        }

        $.ajax({
            url: getEndpointUrl('ajax/demanda_tika.php'),
            method: 'GET',
            data: construirFiltros(),
            dataType: 'json'
        }).done(function (resp) {
            if (!resp || resp.ok !== true) {
                const msg = (resp && resp.message) ? resp.message : 'No se pudo cargar la información';
                setStatus('warning', msg);
                ultimoPayload = { semanas: [], filas: [], resumenFlorColor: [], resumenGrupoFlorColor: [], totalesPorSemana: {}, totalGeneral: 0, gruposResumen: [], resumen: {} };
                inicializarSeriesResumen(ultimoPayload);
                actualizarControlesSincronizacionResumen(ultimoPayload);
                renderKpisSuperiores(ultimoPayload);
                renderPivote(ultimoPayload);
                renderResumenFlorColor(ultimoPayload);
                renderChartResumen(ultimoPayload);
                return;
            }
            ultimoPayload = resp;
            inicializarSeriesResumen(resp);
            actualizarControlesSincronizacionResumen(resp);
            renderKpisSuperiores(resp);
            renderPivote(resp);
            renderResumenFlorColor(resp);
            renderChartResumen(resp);
            if ((resp.filas || []).length === 0) {
                setStatus('warning', 'Sin datos para este rango/filtro.');
            } else {
                setStatus('muted', `${resp.filas.length} variedades • ${(resp.semanas || []).length} sem.`);
            }
        }).fail(function () {
            setStatus('danger', 'Error al conectar con el servidor.');
        });
    }

    // =========================================================================
    // PESTAÑA 2: COMPARATIVO (ENTRE GRUPOS Y MULTI-AÑO 3 AÑOS)
    // =========================================================================

    const CMP_COLUMNAS_NIVEL = {
        semana: [{ campo: 'semana', titulo: 'Semana', clase: 'dtk-col-semana' }],
        flor_color: [
            { campo: 'flor', titulo: 'Flor', clase: 'dtk-col-flor' },
            { campo: 'color', titulo: 'Color', clase: 'dtk-col-color' }
        ],
        item: [
            { campo: 'flor', titulo: 'Flor', clase: 'dtk-col-flor' },
            { campo: 'color', titulo: 'Color', clase: 'dtk-col-color' },
            { campo: 'item', titulo: 'Variedad (Ítem)', clase: 'dtk-col-item' }
        ],
        submercado: [
            { campo: 'mercado', titulo: 'Mercado', clase: 'dtk-col-color' },
            { campo: 'submercado', titulo: 'Submercado / Fiesta', clase: 'dtk-col-item' }
        ]
    };

    function initComparador() {
        $('.dtk-cmp-select').each(function () {
            $(this).select2({ width: '100%', placeholder: 'Seleccione un grupo' });
        });

        preconfigurarSlotsMultiAnio();

        $('#dtkCmpModoGroup button').on('click', function () {
            $('#dtkCmpModoGroup button').removeClass('active');
            $(this).addClass('active');
            cmpModo = $(this).data('modo');
            if (cmpModo === 'multi_anio') {
                $('#dtkCmpPanelGrupos').addClass('d-none');
                $('#dtkCmpPanelMultiAnio').removeClass('d-none');
            } else {
                $('#dtkCmpPanelMultiAnio').addClass('d-none');
                $('#dtkCmpPanelGrupos').removeClass('d-none');
            }
            cmpOrden = { campo: null, asc: true };
            ejecutarComparacionActiva();
        });

        $('#dtkCmpBtn').on('click', cargarComparacionGrupos);
        $('#dtkMultiBtn').on('click', cargarComparacionMultiAnio);

        $('#dtkCmpSwap').on('click', function () {
            const a = $('#dtkCmpGrupoA').val();
            const b = $('#dtkCmpGrupoB').val();
            const aa = $('#dtkCmpAnioA').val();
            const ab = $('#dtkCmpAnioB').val();
            $('#dtkCmpGrupoA').val(b).trigger('change');
            $('#dtkCmpGrupoB').val(a).trigger('change');
            $('#dtkCmpAnioA').val(ab);
            $('#dtkCmpAnioB').val(aa);
            cargarComparacionGrupos();
        });

        $('#dtkCmpNivelGroup button').on('click', function () {
            $('#dtkCmpNivelGroup button').removeClass('active');
            $(this).addClass('active');
            cmpNivel = $(this).data('nivel');
            cmpOrden = { campo: null, asc: true };
            renderVistaComparativaActiva();
        });

        $('#dtkCmpBuscar, #dtkCmpFiltroEstadoVar').on('input change', function () {
            renderTablaComparativaActiva();
        });

        $('#dtkCmpHead').on('click', 'th.dtk-cmp-sortable', function () {
            const campo = $(this).data('campo');
            cmpOrden = { campo: campo, asc: cmpOrden.campo === campo ? !cmpOrden.asc : false };
            renderTablaComparativaActiva();
        });
    }

    function preconfigurarSlotsMultiAnio() {
        // Buscar un grupo representativo para 2024, 2025 y 2026 (o los primeros 3 disponibles)
        const porAnio = {};
        catalogoGrupos.forEach((c) => {
            if (!porAnio[c.anio] || c.oficial === 1) {
                porAnio[c.anio] = c;
            }
        });
        const aniosOrd = Object.keys(porAnio).map(Number).filter((a) => a > 0).sort((a, b) => a - b);
        const ultimos3 = aniosOrd.slice(-3);

        if (ultimos3.length >= 2) {
            ultimos3.forEach((anio, idx) => {
                const slotNum = idx + 1;
                const g = porAnio[anio].grupo_demanda;
                $(`#dtkMultiGrupo${slotNum}`).val(g);
                if ((porAnio[anio].anios_datos || []).indexOf(anio) !== -1) {
                    $(`#dtkMultiAnio${slotNum}`).val(String(anio));
                }
            });
        } else {
            catalogoGrupos.slice(0, 3).reverse().forEach((c, idx) => {
                $(`#dtkMultiGrupo${idx + 1}`).val(c.grupo_demanda);
            });
        }
    }

    function ejecutarComparacionActiva() {
        if (cmpModo === 'multi_anio') {
            cargarComparacionMultiAnio();
        } else {
            cargarComparacionGrupos();
        }
    }

    function renderVistaComparativaActiva() {
        if (cmpModo === 'multi_anio') {
            renderKpisMultiAnio();
            renderChartMultiAnio();
            renderTablaMultiAnio();
        } else {
            renderKpisComparacion();
            renderChartComparacion();
            renderTablaComparacion();
        }
    }

    function renderTablaComparativaActiva() {
        if (cmpModo === 'multi_anio') {
            renderTablaMultiAnio();
        } else {
            renderTablaComparacion();
        }
    }

    function setCmpStatus(type, text) {
        const el = document.getElementById('dtkCmpEstado');
        if (!el) return;
        el.className = 'small text-' + (type === 'danger' ? 'danger' : (type === 'warning' ? 'warning' : 'muted'));
        el.textContent = text;
    }

    function variacionPct(a, b) {
        if (!a) return b ? null : 0;
        return ((b - a) / Math.abs(a)) * 100;
    }

    function claseSigno(valor) {
        if (valor === null || valor === undefined || Math.abs(valor) < 0.005) return '';
        return valor > 0 ? 'dtk-cmp-pos' : 'dtk-cmp-neg';
    }

    function formatDif(valor) {
        return (valor > 0 ? '+' : '') + decimalFormat(valor, 0);
    }

    function formatPct(valor) {
        if (valor === null) return 'Nueva';
        return (valor > 0 ? '+' : '') + decimalFormat(valor, 1) + '%';
    }

    // --- MODO 1: GRUPO A vs GRUPO B ---
    function cargarComparacionGrupos() {
        const grupoA = $('#dtkCmpGrupoA').val() || '';
        const grupoB = $('#dtkCmpGrupoB').val() || '';
        const anioA = $('#dtkCmpAnioA').val() || '';
        const anioB = $('#dtkCmpAnioB').val() || '';

        if (!grupoA || !grupoB) {
            setCmpStatus('warning', 'Seleccione el Grupo A y el Grupo B para comparar.');
            return;
        }
        if (grupoA === grupoB && anioA === anioB) {
            setCmpStatus('warning', 'Seleccione dos grupos diferentes o indique distintos años (Año A vs Año B).');
            return;
        }

        const params = construirFiltros();
        params.modo = 'grupos';
        params.grupo_a = grupoA;
        params.grupo_b = grupoB;
        params.anio_a = anioA;
        params.anio_b = anioB;
        params.alineacion = $('#dtkCmpAlineacion').val() || 'yyww';
        params.semestre_cmp = $('#dtkCmpSemestre').val() || '';

        if (cmpXhr) cmpXhr.abort();
        setCmpStatus('muted', 'Calculando comparativo entre grupos...');
        cmpXhr = $.ajax({
            url: getEndpointUrl('ajax/demanda_tika_comparar.php'),
            method: 'GET',
            data: params,
            dataType: 'json'
        }).done(function (resp) {
            if (!resp || resp.ok !== true) {
                setCmpStatus('warning', (resp && resp.message) ? resp.message : 'No se pudo realizar la comparación.');
                cmpPayload = null;
            } else {
                cmpPayload = resp;
                const rv = resp.resumenVariedades || {};
                setCmpStatus('muted', `Comparando ${resp.labelA} vs ${resp.labelB} • Variedades: +${rv.suben || 0} suben, -${rv.bajan || 0} bajan, ${rv.nuevas || 0} nuevas, ${rv.eliminadas || 0} eliminadas.`);
            }
            renderKpisComparacion();
            renderChartComparacion();
            renderTablaComparacion();
        }).fail(function (xhr, status) {
            if (status === 'abort') return;
            setCmpStatus('danger', 'Error al conectar con el servidor.');
        }).always(function () {
            cmpXhr = null;
        });
    }

    function renderKpisComparacion() {
        const $kpis = $('#dtkCmpKpis');
        if (!cmpPayload) {
            $kpis.empty();
            return;
        }
        const a = cmpPayload.totalA || 0;
        const b = cmpPayload.totalB || 0;
        const dif = b - a;
        const pct = variacionPct(a, b);
        const rv = cmpPayload.resumenVariedades || {};

        const kpi = function (lbl, val, clase, sub) {
            return `<div class="dtk-cmp-kpi">
                <div class="lbl" title="${escapeHtml(lbl)}">${escapeHtml(lbl)}</div>
                <div class="val ${clase || ''}">${escapeHtml(val)}</div>
                ${sub ? `<div class="small text-muted mt-1">${escapeHtml(sub)}</div>` : ''}
            </div>`;
        };

        $kpis.html(
            kpi('A (Base): ' + (cmpPayload.labelA || cmpPayload.grupoA), decimalFormat(a, 0) + ' tallos') +
            kpi('B (Comparado): ' + (cmpPayload.labelB || cmpPayload.grupoB), decimalFormat(b, 0) + ' tallos') +
            kpi('Diferencia (B − A)', formatDif(dif), claseSigno(dif), `Variación: ${formatPct(pct)}`) +
            kpi('Balance de Variedades', `${(cmpPayload.porItem || []).length} ítems`, '', `Suben: ${rv.suben || 0} | Bajan: ${rv.bajan || 0} | Nuevas: ${rv.nuevas || 0}`)
        );
    }

    function renderChartComparacion() {
        const canvas = document.getElementById('dtkChartComparar');
        if (!canvas) return;
        if (chartComparar) {
            chartComparar.destroy();
            chartComparar = null;
        }
        if (!cmpPayload) return;

        const filas = cmpPayload.porSemana || [];
        const labels = filas.map((f) => f.semana);

        chartComparar = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        type: 'line',
                        label: 'Diferencia (B − A)',
                        data: filas.map((f) => Math.round((f.b - f.a) * 100) / 100),
                        borderColor: '#f97316',
                        backgroundColor: '#f97316',
                        fill: false,
                        tension: 0.25,
                        pointRadius: 2,
                        borderWidth: 2
                    },
                    {
                        label: 'A: ' + (cmpPayload.labelA || cmpPayload.grupoA),
                        data: filas.map((f) => f.a),
                        backgroundColor: 'rgba(37, 99, 235, 0.72)'
                    },
                    {
                        label: 'B: ' + (cmpPayload.labelB || cmpPayload.grupoB),
                        data: filas.map((f) => f.b),
                        backgroundColor: 'rgba(22, 163, 74, 0.72)'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: true, position: 'bottom' },
                tooltips: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function (tooltipItem, data) {
                            const dataset = data.datasets[tooltipItem.datasetIndex];
                            return ' ' + dataset.label + ': ' + decimalFormat(tooltipItem.yLabel, 0);
                        }
                    }
                },
                scales: {
                    xAxes: [{ scaleLabel: { display: true, labelString: cmpPayload.alineacion === 'semana_iso' ? 'Semana del año (S01-S53)' : 'Semana (YYWW)' } }],
                    yAxes: [{ ticks: { beginAtZero: true }, scaleLabel: { display: true, labelString: 'Tallos' } }]
                }
            }
        });
    }

    function filtrarFilasComparador(filas) {
        const q = ($('#dtkCmpBuscar').val() || '').trim().toLowerCase();
        const est = $('#dtkCmpFiltroEstadoVar').val() || '';

        return filas.filter((f) => {
            if (q !== '') {
                const texto = [f.item, f.color, f.flor, f.semana, f.mercado, f.submercado].filter(Boolean).join(' ').toLowerCase();
                if (!texto.includes(q)) return false;
            }
            if (est !== '' && f.a !== undefined && f.b !== undefined) {
                if (est === 'nuevas' && !(f.a <= 0 && f.b > 0)) return false;
                if (est === 'eliminadas' && !(f.a > 0 && f.b <= 0)) return false;
                if (est === 'suben' && !(f.b > f.a && f.a > 0)) return false;
                if (est === 'bajan' && !(f.b < f.a && f.b > 0)) return false;
            }
            return true;
        });
    }

    function renderTablaComparacion() {
        const $head = $('#dtkCmpHead');
        const $body = $('#dtkCmpBody');
        const $foot = $('#dtkCmpFoot');
        const columnas = CMP_COLUMNAS_NIVEL[cmpNivel] || CMP_COLUMNAS_NIVEL.item;
        const nombreA = cmpPayload ? (cmpPayload.labelA || cmpPayload.grupoA) : 'Grupo A';
        const nombreB = cmpPayload ? (cmpPayload.labelB || cmpPayload.grupoB) : 'Grupo B';

        const numericas = [
            { campo: 'a', titulo: 'A: ' + nombreA },
            { campo: 'b', titulo: 'B: ' + nombreB },
            { campo: 'dif', titulo: 'Diferencia (B − A)' },
            { campo: 'pct', titulo: 'Var. %' },
            { campo: 'estado', titulo: 'Estado' }
        ];

        const flecha = function (campo) {
            if (cmpOrden.campo !== campo) return '';
            return ' <span class="material-icons align-middle" style="font-size:0.9rem;">' + (cmpOrden.asc ? 'arrow_upward' : 'arrow_downward') + '</span>';
        };

        let headHtml = '';
        columnas.forEach(function (col) {
            headHtml += `<th class="${col.clase} dtk-cmp-sortable" data-campo="${col.campo}">${escapeHtml(col.titulo)}${flecha(col.campo)}</th>`;
        });
        numericas.forEach(function (col) {
            const align = col.campo === 'estado' ? 'text-center' : 'text-end';
            headHtml += `<th class="${align} dtk-cmp-sortable" data-campo="${col.campo}">${escapeHtml(col.titulo)}${flecha(col.campo)}</th>`;
        });
        $head.html(headHtml);

        const totalColumnas = columnas.length + numericas.length;
        let origen = [];
        if (cmpPayload) {
            if (cmpNivel === 'item') origen = cmpPayload.porItem || [];
            else if (cmpNivel === 'flor_color') origen = cmpPayload.porFlorColor || [];
            else if (cmpNivel === 'submercado') origen = cmpPayload.porSubmercado || [];
            else origen = cmpPayload.porSemana || [];
        }

        let filas = origen.map(function (f) {
            const copia = Object.assign({}, f);
            copia.dif = (f.b || 0) - (f.a || 0);
            copia.pct = variacionPct(f.a || 0, f.b || 0);
            if ((f.a || 0) <= 0 && (f.b || 0) > 0) copia.estado = 'Nueva';
            else if ((f.a || 0) > 0 && (f.b || 0) <= 0) copia.estado = 'Eliminada';
            else if (Math.abs(copia.dif) < 0.01) copia.estado = 'Igual';
            else if (copia.dif > 0) copia.estado = 'Aumenta';
            else copia.estado = 'Disminuye';
            return copia;
        });

        filas = filtrarFilasComparador(filas);

        if (cmpOrden.campo) {
            const campo = cmpOrden.campo;
            const dir = cmpOrden.asc ? 1 : -1;
            filas.sort(function (x, y) {
                let vx = x[campo];
                let vy = y[campo];
                if (campo === 'pct') {
                    vx = vx === null ? Infinity : vx;
                    vy = vy === null ? Infinity : vy;
                }
                if (typeof vx === 'number' && typeof vy === 'number') return (vx - vy) * dir;
                return String(vx).localeCompare(String(vy), 'es', { numeric: true }) * dir;
            });
        }

        let sumA = 0;
        let sumB = 0;

        if (filas.length === 0) {
            $body.html(`<tr><td colspan="${totalColumnas}" class="text-center text-muted py-3">Sin datos para mostrar</td></tr>`);
        } else {
            let html = '';
            filas.forEach(function (f) {
                sumA += f.a || 0;
                sumB += f.b || 0;
                let badgeEst = '<span class="badge rounded-pill bg-light text-secondary">Igual</span>';
                if (f.estado === 'Nueva') badgeEst = '<span class="badge rounded-pill bg-primary">Nueva</span>';
                else if (f.estado === 'Eliminada') badgeEst = '<span class="badge rounded-pill bg-secondary">Eliminada</span>';
                else if (f.estado === 'Aumenta') badgeEst = '<span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">Aumenta</span>';
                else if (f.estado === 'Disminuye') badgeEst = '<span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle">Disminuye</span>';

                html += '<tr>';
                columnas.forEach(function (col) {
                    html += `<td class="${col.clase}">${escapeHtml(f[col.campo])}</td>`;
                });
                html += `<td class="text-end">${decimalFormat(f.a, 0)}</td>`
                    + `<td class="text-end">${decimalFormat(f.b, 0)}</td>`
                    + `<td class="text-end ${claseSigno(f.dif)}">${formatDif(f.dif)}</td>`
                    + `<td class="text-end ${claseSigno(f.pct === null ? 1 : f.pct)}">${formatPct(f.pct)}</td>`
                    + `<td class="text-center">${badgeEst}</td>`
                    + '</tr>';
            });
            $body.html(html);
        }

        const totalDif = sumB - sumA;
        const totalPct = variacionPct(sumA, sumB);
        let footHtml = '';
        columnas.forEach(function (col, idx) {
            footHtml += `<td class="${col.clase}">${idx === 0 ? 'Total (' + filas.length + ')' : ''}</td>`;
        });
        footHtml += `<td class="text-end">${decimalFormat(sumA, 0)}</td>`
            + `<td class="text-end">${decimalFormat(sumB, 0)}</td>`
            + `<td class="text-end ${claseSigno(totalDif)}">${formatDif(totalDif)}</td>`
            + `<td class="text-end ${claseSigno(totalPct === null ? 1 : totalPct)}">${formatPct(totalPct)}</td>`
            + '<td></td>';
        $foot.html(footHtml);
    }

    // --- MODO 2: COMPARATIVO MULTI-AÑO (ÚLTIMOS 3 AÑOS) ---
    function cargarComparacionMultiAnio() {
        const params = construirFiltros();
        params.modo = 'multi_anio';
        params.g1 = $('#dtkMultiGrupo1').val() || '';
        params.a1 = $('#dtkMultiAnio1').val() || '';
        params.g2 = $('#dtkMultiGrupo2').val() || '';
        params.a2 = $('#dtkMultiAnio2').val() || '';
        params.g3 = $('#dtkMultiGrupo3').val() || '';
        params.a3 = $('#dtkMultiAnio3').val() || '';
        params.semestre_multi = $('#dtkMultiSemestre').val() || '';

        const seleccionados = [params.g1, params.g2, params.g3].filter(Boolean);
        if (seleccionados.length < 2) {
            setCmpStatus('warning', 'Seleccione al menos 2 demandas/años para el comparativo multi-año.');
            return;
        }

        if (cmpXhr) cmpXhr.abort();
        setCmpStatus('muted', 'Calculando comparativo histórico multi-año...');
        cmpXhr = $.ajax({
            url: getEndpointUrl('ajax/demanda_tika_comparar.php'),
            method: 'GET',
            data: params,
            dataType: 'json'
        }).done(function (resp) {
            if (!resp || resp.ok !== true) {
                setCmpStatus('warning', (resp && resp.message) ? resp.message : 'No se pudo calcular el comparativo multi-año.');
                multiPayload = null;
            } else {
                multiPayload = resp;
                const nombres = (resp.slots || []).map((s) => s.label).join(' vs ');
                setCmpStatus('muted', `Comparativo Multi-Año activo: ${nombres}`);
            }
            renderKpisMultiAnio();
            renderChartMultiAnio();
            renderTablaMultiAnio();
        }).fail(function (xhr, status) {
            if (status === 'abort') return;
            setCmpStatus('danger', 'Error al consultar el comparativo multi-año.');
        }).always(function () {
            cmpXhr = null;
        });
    }

    function renderKpisMultiAnio() {
        const $kpis = $('#dtkCmpKpis');
        if (!multiPayload || !Array.isArray(multiPayload.slots)) {
            $kpis.empty();
            return;
        }
        const slots = multiPayload.slots;
        const tg = multiPayload.totalesGenerales || { totales: [], s1: [], s2: [] };
        const varsPorSlot = multiPayload.variedadesPorSlot || [];

        let html = '';
        slots.forEach((slot, idx) => {
            const tot = tg.totales[idx] || 0;
            const s1 = tg.s1[idx] || 0;
            const s2 = tg.s2[idx] || 0;
            const nVar = varsPorSlot[idx] || 0;
            html += `<div class="dtk-cmp-kpi">
                <div class="lbl" title="${escapeHtml(slot.label)}">${escapeHtml(slot.label)}</div>
                <div class="val">${decimalFormat(tot, 0)} tallos</div>
                <div class="small text-muted mt-1">S1: ${decimalFormat(s1, 0)} • S2: ${decimalFormat(s2, 0)} • ${nVar} var.</div>
            </div>`;
        });

        const n = slots.length;
        const ult = tg.totales[n - 1] || 0;
        const ant = tg.totales[n - 2] || 0;
        const dif = ult - ant;
        const pct = variacionPct(ant, ult);

        html += `<div class="dtk-cmp-kpi">
            <div class="lbl">Variación (${escapeHtml(slots[n - 1].short)} vs ${escapeHtml(slots[n - 2].short)})</div>
            <div class="val ${claseSigno(dif)}">${formatDif(dif)} (${formatPct(pct)})</div>
            <div class="small text-muted mt-1">Comparación último vs anterior</div>
        </div>`;

        $kpis.html(html);
    }

    function renderChartMultiAnio() {
        const canvas = document.getElementById('dtkChartComparar');
        if (!canvas) return;
        if (chartComparar) {
            chartComparar.destroy();
            chartComparar = null;
        }
        if (!multiPayload || !Array.isArray(multiPayload.slots)) return;

        const slots = multiPayload.slots;
        const filasSem = (multiPayload.porSemanaIso || []).filter((r) => r.totales.some((v) => v > 0));
        const labels = filasSem.map((r) => r.semana);
        const coloresSlot = ['#2563eb', '#f97316', '#16a34a', '#9333ea'];

        const datasets = slots.map((slot, idx) => ({
            label: slot.label,
            data: filasSem.map((r) => r.totales[idx] || 0),
            borderColor: coloresSlot[idx % coloresSlot.length],
            backgroundColor: coloresSlot[idx % coloresSlot.length],
            fill: false,
            tension: 0.25,
            pointRadius: 2.2,
            borderWidth: 2.2
        }));

        chartComparar = new Chart(canvas, {
            type: 'line',
            data: { labels: labels, datasets: datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: true, position: 'bottom' },
                tooltips: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function (tooltipItem, data) {
                            const ds = data.datasets[tooltipItem.datasetIndex];
                            return ' ' + ds.label + ': ' + decimalFormat(tooltipItem.yLabel, 0);
                        }
                    }
                },
                scales: {
                    xAxes: [{ scaleLabel: { display: true, labelString: 'Semana del Año (S01 - S52)' } }],
                    yAxes: [{ ticks: { beginAtZero: true }, scaleLabel: { display: true, labelString: 'Tallos demandados' } }]
                }
            }
        });
    }

    function renderTablaMultiAnio() {
        const $head = $('#dtkCmpHead');
        const $body = $('#dtkCmpBody');
        const $foot = $('#dtkCmpFoot');

        if (!multiPayload || !Array.isArray(multiPayload.slots)) {
            $head.empty();
            $body.html('<tr><td class="text-center text-muted py-3">Sin datos</td></tr>');
            $foot.empty();
            return;
        }

        const slots = multiPayload.slots;
        const n = slots.length;
        const columnas = CMP_COLUMNAS_NIVEL[cmpNivel] || CMP_COLUMNAS_NIVEL.item;

        const flecha = function (campo) {
            if (cmpOrden.campo !== campo) return '';
            return ' <span class="material-icons align-middle" style="font-size:0.9rem;">' + (cmpOrden.asc ? 'arrow_upward' : 'arrow_downward') + '</span>';
        };

        let headHtml = '';
        columnas.forEach((col) => {
            headHtml += `<th class="${col.clase} dtk-cmp-sortable" data-campo="${col.campo}">${escapeHtml(col.titulo)}${flecha(col.campo)}</th>`;
        });

        const mostrarS1S2 = cmpNivel !== 'semana' && !multiPayload.semestre;
        slots.forEach((slot, idx) => {
            if (mostrarS1S2) {
                headHtml += `<th class="text-end small text-muted dtk-cmp-sortable" data-campo="s1_${idx}">${escapeHtml(slot.short)} S1${flecha('s1_' + idx)}</th>`;
                headHtml += `<th class="text-end small text-muted dtk-cmp-sortable" data-campo="s2_${idx}">${escapeHtml(slot.short)} S2${flecha('s2_' + idx)}</th>`;
            }
            headHtml += `<th class="text-end dtk-col-total dtk-cmp-sortable" data-campo="tot_${idx}">${escapeHtml(slot.short)} Total${flecha('tot_' + idx)}</th>`;
        });

        headHtml += `<th class="text-end dtk-cmp-sortable" data-campo="dif_ult">Dif. (${escapeHtml(slots[n - 1].short)} − ${escapeHtml(slots[n - 2].short)})${flecha('dif_ult')}</th>`;
        headHtml += `<th class="text-end dtk-cmp-sortable" data-campo="pct_ult">Var. %${flecha('pct_ult')}</th>`;
        $head.html(headHtml);

        let origen = [];
        if (cmpNivel === 'item') origen = multiPayload.porVariedad || [];
        else if (cmpNivel === 'flor_color') origen = multiPayload.porFlorColor || [];
        else if (cmpNivel === 'submercado') origen = multiPayload.porSubmercado || [];
        else origen = multiPayload.porSemanaIso || [];

        const q = ($('#dtkCmpBuscar').val() || '').trim().toLowerCase();
        const est = $('#dtkCmpFiltroEstadoVar').val() || '';

        let filas = origen.map((r) => {
            const obj = Object.assign({}, r);
            slots.forEach((_, idx) => {
                obj[`tot_${idx}`] = (r.totales && r.totales[idx]) ? r.totales[idx] : 0;
                obj[`s1_${idx}`] = (r.s1 && r.s1[idx]) ? r.s1[idx] : 0;
                obj[`s2_${idx}`] = (r.s2 && r.s2[idx]) ? r.s2[idx] : 0;
            });
            const vAnt = obj[`tot_${n - 2}`] || 0;
            const vUlt = obj[`tot_${n - 1}`] || 0;
            obj.dif_ult = vUlt - vAnt;
            obj.pct_ult = variacionPct(vAnt, vUlt);
            return obj;
        }).filter((f) => {
            // Omitir filas totalmente en cero
            const algunValor = slots.some((_, idx) => f[`tot_${idx}`] > 0);
            if (!algunValor) return false;
            if (q !== '') {
                const txt = [f.item, f.color, f.flor, f.semana, f.mercado, f.submercado].filter(Boolean).join(' ').toLowerCase();
                if (!txt.includes(q)) return false;
            }
            if (est !== '') {
                const vAnt = f[`tot_${n - 2}`] || 0;
                const vUlt = f[`tot_${n - 1}`] || 0;
                if (est === 'nuevas' && !(vAnt <= 0 && vUlt > 0)) return false;
                if (est === 'eliminadas' && !(vAnt > 0 && vUlt <= 0)) return false;
                if (est === 'suben' && !(vUlt > vAnt && vAnt > 0)) return false;
                if (est === 'bajan' && !(vUlt < vAnt && vUlt > 0)) return false;
            }
            return true;
        });

        if (cmpOrden.campo) {
            const c = cmpOrden.campo;
            const dir = cmpOrden.asc ? 1 : -1;
            filas.sort((x, y) => {
                let vx = x[c];
                let vy = y[c];
                if (c === 'pct_ult') {
                    vx = vx === null ? Infinity : vx;
                    vy = vy === null ? Infinity : vy;
                }
                if (typeof vx === 'number' && typeof vy === 'number') return (vx - vy) * dir;
                return String(vx).localeCompare(String(vy), 'es', { numeric: true }) * dir;
            });
        }

        const totalCols = columnas.length + (slots.length * (mostrarS1S2 ? 3 : 1)) + 2;
        const sumTot = Array(n).fill(0);
        const sumS1 = Array(n).fill(0);
        const sumS2 = Array(n).fill(0);

        if (filas.length === 0) {
            $body.html(`<tr><td colspan="${totalCols}" class="text-center text-muted py-3">Sin datos para mostrar</td></tr>`);
        } else {
            let html = '';
            filas.forEach((f) => {
                html += '<tr>';
                columnas.forEach((col) => {
                    html += `<td class="${col.clase}">${escapeHtml(f[col.campo])}</td>`;
                });
                slots.forEach((_, idx) => {
                    sumTot[idx] += f[`tot_${idx}`] || 0;
                    sumS1[idx] += f[`s1_${idx}`] || 0;
                    sumS2[idx] += f[`s2_${idx}`] || 0;
                    if (mostrarS1S2) {
                        html += `<td class="text-end text-muted">${decimalFormat(f[`s1_${idx}`], 0)}</td>`;
                        html += `<td class="text-end text-muted">${decimalFormat(f[`s2_${idx}`], 0)}</td>`;
                    }
                    html += `<td class="text-end dtk-col-total">${decimalFormat(f[`tot_${idx}`], 0)}</td>`;
                });
                html += `<td class="text-end ${claseSigno(f.dif_ult)}">${formatDif(f.dif_ult)}</td>`;
                html += `<td class="text-end ${claseSigno(f.pct_ult === null ? 1 : f.pct_ult)}">${formatPct(f.pct_ult)}</td>`;
                html += '</tr>';
            });
            $body.html(html);
        }

        let footHtml = '';
        columnas.forEach((col, idx) => {
            footHtml += `<td class="${col.clase}">${idx === 0 ? 'Total (' + filas.length + ')' : ''}</td>`;
        });
        slots.forEach((_, idx) => {
            if (mostrarS1S2) {
                footHtml += `<td class="text-end">${decimalFormat(sumS1[idx], 0)}</td>`;
                footHtml += `<td class="text-end">${decimalFormat(sumS2[idx], 0)}</td>`;
            }
            footHtml += `<td class="text-end">${decimalFormat(sumTot[idx], 0)}</td>`;
        });
        const difFoot = sumTot[n - 1] - sumTot[n - 2];
        const pctFoot = variacionPct(sumTot[n - 2], sumTot[n - 1]);
        footHtml += `<td class="text-end ${claseSigno(difFoot)}">${formatDif(difFoot)}</td>`;
        footHtml += `<td class="text-end ${claseSigno(pctFoot === null ? 1 : pctFoot)}">${formatPct(pctFoot)}</td>`;
        $foot.html(footHtml);
    }

    // =========================================================================
    // PESTAÑA 3: CATÁLOGO DE DEMANDAS (AÑO, PERÍODO E IMPORTACIÓN)
    // =========================================================================

    function initCatalogo() {
        renderTablaCatalogo();
        renderTablaArchivosRed();

        $('#dtkCatFiltroAnio, #dtkCatFiltroPeriodo').on('change', renderTablaCatalogo);

        // Cambiar pestaña Red vs Subir Archivo en el modal de importación
        $('[data-imp-origen]').on('click', function () {
            $('[data-imp-origen]').removeClass('active');
            $(this).addClass('active');
            const origen = $(this).data('imp-origen');
            if (origen === 'archivo') {
                $('#dtkImpAccion').val('importar_archivo');
                $('#dtkImpSeccionRed').addClass('d-none');
                $('#dtkImpSeccionArchivo').removeClass('d-none');
            } else {
                $('#dtkImpAccion').val('importar_red');
                $('#dtkImpSeccionArchivo').addClass('d-none');
                $('#dtkImpSeccionRed').removeClass('d-none');
            }
        });

        // Al elegir un archivo de red en el modal, autocompletar Año, Período y Etiqueta sugeridos
        $('#dtkImpSelectRed').on('change', function () {
            const $opt = $(this).find('option:selected');
            const anio = $opt.data('anio');
            const per = $opt.data('periodo');
            const alias = $opt.data('alias');
            const origen = $opt.data('origen') || '';
            if (anio) $('#dtkImpAnio').val(anio);
            if (per) $('#dtkImpPeriodo').val(per);
            if (alias) $('#dtkImpAlias').val(alias);
            $('#dtkImpFiltroOrigen').val(origen);
        });

        // Guardar edición de Año y Período
        $('#dtkFormEditarMeta').on('submit', function (e) {
            e.preventDefault();
            const $btn = $('#dtkBtnGuardarMeta');
            $btn.prop('disabled', true);

            const payload = {
                accion: 'guardar_meta',
                grupo_demanda: $('#dtkMetaGrupo').val(),
                anio: $('#dtkMetaAnio').val(),
                periodo: $('#dtkMetaPeriodo').val(),
                alias: $('#dtkMetaAlias').val(),
                descripcion: $('#dtkMetaDescripcion').val(),
                oficial: $('#dtkMetaOficial').is(':checked') ? 1 : 0,
                activo: $('#dtkMetaActivo').is(':checked') ? 1 : 0
            };

            $.ajax({
                url: getEndpointUrl('ajax/demanda_tika_catalogo.php'),
                method: 'POST',
                data: payload,
                dataType: 'json'
            }).done(function (resp) {
                if (resp && resp.ok) {
                    catalogoGrupos = resp.catalogo || catalogoGrupos;
                    refrescarSelectoresCatalogo();
                    renderTablaCatalogo();
                    renderKpisSuperiores(ultimoPayload || {});
                    const modalEl = document.getElementById('dtkModalEditarMeta');
                    if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                        bootstrap.Modal.getInstance(modalEl).hide();
                    }
                    notify(resp.message || 'Clasificación guardada.', 'success');
                } else {
                    notify((resp && resp.message) || 'No se pudo guardar.', 'danger');
                }
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Error al guardar metadatos.';
                notify(msg, 'danger');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // Ejecutar importación de demanda (Red o Archivo subido)
        $('#dtkFormImportar').on('submit', function (e) {
            e.preventDefault();
            const $btn = $('#dtkBtnEjecutarImportacion');
            $btn.prop('disabled', true).text('Importando...');

            const formData = new FormData(this);
            if (!$('#dtkImpOficial').is(':checked')) {
                formData.set('oficial', '0');
            }

            $.ajax({
                url: getEndpointUrl('ajax/demanda_tika_catalogo.php'),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json'
            }).done(function (resp) {
                if (resp && resp.ok) {
                    catalogoGrupos = resp.catalogo || catalogoGrupos;
                    archivosRed = resp.archivosRed || archivosRed;
                    refrescarSelectoresCatalogo();
                    renderTablaCatalogo();
                    renderTablaArchivosRed();
                    const modalEl = document.getElementById('dtkModalImportar');
                    if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                        bootstrap.Modal.getInstance(modalEl).hide();
                    }
                    notify(resp.message || 'Demanda importada correctamente.', 'success');
                    cargarDatos();
                } else {
                    notify((resp && resp.message) || 'Error al importar demanda.', 'danger');
                }
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Error en el servidor durante la importación.';
                notify(msg, 'danger');
            }).always(function () {
                $btn.prop('disabled', false).html('<span class="material-icons align-middle me-1" style="font-size:1rem;">cloud_upload</span>Importar y Catalogar');
            });
        });

        // Sincronizar histórico de 3 años en 1 clic
        $('#dtkBtnCargarHistorico3Anios').on('click', function () {
            const $btn = $(this);
            $btn.prop('disabled', true);
            notify('Sincronizando demandas históricas de los últimos 3 años desde la red...', 'info');

            $.ajax({
                url: getEndpointUrl('ajax/demanda_tika_catalogo.php'),
                method: 'POST',
                data: { accion: 'cargar_historico_3anios' },
                dataType: 'json'
            }).done(function (resp) {
                if (resp && resp.ok) {
                    catalogoGrupos = resp.catalogo || catalogoGrupos;
                    archivosRed = resp.archivosRed || archivosRed;
                    refrescarSelectoresCatalogo();
                    renderTablaCatalogo();
                    renderTablaArchivosRed();
                    preconfigurarSlotsMultiAnio();
                    notify(resp.message || 'Histórico de 3 años sincronizado.', 'success');
                } else {
                    notify((resp && resp.message) || 'No se pudo sincronizar el histórico.', 'warning');
                }
            }).fail(function () {
                notify('Error al sincronizar el histórico desde la red.', 'danger');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });
    }

    function refrescarSelectoresCatalogo() {
        const anios = Array.from(new Set(catalogoGrupos.map((c) => c.anio).filter((a) => a > 0))).sort((a, b) => b - a);
        const periodos = Array.from(new Set(catalogoGrupos.map((c) => c.periodo).filter(Boolean))).sort();

        // Actualizar selectores rápidos de Año y Período
        ['#dtkQuickAnio', '#dtkCatFiltroAnio'].forEach((selId) => {
            const $s = $(selId);
            const val = $s.val();
            $s.find('option:not(:first)').remove();
            anios.forEach((a) => $s.append(new Option(selId === '#dtkCatFiltroAnio' ? `Año ${a}` : a, a)));
            $s.val(val);
        });

        ['#dtkQuickPeriodo', '#dtkCatFiltroPeriodo'].forEach((selId) => {
            const $s = $(selId);
            const val = $s.val();
            $s.find('option:not(:first)').remove();
            periodos.forEach((p) => $s.append(new Option(p, p)));
            $s.val(val);
        });

        filtrarOpcionesQuickGrupo($('#dtkQuickAnio').val() || '', $('#dtkQuickPeriodo').val() || '');

        // Actualizar selectores del comparador
        ['#dtkCmpGrupoA', '#dtkCmpGrupoB', '#dtkMultiGrupo1', '#dtkMultiGrupo2', '#dtkMultiGrupo3'].forEach((id) => {
            const $s = $(id);
            const val = $s.val();
            $s.find('option:not(:first)').remove();
            catalogoGrupos.forEach((cg) => {
                const lbl = id.startsWith('#dtkMulti') ? cg.etiqueta_corta : cg.etiqueta_completa;
                $s.append(new Option(lbl, cg.grupo_demanda, false, cg.grupo_demanda === val));
            });
            $s.val(val).trigger('change.select2');
        });
    }

    function renderTablaCatalogo() {
        const $tbody = $('#dtkCatalogoBody');
        if (!$tbody.length) return;

        const filtroAnio = $('#dtkCatFiltroAnio').val() || '';
        const filtroPer = $('#dtkCatFiltroPeriodo').val() || '';

        const filas = catalogoGrupos.filter((c) => {
            if (filtroAnio && String(c.anio) !== String(filtroAnio)) return false;
            if (filtroPer && String(c.periodo) !== String(filtroPer)) return false;
            return true;
        });

        if (filas.length === 0) {
            $tbody.html('<tr><td colspan="11" class="text-center text-muted py-3">No hay grupos de demanda para este filtro.</td></tr>');
            return;
        }

        let html = '';
        filas.forEach((c) => {
            const bAnio = `<span class="badge rounded-pill ${badgeAnioClass(c.anio)} px-2 py-1">${c.anio || 'S/A'}</span>`;
            const bPer = `<span class="badge rounded-pill badge-periodo px-2 py-1">${escapeHtml(c.periodo || '-')}</span>`;
            const bOficial = Number(c.oficial) === 1
                ? '<span class="badge rounded-pill bg-success me-1" title="Demanda Oficial de este Año/Período"><span class="material-icons align-middle" style="font-size:0.75rem;">star</span> Oficial</span>'
                : '';
            const bActivo = Number(c.activo) === 1
                ? '<span class="badge rounded-pill bg-light text-dark border">Activo</span>'
                : '<span class="badge rounded-pill bg-secondary">Inactivo</span>';
            const aniosDatosStr = (c.anios_datos || []).join(', ');

            html += `<tr>
                <td>${bAnio}</td>
                <td>${bPer}</td>
                <td>
                    <div class="fw-semibold text-dark">${escapeHtml(c.alias || c.grupo_demanda)}</div>
                    ${c.descripcion ? `<div class="small text-muted">${escapeHtml(c.descripcion)}</div>` : ''}
                </td>
                <td><code>${escapeHtml(c.grupo_demanda)}</code></td>
                <td><span class="badge bg-light text-dark border">${escapeHtml(c.semana_min)} → ${escapeHtml(c.semana_max)}</span> <span class="small text-muted">(${c.total_semanas} sem)</span></td>
                <td><span class="small fw-semibold">${escapeHtml(aniosDatosStr)}</span></td>
                <td class="text-end fw-semibold">${decimalFormat(c.variedades, 0)}</td>
                <td class="text-end text-muted">${decimalFormat(c.filas, 0)}</td>
                <td class="text-end fw-bold">${decimalFormat(c.total_tallos, 0)}</td>
                <td class="text-center">${bOficial}${bActivo}</td>
                <td class="text-end">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-teal" onclick="DemandaTika.explorarGrupo('${escapeHtml(c.grupo_demanda)}')" title="Abrir esta demanda en el Explorador y Pivote">
                            <span class="material-icons align-middle" style="font-size:0.95rem;">visibility</span>
                        </button>
                        <button type="button" class="btn btn-outline-primary" onclick="DemandaTika.enviarAComparador('${escapeHtml(c.grupo_demanda)}', 'A')" title="Usar como Grupo A (Base) en el Comparador">
                            A
                        </button>
                        <button type="button" class="btn btn-outline-success" onclick="DemandaTika.enviarAComparador('${escapeHtml(c.grupo_demanda)}', 'B')" title="Usar como Grupo B (Comparar) en el Comparador">
                            B
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="DemandaTika.abrirModalEditar('${escapeHtml(c.grupo_demanda)}')" title="Editar Año, Período y Etiqueta">
                            <span class="material-icons align-middle" style="font-size:0.95rem;">edit</span>
                        </button>
                        <button type="button" class="btn btn-outline-danger" onclick="DemandaTika.eliminarGrupo('${escapeHtml(c.grupo_demanda)}')" title="Eliminar grupo de demanda">
                            <span class="material-icons align-middle" style="font-size:0.95rem;">delete_outline</span>
                        </button>
                    </div>
                </td>
            </tr>`;
        });
        $tbody.html(html);
    }

    function renderTablaArchivosRed() {
        const $tbody = $('#dtkArchivosRedBody');
        if (!$tbody.length) return;

        if (!archivosRed || archivosRed.length === 0) {
            $tbody.html('<tr><td colspan="8" class="text-center text-muted py-3">No se detectaron archivos CSV de demanda en la carpeta de red.</td></tr>');
            return;
        }

        let html = '';
        archivosRed.forEach((ar, idx) => {
            const estadoBd = ar.cargado
                ? '<span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">Cargado en BD</span>'
                : '<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">Disponible en red</span>';

            html += `<tr>
                <td class="fw-semibold">${escapeHtml(ar.archivo)}</td>
                <td><code>${escapeHtml(ar.grupo)}</code></td>
                <td><span class="badge rounded-pill ${badgeAnioClass(ar.anio_sugerido)}">${ar.anio_sugerido}</span></td>
                <td><span class="badge rounded-pill badge-periodo">${escapeHtml(ar.periodo_sug)}</span></td>
                <td class="small text-muted">${escapeHtml(ar.fecha_archivo)}</td>
                <td class="text-end small text-muted">${decimalFormat(ar.size_kb, 1)} KB</td>
                <td class="text-center">${estadoBd}</td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-teal" onclick="DemandaTika.prepararImportacionRed(${idx})">
                        <span class="material-icons align-middle me-1" style="font-size:0.95rem;">download_for_offline</span>
                        ${ar.cargado ? 'Recargar / Catalogar' : 'Importar a BD'}
                    </button>
                </td>
            </tr>`;
        });
        $tbody.html(html);
    }

    function explorarGrupo(grupo) {
        const map = getCatalogMap();
        const info = map[grupo];
        actualizandoFiltros = true;
        $('#dtkFiltroAnioCat').val([]).trigger('change');
        $('#dtkFiltroPeriodoCat').val([]).trigger('change');
        $('#dtkQuickAnio').val('');
        $('#dtkQuickPeriodo').val('');
        filtrarOpcionesQuickGrupo('', '');
        $('#dtkQuickGrupo').val(grupo);
        $('#dtkFiltroGrupo').val([grupo]).trigger('change');

        if (info && info.semana_min && info.semana_max) {
            const sMin = String(info.semana_min);
            const sMax = String(info.semana_max);
            if ($('#dtkFiltroSemanaDesde option[value="' + sMin + '"]').length === 0) {
                $('#dtkFiltroSemanaDesde').append(new Option(sMin, sMin, false, true));
            }
            if ($('#dtkFiltroSemanaHasta option[value="' + sMax + '"]').length === 0) {
                $('#dtkFiltroSemanaHasta').append(new Option(sMax, sMax, false, true));
            }
            $('#dtkFiltroSemanaDesde').val(sMin).trigger('change');
            $('#dtkFiltroSemanaHasta').val(sMax).trigger('change');
        }
        actualizandoFiltros = false;
        actualizarBadgeFiltros();

        const tabBtn = document.getElementById('tab-explorador-btn');
        if (tabBtn && window.bootstrap && window.bootstrap.Tab) {
            bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        }
        cargarDatos();
        notify(`Explorando demanda: ${getGrupoLabel(grupo, true)}`, 'info');
    }

    function enviarAComparador(grupo, lado) {
        $('#dtkCmpModoGroup button[data-modo="grupos"]').trigger('click');
        if (lado === 'A') {
            $('#dtkCmpGrupoA').val(grupo).trigger('change');
        } else {
            $('#dtkCmpGrupoB').val(grupo).trigger('change');
        }
        const tabBtn = document.getElementById('tab-comparativo-btn');
        if (tabBtn && window.bootstrap && window.bootstrap.Tab) {
            bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        }
        cargarComparacionGrupos();
        notify(`Grupo asignado como Grupo ${lado} en el comparador`, 'info');
    }

    function abrirModalEditar(grupo) {
        const map = getCatalogMap();
        const c = map[grupo];
        if (!c) return;

        $('#dtkMetaGrupo').val(c.grupo_demanda);
        $('#dtkMetaAnio').val(c.anio || new Date().getFullYear());
        $('#dtkMetaPeriodo').val(c.periodo || 'S1-S2');
        $('#dtkMetaAlias').val(c.alias || c.grupo_demanda);
        $('#dtkMetaDescripcion').val(c.descripcion || '');
        $('#dtkMetaOficial').prop('checked', Number(c.oficial) === 1);
        $('#dtkMetaActivo').prop('checked', Number(c.activo) === 1);

        const modalEl = document.getElementById('dtkModalEditarMeta');
        if (modalEl && window.bootstrap && window.bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    function prepararImportacionRed(idx) {
        const ar = archivosRed[idx];
        if (!ar) return;

        $('#dtkImpTabRed').trigger('click');
        $('#dtkImpSelectRed').val(ar.archivo);
        $('#dtkImpFiltroOrigen').val(ar.archivo === 'compara_demandas.csv' ? ar.grupo : '');
        $('#dtkImpAnio').val(ar.anio_sugerido || new Date().getFullYear());
        $('#dtkImpPeriodo').val(ar.periodo_sug || 'S1-S2');
        $('#dtkImpGrupoOverride').val(ar.grupo || '');
        $('#dtkImpAlias').val(ar.alias_sugerido || ar.grupo || '');
        $('#dtkImpDescripcion').val('');

        const modalEl = document.getElementById('dtkModalImportar');
        if (modalEl && window.bootstrap && window.bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    function eliminarGrupo(grupo) {
        if (!window.confirm(`¿Está seguro de eliminar el grupo de demanda "${grupo}" y todos sus registros en base de datos?`)) {
            return;
        }
        $.ajax({
            url: getEndpointUrl('ajax/demanda_tika_catalogo.php'),
            method: 'POST',
            data: { accion: 'eliminar', grupo_demanda: grupo },
            dataType: 'json'
        }).done(function (resp) {
            if (resp && resp.ok) {
                catalogoGrupos = resp.catalogo || [];
                archivosRed = resp.archivosRed || archivosRed;
                refrescarSelectoresCatalogo();
                renderTablaCatalogo();
                renderTablaArchivosRed();
                notify(resp.message || 'Grupo eliminado.', 'success');
                cargarDatos();
            } else {
                notify((resp && resp.message) || 'No se pudo eliminar el grupo.', 'danger');
            }
        }).fail(function () {
            notify('Error al intentar eliminar el grupo.', 'danger');
        });
    }

    // Exportar la tabla activa a CSV (UTF-8 con BOM para abrir directamente en Excel)
    function exportarVistaActualCsv() {
        let tableId = '#dtkTablaPivote';
        let fileName = 'demanda_pivote_variedad.csv';

        if ($('#dtkPaneComparativo').hasClass('active')) {
            tableId = '#dtkTablaComparar';
            fileName = cmpModo === 'multi_anio' ? 'comparativo_demanda_3_anios.csv' : 'comparativo_grupos_demanda.csv';
        } else if ($('#dtkPaneCatalogo').hasClass('active')) {
            tableId = '#dtkTablaCatalogo';
            fileName = 'catalogo_demandas_tika.csv';
        }

        const tableEl = document.querySelector(tableId);
        if (!tableEl) {
            notify('No se encontró tabla para exportar.', 'warning');
            return;
        }

        const rows = tableEl.querySelectorAll('thead tr, tbody tr, tfoot tr');
        const csvLines = [];
        rows.forEach((tr) => {
            const cells = tr.querySelectorAll('th, td');
            const line = [];
            cells.forEach((cell) => {
                let text = (cell.innerText || cell.textContent || '').replace(/\r?\n|\r/g, ' ').trim();
                text = text.replace(/"/g, '""');
                line.push(`"${text}"`);
            });
            if (line.length > 0) {
                csvLines.push(line.join(';'));
            }
        });

        const bom = '\uFEFF';
        const blob = new Blob([bom + csvLines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = fileName;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        notify(`Archivo ${fileName} descargado.`, 'success');
    }

    return {
        init: init,
        aplicarFiltros: cargarDatos,
        explorarGrupo: explorarGrupo,
        enviarAComparador: enviarAComparador,
        abrirModalEditar: abrirModalEditar,
        prepararImportacionRed: prepararImportacionRed,
        eliminarGrupo: eliminarGrupo,
        limpiarFiltros: function () {
            actualizandoFiltros = true;
            $('#dtkFiltroAnioCat, #dtkFiltroPeriodoCat, #dtkFiltroFlor, #dtkFiltroColor, #dtkFiltroMercado, #dtkFiltroSubmercado, #dtkFiltroItem').val(null).trigger('change');
            $('#dtkFiltroSemestreDatos').val('');
            $('#dtkResumenFiltroFlor').val('');
            $('#dtkResumenBuscarFC').val('');
            ultimoAgrupadorResumen = '';
            $('#dtkQuickAnio').val('');
            $('#dtkQuickPeriodo').val('');
            filtrarOpcionesQuickGrupo('', '');
            if (defaultGrupo) {
                $('#dtkQuickGrupo').val(defaultGrupo);
                $('#dtkFiltroGrupo').val([defaultGrupo]).trigger('change');
            } else {
                $('#dtkQuickGrupo').val('__ALL__');
                $('#dtkFiltroGrupo').val(null).trigger('change');
            }
            $('#dtkFiltroSemanaDesde').val(defaultSemanaDesde).trigger('change');
            $('#dtkFiltroSemanaHasta').val(defaultSemanaHasta).trigger('change');
            actualizandoFiltros = false;
            actualizarBadgeFiltros();
            actualizarOpcionesFiltros();
            cargarDatos();
        }
    };
})();

document.addEventListener('DOMContentLoaded', DemandaTika.init);
