/**
 * functions_manual.js - JS autogenerado para Manual
 * Patrón: functions_modulos.js ServerSide
 */
let tableManual;
let divLoading = document.querySelector("#divLoading");

document.addEventListener('DOMContentLoaded', function(){
    if(document.querySelector("#tableManual")){
        initDataTableManual();
    }
    let form = document.querySelector("#formManual");
    if(form){
        form.onsubmit = async function(e){
            e.preventDefault();
            let nombre = form.querySelector('[name=\"nombre\"]')?.value.trim();
            if(!nombre){ swal("Atención","El nombre es obligatorio","warning"); return; }
            divLoading.style.display="flex";
            try{
                let fd = new FormData(form);
                let r = await fetch(base_url + "/Manual/setManual", {method:"POST", body:fd});
                let data = await r.json();
                divLoading.style.display="none";
                if(data.status){
                    if(tableManual) tableManual.ajax.reload(null,false);
                    $('#modalFormManual').modal('hide');
                    form.reset();
                    swal("Éxito", data.msg, "success");
                } else swal("Error", data.msg, "error");
            } catch(err){ divLoading.style.display="none"; swal("Error", err.message, "error"); }
        };
    }
});

function initDataTableManual(){
    if($.fn.DataTable.isDataTable('#tableManual')) $('#tableManual').DataTable().destroy();
    tableManual = $('#tableManual').DataTable({
        processing:true, serverSide:true,
        language:{url:"//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"},
        ajax:{url: base_url + "/Manual/getManuals", type:"POST", dataSrc:"data"},
        columns:[
            {data:"id", className:"text-center"},
            {data:"nombre"},
            {data:"descripcion"},
            {data:"status", className:"text-center"},
            {data:"options", className:"text-center", orderable:false}
        ],
        dom:"<'row'<'col-sm-6'l><'col-sm-6'f>><'row'<'col-sm-12'tr>><'row'<'col-sm-5'i><'col-sm-7'p>>",
        responsive:true, bDestroy:true, iDisplayLength:10, order:[[0,"desc"]]
    });
    window["tableManual"] = tableManual;
}

function fntViewManual(id){
    fetch(base_url + "/Manual/getManual/"+id).then(r=>r.json()).then(d=>{
        if(d.status){ swal("Detalle", JSON.stringify(d.data), "info"); } else swal("Error", d.msg, "error");
    });
}
function fntEditManual(id){
    fetch(base_url + "/Manual/getManual/"+id).then(r=>r.json()).then(d=>{
        if(d.status){
            let m=d.data;
            document.querySelector("#formManual [name='id']").value = m.id;
            document.querySelector("#formManual [name='nombre']").value = m.nombre;
            document.querySelector("#formManual [name='descripcion']").value = m.descripcion;
            $('#modalFormManual').modal('show');
        }
    });
}
function fntDelManual(id){
    swal({title:"Eliminar", text:"¿Eliminar registro?", type:"warning", showCancelButton:true, confirmButtonText:"Sí"}, function(isConfirm){
        if(isConfirm){
            let fd=new FormData(); fd.append("id",id); fd.append("csrf", typeof CSRF_TOKEN!=="undefined"?CSRF_TOKEN:"");
            fetch(base_url + "/Manual/delManual", {method:"POST", body:fd}).then(r=>r.json()).then(d=>{
                if(d.status){ tableManual.ajax.reload(); swal("Eliminado", d.msg, "success"); } else swal("Error", d.msg, "error");
            });
        }
    });
}
function openModalManual(){
    let form=document.querySelector("#formManual");
    if(form){ form.reset(); let idField=form.querySelector("[name='id']"); if(idField) idField.value=""; }
    $('#modalFormManual').modal('show');
}