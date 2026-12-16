const categoria = document.getElementById('categoria-modal');

if (categoria?.open) {
    categoria.removeAttribute('open');
    categoria.showModal();

    async function volverACategorias(evento) {
        evento.preventDefault();
        if (categoria.classList.contains('is-closing')) return;
        categoria.classList.add('is-closing');
        await Promise.allSettled(categoria.getAnimations().map(animacion => animacion.finished));
        window.location.assign(categoria.dataset.categoryReturn);
    }

    categoria.addEventListener('cancel', volverACategorias);
    categoria.querySelectorAll('[data-product-dialog-close]').forEach(control => {
        control.addEventListener('click', volverACategorias);
    });
}
