document.addEventListener('DOMContentLoaded', function () {
  if (!document.querySelector('[data-cat-tab]')) return;
(function () {
    const tabs = Array.from(document.querySelectorAll('[data-catalog-tab]'));
    const panels = Array.from(document.querySelectorAll('.catalog-panel'));
    const mocks = Array.from(document.querySelectorAll('.modal-mock'));
    const productFilter = document.getElementById('presentacion-product-filter');
    const subtitle = document.getElementById('presentaciones-subtitle');

    function showTab(name) {
        tabs.forEach((tab) => {
            const active = tab.dataset.catalogTab === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((panel) => panel.classList.toggle('is-active', panel.id === 'tab-' + name));
    }

    function closeMocks() {
        mocks.forEach((modal) => { modal.hidden = true; });
    }

    function openMock(id) {
        closeMocks();
        const modal = document.getElementById(id);
        if (modal) {
            modal.hidden = false;
            modal.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    function filterPresentations(product) {
        const rows = Array.from(document.querySelectorAll('[data-product-row]'));
        rows.forEach((row) => {
            const match = !product || row.dataset.productRow === product;
            row.style.display = match ? '' : 'none';
        });
        if (subtitle) {
            subtitle.textContent = product
                ? 'Presentaciones configuradas para: ' + product + '.'
                : 'Formatos de venta por producto (unidad, paquete, saco).';
        }
    }

    tabs.forEach((tab) => tab.addEventListener('click', () => showTab(tab.dataset.catalogTab)));

    document.querySelectorAll('[data-open-mock]').forEach((button) => {
        button.addEventListener('click', () => openMock(button.dataset.openMock));
    });

    document.querySelectorAll('[data-close-mock]').forEach((button) => {
        button.addEventListener('click', closeMocks);
    });

    document.querySelectorAll('[data-open-product]').forEach((button) => {
        button.addEventListener('click', () => {
            const product = button.dataset.openProduct;
            showTab('productos');
            if (productFilter) productFilter.value = product;
            filterPresentations(product);
            const panel = document.getElementById('tab-productos');
            if (panel) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    if (productFilter) {
        productFilter.addEventListener('change', (event) => filterPresentations(event.target.value));
    }

    document.querySelectorAll('[data-catalog-go]').forEach((button) => {
        button.addEventListener('click', () => {
            showTab('stock');
            const target = document.getElementById('kardex-panel');
            if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
})();

});

