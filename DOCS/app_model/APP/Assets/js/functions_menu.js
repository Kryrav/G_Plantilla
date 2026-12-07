/**
 * functions_menu.js - Funciones del módulo de gestión del menú
 * Sistema CleanMVC - Menú independiente de módulos
 *
 * Maneja:
 *   - DataTables serverSide para listado
 *   - CRUD de elementos del menú
 *   - Carga de selects (módulos, padres)
 *   - Validación client-side
 *
 * Alertas: sweetalert v1 global `swal` (Assets/js/plugins/sweetalert.min.js),
 * igual que el resto del sistema. NO usar `Swal.fire` (v2 no está cargada).
 */

var tableMenuItems;
var datatableMenuInitialized = false;

document.addEventListener('DOMContentLoaded', function () {
    initDataTable();
    initFormMenuItem();
    loadModulos();
    loadParents();
});

/* ======================================================================
 * DATATABLE
 * ==================================================================== */

function initDataTable() {
    if (datatableMenuInitialized) { return; }

    tableMenuItems = $('#tableMenuItems').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: base_url + '/Menu/getMenuItems',
            type: 'POST',
            data: function (d) {
                d.csrf = document.querySelector('#formMenuItem input[name="csrf"]').value;
            }
        },
        columns: [
            { data: 'idmenu_item', className: 'text-center', width: '60px' },
            { data: 'titulo' },
            { data: 'icono', className: 'text-center', width: '80px' },
            { data: 'ruta', width: '120px' },
            { data: 'modulo_titulo', defaultContent: '<em class="text-muted">N/A</em>' },
            { data: 'orden', className: 'text-center', width: '70px' },
            { data: 'visible', className: 'text-center', width: '80px' },
            { data: 'implemented', className: 'text-center', width: '90px' },
            { data: 'status', className: 'text-center', width: '80px' },
            { data: 'options', orderable: false, className: 'text-center', width: '120px' }
        ],
        order: [[5, 'asc']],
        language: {
            processing: "Procesando...",
            lengthMenu: "Mostrar _MENU_ registros",
            zeroRecords: "No se encontraron elementos en el menú",
            info: "Mostrando _START_ a _END_ de _TOTAL_ elementos",
            infoEmpty: "Mostrando 0 a 0 de 0 elementos",
            infoFiltered: "(filtrado de _MAX_ elementos totales)",
            search: "Buscar:",
            paginate: {
                first: "Primero",
                last: "Último",
                next: "Siguiente",
                previous: "Anterior"
            }
        }
    });
    datatableMenuInitialized = true;
}

/* ======================================================================
 * FORMULARIO CRUD
 * ==================================================================== */

function initFormMenuItem() {
    $('#formMenuItem').on('submit', function (e) {
        e.preventDefault();
        saveMenuItem();
    });
    $('#listModulo').on('change', function () { onModuloChange(true); });
    $('#listParent, #txtRuta').on('change input', function () { updateMenuSummary(); });
}

/**
 * onModuloChange - Reglas grupo/hijo en el modal (espejo de Menu::setMenuItem).
 * Sin módulo = grupo: ruta '#' fija y solo lectura. Con módulo = hijo:
 * auto-completa ruta e icono desde el módulo (si están vacíos).
 */
function onModuloChange(fill) {
    var opt = $('#listModulo option:selected');
    var modulo = $('#listModulo').val();
    if (!modulo) {
        $('#txtRuta').val('#').prop('readonly', true);
        return;
    }
    $('#txtRuta').prop('readonly', false);
    if (fill) {
        var ruta = $('#txtRuta').val().trim();
        if (ruta === '' || ruta === '#') { $('#txtRuta').val(opt.data('ruta') || ''); }
        if ($('#txtIcono').val().trim() === '') { $('#txtIcono').val(opt.data('icono') || 'fa-cube'); }
    }
    updateMenuSummary();
}

function escapeHtmlMenu(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
        return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[c];
    });
}

/**
 * updateMenuSummary - Resumen en vivo de lo que se guardará (evita mezclas
 * título/módulo/ruta como la del caso Dashboard+Usuarios+/users).
 */
