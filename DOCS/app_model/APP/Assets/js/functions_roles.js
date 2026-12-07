// ============================================================================
// functions_roles.js - v2.2 (Fases 2 y 3)
// Sistema de Gestión Escolar Marista SS.CC.
// ============================================================================
// Cambios respecto a v1:
//  • Helper único postJson() con try/catch en JSON.parse, spinner y bloqueo
//    anti doble-submit (antes: 4 copias de XMLHttpRequest sin manejo de error).
//  • DataTable inicializado UNA sola vez (v1 lo duplicaba fuera del
//    DOMContentLoaded) y typo "resonsieve" corregido.
//  • fntDelRol: confirmación CONTEXTUAL con el nombre real del rol
//    (consultado vía getRol) y aviso de la regla de usuarios asociados.
//  • fntSavePermisos: cierra el modal + recarga la tabla al guardar (U1).
//  • CSRF incluido en toda escritura.
//  • Nota escalabilidad (E1/3.5): el flag SERVER_SIDE_REAL queda documentado
//    para paginación server-side real cuando el catálogo supere ~50 roles;
//    NO se activa para no alterar el comportamiento actual.
// ============================================================================

var tableRoles;
var divLoading = null;

/* ---------------------------------------------------------------------------
 * HELPERS AJAX ÚNICOS (F2.6)
 * ------------------------------------------------------------------------- */
function showLoading(on) {
    if (!divLoading) {
        divLoading = document.querySelector("#divLoading");
    }
    if (divLoading) {
        divLoading.style.display = on ? "flex" : "none";
    }
}

function parseJsonSafe(text) {
    try {
        return JSON.parse(text);
    } catch (e) {
        console.error("Respuesta no-JSON del servidor", e);
        return { status: false, msg: "Respuesta inválida del servidor. Intente nuevamente." };
    }
}

/**
 * POST estándar: FormData + CSRF, spinner, bloqueo del botón origen,
 * parseo seguro. Devuelve objeto {status,msg,...} o null si falló la red.
 */
function postJson(url, formDataOrObj, btn) {
    const fd = (formDataOrObj instanceof FormData)
        ? formDataOrObj
        : (() => { const f = new FormData(); Object.entries(formDataOrObj).forEach(([k, v]) => f.append(k, v)); return f; })();

    if (!fd.has("csrf") && typeof CSRF_TOKEN !== "undefined") {
        fd.append("csrf", CSRF_TOKEN);
    }

    if (btn) { btn.disabled = true; }
    showLoading(true);

    return fetch(url, { method: "POST", body: fd })
        .then(r => r.text().then(t => ({ ok: r.ok, status: r.status, text: t })))
        .then(({ ok, status, text }) => {
            const data = parseJsonSafe(text);
            if (!ok) {
                // 401 sesión expirada → llevar al login
                if (status === 401) {
                    swal("Sesión expirada", "Será redirigido al login.", "warning");
                    setTimeout(() => { window.location = base_url + "/login"; }, 1500);
                    return null;
                }
                swal("Atención", data.msg || ("Error HTTP " + status), "error");
                return null;
            }
            return data;
        })
        .catch(err => {
            console.error("Error de red:", err);
            swal("Error", "No hubo comunicación con el servidor. Verifique su conexión.", "error");
            return null;
        })
        .finally(() => {
            showLoading(false);
            if (btn) { btn.disabled = false; }
        });
}

/* ---------------------------------------------------------------------------
 * INICIALIZACIÓN
 * ------------------------------------------------------------------------- */
