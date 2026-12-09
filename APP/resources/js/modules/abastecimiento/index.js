document.addEventListener('DOMContentLoaded', function () {
  if (!document.querySelector('[data-ab-tab]')) return;
(function () {
    const mainTabs = Array.from(document.querySelectorAll('[data-ab-main]'));
    const mainPanels = { compras: document.getElementById('ab-main-compras'), entradas: document.getElementById('ab-main-entradas') };
    const compraTabs = Array.from(document.querySelectorAll('.ab-subtab[data-ab-compra]'));
    const compraPanels = { nueva: document.getElementById('ab-compra-nueva'), lista: document.getElementById('ab-compra-lista') };

    function showMain(name) {
        mainTabs.forEach((tab) => {
            if (!tab.classList.contains('ab-tab')) return;
            const active = tab.dataset.abMain === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        Object.keys(mainPanels).forEach((key) => mainPanels[key].classList.toggle('is-active', key === name));
    }
    function showCompra(name) {
        compraTabs.forEach((tab) => tab.classList.toggle('is-active', tab.dataset.abCompra === name));
        Object.keys(compraPanels).forEach((key) => compraPanels[key].classList.toggle('is-active', key === name));
    }

    mainTabs.forEach((tab) => tab.addEventListener('click', () => {
        showMain(tab.dataset.abMain);
        if (tab.dataset.abCompra) showCompra(tab.dataset.abCompra);
    }));
    compraTabs.forEach((tab) => tab.addEventListener('click', () => { showMain('compras'); showCompra(tab.dataset.abCompra); }));
    document.querySelectorAll('[data-view-compra]').forEach((btn) => btn.addEventListener('click', () => { showMain('compras'); showCompra('nueva'); window.scrollTo({ top: 0, behavior: 'smooth' }); }));
    document.getElementById('cmp-save')?.addEventListener('click', () => { showMain('compras'); showCompra('lista'); });

    const factor = document.getElementById('cmp-factor');
    const pres = document.getElementById('cmp-pres');
    const cant = document.getElementById('cmp-cant');
    const costo = document.getElementById('cmp-costo');
    const base = document.getElementById('cmp-base');
    const costoBase = document.getElementById('cmp-costobase');
    const linesBody = document.getElementById('cmp-lines-body');
    const totalEl = document.getElementById('cmp-total');
    const countEl = document.getElementById('cmp-line-count');

    function money(value) { return '$' + Number(value).toFixed(2); }
    function recalc() {
        const f = parseFloat(pres.value) || 1;
        const c = parseFloat(cant.value) || 0;
        const cu = parseFloat(costo.value) || 0;
        factor.value = f.toFixed(2);
        base.value = (c * f).toFixed(3);
        costoBase.value = f ? (cu / f).toFixed(4) : '0.0000';
    }
    function refreshTotal() {
        let total = 0;
        linesBody.querySelectorAll('tr').forEach((row) => {
            const cell = row.cells[8];
            if (!cell) return;
            total += parseFloat(cell.textContent.replace(/[^0-9.-]/g, '')) || 0;
        });
        totalEl.textContent = money(total);
        countEl.textContent = linesBody.querySelectorAll('tr').length + (linesBody.querySelectorAll('tr').length === 1 ? ' línea' : ' líneas');
    }
    function bindRemoveButtons(scope) {
        (scope || document).querySelectorAll('[data-remove-line]').forEach((btn) => {
            if (btn.dataset.bound) return;
            btn.dataset.bound = '1';
            btn.addEventListener('click', () => { btn.closest('tr')?.remove(); refreshTotal(); });
        });
    }

    [pres, cant, costo].forEach((el) => el.addEventListener('input', recalc));
    pres.addEventListener('change', recalc);
    recalc();
    bindRemoveButtons();
    refreshTotal();

    document.getElementById('cmp-add-line').addEventListener('click', () => {
        const product = document.getElementById('cmp-prod').value;
        const presText = pres.options[pres.selectedIndex].text.replace(/\s*\(Factor.*\)/, '');
        const f = parseFloat(pres.value) || 1;
        const c = parseFloat(cant.value) || 0;
        const cu = parseFloat(costo.value) || 0;
        if (c <= 0) return;
        const tr = document.createElement('tr');
        tr.innerHTML = `<td><strong>${product}</strong></td><td>${presText}</td><td class="num">${c.toFixed(3)}</td><td class="num">${f.toFixed(2)}</td><td class="num">${(c*f).toFixed(3)}</td><td class="num">${money(cu)}</td><td class="num">${(cu/f).toFixed(4)}</td><td>—</td><td class="num"><strong>${money(c*cu)}</strong></td><td class="actions"><button type="button" class="btn-sm" data-remove-line>Quitar</button></td>`;
        linesBody.appendChild(tr);
        bindRemoveButtons(tr);
        refreshTotal();
    });

    const entryDetails = {
        'ENT-00412': { status: 'Registrada', cls: 'pill-status', rows: [
            ['Arroz Costeño Extra 1 kg','Saco 50 kg','2.000','50.00','100.000','$68.50','$1.3700','$137.00'],
            ['Leche Evaporada Gloria 400 g','Caja 24 latas','3.000','24.00','72.000','$24.00','$1.0000','$72.00']
        ]},
        'ENT-00411': { status: 'Registrada', cls: 'pill-status', rows: [
            ['Leche Evaporada Gloria 400 g','Caja 24 latas','6.000','24.00','144.000','$24.00','$1.0000','$144.00']
        ]},
        'ENT-00410': { status: 'Anulada', cls: 'pill-status danger', rows: [
            ['Gaseosa Inca Kola 1.5 L','Paquete 12 und','4.000','12.00','48.000','$24.00','$2.0000','$96.00']
        ]}
    };

    function showEntry(code) {
        const data = entryDetails[code];
        if (!data) return;
        document.getElementById('entry-detail-title').textContent = 'Detalle de entrada: ' + code;
        const status = document.getElementById('entry-detail-status');
        status.className = data.cls;
        status.innerHTML = '<span class="dot"></span>' + data.status;
        const body = document.getElementById('entry-detail-body');
        body.innerHTML = data.rows.map((r) => `<tr><td><strong>${r[0]}</strong></td><td>${r[1]}</td><td class="num">${r[2]}</td><td class="num">${r[3]}</td><td class="num">${r[4]}</td><td class="num">${r[5]}</td><td class="num">${r[6]}</td><td class="num"><strong>${r[7]}</strong></td></tr>`).join('');
        document.querySelectorAll('#entrada-rows tr').forEach((row) => row.classList.toggle('ab-row-selected', row.dataset.entry === code));
    }

    document.querySelectorAll('[data-view-entry]').forEach((btn) => btn.addEventListener('click', () => {
        showEntry(btn.dataset.viewEntry);
        document.getElementById('entry-detail-title').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }));
})();

});

