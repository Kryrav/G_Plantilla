import { commercialTabs } from '../commercial-tabs.js';

const root = document.querySelector('[data-module="operacion-comercial"]');

if (root) {
  const showTab = commercialTabs(root, '[data-op-tab]', tab => tab.dataset.opTab,
      tab => document.getElementById('op-panel-' + tab.dataset.opTab));
  const currentTab = location.hash.slice(1);
  if ([...root.querySelectorAll('[data-op-tab]')].some(tab => tab.dataset.opTab === currentTab)) showTab(currentTab);

  // Caja movimientos (mock)
  const movBody = document.getElementById('opMovBody');
  if (movBody) {
    const movSearch = document.getElementById('opMovSearch');
    const movTipo = document.getElementById('opMovTipo');
    const movCount = document.getElementById('opMovCount');
    function filterMovs(){
      const q = (movSearch.value||'').toLowerCase(); const tipo = movTipo.value;
      let n=0; Array.from(movBody.querySelectorAll('tr')).forEach(tr=>{ const ok = (!tipo || tr.dataset.tipo===tipo) && tr.textContent.toLowerCase().includes(q); tr.style.display = ok?'':'none'; if(ok) n++; });
      movCount.textContent = n + (n===1?' movimiento':' movimientos');
    }
    movSearch.addEventListener('input', filterMovs); movTipo.addEventListener('change', filterMovs);
    document.getElementById('opAddMov').addEventListener('click', ()=> document.getElementById('opMovFormMonto').focus());
    document.getElementById('opClearMov').addEventListener('click', ()=>{ ['opMovFormMonto','opMovFormDesc','opMovFormRef'].forEach(id=>document.getElementById(id).value=''); document.getElementById('opMovFormTipo').value='INGRESO'; });
    document.getElementById('opSaveMov').addEventListener('click', ()=>{
      const tipo=document.getElementById('opMovFormTipo').value, monto=parseFloat(document.getElementById('opMovFormMonto').value||0), desc=(document.getElementById('opMovFormDesc').value||'Movimiento manual').trim(), ref=(document.getElementById('opMovFormRef').value||'—').trim();
      if (!(monto > 0)) return;
      const tr=document.createElement('tr'); tr.dataset.tipo=tipo;
      const id = '#'+String(movBody.querySelectorAll('tr').length+1).padStart(3,'0');
      const badge = tipo==='EGRESO' ? '<span class="pill-status danger">EGRESO</span>' : '<span class="pill-status">INGRESO</span>';
      tr.innerHTML = `<td class="mono">${id}</td><td>2026-04-04 12:00</td><td>${badge}</td><td><strong>${desc.replace(/</g,'&lt;')}</strong></td><td class="mono">${ref.replace(/</g,'&lt;')}</td><td class="num">Bs ${monto.toFixed(2)}</td><td><span class="pill-status">VIGENTE</span></td>`;
      movBody.prepend(tr); document.getElementById('opClearMov').click(); filterMovs();
    });
  }

  // Clientes filter
  const cliSearch=document.getElementById('opCliSearch'), cliEstado=document.getElementById('opCliEstado'), cliBody=document.getElementById('opCliBody'), cliCount=document.getElementById('opCliCount');
  function filterCli(){ const q=(cliSearch.value||'').toLowerCase(), e=cliEstado.value; let n=0; Array.from(cliBody.querySelectorAll('tr')).forEach(tr=>{ const ok=tr.textContent.toLowerCase().includes(q) && (!e||tr.textContent.includes(e)); tr.style.display=ok?'':'none'; if(ok)n++; }); cliCount.textContent=n+(n===1?' cliente':' clientes'); }
  cliSearch.addEventListener('input', filterCli); cliEstado.addEventListener('change', filterCli);

  const posSearch = document.getElementById('posSearch');
  const posCatalog = document.getElementById('posCatalog');
  const cartBody = document.getElementById('posCartBody');
  const scanForm = document.getElementById('posScan');
  const money = value => 'Bs ' + value.toFixed(2);
  const roundMoney = value => Math.round((value + Number.EPSILON) * 100) / 100;

  function recalcPos() {
    let subtotal = 0;
    for (const row of cartBody.rows) {
      const quantity = Math.max(0, Number(row.querySelector('.pos-qty').value));
      const discount = row.dataset.threshold && quantity >= Number(row.dataset.threshold) ? Number(row.dataset.discount) : 0;
      const price = roundMoney(Number(row.dataset.price) * (100 - discount) / 100);
      const amount = roundMoney(price * quantity);
      row.querySelector('.pos-line').textContent = money(amount);
      row.cells[2].textContent = money(price);
      subtotal += amount;
    }
    document.getElementById('posSubtotal').textContent = money(subtotal);
    document.getElementById('posIgv').textContent = money(0);
    document.getElementById('posTotal').textContent = money(subtotal);
  }

  function addPosLine({ key, name, presentation, price, threshold, discount }) {
    let row = [...cartBody.rows].find(line => line.dataset.key === key);
    if (!row) {
      row = cartBody.insertRow();
      row.dataset.key = key;
      row.innerHTML = `<td><strong></strong><div class="op-muted"></div></td>
        <td class="num"><input class="pos-qty" type="number" min="1" value="0" aria-label="Cantidad" style="width:72px;margin:0"></td>
        <td class="num"></td><td class="num pos-line"></td>
        <td class="actions"><button type="button" class="btn-sm danger" data-pos-del>Quitar</button></td>`;
      row.querySelector('strong').textContent = name;
      row.querySelector('.op-muted').textContent = presentation;
    }
    row.dataset.price = price;
    row.dataset.threshold = threshold ?? '';
    row.dataset.discount = discount ?? '';
    const quantity = row.querySelector('.pos-qty');
    quantity.value = String(Math.max(0, Number(quantity.value)) + 1);
    recalcPos();
  }

  posSearch.addEventListener('input', () => {
    const query = posSearch.value.toLowerCase();
    for (const row of posCatalog.rows) row.hidden = !row.textContent.toLowerCase().includes(query);
  });
  posCatalog.addEventListener('click', event => {
    const button = event.target.closest('[data-pos-add]');
    if (!button) return;
    const { name, pres, price } = button.closest('tr').dataset;
    addPosLine({ key: 'demo:' + name, name, presentation: pres, price });
  });
  cartBody.addEventListener('input', event => {
    if (event.target.classList.contains('pos-qty')) recalcPos();
  });
  cartBody.addEventListener('click', event => {
    const button = event.target.closest('[data-pos-del]');
    if (!button) return;
    button.closest('tr').remove();
    recalcPos();
  });
  document.getElementById('posClear').addEventListener('click', () => {
    cartBody.replaceChildren();
    recalcPos();
  });

  scanForm?.addEventListener('submit', async event => {
    event.preventDefault();
    const input = scanForm.elements.namedItem('codigo');
    const status = document.getElementById('posScanStatus');
    const code = input.value.trim();
    if (!code) return;
    const url = new URL(scanForm.action);
    url.searchParams.set('codigo', code);
    input.value = '';
    input.focus();
    status.textContent = 'Buscando código…';

    try {
      const response = await fetch(url, { headers: { Accept: 'application/json' } });
      if (!response.ok) {
        status.textContent = response.status === 404 ? 'Código sin presentación activa.'
          : response.status === 403 ? 'Revisa tu acceso a Operación comercial y la sucursal activa.'
          : 'No se pudo consultar el código.';
        return;
      }
      const result = await response.json();
      const units = Number(result.unidades_por_presentacion);
      addPosLine({
        key: result.id_producto + ':' + (result.id_presentacion ?? 'base'),
        name: result.producto,
        presentation: result.presentacion + ' · ' + units + ' ' + result.unidad_base,
        price: result.precio_regular,
        threshold: result.umbral,
        discount: result.descuento_pct,
      });
      status.textContent = 'Agregado: ' + result.producto + ' · ' + result.presentacion + '.';
    } catch {
      status.textContent = 'No se pudo consultar el código.';
    }
  });
  recalcPos();

  // Ventas
  const vForm=document.getElementById('vFormWrap');
  document.getElementById('vNewBtn').addEventListener('click', ()=> vForm.style.display = vForm.style.display==='none'?'block':'none');
  document.getElementById('vCloseForm').addEventListener('click', ()=> vForm.style.display='none');
  document.getElementById('vCancelForm').addEventListener('click', ()=> vForm.style.display='none');
  const vSearch=document.getElementById('vSearch'), vEstado=document.getElementById('vEstado'), vBody=document.getElementById('vBody');
  function filterVentas(){ const q=(vSearch.value||'').toLowerCase(), e=vEstado.value; let total=0; Array.from(vBody.querySelectorAll('tr')).forEach(tr=>{ const ok=tr.textContent.toLowerCase().includes(q)&&(!e||tr.textContent.includes(e)); tr.style.display=ok?'':'none'; if(ok){ const m=tr.children[5].textContent.replace(/[^0-9.]/g,''); total+=parseFloat(m||0);} }); document.getElementById('vTotal').textContent='Bs '+total.toFixed(2); }
  vSearch.addEventListener('input', filterVentas); vEstado.addEventListener('change', filterVentas);
  const vDetails={
    'V-102':{rows:[['Arroz Superior','Bolsa 1 kg','3','Bs 5.50','Bs 0.00','Bs 16.50'],['Aceite Vegetal','Botella 1 L','1','Bs 12.00','Bs 0.00','Bs 12.00']]},
    'V-101':{rows:[['Arroz Superior','Bolsa 1 kg','10','Bs 5.50','Bs 0.00','Bs 55.00'],['Azúcar Rubia','Bolsa 1 kg','10','Bs 4.80','Bs 0.00','Bs 48.00'],['Aceite Vegetal','Botella 1 L','4','Bs 12.00','Bs 0.00','Bs 48.00'],['Flete/ajuste','Servicio','1','Bs 5.00','Bs 0.00','Bs 5.00']]},
    'V-100':{rows:[['Aceite Vegetal','Botella 1 L','1','Bs 12.00','Bs 0.00','Bs 12.00']]}
  };
  vBody.addEventListener('click',(e)=>{ const btn=e.target.closest('[data-v-view]'); if(!btn) return; const id=btn.getAttribute('data-v-view'); const det=vDetails[id]; if(!det) return; document.getElementById('vDetId').textContent='#'+id; document.getElementById('vDetBody').innerHTML = det.rows.map(r=>`<tr><td><strong>${r[0]}</strong></td><td>${r[1]}</td><td class="num">${r[2]}</td><td class="num">${r[3]}</td><td class="num">${r[4]}</td><td class="num">${r[5]}</td></tr>`).join(''); document.getElementById('vDetalleCard').scrollIntoView({behavior:'smooth',block:'nearest'}); });

  // Pedidos subtabs
  const showPedido = commercialTabs(root, '[data-ped-tab]', tab => tab.dataset.pedTab,
      tab => document.getElementById('ped-panel-' + tab.dataset.pedTab));
  const pedSearch=document.getElementById('pedSearch'), pedEstado=document.getElementById('pedEstado'), pedBody=document.getElementById('pedBody'), pedCount=document.getElementById('pedCount');
  function filterPed(){ const q=(pedSearch.value||'').toLowerCase(), e=pedEstado.value; let n=0; Array.from(pedBody.querySelectorAll('tr')).forEach(tr=>{ const ok=tr.textContent.toLowerCase().includes(q)&&(!e||tr.textContent.includes(e)); tr.style.display=ok?'':'none'; if(ok)n++; }); pedCount.textContent=n+(n===1?' pedido':' pedidos'); }
  pedSearch.addEventListener('input', filterPed); pedEstado.addEventListener('change', filterPed);
  pedBody.addEventListener('click',(e)=>{ const btn=e.target.closest('[data-ped-ver]'); if(!btn) return; const id='#'+btn.getAttribute('data-ped-ver'); document.getElementById('pedSelPago').textContent=id; showPedido('pagos'); document.getElementById('ped-panel-pagos').focus(); });

  // Devoluciones
  const devSearch=document.getElementById('devSearch'), devEstado=document.getElementById('devEstado'), devBody=document.getElementById('devBody'), devCount=document.getElementById('devCount');
  function filterDev(){ const q=(devSearch.value||'').toLowerCase(), e=devEstado.value; let n=0; Array.from(devBody.querySelectorAll('tr')).forEach(tr=>{ const ok=tr.textContent.toLowerCase().includes(q)&&(!e||tr.dataset.estado===e); tr.style.display=ok?'':'none'; if(ok)n++; }); devCount.textContent=n+(n===1?' devolución':' devoluciones'); }
  devSearch.addEventListener('input', filterDev); devEstado.addEventListener('change', filterDev);
  devBody.addEventListener('click',(e)=>{ const btn=e.target.closest('[data-dev-ver]'); if(!btn) return; const tr=btn.closest('tr'); document.getElementById('devDetId').textContent='#'+tr.dataset.id; document.getElementById('devDetVenta').textContent=tr.dataset.venta; document.getElementById('devDetSolic').textContent=tr.dataset.solicitante; document.getElementById('devDetMonto').textContent=tr.dataset.monto; document.getElementById('devDetMotivo').textContent=tr.dataset.motivo; document.getElementById('devDetApr').textContent=tr.dataset.aprobador; document.getElementById('devDetEje').textContent=tr.dataset.ejecutor; const st=document.getElementById('devDetEstado'); st.textContent=tr.dataset.estado; st.className='pill-status ' + (tr.dataset.estado==='SOLICITADA'?'warn':tr.dataset.estado==='APROBADA'?'info':tr.dataset.estado==='RECHAZADA'?'danger':''); });

}