function updateMenuSummary() {
    var box = $('#menuSummary');
    if (!box.length) { return; }
    var modulo = $('#listModulo').val();
    if (!modulo) {
        box.removeClass('alert-warning alert-danger').addClass('alert-info');
        box.html('<i class="fas fa-folder-open mr-1"></i><b>Se guardará como GRUPO</b> contenedor: sin enlace (ruta # automática), sin permiso propio, siempre en la raíz. Se muestra si tiene al menos 1 hijo visible.');
        return;
    }
    var modText = $('#listModulo option:selected').text();
    var modRuta = String($('#listModulo option:selected').data('ruta') || '');
    var ruta = $('#txtRuta').val().trim();
    var parent = $('#listParent').val();
    var parentText = $('#listParent option:selected').text();
    var destino = ruta !== '' ? ruta : (modRuta !== '' ? modRuta + ' (heredada del módulo)' : '(heredará la del módulo)');
    var warn = '';
    if (ruta !== '' && ruta !== '#' && modRuta !== '' && ruta.toLowerCase() !== modRuta.toLowerCase()) {
        warn = '<br><i class="fas fa-exclamation-triangle mr-1"></i>La ruta escrita (<b>' + escapeHtmlMenu(ruta)
            + '</b>) difiere de la del módulo (<b>' + escapeHtmlMenu(modRuta)
            + '</b>). Solo continúa si apunta a un método real del controlador.';
    }
    box.removeClass('alert-info alert-danger').addClass('alert-warning');
    box.html('<i class="fas fa-link mr-1"></i><b>Se guardará como ENLACE</b> → <b>' + escapeHtmlMenu(destino)
        + '</b> con permiso del módulo <b>' + escapeHtmlMenu(modText) + '</b>'
        + (parent ? ' dentro del grupo <b>' + escapeHtmlMenu(parentText) + '</b>.' : ' en la <b>raíz</b>.') + warn);
}

function saveMenuItem() {
    var titulo = $('#txtTitulo').val().trim();
    if (titulo.length < 2) {
        swal('Error', 'El título debe tener al menos 2 caracteres', 'error');
        return;
    }
    // Regla 2 niveles (espejo servidor): hijo siempre con módulo, grupo siempre en raíz
    if ($('#listParent').val() && !$('#listModulo').val()) {
        swal('Error', 'Los hijos del menú deben vincularse a un módulo (el grupo solo agrupa)', 'error');
        return;
    }

    var formData = new FormData(document.getElementById('formMenuItem'));
    // Asegurar valores de checkboxes
    formData.set('chkVisible', $('#chkVisible').is(':checked') ? '1' : '0');
    formData.set('chkImplemented', $('#chkImplemented').is(':checked') ? '1' : '0');

    fetch(base_url + '/Menu/setMenuItem', {
        method: 'POST',
        body: formData
    })
    .then(function (response) { return response.json(); })
    .then(function (json) {
        if (json.status) {
            swal({title: 'Éxito', text: json.msg, type: 'success', timer: 1800, showConfirmButton: false});
            $('#modalFormMenuItem').modal('hide');
            tableMenuItems.ajax.reload(null, false);
            resetForm();
        } else {
            swal('Error', json.msg, 'error');
        }
    })
    .catch(function (err) {
        console.error('Error:', err);
        swal('Error', 'Error de comunicación con el servidor', 'error');
    });
}

function resetForm() {
    $('#formMenuItem')[0].reset();
    $('#idMenuItem').val(0);
    $('#modalTitleMenuItem').text('Nuevo Elemento del Menú');
    $('#btnSaveMenuItem').html('<i class="fas fa-save mr-1"></i> Guardar');
}

/* ======================================================================
 * MODAL NUEVO
 * ==================================================================== */

function openModal() {
    resetForm();
    loadParents();
    onModuloChange(false);
    updateMenuSummary();
    $('#modalFormMenuItem').modal('show');
}

/* ======================================================================
 * VER DETALLE
 * ==================================================================== */

