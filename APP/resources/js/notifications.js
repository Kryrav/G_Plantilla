import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

const titles = { success: 'Operación completada', info: 'Información', warning: 'Atención', error: 'No se pudo completar' };
const pending = [];
const recent = new Map();
const forms = new WeakMap();
let current = null;

const dialog = Swal.mixin({
    buttonsStyling: false, confirmButtonText: 'Entendido', cancelButtonText: 'Cancelar',
    closeButtonAriaLabel: 'Cerrar aviso', returnFocus: true,
    customClass: { popup: 'app-dialog', confirmButton: 'button', cancelButton: 'button secondary' },
});
const toast = Swal.mixin({
    toast: true, position: 'top-end', timer: 4000, timerProgressBar: true,
    showConfirmButton: false, showCloseButton: true, closeButtonAriaLabel: 'Cerrar aviso',
    customClass: { popup: 'app-toast' },
    didOpen(popup) {
        popup.setAttribute('role', 'status');
        popup.setAttribute('aria-live', 'polite');
        popup.setAttribute('aria-atomic', 'true');
        popup.addEventListener('mouseenter', Swal.stopTimer);
        popup.addEventListener('mouseleave', Swal.resumeTimer);
        popup.addEventListener('focusin', Swal.stopTimer);
        popup.addEventListener('focusout', Swal.resumeTimer);
    },
});

async function processQueue() {
    if (current || !pending.length) return;
    const item = current = pending.shift();
    try {
        const result = await (item.mode === 'toast' ? toast : dialog).fire(item.options);
        item.resolve(result.isConfirmed === true);
    } catch {
        item.resolve(false);
    } finally {
        current = null;
        processQueue();
    }
}

function enqueue(mode, options) {
    return new Promise(resolve => {
        const item = { mode, options, resolve };
        if (mode === 'confirm') {
            pending.unshift(item);
            if (current?.mode === 'toast') Swal.close();
        } else {
            pending.push(item);
        }
        processQueue();
    });
}

export function notify(payload = {}) {
    if (!payload || typeof payload.message !== 'string' || !payload.message.trim()) return Promise.resolve(false);
    const type = Object.hasOwn(titles, payload.type) ? payload.type : 'info';
    const mode = payload.mode === 'modal' || type === 'error' ? 'modal' : 'toast';
    const signature = `${mode}:${type}:${payload.message}`;
    const now = Date.now();
    if (now - (recent.get(signature) ?? 0) < 1000) return Promise.resolve(false);
    if (recent.size > 50) recent.clear();
    recent.set(signature, now);
    // Los mensajes se pasan como texto: nunca interpretar HTML procedente del servidor o eventos.
    return enqueue(mode, {
        icon: type, titleText: typeof payload.title === 'string' ? payload.title : titles[type],
        text: payload.message, ...(mode === 'toast' ? { timer: 4000 } : {}),
    });
}

export function confirmAction({ title, message, confirmText = 'Confirmar' }) {
    return enqueue('confirm', {
        icon: 'warning', titleText: title || '¿Deseas continuar?', text: message || 'Confirma para continuar.',
        confirmButtonText: confirmText, showCancelButton: true,
        reverseButtons: true, focusCancel: true, allowOutsideClick: false,
    });
}

function confirmationFor(form, submitter) {
    const data = { ...form.dataset, ...submitter?.dataset };
    if (data.confirmWhen === 'deactivate') {
        const state = form.elements.namedItem(data.confirmField || 'activo');
        if (!state || data.confirmOriginal !== '1' || state.value === '1') return null;
    }
    if (data.confirmWhen === 'remove-logo' && !form.querySelector('[name=eliminar_logo]:checked')) return null;
    return data.confirmTitle ? { title: data.confirmTitle, message: data.confirmMessage, confirmText: data.confirmButton } : null;
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    const state = forms.get(form);
    if (state === 'approved') {
        forms.set(form, 'submitting');
        form.setAttribute('aria-busy', 'true');
        // Livewire administra sus estados de carga; los formularios nativos permanecen bloqueados hasta navegar.
        if (form.hasAttribute('wire:submit')) queueMicrotask(() => { forms.delete(form); form.removeAttribute('aria-busy'); });
        return;
    }
    if (state === 'confirming' || state === 'submitting') {
        event.preventDefault();
        event.stopImmediatePropagation();
        return;
    }
    const submitter = event.submitter;
    const confirmation = confirmationFor(form, submitter);
    if (!confirmation) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    forms.set(form, 'confirming');
    const confirmed = await confirmAction(confirmation);
    forms.delete(form);
    if (!confirmed || !form.isConnected) return;
    forms.set(form, 'approved');
    // requestSubmit conserva la validación nativa, CSRF, método y el nombre/valor del botón pulsado.
    form.requestSubmit(submitter?.form === form ? submitter : undefined);
    if (forms.get(form) === 'approved') forms.delete(form);
}, true);

function readMessages() {
    document.querySelectorAll('[data-app-notification]:not([data-notification-delivered])').forEach(element => {
        element.dataset.notificationDelivered = 'true';
        element.hidden = true;
        notify({ type: element.dataset.type, mode: element.dataset.mode, message: element.dataset.message });
    });
}

export function reportHttpError(status) {
    const errors = {
        0: 'No se pudo conectar con el servidor. Revisa tu conexión antes de intentar nuevamente.',
        403: 'Tu cuenta no tiene permiso para realizar esta acción.',
        419: 'La sesión ha vencido. Recarga la página o vuelve a ingresar antes de continuar.',
        429: 'Se realizaron demasiados intentos. Espera un momento antes de continuar.',
    };
    const message = errors[status] || (status >= 500 ? 'Ocurrió un problema en el servidor. La operación no se pudo confirmar.' : null);
    if (!message) return false;
    notify({ type: status === 403 || status === 419 || status === 429 ? 'warning' : 'error', mode: 'modal', message });
    return true;
}

let livewireAttached = false;
function attachLivewire() {
    if (livewireAttached || !window.Livewire?.interceptRequest) return;
    livewireAttached = true;
    window.Livewire.interceptRequest(({ onError, onFailure }) => {
        onError(({ response, preventDefault }) => {
            if (reportHttpError(response.status)) preventDefault();
        });
        onFailure(({ error }) => { if (error?.name !== 'AbortError') reportHttpError(0); });
    });
}

window.addEventListener('app:notify', event => notify(event.detail));
document.addEventListener('livewire:init', attachLivewire);
document.addEventListener('livewire:navigated', readMessages);
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[aria-busy=true]').forEach(form => { forms.delete(form); form.removeAttribute('aria-busy'); });
    readMessages();
});
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', readMessages, { once: true });
else readMessages();
attachLivewire();

window.axios?.interceptors.response.use(response => response, error => {
    if (error.code !== 'ERR_CANCELED') reportHttpError(error.response?.status ?? 0);
    return Promise.reject(error);
});

window.appNotifications = Object.freeze({ notify, confirm: confirmAction });
