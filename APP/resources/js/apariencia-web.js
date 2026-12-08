import '../css/apariencia-web.css';

const editor = document.querySelector('[data-web-editor]');

if (editor) {
    const form = editor.querySelector('[data-web-settings]');
    const previewForm = editor.querySelector('[data-web-preview-form]');
    const frame = editor.querySelector('iframe');
    const viewport = editor.querySelector('[data-web-viewport]');
    const format = form.elements.namedItem('formato');
    const note = editor.querySelector('[data-web-note]');
    const publish = editor.querySelector('[data-web-publish]');
    const options = editor.querySelector('[data-web-options]');
    const draft = editor.querySelector('[data-web-draft]');
    const discard = editor.querySelector('[data-web-discard]');
    const published = new Map(Object.entries(JSON.parse(editor.dataset.webPublished)).map(([name, value]) => [
        name,
        typeof value === 'boolean' ? String(Number(value)) : String(value ?? ''),
    ]));
    const initialPreview = JSON.stringify([...published]);
    const devices = [...editor.querySelectorAll('[data-web-device]')];
    let device = window.matchMedia('(max-width: 750px)').matches ? 'mobile' : 'desktop';
    let lastPreview = initialPreview;
    let delay;

    const previewFields = new Map([...published.keys()].map((name) => {
        const field = document.createElement('input');
        field.type = 'hidden';
        field.name = name;
        previewForm.append(field);
        return [name, field];
    }));

    function fitPreview() {
        const width = device === 'mobile' ? 390 : 1024;
        const height = device === 'mobile' ? 700 : 760;
        const scale = Math.min(1, viewport.clientWidth / width);
        frame.style.width = `${width}px`;
        frame.style.height = `${height}px`;
        frame.style.transform = `scale(${scale})`;
        frame.style.marginInlineStart = `${(viewport.clientWidth - width * scale) / 2}px`;
        viewport.style.height = `${Math.ceil(height * scale)}px`;

        for (const option of devices) option.setAttribute('aria-pressed', String(option.dataset.webDevice === device));
    }

    function updatePreview() {
        const canPublish = format.selectedOptions[0].dataset.publicable === 'true';
        if (publish) publish.disabled = !canPublish;
        note.hidden = canPublish;
        options.hidden = format.value !== 'institucional';

        const values = new FormData(form);
        const seleccion = [...previewFields.keys()].map((name) => [name, String(values.getAll(name).at(-1) ?? '').trim()]);
        const current = JSON.stringify(seleccion);
        const changed = current !== initialPreview;
        discard.hidden = !changed;
        draft.textContent = changed ? 'Cambios sin publicar' : '';
        if (current !== lastPreview) {
            for (const [name, value] of seleccion) previewFields.get(name).value = value;
            lastPreview = current;
            previewForm.requestSubmit();
        }
    }

    form.addEventListener('change', () => {
        clearTimeout(delay);
        updatePreview();
    });
    form.addEventListener('input', (event) => {
        if (!event.target.matches('input[type="text"], textarea')) return;
        clearTimeout(delay);
        delay = setTimeout(updatePreview, 330);
    });
    for (const option of devices) {
        option.addEventListener('click', () => {
            device = option.dataset.webDevice;
            fitPreview();
        });
    }
    new ResizeObserver(fitPreview).observe(viewport);
    fitPreview();
    updatePreview();
}
