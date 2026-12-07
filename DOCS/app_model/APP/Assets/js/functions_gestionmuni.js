var tableGestiones;
var divLoading=null;
function showLoading(on){ if(!divLoading) divLoading=document.querySelector("#divLoading"); if(divLoading) divLoading.style.display=on?"flex":"none"; }
function parseJsonSafe(t){ try{return JSON.parse(t);}catch(e){return {status:false,msg:"Respuesta inválida"};}}
function postJson(url, fd, btn){
  if(!(fd instanceof FormData)){ const f=new FormData(); Object.entries(fd).forEach(([k,v])=>f.append(k,v)); fd=f; }
  if(!fd.has("csrf") && typeof CSRF_TOKEN!=="undefined") fd.append("csrf", CSRF_TOKEN);
  if(btn) btn.disabled=true; showLoading(true);
  return fetch(url,{method:"POST",body:fd}).then(r=>r.text().then(t=>({ok:r.ok,status:r.status,text:t}))).then(({ok,status,text})=>{
    const data=parseJsonSafe(text);
    if(!ok){ if(status===401){ swal("Sesión expirada","Redirigiendo","warning"); setTimeout(()=>{window.location=base_url+"/login"},1500); return null;} swal("Atención", data.msg||("Error "+status),"error"); return null;}
    return data;
  }).catch(err=>{ console.error(err); swal("Error","Sin comunicación","error"); return null;}).finally(()=>{ showLoading(false); if(btn) btn.disabled=false;});
}

document.addEventListener('DOMContentLoaded', function(){
  tableGestiones = $('#tableGestiones').dataTable({
    "aProcessing":true, "aServerSide":true,
    "language":{"url":"//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"},
    "ajax":{"url":base_url+"/GestionMuni/getGestiones","dataSrc":""},
    "columns":[
      {"data":"gestion"},
      {"data":"periodo"},
      {"data":"cerrada"},
      {"data":"descripcion"},
      {"data":"status"},
      {"data":"options"}
    ],
    "responsive":true, "bDestroy":true, "iDisplayLength":10, "order":[[0,"desc"]]
  });

  const form=document.querySelector("#formGestion");
  if(form){
    form.onsubmit=async function(e){
      e.preventDefault();
      const gestion=document.querySelector("#gestion").value.trim();
      const ini=document.querySelector("#fecha_inicio").value;
      const fin=document.querySelector("#fecha_fin").value;
      if(gestion===''||ini===''||fin===''){ swal("Atención","Complete gestión y fechas","error"); return; }
      const btn=document.querySelector("#btnActionForm");
      const res=await postJson(base_url+"/GestionMuni/setGestion", new FormData(form), btn);
      if(res && res.status){ $('#modalGestion').modal("hide"); form.reset(); swal("Gestión",res.msg,"success"); tableGestiones.api().ajax.reload();}
      else if(res) swal("Atención",res.msg,"error");
    };
  }
});

function openModalGestion(){
  document.querySelector("#formGestion").reset();
  document.querySelector("#original_gestion").value="";
  document.querySelector("#is_new").value="1";
  document.querySelector("#gestion").removeAttribute("readonly");
  document.querySelector("#groupExtra").style.display="none";
  document.querySelector("#titleModalGestion").innerHTML="Nueva Gestión";
  document.querySelector("#btnText").innerHTML="Guardar";
  document.querySelector(".modal-header").classList.remove("headerUpdate"); document.querySelector(".modal-header").classList.add("headerRegister");
  // defaults: 1 enero - 31 dic del año actual+1 ?
  const y=new Date().getFullYear(); if(!document.querySelector("#gestion").value) document.querySelector("#gestion").value=y+1;
  if(!document.querySelector("#fecha_inicio").value) document.querySelector("#fecha_inicio").value=(y+1)+"-01-01";
  if(!document.querySelector("#fecha_fin").value) document.querySelector("#fecha_fin").value=(y+1)+"-12-31";
  $('#modalGestion').modal('show');
}
function editGestion(gestion){
  fetch(base_url+"/GestionMuni/getGestion/"+gestion).then(r=>r.text()).then(t=>{
    const obj=parseJsonSafe(t);
    if(!obj||!obj.status){ swal("Atención", obj?obj.msg:"Sin datos","error"); return;}
    const d=obj.data;
    document.querySelector("#gestion").value=d.gestion;
    document.querySelector("#gestion").setAttribute("readonly","readonly");
    document.querySelector("#original_gestion").value=d.gestion;
    document.querySelector("#is_new").value="0";
    document.querySelector("#fecha_inicio").value=d.fecha_inicio;
    document.querySelector("#fecha_fin").value=d.fecha_fin;
    document.querySelector("#descripcion").value=d.descripcion||"";
    document.querySelector("#cerrada").value=d.cerrada;
    document.querySelector("#status").value=d.status;
    document.querySelector("#groupExtra").style.display="block";
    document.querySelector("#titleModalGestion").innerHTML="Actualizar Gestión "+d.gestion;
    document.querySelector("#btnText").innerHTML="Actualizar";
    document.querySelector(".modal-header").classList.remove("headerRegister"); document.querySelector(".modal-header").classList.add("headerUpdate");
    $('#modalGestion').modal('show');
  });
}
function delGestion(gestion){
  swal({title:"Eliminar Gestión", text:"¿Eliminar la gestión "+gestion+"? Se rechazará si tiene correlativos con movimientos.", type:"warning", showCancelButton:true, confirmButtonText:"Sí, eliminar", cancelButtonText:"Cancelar", closeOnConfirm:false, closeOnCancel:true},
  function(isConfirm){
    if(!isConfirm) return;
    postJson(base_url+"/GestionMuni/delGestion",{gestion:gestion}).then(res=>{
      if(res&&res.status){ swal("Eliminado",res.msg,"success"); tableGestiones.api().ajax.reload();}
      else if(res) swal("Atención",res.msg,"error");
    });
  });
}
function toggleCierre(gestion){
  swal({title:"Cambiar estado", text:"¿Cambiar estado Abierta/Cerrada de la gestión "+gestion+"?", type:"warning", showCancelButton:true, confirmButtonText:"Sí, cambiar", cancelButtonText:"Cancelar", closeOnConfirm:false, closeOnCancel:true},
  function(isConfirm){
    if(!isConfirm) return;
    postJson(base_url+"/GestionMuni/toggleCierre",{gestion:gestion}).then(res=>{
      if(res&&res.status){ swal("Actualizado",res.msg,"success"); tableGestiones.api().ajax.reload();}
      else if(res) swal("Atención",res.msg,"error");
    });
  });
}
function viewCorrelativos(gestion){
  fetch(base_url+"/GestionMuni/getCorrelativos/"+gestion).then(r=>r.text()).then(t=>{
    const obj=parseJsonSafe(t);
    if(!obj||!obj.status){ swal("Atención","Sin datos","error"); return;}
    const tbody=document.querySelector("#tbodyCorrelativos");
    tbody.innerHTML="";
    obj.data.forEach(row=>{
      const tr=document.createElement("tr");
      tr.innerHTML="<td>"+row.clave+"</td><td><span class='badge badge-info'>"+row.ultimo+"</span></td>";
      tbody.appendChild(tr);
    });
    document.querySelector("#corrGestion").innerText=gestion;
    $('#modalCorrelativos').modal('show');
  });
}
