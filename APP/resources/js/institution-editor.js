function initializeInstitutionEditor() {
    const form = document.querySelector('[data-institution-editor]');
    if (!form || form.dataset.editorReady) return;
    form.dataset.editorReady = 'true';
    const input = form.querySelector('[data-logo-input]');
    const preview = form.querySelector('[data-logo-preview]');
    const placeholder = form.querySelector('[data-logo-placeholder]');
    const originalLogo = form.querySelector('[data-logo-original-src]').dataset.logoOriginalSrc;
    const remove = form.elements.namedItem('eliminar_logo');
    const message = form.querySelector('[data-logo-message]');
    const filename = form.querySelector('[data-logo-filename]');
    const status = form.querySelector('[data-editor-status]');
    const savebar = form.querySelector('[data-editor-savebar]');
    let objectUrl;

    const snapshot = () => JSON.stringify([...new FormData(form)].map(([key, value]) => [key,
        value instanceof File ? `${value.name}:${value.size}:${value.lastModified && value.size ? value.lastModified : ''}` : value,
    ]));
    const initial = snapshot();
    const hasOldInput = form.dataset.hasOldInput === 'true';

    function updateProfile() {
        const name = form.elements.namedItem('nombre').value.trim();
        const initials = form.elements.namedItem('sigla').value.trim() || name;
        form.querySelector('[data-profile-name]').textContent = name || 'Tu institución';
        form.querySelector('[data-profile-tagline]').textContent = form.elements.namedItem('eslogan').value.trim() || 'La identidad de tu organización, en un solo lugar.';
        placeholder.textContent = [...initials].slice(0, 2).join('').toLocaleUpperCase('es') || '••';
        const dirty = hasOldInput || snapshot() !== initial;
        savebar.dataset.dirty = String(dirty);
        const text = dirty ? 'Tienes cambios sin guardar' : 'Todo está actualizado';
        if (status.textContent !== text) status.textContent = text;
    }

    function showLogo(source) {
        preview.hidden = !source;
        placeholder.hidden = Boolean(source);
        if (source) preview.src = source;
        else preview.removeAttribute('src');
    }

    input.addEventListener('change', () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
        message.textContent = '';
        input.removeAttribute('aria-invalid');
        const file = input.files[0];
        if (!file) {
            filename.textContent = 'Elige una imagen que represente a tu institución.';
            showLogo(remove?.checked ? '' : originalLogo);
        } else if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
            message.textContent = 'Selecciona una imagen PNG, JPG o WEBP de hasta 2 MB.';
            input.setAttribute('aria-invalid', 'true');
            filename.textContent = file.name;
            showLogo(remove?.checked ? '' : originalLogo);
        } else {
            if (remove) remove.checked = false;
            objectUrl = URL.createObjectURL(file);
            showLogo(objectUrl);
            filename.textContent = `${file.name} · Listo para guardar`;
        }
        updateProfile();
    });

    remove?.addEventListener('change', () => {
        if (remove.checked) {
            input.value = '';
            input.removeAttribute('aria-invalid');
            message.textContent = '';
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = null;
            filename.textContent = 'El logo se retirará cuando guardes los cambios.';
        } else {
            filename.textContent = 'Elige una imagen que represente a tu institución.';
        }
        showLogo(remove.checked ? '' : originalLogo);
        updateProfile();
    });

    form.addEventListener('input', updateProfile);
    form.addEventListener('change', updateProfile);
    window.addEventListener('pageshow', updateProfile);
    updateProfile();

    const links = [...form.querySelectorAll('.institution-section-nav a')];
    const sections = [...form.querySelectorAll('.institution-editor-section')];
    const setActive = id => links.forEach(link => {
        if (link.hash === `#${id}`) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
    });
    links.forEach(link => link.addEventListener('click', () => setActive(link.hash.slice(1))));
    let frame;
    const updateSection = () => {
        frame = null;
        // La última sección que alcanza la zona de lectura prevalece sobre el final de la anterior.
        const active = sections.filter(section => section.getBoundingClientRect().top <= window.innerHeight * .32).at(-1) || sections[0];
        setActive(active.id);
    };
    const scheduleSection = () => { frame ??= requestAnimationFrame(updateSection); };
    window.addEventListener('scroll', scheduleSection, { passive: true });
    window.addEventListener('resize', scheduleSection);
    updateSection();
    document.addEventListener('livewire:navigating', () => {
        window.removeEventListener('scroll', scheduleSection);
        window.removeEventListener('resize', scheduleSection);
        window.removeEventListener('pageshow', updateProfile);
        if (frame) cancelAnimationFrame(frame);
        if (objectUrl) URL.revokeObjectURL(objectUrl);
    }, { once: true });
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initializeInstitutionEditor, { once: true });
else initializeInstitutionEditor();
document.addEventListener('livewire:navigated', initializeInstitutionEditor);
