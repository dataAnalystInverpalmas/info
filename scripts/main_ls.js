let tablaLabores = null;
let idActual = null;
let opcionActual = null;
let idDuplicar = null;

const getCrudUrl = () => (typeof window.getEndpointUrl === 'function' ? window.getEndpointUrl('ajax/crud.php') : 'ajax/crud.php');

const notifyToast = (message, type = 'success', title = '') => {
    if (typeof window.showAppToast === 'function') {
        window.showAppToast(message, type, title);
    } else {
        alert(message);
    }
};

const showBsModal = (selector) => {
    const el = document.querySelector(selector);
    if (!el) return;
    if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(el).show();
    } else {
        $(el).modal('show');
    }
};

const hideBsModal = (selector) => {
    const el = document.querySelector(selector);
    if (!el) return;
    if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(el).hide();
    } else {
        $(el).modal('hide');
    }
};

const tieneEsquejesRegistrados = (row) => {
    if (!row) return false;
    const ensarte = parseInt(row.esquejes_ensarte, 10) || 0;
    const cosecha = parseInt(row.esquejes_cosecha, 10) || 0;
    return ensarte > 0 || cosecha > 0;
};

const initSelect2Filtro = (selector, placeholder) => {
    if ($.fn && typeof $.fn.select2 === 'function') {
        const $el = $(selector);
        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
        $el.select2({
            placeholder,
            allowClear: true,
            width: '100%'
        });
    }
};

const repoblarSelect = (selector, opciones, placeholder) => {
    const $el = $(selector);
    const valorActual = $el.val() || '';
    $el.empty().append($('<option>', { value: '', text: placeholder }));
    (opciones || []).forEach((item) => {
        $el.append($('<option>', { value: item, text: item }));
    });
    if (valorActual && (opciones || []).includes(valorActual)) {
        $el.val(valorActual);
    } else {
        $el.val('');
    }
    initSelect2Filtro(selector, placeholder);
};

const cargarOpcionesFiltros = (callback) => {
    const tipo = $('#tipo').val();
    $.ajax({
        url: getCrudUrl(),
        type: 'POST',
        dataType: 'json',
        data: { opcion: 6, tipo },
        success: function (resp) {
            if (resp && resp.success) {
                repoblarSelect('#filtro_variedad', resp.variedades, 'Todas');
                repoblarSelect('#filtro_temporada', resp.temporadas, 'Todas');
            }
            if (typeof callback === 'function') callback();
        },
        error: function () {
            if (typeof callback === 'function') callback();
        }
    });
};

