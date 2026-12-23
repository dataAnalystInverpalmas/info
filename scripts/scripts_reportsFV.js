$(document).ready(function(){
    //////////////////////fechas////////////////////////////////
        var fecha = new Date(); //Fecha actual
        var mes = fecha.getMonth()+1; //obteniendo mes
        var dia = fecha.getDate(); //obteniendo dia
        var ano = fecha.getFullYear(); //obteniendo año
        if(dia<10)
            dia='0'+dia; //agrega cero si el menor de 10
        if(mes<10)
            mes='0'+mes //agrega cero si el menor de 10
        var mes_i = "01";
        var dia_i= "01";
        document.getElementById('finicial').value=ano+"-"+mes_i+"-"+dia_i;
        document.getElementById('ffinal').value=ano+"-"+mes+"-"+dia;
    /////////////////////fechas///////////////////////////////////////        
            ///////////////////CARGA COMBO FLOR////
            $.ajax({
            type: "POST",
            url: "ajax/fv_fetchProducts.php",
            data: {},
            success: function(response)
            {
                $('#nflor').html(response).fadeIn();
            }
            });
            ////////////////////////////////////////////
    
        listar();

        $(window).on('resize', function(){
            ajustarAlturaTabla();
            if ($.fn.DataTable.isDataTable('#rFloreros')) {
                $('#rFloreros').DataTable().columns.adjust();
            }
        });
    

    });

    function calcularScrollY(){
        var viewport = $(window).height();
        var tableTop = $('#rFloreros').offset() ? $('#rFloreros').offset().top : 250;
        var footerSpace = 170;
        var available = viewport - tableTop - footerSpace;
        if (available < 260) {
            available = 260;
        }
        return available + 'px';
    }

    function ajustarAlturaTabla(){
        var height = calcularScrollY();
        $('.dataTables_scrollBody').css({
            'max-height': height,
            'height': height
        });
    }

         ///////////////REPORTE//////////////////////
         var listar = function(){ 
            var tabla = $('#rFloreros').DataTable({
                "order": [[ 0, "desc" ]],
                "scrollY": calcularScrollY(),
                "scrollCollapse": true,
                 "footerCallback": function ( row, data, start, end, display ) {
                    var api = this.api(), data;
 
                    // converting to interger to find total
                    var intVal = function ( i ) {
                        return typeof i === 'string' ?
                            i.replace(/[\$,]/g, '')*1 :
                            typeof i === 'number' ?
                                i : 0;
                    };
         
                    // computing column Total of the complete result 
                    var monTotal = api
                        .column( 6 , { page: 'current'})
                        .data()
                        .reduce( function (a, b, _,{ length }) {
                            return Math.round(intVal(a) + intVal(b) / length);
                        }, 0 );
                        
                    var tueTotal = api
                        .column( 7 , { page: 'current'})
                        .data()
                        .reduce( function (a, b, _,{ length }) {
                            return Math.round(intVal(a) + intVal(b) / length) ;
                        }, 0 );
                        
                    // Update footer by showing the total with the reference of the column index 
                $( api.column( 0 ).footer() ).html('Total');
                    $( api.column( 6 ).footer() ).html(monTotal);
                    $( api.column( 7 ).footer() ).html(tueTotal);
                }, 
                'scrollX': true,
                'processing': true,
                'serverSide': false,
                'serverMethod': 'post',
                dom: 'Blfrtip',
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/9dcbecd42ad/i18n/Spanish.json"
                },
                buttons: [
                    {
                        text: 'Exportar Excel',
                        className: 'buttons-excel',
                        action: function () {
                            exportarReportFvExcel();
                        }
                    },
                    'copyHtml5'
                ],
                "destroy": true,
                "ajax": {
                    "url": "ajax/fv_reportData.php",
                    "dataSrc": "",
                    "method": "post",
                    "data": function(data) {
                            data.flor = $("#nflor").val() || "";
                            data.descripcion = $("#fdesc").val() || "";
                            data.granel = $("#ngranel").val() || "";
                            data.fini = $("#finicial").val() || "";
                            data.ffin = $("#ffinal").val() || "";
                    }
                },
                "columns": [
                    {"data": "id"},
                    {"data": "variedad"},
                    {"data": "origen"},
                    {"data": "tipo"},
                    {"data": "grupo_descripcion"},
                    {"data": "viaje"},
                    {"data": "granel"},
                    {"data": "puntaje"},
                    {"data": "vida"},
                    {"data": "CONSISTENCIA_COLOR"},
                    {"data": "PETALOS"},
                    {"data": "VELOCIDAD_APERTURA"},
                    {"data": "FORMA_APERTURA"},
                    {"data": "TALLO"},
                    {"data": "FOLLAJE"},
                    {"data": "FINAL_OPTIMO"},
                    {"data": "NO_CONFORME"},
                    {"data": "inconformidad_florero"},
                    {"data": "observacion"},
                    {"data": "fecha_florero"}
                ],
                "columnDefs": [
                    { "searchable": false, "targets": 10 }
                  ]
            });
            ajustarAlturaTabla();
            /////////////////////////////////////////////////////
            $('#rFloreros tbody').on('click', 'tr', function () {
                var data = tabla.row( this ).data();
            } );
        }

    function exportarReportFvExcel() {
        var btn = document.getElementById('btnExportarExcelRFv');
        var btnText = document.getElementById('btnExportarExcelRFvText');
        var originalText = btnText ? btnText.textContent : 'Exportar Excel';

        var params = {
            flor: $('#nflor').val() || '',
            descripcion: $('#fdesc').val() || '',
            granel: $('#ngranel').val() || '',
            fini: $('#finicial').val() || '',
            ffin: $('#ffinal').val() || '',
            search: ($.fn.DataTable.isDataTable('#rFloreros') ? ($('#rFloreros').DataTable().search() || '') : '')
        };

        var endpoint = (typeof window.getEndpointUrl === 'function')
            ? window.getEndpointUrl('ajax/fv_exportExcel.php')
            : 'ajax/fv_exportExcel.php';

        if (typeof window.fetch !== 'function' || typeof window.FormData !== 'function') {
            var qs = Object.keys(params).map(function (k) {
                return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
            }).join('&');
            window.location.href = endpoint + '?' + qs;
            return;
        }

        if (btn) btn.disabled = true;
        if (btnText) btnText.textContent = 'Exportando...';

        var formData = new FormData();
        Object.keys(params).forEach(function (k) {
            formData.append(k, params[k]);
        });

        fetch(endpoint, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                var contentType = response.headers.get('Content-Type') || '';
                if (contentType.indexOf('spreadsheetml') === -1 && contentType.indexOf('octet-stream') === -1) {
                    throw new Error('Respuesta inesperada del servidor');
                }
                var disposition = response.headers.get('Content-Disposition') || '';
                var filename = 'reporte_floreros.xlsx';
                var match = disposition.match(/filename="?([^"]+)"?/i);
                if (match && match[1]) {
                    filename = match[1];
                }
                return response.blob().then(function (blob) {
                    return { blob: blob, filename: filename };
                });
            })
            .then(function (result) {
                var blobUrl = window.URL.createObjectURL(result.blob);
                var a = document.createElement('a');
                a.href = blobUrl;
                a.download = result.filename;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                setTimeout(function () {
                    window.URL.revokeObjectURL(blobUrl);
                }, 1000);
            })
            .catch(function (err) {
                console.error('Error exportando reporte de floreros a Excel:', err);
                if (typeof window.showAppToast === 'function') {
                    window.showAppToast('No se pudo generar el archivo Excel.', 'error', 'Error de exportación');
                } else {
                    alert('No se pudo generar el archivo Excel.');
                }
            })
            .finally(function () {
                if (btn) btn.disabled = false;
                if (btnText) btnText.textContent = originalText;
            });
    }
    window.exportarReportFvExcel = exportarReportFvExcel;