/* Conserva la misma clave y el mismo contenido ante una respuesta perdida. */
window.OperacionUI = (function () {
  'use strict';
  var busy = {};
  function storageKey(operation) { return 'cleanmvc:' + base_url + ':' + window.OPERADOR_ID + ':' + operation; }
  function load(operation) { var raw = sessionStorage.getItem(storageKey(operation)); return raw ? JSON.parse(raw) : null; }
  function clear(operation) { sessionStorage.removeItem(storageKey(operation)); }
  function token() { var bytes = new Uint8Array(24); crypto.getRandomValues(bytes); return Array.from(bytes).map(function (b) { return b.toString(16).padStart(2, '0'); }).join(''); }
  function fields(form) {
    return Array.from(form.entries()).filter(function (x) { return x[0] !== 'csrf' && x[0] !== 'operacion_clave'; }).sort(function (a,b) { return a[0].localeCompare(b[0]); });
  }
  async function send(operation, pending, csrf) {
    var form = new FormData();
    pending.fields.forEach(function (x) { form.append(x[0], x[1]); });
    form.append('csrf', csrf); form.append('operacion_clave', pending.key);
    var response = await fetch(base_url + pending.path, { method:'POST', body:form });
    var data = await response.json();
    if (data.status || data.definitiva) clear(operation);
    return data;
  }
  async function enviar(operation, path, form) {
    if (busy[operation]) throw new Error('La operación está en curso.');
    busy[operation] = true;
    try {
      var content = fields(form), pending = load(operation);
      if (pending && (pending.path !== path || JSON.stringify(pending.fields) !== JSON.stringify(content))) {
        throw new Error('Hay una operación pendiente. Consulte o reintente el mismo contenido antes de iniciar otra.');
      }
      pending = pending || { key:token(), fields:content, path:path };
      // Si no se puede conservar la clave, no se inicia un cobro que no pueda recuperarse.
      sessionStorage.setItem(storageKey(operation), JSON.stringify(pending));
      return await send(operation, pending, form.get('csrf'));
    } finally { busy[operation] = false; }
  }
  function recovery() {
    var host = document.querySelector('.app-content'); if (!host) return;
    ['venta','entrada','pedido','abono'].forEach(function (operation) {
      var pending; try { pending=load(operation); } catch (_) { return; }
      if (!pending) return;
      var panel=document.createElement('div');panel.className='alert alert-warning';
      var label=document.createElement('span');label.textContent='Operación '+operation+' pendiente de confirmar. ';
      var button=document.createElement('button');button.type='button';button.className='btn btn-sm btn-outline-primary';button.textContent='Consultar resultado';
      panel.append(label,button);host.prepend(panel);
      button.onclick=async function () {
        button.disabled=true;
        try {
          var response=await fetch(base_url+'/Operaciones/estado?operacion='+encodeURIComponent(operation)+'&clave='+encodeURIComponent(pending.key));
          var state=await response.json();
          if(!state.status)throw new Error(state.msg || 'No se pudo consultar.');
          if(state.encontrada){clear(operation);label.textContent='Operación confirmada. Referencia: '+(state.resultado.numero_ticket || state.resultado.id || state.resultado);button.remove();return;}
          label.textContent='No hay resultado confirmado. Puede reintentar el mismo envío; conservará su clave. ';
          button.textContent='Reintentar mismo envío';
          button.onclick=async function(){
            if(busy[operation])return;busy[operation]=true;button.disabled=true;
            try {var result=await send(operation,pending,CSRF_TOKEN);label.textContent=result.msg || 'Resultado recibido';if(result.status||result.definitiva)button.remove();}
            catch(e){label.textContent='Sin confirmación. Recargue y consulte nuevamente.';}
            finally{busy[operation]=false;button.disabled=false;}
          };
        }catch(e){label.textContent=e.message;}finally{button.disabled=false;}
      };
    });
  }
  document.addEventListener('DOMContentLoaded', recovery);
  return { enviar:enviar };
})();
