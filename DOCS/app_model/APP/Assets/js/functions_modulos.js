/**
 * functions_modulos.js - Gestión de módulos del sistema
 * Sistema CleanMVC - Automatización Fase 1
 * Patrón: functions_roles.js / functions_usuarios.js v2.0
 */

let tableModulos;
let divLoading = document.querySelector("#divLoading");

// Helper bootstrap-select seguro
function safeSelectRefresh(ids) {
    if (typeof $ === 'undefined' || !$.fn.selectpicker) return;
    (Array.isArray(ids) ? ids : [ids]).forEach(sel => {
        try {
            let $el = $(sel);
            if ($el.length) {
                if ($el.data('selectpicker')) $el.selectpicker('refresh');
                else $el.selectpicker();
            }
        } catch(e){ console.warn("selectpicker:", e); }
    });
}

document.addEventListener('DOMContentLoaded', function(){
    initDataTable();
    initFormModulo();
    initFormScaffold();
    $('[data-toggle="tooltip"]').tooltip();
});

function initDataTable(){
    if (!document.querySelector("#tableModulos")) return;
    if ($.fn.DataTable.isDataTable('#tableModulos')) {
        $('#tableModulos').DataTable().destroy();
    }
    var buttons = [
        { text:'<i class="fas fa-sync-alt"></i> Actualizar', className:'btn btn-outline-secondary btn-sm',
          action: function(e,dt){ dt.ajax.reload(null,false); swal("Actualizado","Tabla actualizada","success"); } },
        { extend:'copy', text:'<i class="far fa-copy"></i> Copiar', className:'btn btn-outline-secondary btn-sm', exportOptions:{columns:[0,1,2,3,4,5,6,7]} },
        { extend:'excel', text:'<i class="fas fa-file-excel"></i> Excel', className:'btn btn-outline-success btn-sm', exportOptions:{columns:[0,1,2,3,4,5,6,7]} },
        { extend:'pdf', text:'<i class="fas fa-file-pdf"></i> PDF', className:'btn btn-outline-danger btn-sm', orientation:'landscape', pageSize:'A4', exportOptions:{columns:[0,1,2,3,4,5,6,7]} },
        { extend:'csv', text:'<i class="fas fa-file-csv"></i> CSV', className:'btn btn-outline-info btn-sm', exportOptions:{columns:[0,1,2,3,4,5,6,7]} },
        { extend:'print', text:'<i class="fas fa-print"></i> Imprimir', className:'btn btn-outline-primary btn-sm', exportOptions:{columns:[0,1,2,3,4,5,6,7]} }
    ];

    tableModulos = $('#tableModulos').DataTable({
        "processing": true,
        "serverSide": true,
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json",
            "processing": "Procesando...",
            "search": "Buscar:", "lengthMenu": "Mostrar _MENU_ registros",
            "info": "Mostrando _START_ a _END_ de _TOTAL_ registros",
            "infoEmpty": "Mostrando 0 a 0 de 0 registros",
            "infoFiltered": "(filtrado de _MAX_ totales)",
            "zeroRecords": "No se encontraron registros",
            "paginate": { "first":"Primero","previous":"Anterior","next":"Siguiente","last":"Último" }
        },
        "ajax": {
            "url": base_url + "/Modulos/getModulos",
            "type": "POST",
            "dataSrc": "data",
            "error": function(xhr, error, code){
                console.error("getModulos:", error, xhr.responseText);
                swal("Error","Error al cargar módulos","error");
            }
        },
        "columns": [
            { "data":"idmodulo", "className":"text-center" },
            { "data":"titulo", "className":"text-left" },
            { "data":"ruta", "className":"text-left" },
            { "data":"icono", "className":"text-center" },
            { "data":"tipo", "className":"text-center" },
            { "data":"orden", "className":"text-center" },
            { "data":"status", "className":"text-center" },
            { "data":"implemented", "className":"text-center" },
            { "data":"options", "className":"text-center", "orderable":false,
              "render": function(d){ return d||'<span class="text-muted">-</span>'; } }
        ],
        "dom": "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
               "<'row'<'col-sm-12'tr>>" +
               "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>" +
               "<'row'<'col-sm-12 mt-3'B>>",
        "buttons": buttons,
        "responsive": true,
        "bDestroy": true,
        "iDisplayLength": 10,
        "order": [[5, "asc"]],
        "initComplete": function(s,json){
            console.log("DataTable modulos:", json?json.recordsTotal:0);
        },
        "drawCallback": function(){ $('[data-toggle="tooltip"]').tooltip(); }
    });
    window.tableModulos = tableModulos;
}