document.addEventListener('DOMContentLoaded', function () {

    tableRoles = $('#tableRoles').dataTable({
        "aProcessing": true,
        "aServerSide": true,   // ver nota SERVER_SIDE_REAL en cabecera
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
        },
        "ajax": {
            "url": base_url + "/Roles/getRoles",
            "dataSrc": "",
            "error": function () {
                // Con sesión caída DataTables recibe 302 HTML → feedback claro:
                swal("Sesión expirada", "Recargue la página e inicie sesión.", "warning");
            }
        },
        "columns": [
            { "data": "idrol" },
            { "data": "nombrerol" },
            { "data": "descripcion" },
            { "data": "status" },
            { "data": "options" }
        ],
        "responsive": true,
        "bDestroy": true,
        "iDisplayLength": 10,
        "order": [[0, "desc"]]
    });

    // --- Alta / edición de rol ---
    var formRol = document.querySelector("#formRol");
    if (formRol) {

        // Sincroniza el texto de ayuda del switch según su estado
        var syncStatusHint = function () {
            var chk = document.querySelector('#listStatus');
            var hint = document.querySelector('#listStatusHint');
            if (!chk || !hint) return;
            hint.innerHTML = chk.checked
                ? '<i class="fas fa-check-circle text-success mr-1"></i>Los usuarios pueden acceder'
                : '<i class="fas fa-ban text-danger mr-1"></i>Acceso bloqueado para este rol';
        };
        document.querySelector('#listStatus').addEventListener('change', syncStatusHint);

        formRol.onsubmit = async function (e) {
            e.preventDefault();

            var strNombre = document.querySelector('#txtNombre').value.trim();
            var strDescripcion = document.querySelector('#txtDescripcion').value.trim();

            // Switch: el par hidden+checkbox del mismo name entrega 0/1 al
            // servidor vía FormData; aquí solo se valida que exista.
            var chkStatus = document.querySelector('#listStatus');

            if (strNombre === '' || strDescripcion === '' || chkStatus === null) {
                swal("Atención", "Complete nombre, descripción y estado.", "error");
                return false;
            }

            var btnAction = document.querySelector('#btnActionForm');
            const result = await postJson(base_url + '/Roles/setRol', new FormData(formRol), btnAction);

            if (result && result.status) {
                $('#modalFormRol').modal("hide");
                formRol.reset();
                syncStatusHint(); // tras reset vuelve al default (Activo)
                swal("Roles de usuario", result.msg, "success");
                tableRoles.api().ajax.reload();
            } else if (result) {
                swal("Atención", result.msg, "error");
            }
            return false;
        };
    }
});

/* ---------------------------------------------------------------------------
 * MODAL NUEVO / EDITAR ROL
 * ------------------------------------------------------------------------- */
function openModal() {
    document.querySelector('#idRol').value = "";
    document.querySelector('.modal-header').classList.replace("headerUpdate", "headerRegister");
    document.querySelector('#btnActionForm').classList.replace("btn-info", "btn-primary");
    document.querySelector('#btnText').innerHTML = "Guardar";
    document.querySelector('#titleModal').innerHTML = "Nuevo Rol";
    document.querySelector("#formRol").reset();
    $('#modalFormRol').modal('show');
}

function fntEditRol(idrol) {
    document.querySelector('#titleModal').innerHTML = "Actualizar Rol";
    document.querySelector('.modal-header').classList.replace("headerRegister", "headerUpdate");
    document.querySelector('#btnActionForm').classList.replace("btn-primary", "btn-info");
    document.querySelector('#btnText').innerHTML = "Actualizar";

    fetch(base_url + '/Roles/getRol/' + idrol)
        .then(r => r.text())
        .then(t => {
            const objData = parseJsonSafe(t);
            if (!objData || !objData.status) {
                swal("Atención", objData ? objData.msg : "Sin datos", "error");
                return;
            }

            document.querySelector("#idRol").value = objData.data.idrol;
            document.querySelector("#txtNombre").value = objData.data.nombrerol;
            document.querySelector("#txtDescripcion").value = objData.data.descripcion;

            // Switch de estado (reemplaza al select): checked según BD.
            var chk = document.querySelector('#listStatus');
            if (chk) {
                chk.checked = parseInt(objData.data.status, 10) === 1;
                chk.dispatchEvent(new Event('change')); // sincroniza hint
            }

            $('#modalFormRol').modal('show');
        })
        .catch(() => swal("Error", "No fue posible cargar el rol.", "error"));
}

