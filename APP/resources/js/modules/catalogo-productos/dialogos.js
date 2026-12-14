const alta = document.getElementById('producto-alta');
const guia = document.getElementById('producto-guia');

if (alta && guia) {
    if (alta.open) {
        alta.removeAttribute('open');
        alta.showModal();
    }

    async function cerrar(dialogo, volver = true) {
        if (!dialogo.open || dialogo.classList.contains('is-closing')) return;

        dialogo.classList.add('is-closing');
        await Promise.allSettled(dialogo.getAnimations().map(animacion => animacion.finished));
        dialogo.close();
        dialogo.classList.remove('is-closing');

        if (dialogo !== alta || !volver) return;

        if (history.state?.productoAlta) {
            history.back();
        } else {
            window.location.assign(alta.dataset.productReturn);
        }
    }

    document.addEventListener('click', evento => {
        const control = evento.target.closest('[data-product-dialog-open], [data-product-dialog-close]');
        if (!control) return;
        if (control.tagName === 'A' && (evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey)) return;

        evento.preventDefault();
        if (control.hasAttribute('data-product-dialog-close')) {
            cerrar(control.closest('dialog'));
            return;
        }

        const dialogo = document.getElementById(control.dataset.productDialogOpen);
        if (dialogo.open) return;

        if (dialogo === alta) {
            history.pushState({ productoAlta: true }, '', control.href);
        }
        dialogo.showModal();
    });

    for (const dialogo of [alta, guia]) {
        dialogo.addEventListener('cancel', evento => {
            evento.preventDefault();
            cerrar(dialogo);
        });
    }

    window.addEventListener('popstate', () => {
        if (history.state?.productoAlta) {
            if (!alta.open) alta.showModal();
            return;
        }

        if (alta.open) {
            cerrar(guia, false);
            cerrar(alta, false);
        }
    });
}