function initFormModulo(){
    let form = document.querySelector("#formModulo");
    if(!form) return;
    form.onsubmit = async function(e){
        e.preventDefault();
        let titulo = document.querySelector('#txtTitulo').value.trim();
        let ruta = document.querySelector('#txtRuta').value.trim();
        let icono = document.querySelector('#txtIcono').value.trim();
        if(titulo===''){ swal("Atención","El título es obligatorio","warning"); return; }
        if(ruta===''){ swal("Atención","La ruta es obligatoria","warning"); return; }
        if(!/^\/[a-z0-9_\-\/]+$/.test(ruta)){ swal("Atención","Ruta no válida. Use minúsculas, números, - _ / y debe iniciar con / (ej: /inventario)","warning"); return; }
        if(ruta.includes('//')){ swal("Atención","Ruta no puede contener //","warning"); return; }
        if(icono && !/^fa-[a-z0-9\-]+$/.test(icono)){ swal("Atención","Icono no válido. Use fa-xxx (ej: fa-cube)","warning"); return; }
        let orden = parseInt(document.querySelector('#txtOrden').value);
        if(isNaN(orden) || orden <0 || orden>999){ swal("Atención","Orden debe estar entre 0 y 999","warning"); return; }
        divLoading.style.display="flex";
        try{
            let formData = new FormData(form);
            // checkbox sin valor no se envía: normalizar
            if(!document.querySelector('#chkImplemented').checked){
                // enviar 0 explícito (el controller ya maneja empty->0)
                formData.set('chkImplemented','');
            }
            let response = await fetch(base_url + '/Modulos/setModulo', { method:'POST', body: formData });
            let raw = await response.text();
            let data;
            try{ data = JSON.parse(raw); } catch(err){ console.error("no-JSON setModulo:", raw); throw new Error(raw.slice(0,300)); }
            divLoading.style.display="none";
            if(data.status){
                if(tableModulos) tableModulos.ajax.reload(null,false);
                $('#modalFormModulo').modal('hide');
                form.reset();
                safeSelectRefresh(['#listStatus','#listParent']);
                swal("Éxito", data.msg, "success");
            } else {
                swal("Error", data.msg, "error");
            }
        } catch(err){
            divLoading.style.display="none";
            console.error(err);
            let msg = err.message && err.message.startsWith("<") ? "Respuesta inválida del servidor" : err.message;
            swal("Error", msg||"Error en comunicación","error");
        }
    };
}

function initFormScaffold(){
    let form = document.querySelector("#formScaffold");
    if(!form) return;
    form.onsubmit = async function(e){
        e.preventDefault();
        let nombre = document.querySelector('#txtScaffoldNombre').value.trim();
        if(!/^[A-Za-z][A-Za-z0-9_]{2,30}$/.test(nombre)){
            swal("Atención","Nombre inválido: letras/números/_ 3-30, inicia con letra","warning"); return;
        }
        divLoading.style.display="flex";
        try{
            let fd = new FormData(form);
            let r = await fetch(base_url + '/Modulos/scaffold', {method:'POST', body:fd});
            let raw = await r.text();
            let data = JSON.parse(raw);
            divLoading.style.display="none";
            if(data.status){
                let info = [];
                if(data.data.modulo_id){ info.push("modulo_id: " + data.data.modulo_id + (data.data.modulo_creado ? " (fila nueva)" : " (fila existente)")); }
                if(data.data.menu_item_id){ info.push("menu_item_id: " + data.data.menu_item_id + (data.data.menu_creado ? " (nueva)" : " (existente)")); }
                document.querySelector('#scaffoldFiles').textContent = info.join("\n") + (info.length ? "\n" : "") + (data.data.archivos || []).join("\n");
                document.querySelector('#scaffoldResult').style.display="block";
                swal("Módulo listo", data.msg, "success");
            } else { swal("Error", data.msg, "error"); }
        } catch(err){
            divLoading.style.display="none";
            swal("Error", err.message, "error");
        }
    };
}

