const catalogoForm = document.querySelector('[data-catalogo-form]');
const priceMode = catalogoForm?.elements.namedItem('modo');

if (priceMode) {
    const inputs = [...catalogoForm.querySelectorAll('[data-catalogo-campo-modo]')];
    const update = () => {
        for (const group of inputs) {
            const enabled = group.dataset.catalogoCampoModo === priceMode.value;
            group.hidden = !enabled;
            const input = group.querySelector('input');
            input.disabled = !enabled;
            input.required = enabled;
        }
    };

    priceMode.addEventListener('change', update);
    update();
}
