const pos = document.querySelector('[data-pos-real]');

if (pos) {
    const escaner = pos.querySelector('#posScan');
    const buscar = pos.querySelector('[data-pos-buscar]');
    const resultados = pos.querySelector('[data-pos-resultados]');
    const busquedaEstado = pos.querySelector('[data-pos-busqueda-estado]');
    const comprobante = pos.querySelector('[data-pos-comprobante]');
    const tabla = pos.querySelector('#posCartBody');
    const vaciar = pos.querySelector('#posClear');
    const cobro = pos.querySelector('[data-pos-cobro]');
    const confirmar = cobro?.querySelector('[data-pos-confirmar-total]');
    const cobrar = cobro?.querySelector('button[type="submit"]');
    const forma = cobro?.elements.namedItem('forma');
    const recibido = cobro?.elements.namedItem('recibido');
    const estado = pos.querySelector('[data-pos-estado]');
    const ticket = pos.querySelector('[data-pos-ticket]');
    const cotizacion = pos.querySelector('[data-pos-cotizacion]');
    const carrito = new Map();
    const claveGuardada = cobro && ['pos.venta', cobro.dataset.usuario, cobro.dataset.sucursal, cobro.dataset.sesion].join('.');
    const dinero = valor => 'Bs ' + Number(valor).toFixed(2);
    const centavos = valor => Math.round((Number(valor) + Number.EPSILON) * 100);
    let confirmado = null;
    let ocupado = false;
    let pendiente = null;

    function guardarPendiente() {
        try {
            if (pendiente) sessionStorage.setItem(claveGuardada, JSON.stringify(pendiente));
            else sessionStorage.removeItem(claveGuardada);
        } catch {
            // El reintento sigue disponible mientras esta página esté abierta.
        }
    }

    function coincideTotal() {
        const valores = [...carrito.values()];
        return valores.length > 0 && valores.length <= 100
            && valores.every(({ cantidad, paso }) => /^\d+(?:\.\d{1,3})?$/.test(cantidad)
                && Number(cantidad) > 0 && Number(cantidad) <= 999999999999.999
                && (paso !== '1' || Number.isInteger(Number(cantidad))));
    }

    function controles() {
        const bloqueado = ocupado || pendiente !== null;
        const conCambio = forma?.selectedOptions[0]?.dataset.cambio === '1';
        escaner?.querySelectorAll('input, button').forEach(control => { control.disabled = bloqueado; });
        buscar?.querySelectorAll('input, button').forEach(control => { control.disabled = bloqueado; });
        resultados?.querySelectorAll('button').forEach(control => { control.disabled = bloqueado; });
        tabla.querySelectorAll('input, button').forEach(control => { control.disabled = bloqueado; });
        vaciar.disabled = bloqueado || carrito.size === 0;
        if (!cobro) return;

        forma.disabled = bloqueado;
        recibido.disabled = bloqueado || !conCambio;
        recibido.closest('label').hidden = !conCambio;
        confirmar.disabled = bloqueado || !coincideTotal();
        cobrar.disabled = ocupado || (!pendiente && confirmado === null);
        cobrar.textContent = pendiente ? 'Reintentar cobro' : 'Cobrar / Registrar venta';
        cotizacion.hidden = confirmado === null;
        cotizacion.querySelector('strong').textContent = confirmado === null ? '' : dinero(confirmado);
    }

    function importeEstimado(articulo, fila) {
        const cantidad = Number(articulo.cantidad) || 0;
        const descuento = articulo.umbral && cantidad >= Number(articulo.umbral) ? Number(articulo.descuento_pct) : 0;
        const precio = centavos(Number(articulo.precio_regular) * (100 - descuento) / 100);
        const importe = centavos(precio * cantidad / 100);
        fila.cells[2].textContent = dinero(precio / 100);
        fila.cells[3].textContent = dinero(importe / 100);
        return importe;
    }

    function actualizarEstimado() {
        let estimado = 0;
        for (const fila of tabla.rows) {
            estimado += importeEstimado(carrito.get(fila.dataset.key), fila);
        }
        pos.querySelector('#posTotal').textContent = dinero(estimado / 100);
        controles();
    }

    function modificarCarrito() {
        confirmado = null;
        if (estado) estado.textContent = '';
        actualizarEstimado();
    }

    function filaArticulo(articulo) {
        const fila = tabla.insertRow();
        fila.dataset.key = articulo.clave;
        fila.innerHTML = '<td><strong></strong><div class="op-muted"></div></td>'
            + '<td class="num"><input class="pos-qty" type="number" aria-label="Cantidad" min="0.001" max="999999999999.999" step="0.001"></td>'
            + '<td class="num"></td><td class="num pos-line"></td>'
            + '<td class="actions"><button class="btn-sm danger" type="button" data-pos-del>Quitar</button></td>';
        fila.querySelector('strong').textContent = articulo.producto;
        fila.querySelector('.op-muted').textContent = articulo.presentacion + ' · '
            + Number(articulo.unidades_por_presentacion) + ' ' + articulo.unidad_base
            + (articulo.vendible === undefined ? '' : ' · Vendible ' + articulo.vendible);
        const cantidad = fila.querySelector('input');
        cantidad.step = articulo.paso ?? '0.001';
        cantidad.min = cantidad.step;
        cantidad.value = articulo.cantidad;
        return fila;
    }

    function agregar(resultado) {
        const clave = resultado.id_producto + ':' + (resultado.id_presentacion ?? 'base');
        const actual = carrito.get(clave);
        const inicial = Number(resultado.vendible) > 0 && Number(resultado.vendible) < 1
            ? Number(resultado.vendible) : 1;
        const cantidad = String(Math.round(((Number(actual?.cantidad) || 0) + inicial) * 1000) / 1000);
        const articulo = { ...resultado, clave, cantidad };
        carrito.set(clave, articulo);
        if (actual) [...tabla.rows].find(fila => fila.dataset.key === clave).querySelector('input').value = cantidad;
        else filaArticulo(articulo);
        modificarCarrito();
    }

    function lineas() {
        return [...carrito.values()].map(articulo => ({
            id_producto: articulo.id_producto,
            id_presentacion: articulo.id_presentacion,
            cantidad: articulo.cantidad,
        }));
    }

    async function enviar(url, datos) {
        const respuesta = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': cobro.elements.namedItem('_token').value,
            },
            body: JSON.stringify(datos),
        });
        const contenido = await respuesta.json();
        return { respuesta, contenido };
    }

    function mensajeError(contenido) {
        return Object.values(contenido.errors ?? {}).flat()[0] ?? contenido.message ?? 'No se pudo procesar la operación.';
    }

    buscar?.addEventListener('submit', async evento => {
        evento.preventDefault();
        if (ocupado || pendiente) return;
        const url = new URL(buscar.action);
        const campo = buscar.elements.namedItem('q');
        if (campo.value.trim().length < 2) return;
        url.searchParams.set('q', campo.value.trim());
        ocupado = true;
        controles();
        resultados.replaceChildren();
        busquedaEstado.textContent = 'Buscando…';
        try {
            const respuesta = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!respuesta.ok) throw new Error('Consulta de productos fallida.');
            const articulos = await respuesta.json();
            for (const articulo of articulos) {
                const item = document.createElement('li');
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.className = 'btn-sm';
                boton.textContent = articulo.producto + ' · ' + articulo.presentacion + ' · Vendible ' + articulo.vendible;
                boton.addEventListener('click', () => { if (!ocupado && !pendiente) agregar(articulo); });
                item.append(boton);
                resultados.append(item);
            }
            busquedaEstado.textContent = articulos.length === 0 ? 'No hay coincidencias con saldo vendible.' : 'Selecciona un artículo para agregarlo.';
        } catch {
            busquedaEstado.textContent = 'No se pudo consultar el catálogo.';
        } finally {
            ocupado = false;
            controles();
        }
    });

    escaner?.addEventListener('submit', async evento => {
        evento.preventDefault();
        if (ocupado || pendiente) return;
        const campo = escaner.elements.namedItem('codigo');
        const mensaje = pos.querySelector('#posScanStatus');
        const url = new URL(escaner.action);
        const codigo = campo.value.trim();
        if (!codigo) return;
        url.searchParams.set('codigo', codigo);
        ocupado = true;
        controles();
        mensaje.textContent = 'Buscando código…';

        try {
            const respuesta = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!respuesta.ok) {
                mensaje.textContent = respuesta.status === 404 ? 'Código sin presentación activa.'
                    : respuesta.status === 403 ? 'Revisa tu acceso y la sucursal activa.' : 'No se pudo consultar el código.';
                return;
            }
            const resultado = await respuesta.json();
            agregar(resultado);
            campo.value = '';
            mensaje.textContent = 'Agregado: ' + resultado.producto + ' · ' + resultado.presentacion + '.';
        } catch {
            mensaje.textContent = 'No se pudo consultar el código.';
        } finally {
            ocupado = false;
            controles();
            campo.focus();
        }
    });

    tabla.addEventListener('input', evento => {
        if (evento.target.matches('.pos-qty')) {
            carrito.get(evento.target.closest('tr').dataset.key).cantidad = evento.target.value;
            modificarCarrito();
        }
    });
    tabla.addEventListener('click', evento => {
        const boton = evento.target.closest('[data-pos-del]');
        if (!boton) return;
        const fila = boton.closest('tr');
        carrito.delete(fila.dataset.key);
        fila.remove();
        modificarCarrito();
    });
    vaciar.addEventListener('click', () => {
        carrito.clear();
        tabla.replaceChildren();
        modificarCarrito();
    });

    forma?.addEventListener('change', controles);
    confirmar?.addEventListener('click', async () => {
        ocupado = true;
        confirmado = null;
        controles();
        estado.textContent = 'Confirmando el total de la venta…';
        try {
            const { respuesta, contenido } = await enviar(cobro.dataset.cotizar, {
                id_sesion: Number(cobro.dataset.sesion),
                lineas: lineas(),
            });
            if (respuesta.ok) {
                confirmado = contenido.total;
                estado.textContent = 'Total calculado por el servidor.';
            } else {
                estado.textContent = mensajeError(contenido);
            }
        } catch {
            estado.textContent = 'No se pudo confirmar el total. Vuelve a intentarlo.';
        } finally {
            ocupado = false;
            controles();
        }
    });

    cobro?.addEventListener('submit', async evento => {
        evento.preventDefault();
        if (ocupado || (!pendiente && confirmado === null)) return;
        if (!pendiente) {
            const pago = { id_forma_pago: Number(forma.value), monto: confirmado };
            if (!recibido.disabled && recibido.value !== '') {
                if (centavos(recibido.value) < centavos(confirmado)) {
                    estado.textContent = 'El monto recibido debe cubrir el total confirmado.';
                    recibido.focus();
                    return;
                }
                pago.recibido = recibido.value;
            }
            pendiente = {
                datos: {
                    clave: Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, '0')).join(''),
                    id_sesion: Number(cobro.dataset.sesion),
                    lineas: lineas(),
                    pagos: [pago],
                },
                carrito: [...carrito.values()],
            };
            guardarPendiente();
        }
        ocupado = true;
        controles();
        estado.textContent = 'Registrando la venta…';
        const pago = pendiente.datos.pagos[0];

        try {
            const { respuesta, contenido } = await enviar(cobro.action, pendiente.datos);
            if (respuesta.ok && contenido.numero_ticket && contenido.total) {
                const cambio = centavos(pago.recibido ?? pago.monto) - centavos(contenido.total);
                ticket.textContent = 'Ticket ' + contenido.numero_ticket + ' · ' + dinero(contenido.total)
                    + (cambio > 0 ? ' · Cambio ' + dinero(cambio / 100) : '');
                ticket.hidden = false;
                comprobante.href = pos.dataset.urlComprobante.replace('/0/comprobante', '/' + contenido.id_venta + '/comprobante');
                comprobante.hidden = false;
                estado.textContent = 'Venta registrada.';
                pendiente = null;
                guardarPendiente();
                confirmado = null;
                recibido.value = '';
                carrito.clear();
                tabla.replaceChildren();
                actualizarEstimado();
            } else if ([409, 422].includes(respuesta.status)) {
                pendiente = null;
                guardarPendiente();
                confirmado = null;
                estado.textContent = mensajeError(contenido);
            } else {
                estado.textContent = 'No se pudo confirmar el cobro. Usa Reintentar cobro para recuperar el resultado.';
            }
        } catch {
            estado.textContent = 'No se pudo confirmar el cobro. Usa Reintentar cobro para recuperar el resultado.';
        } finally {
            ocupado = false;
            controles();
        }
    });

    if (cobro) {
        try {
            pendiente = JSON.parse(sessionStorage.getItem(claveGuardada));
        } catch {
            pendiente = null;
        }
        if (pendiente) {
            for (const articulo of pendiente.carrito) {
                carrito.set(articulo.clave, articulo);
                filaArticulo(articulo);
            }
            const pago = pendiente.datos.pagos[0];
            forma.value = pago.id_forma_pago;
            recibido.value = pago.recibido ?? '';
            confirmado = pago.monto;
            estado.textContent = 'Cobro pendiente de confirmación. Reintenta para recuperar el resultado.';
        }
    }
    actualizarEstimado();
}
