/**
 * Control de Siembras de Reemplazo — Analítica interactiva (ES6+ / Chart.js 2.8 / DataTables BS5)
 */
(() => {
    'use strict';

    const state = {
        metric: 'plantas',         // 'plantas' | 'registros'
        group: 'mes',              // 'mes' | 'semana' | 'anio'
        transFilter: 'CAMBIOS',    // 'CAMBIOS' | 'DIFERENTE_COLOR' | 'TODOS'
        data: null,
        chartEvo: null,
        chartDona: null,
        dtDetalle: null,
    };

    const COLOR_MAP = {
        'ROJO': '#dc2626',
        'BLANCO': '#ffffff',
        'ROSADO': '#f472b6',
        'ROSADO OSCURO': '#db2777',
        'AMARILLO': '#facc15',
        'NARANJA': '#f97316',
        'VERDE': '#16a34a',
        'LILA': '#a78bfa',
        'PURPURA': '#7c3aed',
        'BURGUNDY': '#881337',
        'DURAZNO': '#fdba74',
        'CREMA': '#fef3c7',
        'CARAMELO': '#b45309',
        'ENVEJECIDO': '#a8a29e',
        'ORO': '#eab308',
        'PEPPER': '#9f1239',
        'NOVEDAD': '#06b6d4',
        'BICOLOR': '#ec4899',
        'AZUL': '#2563eb',
        'NEGRO': '#1e293b',
        'SURTIDO': '#6366f1',
        'RAINBOW': '#8b5cf6',
    };

    const ESTADO_META = {
        MISMA_VARIEDAD:    { label: 'Misma Variedad',           short: 'Misma Var.',   badgeClass: 'cr-badge-mv' },
        MISMO_COLOR:       { label: 'Mismo Color (Otra Var.)',  short: 'Mismo Color',  badgeClass: 'cr-badge-mc' },
        DIFERENTE_COLOR:   { label: 'Cambio de Color',          short: 'Dif. Color',   badgeClass: 'cr-badge-dc' },
        SIN_DATO_ANTERIOR: { label: 'Sin Dato Anterior',        short: 'Sin Dato',     badgeClass: 'cr-badge-sd' },
    };

    const fmtInt = (val) => new Intl.NumberFormat('es-CO').format(Math.round(Number(val) || 0));
    const fmtPct = (val) => `${(Number(val) || 0).toFixed(1)}%`;

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const getColorHex = (colorName) => {
        const key = String(colorName || '').trim().toUpperCase();
        if (!key) return '#cbd5e1';
        if (COLOR_MAP[key]) return COLOR_MAP[key];
        for (const [k, hex] of Object.entries(COLOR_MAP)) {
            if (key.includes(k)) return hex;
        }
        return '#94a3b8';
    };

    const renderColorPill = (colorName) => {
        const clean = String(colorName || '').trim();
        if (!clean || clean.startsWith('(')) {
            return `<span class="text-muted small fst-italic">${escapeHtml(clean || 'Sin color')}</span>`;
        }
        const hex = getColorHex(clean);
        return `<span class="cr-color-pill"><span class="cr-color-dot" style="background:${hex};"></span>${escapeHtml(clean)}</span>`;
    };

    const renderEstadoBadge = (estado) => {
        const meta = ESTADO_META[estado] || { label: estado, badgeClass: 'cr-badge-sd' };
        return `<span class="badge rounded-pill ${meta.badgeClass} fw-semibold">${escapeHtml(meta.label)}</span>`;
    };

    const renderStackedBar = (pctMv, pctMc, pctDc) => `
        <div class="cr-stacked-bar" title="Misma Var.: ${fmtPct(pctMv)} | Mismo Color: ${fmtPct(pctMc)} | Cambio Color: ${fmtPct(pctDc)}">
            <div class="seg-mv" style="width:${Math.max(0, pctMv)}%;"></div>
            <div class="seg-mc" style="width:${Math.max(0, pctMc)}%;"></div>
            <div class="seg-dc" style="width:${Math.max(0, pctDc)}%;"></div>
        </div>
    `;

    const renderCumplimientoColorText = (pct) => {
        const v = Number(pct) || 0;
        let cls = 'text-danger';
        if (v >= 80) cls = 'text-success';
        else if (v >= 60) cls = 'text-warning';
        return `<span class="fw-bold ${cls}">${fmtPct(v)}</span>`;
    };

    const setLoading = (visible) => {
        const el = document.getElementById('crLoading');
        if (el) el.classList.toggle('show', visible);
    };

    const getSelectValues = (selector) => {
        const val = $(selector).val();
        if (Array.isArray(val)) return val.filter(Boolean);
        return val ? [val] : [];
    };

    const collectFilters = () => {
        const params = new URLSearchParams();
        const anio = $('#crQuickAnio').val();
        const finca = $('#crQuickFinca').val();
        const flor = $('#crQuickFlor').val();
        const fechaDesde = $('#crFechaDesde').val();
        const fechaHasta = $('#crFechaHasta').val();

        if (anio) params.append('anio', anio);
        if (finca) params.append('finca', finca);
        if (flor) params.append('flor', flor);
        if (fechaDesde) params.append('fecha_desde', fechaDesde);
        if (fechaHasta) params.append('fecha_hasta', fechaHasta);

        const multiMap = {
            estado: '#crFilterEstado',
            bloque: '#crFilterBloque',
            color_anterior: '#crFilterColorAnt',
            color_nuevo: '#crFilterColorNuevo',
            variedad_anterior: '#crFilterVarAnt',
            variedad_nueva: '#crFilterVarNueva',
            maquilador: '#crFilterMaquilador',
        };

        for (const [key, sel] of Object.entries(multiMap)) {
            const vals = getSelectValues(sel);
            vals.forEach((v) => params.append(`${key}[]`, v));
        }

        params.append('agrupacion_tiempo', state.group);
        return params;
    };

    const updateActiveFilterBadges = () => {
        const chips = [];
        let advancedCount = 0;

        const addChip = (label, onClear, isAdvanced = false) => {
            if (isAdvanced) advancedCount++;
            chips.push({ label, onClear });
        };

        const anio = $('#crQuickAnio').val();
        if (anio) addChip(`Año: ${anio}`, () => { $('#crQuickAnio').val(''); loadDashboard(); });

        const finca = $('#crQuickFinca').val();
        if (finca) addChip(`Finca: ${finca}`, () => { $('#crQuickFinca').val(''); loadDashboard(); });

        const flor = $('#crQuickFlor').val();
        if (flor) addChip(`Flor: ${flor}`, () => { $('#crQuickFlor').val(''); loadDashboard(); });

        const fDesde = $('#crFechaDesde').val();
        if (fDesde) addChip(`Desde: ${fDesde}`, () => { $('#crFechaDesde').val(''); loadDashboard(); }, true);

        const fHasta = $('#crFechaHasta').val();
        if (fHasta) addChip(`Hasta: ${fHasta}`, () => { $('#crFechaHasta').val(''); loadDashboard(); }, true);

        const multiLabels = [
            { sel: '#crFilterEstado', title: 'Estado', fmt: (v) => (ESTADO_META[v] ? ESTADO_META[v].short : v) },
            { sel: '#crFilterBloque', title: 'Bloque', fmt: (v) => v },
            { sel: '#crFilterColorAnt', title: 'Color Ant.', fmt: (v) => v },
            { sel: '#crFilterColorNuevo', title: 'Color Nuevo', fmt: (v) => v },
            { sel: '#crFilterVarAnt', title: 'Var. Ant.', fmt: (v) => v },
            { sel: '#crFilterVarNueva', title: 'Var. Nueva', fmt: (v) => v },
            { sel: '#crFilterMaquilador', title: 'Maquilador', fmt: (v) => v },
        ];

        multiLabels.forEach(({ sel, title, fmt }) => {
            const vals = getSelectValues(sel);
            if (vals.length > 0) {
                const text = vals.length <= 2 ? vals.map(fmt).join(', ') : `${vals.length} selec.`;
                addChip(`${title}: ${text}`, () => {
                    $(sel).val(null).trigger('change.select2');
                    loadDashboard();
                }, true);
            }
        });

        const $badge = $('#crFiltrosBadge');
        if (advancedCount > 0) {
            $badge.text(advancedCount).removeClass('d-none');
        } else {
            $badge.addClass('d-none');
        }

        const $container = $('#crActiveChips');
        $container.empty();
        if (chips.length > 0) {
            $container.removeClass('d-none');
            chips.forEach((c) => {
                const $chip = $(`<span class="cr-chip">${escapeHtml(c.label)} <span class="material-icons" style="font-size:0.9rem;">close</span></span>`);
                $chip.on('click', c.onClear);
                $container.append($chip);
            });
        } else {
            $container.addClass('d-none');
        }

        // Resaltar KPI card activa si hay filtro de un único estado
        const estadosActivos = getSelectValues('#crFilterEstado');
        $('.cr-kpi-card[data-kpi-estado]').removeClass('cr-active-filter');
        if (estadosActivos.length === 1) {
            $(`.cr-kpi-card[data-kpi-estado="${estadosActivos[0]}"]`).addClass('cr-active-filter');
        }
    };

    const renderKpis = (kpis) => {
        const isPl = state.metric === 'plantas';
        const suffix = isPl ? 'plantas' : 'registros';

        const totalMain = isPl ? kpis.total_plantas : kpis.total_registros;
        const totalSub = isPl
            ? `${fmtInt(kpis.total_registros)} siembras registradas`
            : `${fmtInt(kpis.total_plantas)} plantas sembradas`;

        $('#kpiTotalMain').text(fmtInt(totalMain));
        $('#kpiTotalSub').text(totalSub);

        if (kpis.fecha_min && kpis.fecha_max) {
            $('#kpiRangoFechas').text(`${kpis.fecha_min} a ${kpis.fecha_max}`);
        } else {
            $('#kpiRangoFechas').text('Sin registros en el filtro');
        }

        const $sdBadge = $('#kpiSinDatoBadge');
        if (kpis.sin_dato_registros > 0) {
            $sdBadge.text(`${kpis.sin_dato_registros} sin var. ant.`).removeClass('d-none');
        } else {
            $sdBadge.addClass('d-none');
        }

        const pctMv   = isPl ? kpis.pct_misma_var_plantas      : kpis.pct_misma_var_registros;
        const pctMc   = isPl ? kpis.pct_mismo_color_plantas    : kpis.pct_mismo_color_registros;
        const pctCump = isPl ? kpis.pct_cumplimiento_plantas   : kpis.pct_cumplimiento_registros;
        const pctDc   = isPl ? kpis.pct_dif_color_plantas      : kpis.pct_dif_color_registros;

        $('#kpiMvPct').text(fmtPct(pctMv));
        $('#kpiMvSub').text(`${fmtInt(kpis.misma_var_plantas)} plantas • ${fmtInt(kpis.misma_var_registros)} reg.`);
        $('#kpiMvBar').css('width', `${Math.min(100, pctMv)}%`);

        $('#kpiMcPct').text(fmtPct(pctMc));
        $('#kpiMcSub').text(`${fmtInt(kpis.mismo_color_plantas)} plantas • ${fmtInt(kpis.mismo_color_registros)} reg.`);
        $('#kpiMcBar').css('width', `${Math.min(100, pctMc)}%`);

        $('#kpiCumpPct').text(fmtPct(pctCump));
        $('#kpiCumpSub').text(`${fmtInt(kpis.cumplimiento_color_plantas)} plantas • ${fmtInt(kpis.cumplimiento_color_registros)} reg.`);
        $('#kpiCumpBar').css('width', `${Math.min(100, pctCump)}%`);

        $('#kpiDcPct').text(fmtPct(pctDc));
        $('#kpiDcSub').text(`${fmtInt(kpis.dif_color_plantas)} plantas • ${fmtInt(kpis.dif_color_registros)} reg.`);
        $('#kpiDcBar').css('width', `${Math.min(100, pctDc)}%`);
    };

    const renderChartEvolucion = (evolucion) => {
        const series = evolucion.series || [];
        const isPl = state.metric === 'plantas';
        const labels = series.map((s) => s.periodo);

        const dsMv   = series.map((s) => (isPl ? s.misma_var_plantas : s.misma_var_registros));
        const dsMc   = series.map((s) => (isPl ? s.mismo_color_plantas : s.mismo_color_registros));
        const dsDc   = series.map((s) => (isPl ? s.dif_color_plantas : s.dif_color_registros));
        const dsCump = series.map((s) => (isPl ? s.pct_cumplimiento_plantas : s.pct_cumplimiento_registros));

        const groupLabelMap = { mes: 'Por Mes', semana: 'Por Semana', anio: 'Por Año' };
        $('#crChartEvoLabel').text(`${groupLabelMap[state.group] || 'Por Mes'} • ${isPl ? 'Plantas' : 'Registros'}`);

        const canvas = document.getElementById('crChartEvolucion');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');

        if (state.chartEvo) {
            state.chartEvo.destroy();
        }

        state.chartEvo = new Chart(ctx, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    {
                        type: 'line',
                        label: '% Cumplimiento Color Total',
                        data: dsCump,
                        yAxisID: 'y-pct',
                        borderColor: '#0f766e',
                        backgroundColor: 'rgba(15, 118, 110, 0.1)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        pointBackgroundColor: '#0f766e',
                        fill: false,
                        lineTension: 0.2,
                        order: 0,
                    },
                    {
                        label: 'Misma Variedad',
                        data: dsMv,
                        yAxisID: 'y-vol',
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderColor: '#059669',
                        borderWidth: 1,
                        stack: 'cumpl',
                    },
                    {
                        label: 'Mismo Color (Otra Var.)',
                        data: dsMc,
                        yAxisID: 'y-vol',
                        backgroundColor: 'rgba(245, 158, 11, 0.85)',
                        borderColor: '#d97706',
                        borderWidth: 1,
                        stack: 'cumpl',
                    },
                    {
                        label: 'Cambio de Color',
                        data: dsDc,
                        yAxisID: 'y-vol',
                        backgroundColor: 'rgba(239, 68, 68, 0.82)',
                        borderColor: '#dc2626',
                        borderWidth: 1,
                        stack: 'cumpl',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, fontSize: 11, padding: 12 },
                },
                tooltips: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: (item, data) => {
                            const ds = data.datasets[item.datasetIndex];
                            if (ds.yAxisID === 'y-pct') {
                                return `${ds.label}: ${fmtPct(item.yLabel)}`;
                            }
                            return `${ds.label}: ${fmtInt(item.yLabel)} ${isPl ? 'pl.' : 'reg.'}`;
                        },
                    },
                },
                scales: {
                    xAxes: [{
                        stacked: true,
                        gridLines: { display: false },
                        ticks: { fontSize: 11, maxRotation: 45, autoSkip: true },
                    }],
                    yAxes: [
                        {
                            id: 'y-vol',
                            position: 'left',
                            stacked: true,
                            ticks: {
                                beginAtZero: true,
                                fontSize: 11,
                                callback: (v) => fmtInt(v),
                            },
                            scaleLabel: {
                                display: true,
                                labelString: isPl ? 'Plantas' : 'Registros',
                                fontSize: 11,
                            },
                        },
                        {
                            id: 'y-pct',
                            position: 'right',
                            gridLines: { drawOnChartArea: false },
                            ticks: {
                                beginAtZero: true,
                                min: 0,
                                max: 100,
                                stepSize: 20,
                                fontSize: 11,
                                callback: (v) => `${v}%`,
                            },
                            scaleLabel: {
                                display: true,
                                labelString: '% Cumplimiento',
                                fontSize: 11,
                            },
                        },
                    ],
                },
            },
        });
    };

    const renderDonaYFincas = (kpis, porFinca) => {
        const isPl = state.metric === 'plantas';
        const vals = isPl
            ? [kpis.misma_var_plantas, kpis.mismo_color_plantas, kpis.dif_color_plantas]
            : [kpis.misma_var_registros, kpis.mismo_color_registros, kpis.dif_color_registros];

        const canvas = document.getElementById('crChartDona');
        if (canvas) {
            const ctx = canvas.getContext('2d');
            if (state.chartDona) {
                state.chartDona.destroy();
            }
            state.chartDona = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Misma Variedad', 'Mismo Color (Otra Var.)', 'Cambio de Color'],
                    datasets: [{
                        data: vals,
                        backgroundColor: ['#10B981', '#F59E0B', '#EF4444'],
                        borderColor: '#ffffff',
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutoutPercentage: 62,
                    legend: {
                        position: 'right',
                        labels: { boxWidth: 11, fontSize: 11, padding: 10 },
                    },
                    tooltips: {
                        callbacks: {
                            label: (item, data) => {
                                const label = data.labels[item.index] || '';
                                const v = Number(data.datasets[0].data[item.index]) || 0;
                                const total = data.datasets[0].data.reduce((a, b) => a + Number(b), 0);
                                const pct = total > 0 ? ((v / total) * 100).toFixed(1) : '0.0';
                                return `${label}: ${fmtInt(v)} (${pct}%)`;
                            },
                        },
                    },
                },
            });
        }

        const $fincas = $('#crFincasResumen');
        $fincas.empty();
        if (!porFinca || porFinca.length === 0) {
            $fincas.html('<div class="text-muted small text-center py-2">Sin datos por finca</div>');
            return;
        }

        porFinca.forEach((f) => {
            const pctMv   = isPl ? f.pct_misma_var_plantas    : f.pct_misma_var_registros;
            const pctMc   = isPl ? f.pct_mismo_color_plantas  : f.pct_mismo_color_registros;
            const pctCump = isPl ? f.pct_cumplimiento_plantas : f.pct_cumplimiento_registros;
            const pctDc   = isPl ? f.pct_dif_color_plantas    : f.pct_dif_color_registros;
            const vol     = isPl ? `${fmtInt(f.total_plantas)} pl.` : `${fmtInt(f.total_registros)} reg.`;

            $fincas.append(`
                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span class="fw-bold text-dark">${escapeHtml(f.finca)} <span class="text-muted fw-normal">(${vol})</span></span>
                        <span>${renderCumplimientoColorText(pctCump)} <span class="text-muted" style="font-size:0.72rem;">(Var ${fmtPct(pctMv)})</span></span>
                    </div>
                    ${renderStackedBar(pctMv, pctMc, pctDc)}
                </div>
            `);
        });
    };

    const renderTablaColor = (rows) => {
        const $tbody = $('#tbodyResumenColor');
        const $tfoot = $('#tfootResumenColor');
        $tbody.empty();
        $tfoot.empty();

        if (!rows || rows.length === 0) {
            $tbody.html('<tr><td colspan="9" class="text-center text-muted py-4">No hay siembras de reemplazo con los filtros seleccionados.</td></tr>');
            return;
        }

        const isPl = state.metric === 'plantas';
        let totSalen = 0;
        let totEntran = 0;
        let totMv = 0;
        let totMc = 0;
        let totDc = 0;

        rows.forEach((r) => {
            totSalen += r.plantas_salen;
            totEntran += r.plantas_entran;
            totMv += r.misma_var_plantas;
            totMc += r.mismo_color_plantas;
            totDc += r.dif_color_plantas;

            const pctMv   = isPl ? r.pct_misma_var_plantas    : r.pct_misma_var_registros;
            const pctMc   = isPl ? r.pct_mismo_color_plantas  : r.pct_mismo_color_registros;
            const pctCump = isPl ? r.pct_cumplimiento_plantas : r.pct_cumplimiento_registros;
            const pctDc   = isPl ? r.pct_dif_color_plantas    : r.pct_dif_color_registros;

            const bal = r.balance_plantas;
            const balClass = bal > 0 ? 'text-success fw-semibold' : (bal < 0 ? 'text-danger fw-semibold' : 'text-muted');
            const balSign = bal > 0 ? '+' : '';

            const $tr = $(`
                <tr class="cr-clickable-row" data-color="${escapeHtml(r.color)}">
                    <td>${renderColorPill(r.color)}</td>
                    <td class="text-end fw-semibold">${fmtInt(r.plantas_salen)}</td>
                    <td class="text-end">${fmtInt(r.plantas_entran)}</td>
                    <td class="text-end ${balClass}">${balSign}${fmtInt(bal)}</td>
                    <td class="text-end text-success">${fmtInt(r.misma_var_plantas)} <span class="text-muted small">(${fmtPct(pctMv)})</span></td>
                    <td class="text-end" style="color:#b45309;">${fmtInt(r.mismo_color_plantas)} <span class="text-muted small">(${fmtPct(pctMc)})</span></td>
                    <td class="text-end text-danger">${fmtInt(r.dif_color_plantas)} <span class="text-muted small">(${fmtPct(pctDc)})</span></td>
                    <td class="text-end">${r.plantas_salen > 0 ? renderCumplimientoColorText(pctCump) : '<span class="text-muted">—</span>'}</td>
                    <td>${r.plantas_salen > 0 ? renderStackedBar(pctMv, pctMc, pctDc) : ''}</td>
                </tr>
            `);

            $tr.on('click', () => {
                if (r.color && !r.color.startsWith('(')) {
                    $('#crFilterColorAnt').val([r.color]).trigger('change.select2');
                    loadDashboard();
                    const tabEl = document.getElementById('tab-detalle-btn');
                    if (tabEl && window.bootstrap && window.bootstrap.Tab) {
                        bootstrap.Tab.getOrCreateInstance(tabEl).show();
                    }
                }
            });

            $tbody.append($tr);
        });

        const totEval = totMv + totMc + totDc;
        const totPctMv = totEval > 0 ? (totMv / totEval) * 100 : 0;
        const totPctMc = totEval > 0 ? (totMc / totEval) * 100 : 0;
        const totPctDc = totEval > 0 ? (totDc / totEval) * 100 : 0;
        const totPctCump = totPctMv + totPctMc;

        $tfoot.html(`
            <tr>
                <td>TOTAL GENERAL</td>
                <td class="text-end">${fmtInt(totSalen)}</td>
                <td class="text-end">${fmtInt(totEntran)}</td>
                <td class="text-end">${fmtInt(totEntran - totSalen)}</td>
                <td class="text-end text-success">${fmtInt(totMv)} (${fmtPct(totPctMv)})</td>
                <td class="text-end" style="color:#b45309;">${fmtInt(totMc)} (${fmtPct(totPctMc)})</td>
                <td class="text-end text-danger">${fmtInt(totDc)} (${fmtPct(totPctDc)})</td>
                <td class="text-end">${renderCumplimientoColorText(totPctCump)}</td>
                <td>${renderStackedBar(totPctMv, totPctMc, totPctDc)}</td>
            </tr>
        `);
    };

    const renderTablaBloque = (rows) => {
        const $tbody = $('#tbodyResumenBloque');
        $tbody.empty();

        if (!rows || rows.length === 0) {
            $tbody.html('<tr><td colspan="10" class="text-center text-muted py-4">Sin datos por bloque para los filtros seleccionados.</td></tr>');
            return;
        }

        rows.forEach((r) => {
            const $tr = $(`
                <tr class="cr-clickable-row">
                    <td class="fw-semibold">${escapeHtml(r.finca)}</td>
                    <td class="text-center"><span class="badge rounded-pill bg-light text-dark border">Blq ${r.bloque}</span></td>
                    <td class="text-end">${fmtInt(r.total_registros)}</td>
                    <td class="text-end fw-bold">${fmtInt(r.total_plantas)}</td>
                    <td class="text-end text-success">${fmtInt(r.misma_var_plantas)} <span class="text-muted small">(${fmtPct(r.pct_misma_var_plantas)})</span></td>
                    <td class="text-end" style="color:#b45309;">${fmtInt(r.mismo_color_plantas)} <span class="text-muted small">(${fmtPct(r.pct_mismo_color_plantas)})</span></td>
                    <td class="text-end text-danger">${fmtInt(r.dif_color_plantas)} <span class="text-muted small">(${fmtPct(r.pct_dif_color_plantas)})</span></td>
                    <td class="text-end">${renderCumplimientoColorText(r.pct_cumplimiento_plantas)}</td>
                    <td>${renderStackedBar(r.pct_misma_var_plantas, r.pct_mismo_color_plantas, r.pct_dif_color_plantas)}</td>
                    <td class="text-center text-muted small">${escapeHtml(r.ultima_siembra || '')}</td>
                </tr>
            `);

            $tr.on('click', () => {
                $('#crQuickFinca').val(r.finca);
                $('#crFilterBloque').val([String(r.bloque)]).trigger('change.select2');
                loadDashboard();
                const tabEl = document.getElementById('tab-detalle-btn');
                if (tabEl && window.bootstrap && window.bootstrap.Tab) {
                    bootstrap.Tab.getOrCreateInstance(tabEl).show();
                }
            });

            $tbody.append($tr);
        });
    };

    const renderTablaTransiciones = (rows) => {
        const $tbody = $('#tbodyTransiciones');
        $tbody.empty();

        const filtered = (rows || []).filter((r) => {
            if (state.transFilter === 'CAMBIOS') return r.estado !== 'MISMA_VARIEDAD';
            if (state.transFilter === 'DIFERENTE_COLOR') return r.estado === 'DIFERENTE_COLOR';
            return true;
        });

        if (filtered.length === 0) {
            $tbody.html('<tr><td colspan="9" class="text-center text-muted py-4">No hay transiciones en esta categoría.</td></tr>');
            return;
        }

        filtered.forEach((r) => {
            $tbody.append(`
                <tr>
                    <td><span class="badge rounded-pill bg-light text-dark border">${escapeHtml(r.flor || '—')}</span></td>
                    <td class="fw-semibold">${escapeHtml(r.variedad_anterior || '(Sin dato)')}</td>
                    <td>${renderColorPill(r.color_anterior)}</td>
                    <td class="text-center text-muted"><span class="material-icons" style="font-size:1rem;">arrow_forward</span></td>
                    <td class="fw-semibold text-dark">${escapeHtml(r.variedad_nueva)}</td>
                    <td>${renderColorPill(r.color_nuevo)}</td>
                    <td>${renderEstadoBadge(r.estado)}</td>
                    <td class="text-end">${fmtInt(r.registros)}</td>
                    <td class="text-end fw-bold">${fmtInt(r.plantas)}</td>
                </tr>
            `);
        });
    };

    const renderTablaDetalle = (rows) => {
        $('#crTabDetalleCount').text(fmtInt((rows || []).length));

        const dtData = (rows || []).map((r) => [
            escapeHtml(r.fecha_siembra || ''),
            escapeHtml(r.semana_siembra || ''),
            escapeHtml(r.finca || ''),
            `<span class="badge rounded-pill bg-light text-dark border">${r.bloque}</span>`,
            `<span class="badge rounded-pill bg-light text-dark border">${escapeHtml(r.flor || '—')}</span>`,
            `<span class="fw-semibold">${escapeHtml(r.variedad_anterior || '(Sin dato)')}</span>`,
            renderColorPill(r.color_anterior),
            `<span class="small text-muted">${escapeHtml(r.temporada_anterior || '')}</span>`,
            `<span class="fw-semibold text-dark">${escapeHtml(r.variedad_nueva || '')}</span>`,
            renderColorPill(r.color_nuevo),
            `<span class="small text-muted">${escapeHtml(r.temporada_nueva || '')}</span>`,
            { display: `<span class="fw-bold">${fmtInt(r.plantas)}</span>`, sort: Number(r.plantas) || 0 },
            `<span class="small">${escapeHtml(r.maquilador || '')}</span>`,
            renderEstadoBadge(r.estado),
        ]);

        if (state.dtDetalle) {
            state.dtDetalle.clear();
            state.dtDetalle.rows.add(dtData);
            state.dtDetalle.draw();
            return;
        }

        state.dtDetalle = $('#tablaDetalleReemplazos').DataTable({
            data: dtData,
            pageLength: 25,
            order: [[0, 'desc']],
            deferRender: true,
            columns: [
                { title: 'Fecha' },
                { title: 'Sem.' },
                { title: 'Finca' },
                { title: 'Blq.', className: 'text-center' },
                { title: 'Flor', className: 'text-center' },
                { title: 'Variedad Reemplazada' },
                { title: 'Color Ant.' },
                { title: 'Temp. Ant.' },
                { title: 'Variedad Sembrada' },
                { title: 'Color Nuevo' },
                { title: 'Temp. Nueva' },
                {
                    title: 'Plantas',
                    className: 'text-end',
                    render: (data, type) => (type === 'sort' || type === 'type' ? data.sort : data.display),
                },
                { title: 'Maquilador' },
                { title: 'Cumplimiento', className: 'text-center' },
            ],
            language: {
                emptyTable: 'No hay siembras de reemplazo para mostrar',
                info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                infoEmpty: 'Mostrando 0 registros',
                infoFiltered: '(filtrado de _MAX_ totales)',
                lengthMenu: 'Mostrar _MENU_',
                search: 'Buscar:',
                zeroRecords: 'No se encontraron coincidencias',
                paginate: { first: 'Primero', last: 'Último', next: 'Sig.', previous: 'Ant.' },
            },
        });
    };

    const renderAll = () => {
        if (!state.data) return;
        renderKpis(state.data.kpis);
        renderChartEvolucion(state.data.evolucion);
        renderDonaYFincas(state.data.kpis, state.data.por_finca);
        renderTablaColor(state.data.por_color);
        renderTablaBloque(state.data.por_bloque);
        renderTablaTransiciones(state.data.transiciones);
        renderTablaDetalle(state.data.detalle);
    };

    const loadDashboard = async () => {
        updateActiveFilterBadges();
        setLoading(true);
        try {
            const params = collectFilters();
            params.append('action', 'dashboard');
            const url = window.getEndpointUrl(`ajax/control_reemplazos.php?${params.toString()}`);
            const resp = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            });
            const json = await resp.json();
            if (!resp.ok || !json.ok) {
                throw new Error(json.message || 'No se pudieron obtener los datos');
            }
            state.data = json.data;
            renderAll();
        } catch (err) {
            console.error('Error cargando control de reemplazos:', err);
            if (typeof window.showAppToast === 'function') {
                window.showAppToast(err.message || 'Error al cargar el reporte', 'danger', 'Error');
            }
        } finally {
            setLoading(false);
        }
    };

    const initEvents = () => {
        // Select2 dentro del Offcanvas
        if ($.fn.select2) {
            $('.cr-select2').select2({
                dropdownParent: $('#crFiltros'),
                placeholder: 'Todos',
                allowClear: true,
                width: '100%',
            });
        }

        // Controles rápidos
        $('#crQuickAnio, #crQuickFinca, #crQuickFlor').on('change', () => loadDashboard());

        // Toggle Plantas / Registros
        $('[data-metric]').on('click', function () {
            const metric = $(this).data('metric');
            if (metric === state.metric) return;
            state.metric = metric;
            $('[data-metric]').removeClass('active');
            $(this).addClass('active');
            renderAll();
        });

        // Toggle Agrupación temporal
        $('[data-group]').on('click', function () {
            const group = $(this).data('group');
            if (group === state.group) return;
            state.group = group;
            $('[data-group]').removeClass('active');
            $(this).addClass('active');
            loadDashboard();
        });

        // Toggle filtro de Matriz de Transiciones
        $('#crTransFilterGroup [data-trans-filter]').on('click', function () {
            state.transFilter = $(this).data('trans-filter');
            $('#crTransFilterGroup [data-trans-filter]').removeClass('active');
            $(this).addClass('active');
            if (state.data) renderTablaTransiciones(state.data.transiciones);
        });

        // KPI Cards clicables para filtrar por estado
        $('.cr-kpi-card[data-kpi-estado]').on('click', function () {
            const estado = String($(this).data('kpi-estado') || '');
            const current = getSelectValues('#crFilterEstado');
            if (!estado) {
                $('#crFilterEstado').val(null).trigger('change.select2');
            } else if (current.length === 1 && current[0] === estado) {
                $('#crFilterEstado').val(null).trigger('change.select2');
            } else {
                $('#crFilterEstado').val([estado]).trigger('change.select2');
            }
            loadDashboard();
        });

        // Aplicar / Limpiar filtros del Offcanvas
        $('#crBtnAplicarFiltros').on('click', () => loadDashboard());

        $('#crBtnLimpiarFiltros').on('click', () => {
            $('#crQuickAnio').val('');
            $('#crQuickFinca').val('');
            $('#crQuickFlor').val('');
            $('#crFechaDesde').val('');
            $('#crFechaHasta').val('');
            $('.cr-select2').val(null).trigger('change.select2');
            loadDashboard();
        });

        // Exportar CSV
        $('#crBtnExportCsv').on('click', () => {
            const params = collectFilters();
            params.append('action', 'export_csv');
            const url = window.getEndpointUrl(`ajax/control_reemplazos.php?${params.toString()}`);
            window.location.href = url;
            if (typeof window.showAppToast === 'function') {
                window.showAppToast('Descargando archivo CSV con el detalle filtrado...', 'success', 'Exportación');
            }
        });

        // Ajustar columnas DataTables cuando se abre la pestaña de Detalle
        const tabDetalleBtn = document.getElementById('tab-detalle-btn');
        if (tabDetalleBtn) {
            tabDetalleBtn.addEventListener('shown.bs.tab', () => {
                if (state.dtDetalle) {
                    state.dtDetalle.columns.adjust();
                }
            });
        }
    };

    $(document).ready(() => {
        initEvents();
        loadDashboard();
    });
})();