$(document).ready(function () {
    const fecha = new Date();
    const mes = String(fecha.getMonth() + 1).padStart(2, '0');
    const dia = String(fecha.getDate()).padStart(2, '0');
    const ano = fecha.getFullYear();
    const hoy = `${ano}-${mes}-${dia}`;

    document.getElementById('fecha_fin').value = hoy;
    document.getElementById('fecha_ini').value = hoy;

    initSelect2Filtro('#filtro_variedad', 'Todas');
    initSelect2Filtro('#filtro_temporada', 'Todas');

    // Al cambiar tipo de labor, recargar opciones de variedad/temporada de esa tabla y consultar
    $('#tipo').on('change', function () {
        cargarOpcionesFiltros(() => listar());
    });

    // Consultar automáticamente al cambiar variedad o temporada
    $('#filtro_variedad, #filtro_temporada').on('change', function () {
        listar();
    });

    // Limpiar filtros
    $('#btnLimpiarFiltros').on('click', function () {
        $('#fecha_ini').val(hoy);
        $('#fecha_fin').val(hoy);
        $('#filtro_variedad').val('').trigger('change.select2');
        $('#filtro_temporada').val('').trigger('change.select2');
        listar();
    });

    listar();

    // Submit para Alta y Actualización
    $('#formLabors').on('submit', function (e) {
        e.preventDefault();
        const variedad = $.trim($('#variedad').val());
        const temporada_obj = $.trim($('#temporada_obj').val());
        const fecha_ensarte_r = $.trim($('#fecha_ensarte_r').val());
        const esquejes_ensarte = $.trim($('#esquejes_ensarte').val());
        const fecha_cosecha_r = $.trim($('#fecha_cosecha_r').val());
        const esquejes_cosecha = $.trim($('#esquejes_cosecha').val());
        const banco = $.trim($('#banco').val());
        const tipo = $('#tipo').val();

        $.ajax({
            url: getCrudUrl(),
            type: 'POST',
            dataType: 'json',
            data: {
                id: idActual,
                variedad,
                temporada_obj,
                fecha_ensarte_r,
                esquejes_ensarte,
                fecha_cosecha_r,
                esquejes_cosecha,
                opcion: opcionActual,
                tipo,
                banco
            },
            success: function (data) {
                if (data && data.success === false) {
                    notifyToast(data.message || 'No se pudo guardar el registro.', 'danger', 'Error');
                    return;
                }
                hideBsModal('#modalCRUD');
                if (tablaLabores) {
                    tablaLabores.ajax.reload(null, false);
                }
                notifyToast(opcionActual === 1 ? 'Labor registrada correctamente.' : 'Labor actualizada correctamente.', 'success', 'Guardado');
            },
            error: function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error al guardar los datos.';
                notifyToast(msg, 'danger', 'Error');
            }
        });
    });

    // Alta de nueva labor
    $('#btnNuevo').on('click', function () {
        opcionActual = 1;
        idActual = null;
        $('#formLabors').trigger('reset');
        $('#modalCRUD .modal-title').text('Alta de Labor');
        showBsModal('#modalCRUD');
    });

    // Editar
    $(document).on('click', '.btnEditar', function () {
        if (!tablaLabores) return;
        const rowData = tablaLabores.row($(this).closest('tr')).data();
        if (!rowData) return;

        opcionActual = 2;
        idActual = parseInt(rowData.id, 10);

        $('#variedad').val(rowData.variedad ?? '');
        $('#temporada_obj').val(rowData.temporada_obj ?? '');
        $('#fecha_ensarte_r').val(rowData.fecha_ensarte_r ?? '');
        $('#esquejes_ensarte').val(rowData.esquejes_ensarte ?? '');
        $('#fecha_cosecha_r').val(rowData.fecha_cosecha_r ?? '');
        $('#esquejes_cosecha').val(rowData.esquejes_cosecha ?? '');
        $('#banco').val(rowData.banco ?? '');

        $('#modalCRUD .modal-title').text('Editar Labor');
        showBsModal('#modalCRUD');
    });

    // Abrir modal de confirmación para Duplicar
    $(document).on('click', '.btnDuplicar', function () {
        if (!tablaLabores) return;
        const rowData = tablaLabores.row($(this).closest('tr')).data();
        if (!rowData) return;

        if (tieneEsquejesRegistrados(rowData)) {
            notifyToast('No se puede duplicar un registro que ya tiene esquejes registrados en ensarte o cosecha.', 'warning', 'Acción no permitida');
            return;
        }

        idDuplicar = parseInt(rowData.id, 10);
        $('#dupInfoId').text('#' + idDuplicar);
        $('#dupInfoVariedad').text(rowData.variedad || '—');
        $('#dupInfoTemporada').text(rowData.temporada_obj || '—');
        const plantasNum = parseInt(rowData.plantas, 10);
        $('#dupInfoPlantas').text(Number.isNaN(plantasNum) ? '0' : plantasNum.toLocaleString('es-CO'));

        showBsModal('#modalDuplicar');
    });

    // Confirmar Duplicado
    $('#btnConfirmarDuplicar').on('click', function () {
        if (!idDuplicar) return;
        const $btn = $(this);
        const tipo = $('#tipo').val();

        $btn.prop('disabled', true);

        $.ajax({
            url: getCrudUrl(),
            type: 'POST',
            dataType: 'json',
            data: {
                opcion: 5,
                id: idDuplicar,
                tipo
            },
            success: function (resp) {
                hideBsModal('#modalDuplicar');
                if (resp && resp.success) {
                    if (tablaLabores) {
                        tablaLabores.ajax.reload(null, false);
                    }
                    notifyToast(
                        `Registro duplicado con éxito (Nuevo ID #${resp.id}). La cantidad de esquejes quedó en 0.`,
                        'success',
                        'Registro Duplicado'
                    );
                } else {
                    notifyToast((resp && resp.message) ? resp.message : 'No se pudo duplicar el registro.', 'warning', 'Aviso');
                }
            },
            error: function (xhr) {
                hideBsModal('#modalDuplicar');
                const msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Error al duplicar el registro.';
                notifyToast(msg, 'danger', 'Error');
            },
            complete: function () {
                $btn.prop('disabled', false);
                idDuplicar = null;
            }
        });
    });

    // Borrar
    $(document).on('click', '.btnBorrar', function () {
        if (!tablaLabores) return;
        const rowData = tablaLabores.row($(this).closest('tr')).data();
        if (!rowData) return;

        const idBorrar = parseInt(rowData.id, 10);
        const tipo = $('#tipo').val();
        const respuesta = confirm('¿Está seguro de borrar el registro ' + idBorrar + '?');
        if (respuesta) {
            $.ajax({
                url: getCrudUrl(),
                type: 'POST',
                dataType: 'json',
                data: { opcion: 3, id: idBorrar, tipo },
                success: function (resp) {
                    if (resp && resp.success === false) {
                        notifyToast(resp.message || 'No se pudo eliminar el registro.', 'danger', 'Error');
                        return;
                    }
                    tablaLabores.ajax.reload(null, false);
                    notifyToast('Registro eliminado correctamente.', 'success', 'Eliminado');
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error al eliminar el registro.';
                    notifyToast(msg, 'danger', 'Error');
                }
            });
        }
    });
});

