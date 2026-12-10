import { commercialFilters, commercialTabs } from '../commercial-tabs.js';

const root = document.querySelector('[data-module="abastecimiento"]');

if (root) {
    const showMain = commercialTabs(root, '.ab-tab[data-ab-main]', tab => tab.dataset.abMain,
        tab => document.getElementById('ab-main-' + tab.dataset.abMain));
    const showCompra = commercialTabs(root, '.ab-subtab[data-ab-compra]', tab => tab.dataset.abCompra,
        tab => document.getElementById('ab-compra-' + tab.dataset.abCompra));
    commercialFilters(root);

    root.querySelectorAll('button[data-ab-main]:not(.ab-tab)').forEach(button => button.addEventListener('click', () => {
        showMain(button.dataset.abMain);
        if (button.dataset.abCompra) showCompra(button.dataset.abCompra);
    }));

    const summary = document.getElementById('compra-resumen');
    root.querySelectorAll('[data-view-compra]').forEach(button => button.addEventListener('click', () => {
        const [provider, code, date, status, total] = Array.from(button.closest('tr').cells, cell => cell.textContent.trim());
        summary.querySelector('h3').textContent = 'Detalle de compra ' + code;
        summary.querySelector('p').textContent = [provider, date, status, total].join(' \u00b7 ');
        summary.hidden = false;
        summary.focus();
    }));

    const receivedProduct = document.getElementById('entry-product');
    const lot = document.getElementById('entry-lot');
    const expiration = document.getElementById('entry-expiration');
    function updateLotFields() {
        const option = receivedProduct.selectedOptions[0];
        lot.required = option.hasAttribute('data-requires-lot');
        expiration.required = option.hasAttribute('data-requires-expiration');
        lot.labels[0].querySelector('small').textContent = lot.required ? 'Obligatorio' : 'Opcional';
        expiration.labels[0].querySelector('small').textContent = expiration.required ? 'Obligatoria' : 'Opcional';
    }
    receivedProduct.addEventListener('change', updateLotFields);
    updateLotFields();

    const factor = document.getElementById('cmp-factor');
    const pres = document.getElementById('cmp-pres');
    const cant = document.getElementById('cmp-cant');
    const costo = document.getElementById('cmp-costo');
    const base = document.getElementById('cmp-base');
    const costoBase = document.getElementById('cmp-costobase');
    const linesBody = document.getElementById('cmp-lines-body');
    const totalEl = document.getElementById('cmp-total');
    const countEl = document.getElementById('cmp-line-count');

    function money(value) { return 'Bs ' + Number(value).toFixed(2); }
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
            ['Arroz Costeño Extra 1 kg','Saco 50 kg','2.000','50.00','100.000','Bs 68.50','Bs 1.3700','Bs 137.00'],
            ['Leche Evaporada Gloria 400 g','Caja 24 latas','3.000','24.00','72.000','Bs 24.00','Bs 1.0000','Bs 72.00']
        ]},
        'ENT-00411': { status: 'Registrada', cls: 'pill-status', rows: [
            ['Leche Evaporada Gloria 400 g','Caja 24 latas','6.000','24.00','144.000','Bs 24.00','Bs 1.0000','Bs 144.00']
        ]},
        'ENT-00410': { status: 'Anulada', cls: 'pill-status danger', rows: [
            ['Gaseosa Inca Kola 1.5 L','Paquete 12 und','4.000','12.00','48.000','Bs 24.00','Bs 2.0000','Bs 96.00']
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
}