function fntViewMenuItem(id) {
    fetch(base_url + '/Menu/getMenuItem/' + id)
        .then(function (response) { return response.json(); })
        .then(function (json) {
            if (json.status) {
                var d = json.data;
                $('#viewId').text(d.idmenu_item);
                $('#viewTitulo').text(d.titulo);
                $('#viewIcono').html('<i class="fa ' + d.icono + ' mr-2"></i>' + d.icono);
                $('#viewRuta').text(d.ruta === '#' ? 'Sin enlace (grupo contenedor)' : d.ruta);
                $('#viewModulo').text(d.modulo_titulo || 'Sin módulo (grupo)');
                $('#viewPadre').text(d.padre_titulo || (d.parent_id ? 'ID ' + d.parent_id : 'Raíz (nivel superior)'));
                $('#viewOrden').text(d.orden);
                $('#viewVisible').html(
                    d.visible == 1
                        ? '<span class="badge badge-success">Visible</span>'
                        : '<span class="badge badge-warning">Oculto</span>'
                );
                $('#viewImplemented').html(
                    d.implemented == 1
                        ? '<span class="badge badge-success">Sí</span>'
                        : '<span class="badge badge-secondary">No</span>'
                );
                $('#viewStatus').html(
                    d.status == 1
                        ? '<span class="badge badge-success">Activo</span>'
                        : '<span class="badge badge-danger">Inactivo</span>'
                );
                $('#modalViewMenuItem').modal('show');
            } else {
                swal('Error', json.msg || 'No encontrado', 'error');
            }
        })
        .catch(function (err) {
            swal('Error', 'Error de comunicación', 'error');
        });
}

/* ======================================================================
 * EDITAR
 * ==================================================================== */

function fntEditMenuItem(id) {
    fetch(base_url + '/Menu/getMenuItem/' + id)
        .then(function (response) { return response.json(); })
        .then(function (json) {
            if (json.status) {
                var d = json.data;
                $('#idMenuItem').val(d.idmenu_item);
                $('#txtTitulo').val(d.titulo);
                $('#txtIcono').val(d.icono);
                $('#txtRuta').val(d.ruta);
                $('#txtOrden').val(d.orden);
                $('#listModulo').val(d.modulo_id || '');
                onModuloChange(false);
                updateMenuSummary();
                $('#listStatus').val(d.status);
                $('#chkVisible').prop('checked', d.visible == 1);
                $('#chkImplemented').prop('checked', d.implemented == 1);

                // Cargar padres excluyendo el actual
                loadParents(d.idmenu_item, d.parent_id);

                $('#modalTitleMenuItem').text('Editar Elemento del Menú');
                $('#btnSaveMenuItem').html('<i class="fas fa-save mr-1"></i> Actualizar');
                $('#modalFormMenuItem').modal('show');
            } else {
                swal('Error', json.msg || 'No encontrado', 'error');
            }
        })
        .catch(function (err) {
            swal('Error', 'Error de comunicación', 'error');
        });
}

/* ======================================================================
 * ELIMINAR
 * ==================================================================== */

function fntDeleteMenuItem(id) {
    // Confirmación estilo v1 (igual que fntDelModulo): objeto + callback isConfirm
    swal({
        title: '¿Eliminar elemento del menú?',
        text: 'Se marcará como eliminado. Los módulos asociados no se borran.',
        type: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        closeOnConfirm: false
    }, function (isConfirm) {
        if (!isConfirm) { return; }
        var formData = new FormData();
        formData.append('idMenuItem', id);
        formData.append('csrf', document.querySelector('#formMenuItem input[name="csrf"]').value);

        fetch(base_url + '/Menu/deleteMenuItem', {
            method: 'POST',
            body: formData
        })
        .then(function (response) { return response.json(); })
        .then(function (json) {
            if (json.status) {
                swal('Eliminado', json.msg, 'success');
                tableMenuItems.ajax.reload(null, false);
            } else {
                swal('Error', json.msg, 'error');
            }
        })
        .catch(function (err) {
            swal('Error', 'Error de comunicación', 'error');
        });
    });
}

/* ======================================================================
 * CARGA DE SELECTS
 * ==================================================================== */

function loadModulos() {
    fetch(base_url + '/Menu/getSelectModulos')
        .then(function (response) { return response.text(); })
        .then(function (html) {
            $('#listModulo').html(html);
        })
        .catch(function (err) {
            console.error('Error cargando módulos:', err);
        });
}

function loadParents(excludeId, selectValue) {
    var url = base_url + '/Menu/getSelectParents';
    if (excludeId) {
        url += '?exclude=' + excludeId;
    }
    fetch(url)
        .then(function (response) { return response.text(); })
        .then(function (html) {
            $('#listParent').html('<option value="">-- Raíz (nivel superior) --</option>' + html);
            if (selectValue) {
                $('#listParent').val(selectValue);
            }
        })
        .catch(function (err) {
            console.error('Error cargando padres:', err);
        });
}