async function fntViewModulo(id){
    divLoading.style.display="flex";
    try{
        let r = await fetch(base_url + '/Modulos/getModulo/' + id);
        let d = await r.json();
        divLoading.style.display="none";
        if(d.status){
            let m = d.data;
            document.querySelector("#celTitulo").innerHTML = m.titulo || '-';
            document.querySelector("#celRuta").innerHTML = m.ruta || '-';
            document.querySelector("#celIcono").innerHTML = '<i class="fa '+ (m.icono||'fa-cube') +'"></i> ' + (m.icono||'-');
            document.querySelector("#celOrden").innerHTML = m.orden ?? '-';
            document.querySelector("#celDescripcion").innerHTML = m.descripcion || '-';
            document.querySelector("#celEstado").innerHTML = parseInt(m.status)===1 ? '<span class="badge badge-success">Activo</span>' : '<span class="badge badge-danger">Inactivo</span>';
            document.querySelector("#celImplemented").innerHTML = parseInt(m.implemented)===1 ? '<span class="badge badge-success">Sí</span>' : '<span class="badge badge-secondary">No</span>';
            $('#modalViewModulo').modal('show');
        } else swal("Error", d.msg, "error");
    } catch(e){ divLoading.style.display="none"; swal("Error","Error al obtener datos","error"); }
}

async function fntEditModulo(id){
    document.querySelector('#titleModal').innerHTML = "Actualizar Módulo";
    document.querySelector('.modal-header').classList.replace("headerRegister","headerUpdate");
    document.querySelector('#btnActionForm').classList.replace("btn-primary","btn-info");
    document.querySelector('#btnText').innerHTML = "Actualizar";
    divLoading.style.display="flex";
    try{
        let r = await fetch(base_url + '/Modulos/getModulo/' + id);
        let d = await r.json();
        divLoading.style.display="none";
        if(d.status){
            let m = d.data;
            document.querySelector("#idModulo").value = m.idmodulo || '';
            document.querySelector("#txtTitulo").value = m.titulo || '';
            document.querySelector("#txtRuta").value = m.ruta || '';
            document.querySelector("#txtIcono").value = m.icono || '';
            document.querySelector("#txtDescripcion").value = m.descripcion || '';
            document.querySelector("#txtOrden").value = m.orden ?? 0;
            document.querySelector("#listStatus").value = m.status ?? 1;
            document.querySelector("#chkImplemented").checked = parseInt(m.implemented)===1;
            // parent
            if(m.parent_id){ document.querySelector("#listParent").value = m.parent_id; }
            else document.querySelector("#listParent").value = "";
            safeSelectRefresh(['#listStatus','#listParent']);
            $('#modalFormModulo').modal('show');
        } else swal("Error", d.msg, "error");
    } catch(e){ divLoading.style.display="none"; swal("Error","Error al cargar","error"); }
}

