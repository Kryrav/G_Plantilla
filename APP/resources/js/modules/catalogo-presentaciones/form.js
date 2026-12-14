const formulario = document.querySelector('[data-presentation-form]');

if (formulario) {
    const { id_producto: producto, unidades_por_presentacion: factor, modo, precio, umbral, descuento_pct: descuento } = formulario.elements;
    const vista = formulario.querySelector('[data-presentation-preview]');
    const gruposPrecio = formulario.querySelectorAll('[data-catalogo-campo-modo]');
    const moneda = new Intl.NumberFormat('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const cantidad = new Intl.NumberFormat('es-BO', { maximumFractionDigits: 3 });
    const dinero = valor => 'Bs ' + moneda.format(valor);

    function actualizarVista() {
        const fuente = producto ? producto.selectedOptions[0]?.dataset : formulario.dataset;
        const unidades = factor.valueAsNumber;
        vista.hidden = !fuente?.baseUnit || !factor.validity.valid || !Number.isFinite(unidades);
        if (vista.hidden) return;

        const equivalencia = '1 presentación = ' + cantidad.format(unidades) + ' × ' + fuente.baseUnit + '.';
        const regular = Number(fuente.basePrice) * unidades;
        const partes = [equivalencia];
        if (modo.value === 'independiente') {
            if (precio.validity.valid && Number.isFinite(precio.valueAsNumber)) {
                partes.push('Precio por presentación: ' + dinero(precio.valueAsNumber) + '.');
            }
        } else {
            partes.push('Precio regular estimado: ' + dinero(regular) + '.');
            if (modo.value === 'volumen' && umbral.validity.valid && descuento.validity.valid
                && Number.isFinite(umbral.valueAsNumber) && Number.isFinite(descuento.valueAsNumber)) {
                const rebajado = regular * (1 - descuento.valueAsNumber / 100);
                partes.push('Desde ' + cantidad.format(umbral.valueAsNumber) + ' presentaciones: ' + dinero(rebajado) + ' cada una.');
            }
        }
        vista.textContent = partes.join(' ');
    }

    function actualizarModo() {
        for (const grupo of gruposPrecio) {
            const activo = grupo.dataset.catalogoCampoModo === modo.value;
            const campo = grupo.querySelector('input');
            grupo.hidden = !activo;
            campo.disabled = !activo;
            campo.required = activo;
        }
        actualizarVista();
    }

    modo.addEventListener('change', actualizarModo);
    formulario.addEventListener('input', actualizarVista);
    formulario.addEventListener('change', actualizarVista);
    actualizarModo();
}