function listar() {
    const fecha_ini = $('#fecha_ini').val();
    const fecha_fin = $('#fecha_fin').val();
    const tipo = $('#tipo').val();
    const filtro_variedad = $('#filtro_variedad').val() || '';
    const filtro_temporada = $('#filtro_temporada').val() || '';
    const nuevo = document.getElementById('nuevo');
    if (nuevo) {
        nuevo.style.display = (tipo == '0') ? 'none' : 'block';
    }

    tablaLabores = $('#tablaLabores').DataTable({
        destroy: true,
        processing: true,
        ajax: {
            url: getCrudUrl(),
            method: 'POST',
            data: { opcion: 4, fecha_ini, fecha_fin, tipo, filtro_variedad, filtro_temporada },
            dataSrc: ''
        },
        language: {
            url: '//cdn.datatables.net/plug-ins/9dcbecd42ad/i18n/Spanish.json'
        },
        columns: [
            { data: 'id' },
            { data: 'variedad' },
            { data: 'temporada_obj' },
            { data: 'fecha_ensarte_r' },
            { data: 'esquejes_ensarte' },
            { data: 'fecha_cosecha_r' },
            { data: 'esquejes_cosecha' },
            { data: 'banco' },
            { data: 'plantas' },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: function (data, type, row) {
                    const bloqueado = tieneEsquejesRegistrados(row);
                    const dupAttrs = bloqueado
                        ? 'disabled title="No se puede duplicar: ya tiene esquejes registrados en ensarte o cosecha"'
                        : 'title="Duplicar registro sin duplicar cantidad"';

                    return `<div class="action-btn-group">
                        <button type="button" class="btn-action-edit btnEditar" title="Editar labor"><i class="material-icons">edit</i></button>
                        <button type="button" class="btn-action-duplicate btnDuplicar" ${dupAttrs}><i class="material-icons">content_copy</i></button>
                        <button type="button" class="btn-action-delete btnBorrar" title="Eliminar registro"><i class="material-icons">delete</i></button>
                    </div>`;
                }
            }
        ]
    });
}