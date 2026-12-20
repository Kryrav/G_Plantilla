const formulario = document.querySelector('[data-pedido-form]');

if (formulario) {
    const lineas = formulario.querySelector('[data-pedido-lineas]');
    const plantilla = formulario.querySelector('[data-pedido-plantilla]');
    const agregar = formulario.querySelector('[data-pedido-agregar]');
    let indice = Math.max(-1, ...[...lineas.querySelectorAll('[data-pedido-producto]')]
        .map(campo => Number(campo.name.match(/\[(\d+)\]/)?.[1] ?? -1))) + 1;

    function actualizar(fila) {
        const producto = fila.querySelector('[data-pedido-producto]');
        const presentacion = fila.querySelector('[data-pedido-presentacion]');
        const cantidad = fila.querySelector('[data-pedido-cantidad]');
        for (const opcion of presentacion.options) {
            opcion.hidden = opcion.value !== '' && opcion.dataset.producto !== producto.value;
            opcion.disabled = opcion.hidden;
        }
        if (presentacion.selectedOptions[0]?.disabled) presentacion.value = '';
        const entero = presentacion.value !== '' || producto.selectedOptions[0]?.dataset.unidad === 'unidad';
        cantidad.step = entero ? '1' : '0.001';
        cantidad.min = cantidad.step;
    }

    lineas.querySelectorAll('[data-pedido-linea]').forEach(actualizar);
    lineas.addEventListener('change', evento => {
        if (evento.target.matches('[data-pedido-producto], [data-pedido-presentacion]')) {
            actualizar(evento.target.closest('[data-pedido-linea]'));
        }
    });
    agregar.addEventListener('click', () => {
        if (lineas.childElementCount >= 100) return;
        const copia = plantilla.content.cloneNode(true);
        copia.querySelectorAll('[name]').forEach(campo => {
            campo.name = campo.name.replace('__INDICE__', String(indice));
        });
        indice += 1;
        lineas.append(copia);
        actualizar(lineas.lastElementChild);
        lineas.lastElementChild.querySelector('[data-pedido-producto]').focus();
    });
    lineas.addEventListener('click', evento => {
        const quitar = evento.target.closest('[data-pedido-quitar]');
        if (quitar && lineas.childElementCount > 1) {
            quitar.closest('[data-pedido-linea]').remove();
            agregar.focus();
        }
    });
}