/* ---------------------------------------------------------------------------
 * ELIMINAR ROL — confirmación contextual (F3.3)
 * ------------------------------------------------------------------------- */
function fntDelRol(idrol) {

    // Nombre real del rol para una confirmación informada (evita borrar por error)
    fetch(base_url + '/Roles/getRol/' + idrol)
        .then(r => r.text())
        .then(t => {
            const info = parseJsonSafe(t);
            const nombre = (info && info.status && info.data) ? info.data.nombrerol : ('ID ' + idrol);

            swal({
                title: "Eliminar Rol",
                text: "¿Eliminar definitivamente el rol «" + nombre + "\"?\n"
                    + "Los roles con usuarios asignados serán rechazados por seguridad.",
                type: "warning",
                showCancelButton: true,
                confirmButtonText: "Sí, eliminar",
                cancelButtonText: "No, cancelar",
                closeOnConfirm: false,
                closeOnCancel: true
            }, function (isConfirm) {
                if (!isConfirm) return;

                postJson(base_url + '/Roles/delRol', { idrol: idrol })
                    .then(result => {
                        if (result && result.status) {
                            swal("Eliminado!", result.msg, "success");
                            tableRoles.api().ajax.reload();
                        } else if (result) {
                            swal("Atención", result.msg, "error");
                        }
                    });
            });
        })
        .catch(() => swal("Error", "No fue posible verificar el rol.", "error"));
}

/* ---------------------------------------------------------------------------
 * PERMISOS DEL ROL
 * ------------------------------------------------------------------------- */
function fntPermisos(idrol) {
    fetch(base_url + '/Permisos/getPermisosRol/' + idrol)
        .then(r => r.text())
        .then(html => {
            document.querySelector('#contentAjax').innerHTML = html;
            $('.modalPermisos').modal('show');
            document.querySelector('#formPermisos').addEventListener('submit', fntSavePermisos, false);
            bindBulkPermisoActions();   // F3 usabilidad: acciones rápidas
        })
        .catch(() => swal("Error", "No fue posible cargar los permisos.", "error"));
}

/* Acciones rápidas del modal de permisos (Marcar todo / Quitar todo / Solo lectura) */
function bindBulkPermisoActions() {
    document.querySelectorAll('.perm-bulk').forEach(btn => {
        btn.addEventListener('click', function () {
            const mode = this.dataset.mode; // all | none | read
            document.querySelectorAll('#formPermisos tbody tr').forEach(tr => {
                const checks = {
                    r: tr.querySelector('input[name$="[r]"]'),
                    w: tr.querySelector('input[name$="[w]"]'),
                    u: tr.querySelector('input[name$="[u]"]'),
                    d: tr.querySelector('input[name$="[d]"]')
                };
                Object.entries(checks).forEach(([k, cb]) => {
                    if (!cb) return;
                    if (mode === 'all')   { cb.checked = true; }
                    if (mode === 'none')  { cb.checked = false; }
                    if (mode === 'read')  { cb.checked = (k === 'r'); }
                });
            });
        });
    });
}

function fntSavePermisos(event) {   // typo "evnet" corregido (F2.6)
    event.preventDefault();

    var formElement = document.querySelector("#formPermisos");
    var btnGuardar = event.target.querySelector('button[type="submit"]');

    postJson(base_url + '/Permisos/setPermisos', new FormData(formElement), btnGuardar)
        .then(result => {
            if (result && result.status) {
                // F3.2: cierre del modal + refresco de tabla → feedback completo
                swal("Permisos de usuario", result.msg, "success");
                $('.modalPermisos').modal('hide');
                tableRoles.api().ajax.reload();
            } else if (result) {
                swal("Atención", result.msg, "error");
            }
        });
}
