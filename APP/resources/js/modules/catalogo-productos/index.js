import { commercialFilters, commercialTabs } from '../commercial-tabs.js';

const root = document.querySelector('[data-module="catalogo-productos"]');

if (root) {
    const showTab = commercialTabs(root, '[data-catalog-tab]', tab => tab.dataset.catalogTab,
        tab => document.getElementById('tab-' + tab.dataset.catalogTab));
    commercialFilters(root);
    const mocks = Array.from(document.querySelectorAll('.modal-mock'));
    const productFilter = document.getElementById('presentacion-product-filter');
    const subtitle = document.getElementById('presentaciones-subtitle');

    let opener;

    function closeMocks() {
        mocks.forEach((modal) => { modal.hidden = true; });
        opener?.focus({ preventScroll: true });
        opener = null;
    }

    function openMock(button) {
        closeMocks();
        const modal = document.getElementById(button.dataset.openMock);
        if (modal) {
            opener = button;
            modal.hidden = false;
            modal.querySelector('[data-close-mock]').focus({ preventScroll: true });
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

    document.querySelectorAll('[data-open-mock]').forEach((button) => {
        button.addEventListener('click', () => openMock(button));
    });

    document.querySelectorAll('[data-close-mock]').forEach((button) => {
        button.addEventListener('click', closeMocks);
    });

    root.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !opener) return;
        event.preventDefault();
        closeMocks();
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
}
