/**
 * Tika Calendario CRUD - Interacciones, Asignación por Periodos y DataTables
 */
$(document).ready(function () {
    var tabla = null;

    // 1. Inicializar DataTable
    function initDataTable() {
        tabla = $('#tablaTikaCalendario').DataTable({
            processing: true,
            serverSide: false,
            ajax: {
                url: 'ajax/tika_calendario.php',
                type: 'GET',
                data: function (d) {
                    d.action = 'listar';
                    d.anio = $('#filtroAnio').val();
                    d.modelo_tika_id = $('#filtroEstadoModelo').val();
                    d.letra = $('#filtroLetra').val();
                },
                dataSrc: 'data'
            },
            columns: [
                {
                    data: 'semana',
                    render: function (val) {
                        return '<span class="badge-semana">' + val + '</span>';
                    }
                },
                {
                    data: 'anio',
                    render: function (val) {
                        return '<strong class="text-dark">' + val + '</strong>';
                    }
                },
                {
                    data: 'numero_semana',
                    render: function (val) {
                        return '<span class="badge badge-light bg-light border text-muted px-2 py-1">Sem ' + val + '</span>';
                    }
                },
                {
                    data: null,
                    render: function (data, type, row) {
                        var ini = row.fecha_inicio ? row.fecha_inicio : '—';
                        var fin = row.fecha_fin ? row.fecha_fin : '—';
                        if (!row.fecha_inicio && !row.fecha_fin) {
                            return '<span class="text-muted small">Sin fechas calculadas</span>';
                        }
                        return '<span class="text-secondary small font-weight-bold fw-bold">' + ini + '</span>' +
                               '<span class="text-muted mx-1">al</span>' +
                               '<span class="text-secondary small font-weight-bold fw-bold">' + fin + '</span>';
                    }
                },
                {
                    data: 'modelo_tika_id',
                    render: function (val) {
                        if (val !== null && val !== '' && val !== undefined) {
                            return '<span class="badge-modelo">' +
                                   '<span class="material-icons" style="font-size:14px;">check_circle</span> Modelo #' + val +
                                   '</span>';
                        }
                        return '<span class="badge-sin-modelo">Sin modelo</span>';
                    }
                },
                {
                    data: 'letra',
                    className: 'text-center',
                    render: function (val) {
                        if (val !== null && val !== '' && val !== undefined) {
                            return '<span class="badge-letra">' + $('<div>').text(val).html() + '</span>';
                        }
                        return '<span class="text-muted small">—</span>';
                    }
                },
                {
                    data: 'observaciones',
                    render: function (val) {
                        if (!val) return '<span class="text-muted small">—</span>';
                        var safe = $('<div>').text(val).html();
                        return '<span class="text-dark small" title="' + safe + '">' + safe + '</span>';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    className: 'text-center',
                    render: function () {
                        return '<div class="btn-group btn-group-sm" role="group">' +
                               '<button type="button" class="btn btn-outline-primary action-btn btn-edit-sem" title="Editar">' +
                               '<span class="material-icons" style="font-size:16px;">edit</span>' +
                               '</button>' +
                               '<button type="button" class="btn btn-outline-danger action-btn btn-del-sem" title="Eliminar">' +
                               '<span class="material-icons" style="font-size:16px;">delete</span>' +
                               '</button>' +
                               '</div>';
                    }
                }
            ],
            order: [[0, 'asc']],
            pageLength: 25,
            language: {
                search: "Buscar:",
                lengthMenu: "Mostrar _MENU_ semanas",
                info: "Mostrando _START_ a _END_ de _TOTAL_ semanas",
                infoEmpty: "Mostrando 0 semanas",
                infoFiltered: "(filtrado de _MAX_ registros en total)",
                zeroRecords: "No se encontraron semanas que coincidan con la búsqueda",
                paginate: {
                    first: "Primero",
                    last: "Último",
                    next: "Siguiente",
                    previous: "Anterior"
                }
            }
        });
    }

    initDataTable();

    // 2. Filtros dinámicos
    $('#filtroAnio, #filtroEstadoModelo, #filtroLetra').on('change', function () {
        if (tabla) tabla.ajax.reload();
    });

    // 3. Actualizar KPIs y listas de años, modelos y letras
    function recargarKpisYAnios() {
        $.getJSON('ajax/tika_calendario.php', { action: 'kpis' }, function (res) {
            if (res && res.success) {
                var k = res.kpis;
                $('#kpiTotalSemanas').text(Number(k.total_semanas).toLocaleString());
                $('#kpiTotalAnios').text(k.total_anios);
                $('#kpiConModelo').text(Number(k.con_modelo).toLocaleString());
                $('#kpiSinModelo').text(Number(k.sin_modelo).toLocaleString());
                $('#kpiTotalLetras').text(Number(k.total_letras || 0).toLocaleString());

                // Actualizar selects de años
                var anioActualFiltro = $('#filtroAnio').val();
                var $filtroAnio = $('#filtroAnio');
                var $asigAnio = $('#asigAnio');

                $filtroAnio.empty().append('<option value="">Todos los años</option>');
                $asigAnio.empty().append('<option value="">Seleccione un año...</option>');

                (res.anios || []).forEach(function (a) {
                    $filtroAnio.append('<option value="' + a + '">' + a + '</option>');
                    $asigAnio.append('<option value="' + a + '">Año ' + a + '</option>');
                });
                $filtroAnio.val(anioActualFiltro);

                // Actualizar select de modelos
                var modActual = $('#filtroEstadoModelo').val();
                var $filtroMod = $('#filtroEstadoModelo');
                $filtroMod.empty()
                    .append('<option value="">Todos los modelos</option>')
                    .append('<option value="not_null">Con Modelo Asignado</option>')
                    .append('<option value="null">Sin Modelo Asignado</option>');
                (res.modelos || []).forEach(function (m) {
                    $filtroMod.append('<option value="' + m + '">Modelo #' + m + '</option>');
                });
                $filtroMod.val(modActual);

                // Actualizar select de letras
                var letraActual = $('#filtroLetra').val();
                var $filtroLetra = $('#filtroLetra');
                $filtroLetra.empty()
                    .append('<option value="">Todas las letras</option>')
                    .append('<option value="not_null">Con Letra Asignada</option>')
                    .append('<option value="null">Sin Letra</option>');
                (res.letras || []).forEach(function (l) {
                    var safeL = $('<div>').text(l).html();
                    $filtroLetra.append('<option value="' + safeL + '">Letra ' + safeL + '</option>');
                });
                $filtroLetra.val(letraActual);
            }
        });
    }

    // =========================================================================
    // 4. MODAL ASIGNAR POR PERIODOS (RANGOS DE SEMANAS YYWW)
    // =========================================================================
    function siguienteLetra(letra) {
        if (!letra) return 'A';
        var clean = String(letra).trim().toUpperCase();
        if (clean.length === 1 && clean >= 'A' && clean < 'Z') {
            return String.fromCharCode(clean.charCodeAt(0) + 1);
        }
        return '';
    }

    function crearFilaPeriodoHtml(datos) {
        var d = datos || {};
        var mod = d.modelo_tika_id !== undefined && d.modelo_tika_id !== null ? d.modelo_tika_id : '';
        var letVal = d.letra || '';
        var desde = d.semana_desde || '';
        var hasta = d.semana_hasta || '';

        return '<tr class="periodo-row">' +
            '<td><input type="number" class="form-control form-control-sm inp-per-modelo" placeholder="Ej. 474" value="' + mod + '"></td>' +
            '<td><input type="text" class="form-control form-control-sm text-uppercase text-center font-weight-bold fw-bold inp-per-letra" maxlength="10" placeholder="Ej. A" value="' + letVal + '"></td>' +
            '<td><input type="number" class="form-control form-control-sm inp-per-desde" placeholder="Ej. 2601" min="1001" max="9953" required value="' + desde + '"></td>' +
            '<td><input type="number" class="form-control form-control-sm inp-per-hasta" placeholder="Ej. 2602" min="1001" max="9953" required value="' + hasta + '"></td>' +
            '<td class="text-center">' +
                '<button type="button" class="btn btn-outline-danger btn-sm btn-remove-periodo" title="Quitar fila">' +
                    '<span class="material-icons" style="font-size:15px;">close</span>' +
                '</button>' +
            '</td>' +
        '</tr>';
    }

    function agregarFilaPeriodoSugerida() {
        var $filas = $('#tbodyFilasPeriodos tr.periodo-row');
        var sugDesde = '';
        var sugLetra = 'A';

        if ($filas.length > 0) {
            var $ultima = $filas.last();
            var ultHasta = parseInt($ultima.find('.inp-per-hasta').val(), 10);
            var ultLetra = $ultima.find('.inp-per-letra').val();
            if (!isNaN(ultHasta) && ultHasta > 0) {
                var numSem = ultHasta % 100;
                if (numSem < 53) {
                    sugDesde = ultHasta + 1;
                }
            }
            sugLetra = siguienteLetra(ultLetra);
        } else {
            var anioFiltro = $('#filtroAnio').val() || String(new Date().getFullYear());
            var yy = String(anioFiltro).slice(-2);
            sugDesde = yy + '01';
        }

        $('#tbodyFilasPeriodos').append(crearFilaPeriodoHtml({
            modelo_tika_id: '',
            letra: sugLetra,
            semana_desde: sugDesde,
            semana_hasta: ''
        }));
    }

    $('#btnAsignarPeriodo').on('click', function () {
        $('#tbodyFilasPeriodos').empty();
        $('#txtPegadoRapido').val('');
        $('#boxPegadoRapido').hide();
        agregarFilaPeriodoSugerida();
        $('#modalAsignarPeriodo').modal('show');
    });

    $('#btnAddFilaPeriodo').on('click', function () {
        agregarFilaPeriodoSugerida();
    });

    $('#tbodyFilasPeriodos').on('click', '.btn-remove-periodo', function () {
        if ($('#tbodyFilasPeriodos tr.periodo-row').length > 1) {
            $(this).closest('tr').remove();
        } else {
            $(this).closest('tr').find('input').val('');
        }
    });

    $('#btnTogglePegado').on('click', function () {
        $('#boxPegadoRapido').slideToggle(150);
    });

    // Parsear líneas como: "474 A semanas 2601-2602" o "474 A 2601-2602"
    $('#btnParsearPegado').on('click', function () {
        var raw = $('#txtPegadoRapido').val() || '';
        var lines = raw.split(/\r?\n/);
        var parsed = [];

        lines.forEach(function (line) {
            var txt = line.trim();
            if (!txt) return;
            // Buscar patrón: <modelo> <letra> ... <desde>-<hasta>
            var m = txt.match(/^\s*(\d+)\s+([A-Za-z0-9_-]{1,10})\s+(?:semanas?\s+)?(\d{4})\s*[-–aA\s]+\s*(\d{4})\s*$/i);
            if (m) {
                parsed.push({
                    modelo_tika_id: parseInt(m[1], 10),
                    letra: m[2].toUpperCase(),
                    semana_desde: parseInt(m[3], 10),
                    semana_hasta: parseInt(m[4], 10)
                });
            }
        });

        if (parsed.length === 0) {
            alert('No se reconoció ninguna línea. Use el formato:\n474 A semanas 2601-2602\n477 B semanas 2603-2615');
            return;
        }

        $('#tbodyFilasPeriodos').empty();
        parsed.forEach(function (item) {
            $('#tbodyFilasPeriodos').append(crearFilaPeriodoHtml(item));
        });
    });

    $('#formAsignarPeriodo').on('submit', function (e) {
        e.preventDefault();
        var periodos = [];
        var errorMsg = '';

        $('#tbodyFilasPeriodos tr.periodo-row').each(function (idx) {
            var $tr = $(this);
            var mod = $tr.find('.inp-per-modelo').val();
            var letVal = ($tr.find('.inp-per-letra').val() || '').trim().toUpperCase();
            var desde = parseInt($tr.find('.inp-per-desde').val(), 10);
            var hasta = parseInt($tr.find('.inp-per-hasta').val(), 10);

            if (isNaN(desde) || isNaN(hasta) || desde <= 0 || hasta <= 0) {
                errorMsg = 'Fila #' + (idx + 1) + ': Indique Semana Desde y Semana Hasta en formato YYWW (ej. 2601 y 2602).';
                return false;
            }

            periodos.push({
                modelo_tika_id: mod !== '' ? parseInt(mod, 10) : null,
                letra: letVal,
                semana_desde: desde,
                semana_hasta: hasta
            });
        });

        if (errorMsg) {
            alert(errorMsg);
            return;
        }
        if (periodos.length === 0) {
            alert('Agregue al menos un periodo para asignar.');
            return;
        }

        var $btn = $('#btnSubmitAsignarPeriodo');
        $btn.prop('disabled', true).text('Aplicando...');

        $.post('ajax/tika_calendario.php', {
            action: 'asignar_por_periodo',
            periodos: JSON.stringify(periodos)
        }, function (res) {
            $btn.prop('disabled', false).html('<span class="material-icons mr-1 me-1 align-middle" style="font-size: 1.1rem;">save</span> Aplicar Periodos');
            if (res && res.success) {
                $('#modalAsignarPeriodo').modal('hide');
                if (typeof window.showAppToast === 'function') {
                    window.showAppToast('Se aplicaron ' + res.total_periodos + ' periodo(s) sobre ' + res.total_semanas + ' semanas.', 'success', 'Periodos Asignados');
                } else {
                    alert('¡Éxito! Se aplicaron ' + res.total_periodos + ' periodo(s) cubriendo ' + res.total_semanas + ' semanas.');
                }
                tabla.ajax.reload(null, false);
                recargarKpisYAnios();
            } else {
                alert('Error al asignar periodos: ' + (res && res.error ? res.error : 'Ocurrió un error'));
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false).html('<span class="material-icons mr-1 me-1 align-middle" style="font-size: 1.1rem;">save</span> Aplicar Periodos');
            alert('Error de conexión con el servidor al asignar periodos.');
        });
    });

    // =========================================================================
    // 5. MODAL GENERAR AÑO
    // =========================================================================
    function actualizarAyudaAnio() {
        var anioVal = $('#genAnio').val();
        if (anioVal && anioVal.length === 4) {
            var yy = anioVal.substring(2);
            $('#genAnioHelp').html('Prefijo YY resultante: <strong class="text-success">' + yy + '</strong>');
            $('#lbl52Range').text('(ej. ' + yy + '01 a ' + yy + '52)');
            $('#lbl53Range').text('(ej. ' + yy + '01 a ' + yy + '53)');
        } else {
            $('#genAnioHelp').text('Prefijo YY resultante: --');
        }
    }

    $('#genAnio').on('input change', actualizarAyudaAnio);

    $('#btnNuevoAnio').on('click', function () {
        $('#formGenerarAnio')[0].reset();
        var siguienteAnio = new Date().getFullYear() + 1;
        $('#genAnio').val(siguienteAnio);
        actualizarAyudaAnio();
        $('#modalGenerarAnio').modal('show');
    });

    $('#formGenerarAnio').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('#btnSubmitGenerarAnio');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Generando...');

        $.post('ajax/tika_calendario.php', $(this).serialize() + '&action=generar_anio', function (res) {
            $btn.prop('disabled', false).html('<span class="material-icons mr-1 align-middle" style="font-size: 1.1rem;">save</span> Generar Semanas');
            if (res && res.success) {
                $('#modalGenerarAnio').modal('hide');
                alert('¡Éxito! Se generaron/procesaron ' + res.total + ' semanas para el año ' + res.anio + ' (Nuevas: ' + res.insertados + ', Actualizadas: ' + res.actualizados + ').');
                tabla.ajax.reload();
                recargarKpisYAnios();
            } else {
                alert('Error al generar año: ' + (res.error || 'Ocurrió un error inesperado'));
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false).html('<span class="material-icons mr-1 align-middle" style="font-size: 1.1rem;">save</span> Generar Semanas');
            alert('Error de conexión con el servidor al generar año.');
        });
    });

    // =========================================================================
    // 6. CREAR / EDITAR / ELIMINAR SEMANA INDIVIDUAL
    // =========================================================================
    $('#btnNuevaSemana').on('click', function () {
        $('#formSemana')[0].reset();
        $('#semId').val('');
        $('#modalSemanaTitulo').text('Crear Nueva Semana');
        $('#semSemana').prop('readonly', false);
        $('#modalSemana').modal('show');
    });

    $('#tablaTikaCalendario tbody').on('click', '.btn-edit-sem', function () {
        var rowData = tabla.row($(this).closest('tr')).data();
        if (!rowData) return;

        $('#formSemana')[0].reset();
        $('#semId').val(rowData.id);
        $('#semSemana').val(rowData.semana).prop('readonly', true);
        $('#semAnio').val(rowData.anio);
        $('#semModeloId').val(rowData.modelo_tika_id !== null ? rowData.modelo_tika_id : '');
        $('#semLetra').val(rowData.letra !== null && rowData.letra !== undefined ? rowData.letra : '');
        $('#semFechaInicio').val(rowData.fecha_inicio || '');
        $('#semFechaFin').val(rowData.fecha_fin || '');
        $('#semObservaciones').val(rowData.observaciones || '');

        $('#modalSemanaTitulo').text('Editar Semana ' + rowData.semana);
        $('#modalSemana').modal('show');
    });

    $('#formSemana').on('submit', function (e) {
        e.preventDefault();
        $.post('ajax/tika_calendario.php', $(this).serialize() + '&action=guardar', function (res) {
            if (res && res.success) {
                $('#modalSemana').modal('hide');
                tabla.ajax.reload(null, false);
                recargarKpisYAnios();
            } else {
                alert('Error al guardar: ' + (res.error || 'No fue posible guardar'));
            }
        }, 'json').fail(function () {
            alert('Error de conexión con el servidor.');
        });
    });

    $('#tablaTikaCalendario tbody').on('click', '.btn-del-sem', function () {
        var rowData = tabla.row($(this).closest('tr')).data();
        if (!rowData) return;

        if (confirm('¿Está seguro de eliminar la semana ' + rowData.semana + '?')) {
            $.post('ajax/tika_calendario.php', { action: 'eliminar_semana', id: rowData.id }, function (res) {
                if (res && res.success) {
                    tabla.ajax.reload(null, false);
                    recargarKpisYAnios();
                } else {
                    alert('Error al eliminar semana: ' + (res.error || 'No se pudo eliminar'));
                }
            }, 'json');
        }
    });

    // =========================================================================
    // 7. ASIGNAR MODELO Y LETRA POR AÑO COMPLETO
    // =========================================================================
    $('#btnAsignarAnio').on('click', function () {
        $('#formAsignarAnio')[0].reset();
        var filtroActual = $('#filtroAnio').val();
        if (filtroActual) {
            $('#asigAnio').val(filtroActual);
        }
        $('#modalAsignarAnio').modal('show');
    });

    $('#formAsignarAnio').on('submit', function (e) {
        e.preventDefault();
        var anio = $('#asigAnio').val();
        var modelo = $('#asigModeloId').val();
        var letra = ($('#asigLetra').val() || '').trim().toUpperCase();
        var textoMod = modelo ? 'Modelo #' + modelo : 'SIN MODELO';
        var textoLet = letra ? ' / Letra ' + letra : '';

        if (!confirm('¿Confirma asignar ' + textoMod + textoLet + ' a TODAS las semanas del año ' + anio + '?')) {
            return;
        }

        $.post('ajax/tika_calendario.php', $(this).serialize() + '&action=asignar_por_anio', function (res) {
            if (res && res.success) {
                $('#modalAsignarAnio').modal('hide');
                alert('¡Listo! Se actualizaron ' + res.afectadas + ' semanas del año ' + anio + '.');
                tabla.ajax.reload();
                recargarKpisYAnios();
            } else {
                alert('Error al asignar: ' + (res.error || 'No se pudo actualizar'));
            }
        }, 'json');
    });

    // =========================================================================
    // 8. SINCRONIZAR DESDE FECHAS (dates)
    // =========================================================================
    $('#btnSyncDates').on('click', function () {
        if (!confirm('¿Desea sincronizar / importar semanas desde la tabla dates (rango 2401 a 2952)?')) {
            return;
        }
        var $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Sincronizando...');

        $.post('ajax/tika_calendario.php', { action: 'sincronizar_dates', desde: 2401, hasta: 2952 }, function (res) {
            $btn.prop('disabled', false).html('<span class="material-icons mr-1 me-1" style="font-size: 1rem;">sync</span> Sync dates');
            if (res && res.success) {
                alert('Sincronización completa. Semanas procesadas: ' + res.filas_afectadas);
                tabla.ajax.reload();
                recargarKpisYAnios();
            } else {
                alert('Error al sincronizar: ' + (res.error || 'Fallo'));
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false).html('<span class="material-icons mr-1 me-1" style="font-size: 1rem;">sync</span> Sync dates');
            alert('Error de conexión con el servidor.');
        });
    });
});
