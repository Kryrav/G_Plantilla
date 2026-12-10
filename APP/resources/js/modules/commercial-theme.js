const picker = document.querySelector('[data-commercial-theme-picker]');
const previewButton = picker?.querySelector('[data-commercial-preview-toggle]');

if (previewButton) {
    const preview = picker.querySelector('#commercial-style-preview');
    const module = preview.querySelector('[data-commercial-preview-module]');
    const frame = preview.querySelector('[data-commercial-preview-frame]');
    const size = preview.querySelector('[data-commercial-preview-size]');
    const compare = preview.querySelector('[data-commercial-compare]');
    const compareSample = preview.querySelector('[data-commercial-compare-sample]');
    const compareFrame = compareSample.querySelector('iframe');
    const grid = preview.querySelector('[data-commercial-preview-grid]');
    const label = preview.querySelector('[data-commercial-preview-label]');
    const themes = { original: 'Original · Mi Negrita', naraservices: 'Identidad NaraServices' };

    function loadFrame(target, theme) {
        const url = new URL(module.value, location.href);
        url.searchParams.set('tema', theme);
        if (target.src !== url.href) target.src = url.href;
    }

    function updatePreview() {
        if (preview.hidden) return;
        const theme = compare.checked ? 'original' : picker.elements.valor.value;
        label.textContent = themes[theme];
        frame.title = 'Vista previa de ' + themes[theme];
        compareSample.hidden = !compare.checked;
        grid.classList.toggle('is-comparing', compare.checked);
        loadFrame(frame, theme);
        if (compare.checked) loadFrame(compareFrame, 'naraservices');
    }

    previewButton.addEventListener('click', () => {
        preview.hidden = !preview.hidden;
        previewButton.setAttribute('aria-expanded', String(!preview.hidden));
        previewButton.textContent = preview.hidden ? 'Ver vista previa' : 'Ocultar vista previa';
        updatePreview();
    });
    picker.querySelectorAll('input[name="valor"]').forEach(input => input.addEventListener('change', updatePreview));
    module.addEventListener('change', updatePreview);
    compare.addEventListener('change', updatePreview);
    size.addEventListener('change', () => {
        frame.dataset.width = size.value;
        compareFrame.dataset.width = size.value;
    });
}
