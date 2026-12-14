const catalogoForm = document.querySelector('[data-catalogo-form]');
const productPhoto = catalogoForm?.querySelector('[data-product-photo]');

if (productPhoto) {
    const input = catalogoForm.elements.namedItem('foto');
    const remove = catalogoForm.elements.namedItem('quitar_foto');
    const preview = productPhoto.querySelector('[data-product-photo-image]');
    const empty = productPhoto.querySelector('[data-product-photo-empty]');
    const feedback = productPhoto.querySelector('[data-product-photo-feedback]');
    const maxBytes = 2 * 1024 * 1024;
    let temporaryUrl = null;

    const showPreview = () => {
        if (temporaryUrl) {
            URL.revokeObjectURL(temporaryUrl);
            temporaryUrl = null;
        }
        const file = input.files[0];
        const error = file && file.size > maxBytes ? 'La foto puede pesar hasta 2 MB.' : '';
        input.setCustomValidity(error);

        if (file && !error) {
            temporaryUrl = URL.createObjectURL(file);
        }
        const source = temporaryUrl || (remove?.checked ? '' : preview.dataset.currentSrc);
        if (source) {
            preview.src = source;
        } else {
            preview.removeAttribute('src');
        }
        preview.hidden = !source;
        empty.hidden = Boolean(source);
        feedback.textContent = error || (remove?.checked ? 'La foto se quitará al guardar.' : temporaryUrl ? 'La foto se guardará con el producto.' : '');
    };

    input.addEventListener('change', () => {
        if (input.files.length && remove) {
            remove.checked = false;
        }
        showPreview();
    });
    remove?.addEventListener('change', () => {
        if (remove.checked) {
            input.value = '';
        }
        showPreview();
    });
    preview.addEventListener('error', () => {
        preview.hidden = true;
        empty.hidden = false;
    });

    showPreview();
}
