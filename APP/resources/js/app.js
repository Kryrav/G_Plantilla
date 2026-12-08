import './bootstrap';
import './notifications';
import './institution-editor';
import './security-editor';
import './employee-credential';
import './profile-portal';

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