function fntDelModulo(id){
    // Solo super admin (validado también en servidor) - doble confirmación
    // Paso 1: obtener título para segunda confirmación
    divLoading.style.display="flex";
    fetch(base_url + '/Modulos/getModulo/' + id)
        .then(r=>r.json())
        .then(data=>{
            divLoading.style.display="none";
            if(!data.status || !data.data){ swal("Error", data.msg||"No se pudo obtener módulo","error"); return; }
            let titulo = data.data.titulo || "";
            // Primera confirmación: escribir ELIMINAR
            swal({
                title:"Eliminar Módulo - Paso 1/2",
                text:"Módulo: \""+titulo+"\" (ID "+id+")\nEscriba ELIMINAR para continuar:",
                type:"input",
                showCancelButton:true,
                confirmButtonColor:"#d33",
                confirmButtonText:"Continuar",
                cancelButtonText:"Cancelar",
                closeOnConfirm:false,
                inputPlaceholder:"ELIMINAR"
            }, function(input1){
                if(input1 === false) return;
                if(input1 !== "ELIMINAR"){
                    swal("Cancelado","Debe escribir ELIMINAR exactamente","error");
                    return;
                }
                // Segunda confirmación: escribir nombre exacto
                swal({
                    title:"Confirmación final - Paso 2/2",
                    text:"Escriba el nombre exacto del módulo para confirmar:\n\""+titulo+"\"",
                    type:"input",
                    showCancelButton:true,
                    confirmButtonColor:"#d33",
                    confirmButtonText:"Eliminar definitivamente",
                    cancelButtonText:"Cancelar",
                    closeOnConfirm:false,
                    inputPlaceholder:titulo
                }, async function(input2){
                    if(input2 === false) return;
                    if(input2 !== titulo){
                        swal("Error","El nombre no coincide. Eliminación cancelada","error");
                        return;
                    }
                    // Paso opcional: ¿borrado físico completo? (archivos + tabla)
                    swal({
                        title:"¿Borrado físico completo?",
                        text:"¿Desea también borrar los archivos físicos (Controller, Model, View, JS) y la tabla BD asociada? Si elige No, solo se hará borrado lógico (status=0, oculto en menú).",
                        type:"warning",
                        showCancelButton:true,
                        confirmButtonColor:"#d33",
                        confirmButtonText:"Sí, borrar todo",
                        cancelButtonText:"No, solo lógico",
                        closeOnConfirm:true,
                        closeOnCancel:true
                    }, async function(isFisico){
                        let fisico = isFisico ? "1" : "0";
                        // Enviar borrado con doble confirmación
                        divLoading.style.display="flex";
                        try{
                            let fd = new FormData();
                            fd.append("idModulo", id);
                            fd.append("csrf", typeof CSRF_TOKEN!=="undefined"?CSRF_TOKEN:"");
                            fd.append("confirm1", "ELIMINAR");
                            fd.append("confirm2", input2);
                            fd.append("fisico", fisico);
                            let r = await fetch(base_url + '/Modulos/delModulo', {method:'POST', body:fd});
                            let d = await r.json();
                            divLoading.style.display="none";
                            if(d.status){
                                swal({title:"Eliminado",text:d.msg,type:"success",confirmButtonText:"Aceptar"}, function(){ if(tableModulos) tableModulos.ajax.reload(); });
                            } else swal("Atención", d.msg, "error");
                        } catch(e){
                            divLoading.style.display="none";
                            swal("Error","Error en comunicación","error");
                        }
                    });
                });
            });
        })
        .catch(e=>{
            divLoading.style.display="none";
            swal("Error","No se pudo verificar módulo","error");
        });
}

function openModal(){
    document.querySelector('#idModulo').value="";
    document.querySelector('#formModulo').reset();
    document.querySelector('#txtOrden').value=0;
    document.querySelector('#chkImplemented').checked=true;
    document.querySelector('.modal-header').classList.replace("headerUpdate","headerRegister");
    document.querySelector('#btnActionForm').classList.replace("btn-info","btn-primary");
    document.querySelector('#btnText').innerHTML="Guardar";
    document.querySelector('#titleModal').innerHTML="Nuevo Módulo";
    safeSelectRefresh(['#listStatus','#listParent']);
    $('#modalFormModulo').modal('show');
}

function openScaffoldModal(){
    document.querySelector('#formScaffold').reset();
    document.querySelector('#scaffoldResult').style.display="none";
    $('#modalScaffold').modal('show');
}

function fntScaffold(nombre){
    document.querySelector('#txtScaffoldNombre').value = nombre.replace(/[^A-Za-z0-9_]/g,'');
    openScaffoldModal();
}

// Cargar parents en select
window.addEventListener('load', function(){
    // Cargar opciones parent
    fetch(base_url + '/Modulos/getSelectModulos')
        .then(r=>r.text())
        .then(html=>{
            let el = document.querySelector('#listParent');
            if(el){
                let isInit = $(el).data('selectpicker');
                if(isInit) $(el).selectpicker('destroy');
                // Mantener opción raíz
                let current = el.value;
                el.innerHTML = '<option value="">-- Raíz --</option>' + html;
                if(current) el.value = current;
                safeSelectRefresh('#listParent');
            }
        }).catch(e=>console.warn("getSelectModulos",e));

    if(typeof $!== 'undefined' && $.fn.modal){
        $('#modalFormModulo').on('shown.bs.modal', function(){
            safeSelectRefresh(['#listStatus','#listParent']);
        });
    }
});
