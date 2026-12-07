import './bootstrap';
import './notifications';

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-menu-toggle]');
    const sidebar = document.querySelector('#sidebar');
    if (toggle && sidebar) {
        const opened = sidebar.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', String(opened));
    } else if (sidebar?.classList.contains('is-open') && !event.target.closest('#sidebar')) {
        sidebar.classList.remove('is-open');
        document.querySelector('[data-menu-toggle]')?.setAttribute('aria-expanded', 'false');
    }
});

document.addEventListener('change', (event) => {
    const input = event.target.closest('[data-logo-input]');
    if (!input) return;
    const editor = input.closest('[data-logo-editor]');
    const preview = editor.querySelector('[data-logo-preview]');
    const message = editor.querySelector('[data-logo-message]');
    const file = input.files[0];
    message.textContent = '';
    if (!file) return;
    if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
        message.textContent = 'Selecciona una imagen PNG, JPG o WEBP de hasta 2 MB.';
        return;
    }
    if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
    preview.dataset.objectUrl = URL.createObjectURL(file);
    preview.src = preview.dataset.objectUrl;
    preview.hidden = false;
    editor.querySelector('[data-logo-placeholder]').hidden = true;
});
