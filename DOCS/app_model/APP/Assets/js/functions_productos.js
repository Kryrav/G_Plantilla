let tableProductos;

function productoRequest(url, formData) {
    return fetch(url, { method: 'POST', body: formData }).then(async response => {
        const data = await response.json().catch(() => ({ status: false, msg: 'Respuesta inválida del servidor.' }));
        if (!response.ok) throw data;
        return data;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    tableProductos = $('#tableProductos').DataTable({
        ajax: { url: base_url + '/Productos/getProductos', dataSrc: '' },
        columns: [
            { data: 'id_producto' }, { data: 'codigo_barras' }, { data: 'nombre' }, { data: 'categoria' },
            { data: 'unidad' }, { data: 'proveedor' },
            { data: 'precio_compra' }, { data: 'precio_venta' },
            { data: 'stock_actual', className: 'text-center', orderable: false },
            { data: 'stock_minimo', className: 'text-center' },
            { data: 'activo', className: 'text-center' }, { data: 'options', className: 'text-center', orderable: false }
        ],
        language: { url: '//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json' }, order: [[2, 'asc']], responsive: true
    });
    document.querySelector('#formProducto')?.addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.currentTarget;
        const compra = Number(form.txtPrecioCompra.value);
        const venta = Number(form.txtPrecioVenta.value);
        if (!form.txtNombre.value.trim() || !form.listCategoria.value || !Number.isFinite(compra) || !Number.isFinite(venta) || venta < compra) {
            swal('Atención', 'Complete los campos obligatorios. El precio de venta no puede ser menor al de compra.', 'warning'); return;
        }
        const button = document.querySelector('#btnSaveProducto'); button.disabled = true;
        try {
            const result = await productoRequest(base_url + '/Productos/setProducto', new FormData(form));
            $('#modalProducto').modal('hide'); swal('Productos', result.msg, 'success'); tableProductos.ajax.reload();
        } catch (error) { swal('Atención', error.msg || 'No fue posible guardar el producto.', 'error'); }
        finally { button.disabled = false; }
    });
});

function openProductoModal() {
    const form = document.querySelector('#formProducto'); form.reset();
    document.querySelector('#idProducto').value = '';
    document.querySelector('#txtStockMinimo').value = '5';
    document.querySelector('#txtCantidad').value = '0';
    document.querySelector('#txtStockActual').value = '';
    document.querySelector('#wrapStockActual').style.display = 'none';
    document.querySelector('#txtCantidad').previousElementSibling.innerHTML = 'Cantidad a ingresar <i class="fa fa-info-circle text-muted" data-toggle="tooltip" title="Stock inicial del producto nuevo."></i>';
    $('[data-toggle="tooltip"]').tooltip();
    document.querySelector('#productoModalTitle').textContent = 'Nuevo producto';
    $('#modalProducto').modal('show');
}

function editProducto(id) {
    fetch(base_url + '/Productos/getProducto/' + id).then(r => r.json()).then(result => {
        if (!result.status) throw result;
        const item = result.data;
        document.querySelector('#idProducto').value = item.id_producto;
        document.querySelector('#txtCodigo').value = item.codigo_barras || '';
        document.querySelector('#txtNombre').value = item.nombre;
        document.querySelector('#txtDescripcion').value = item.descripcion || '';
        document.querySelector('#listCategoria').value = item.id_categoria;
        document.querySelector('#listUnidad').value = item.id_unidad_medida || '';
        document.querySelector('#listProveedor').value = item.id_proveedor_preferente || '';
        document.querySelector('#txtPrecioCompra').value = item.precio_compra;
        document.querySelector('#txtPrecioVenta').value = item.precio_venta;
        document.querySelector('#txtStockMinimo').value = item.stock_minimo;
        document.querySelector('#listActivo').value = item.activo;
        document.querySelector('#txtCantidad').value = '0';
        document.querySelector('#txtStockActual').value = item.stock_actual + ' unidades';
        document.querySelector('#wrapStockActual').style.display = 'block';
        document.querySelector('#txtCantidad').previousElementSibling.innerHTML = 'Cantidad a ingresar <i class="fa fa-info-circle text-muted" data-toggle="tooltip" title="Se suma al stock actual. No permite bajar de 0."></i>';
        $('[data-toggle="tooltip"]').tooltip();
        document.querySelector('#productoModalTitle').textContent = 'Editar producto';
        $('#modalProducto').modal('show');
    }).catch(error => swal('Atención', error.msg || 'No fue posible cargar el producto.', 'error'));
}

function agregarStockProducto(id) {
    const item = (tableProductos.rows().data().toArray() || []).find(p => Number(p.id_producto) === Number(id));
    const nombre = item ? item.nombre : 'el producto';
    swal({
        title: 'Aumentar stock',
        html: '<p class="text-left mb-2">Producto: <b>' + $('<div>').text(nombre).html() + '</b>' +
              (item ? '<br>Stock actual: <b>' + $('<div>').text($(item.stock_actual).text()).html() + '</b>' : '') + '</p>' +
              '<input id="swalCantidadStock" class="swal-input" type="number" min="1" step="1" value="1" placeholder="Cantidad a ingresar">',
        inputAttributes: { 'aria-label': 'Cantidad a ingresar' },
        showCancelButton: true,
        confirmButtonText: 'Aumentar',
        cancelButtonText: 'Cancelar',
        input: 'text',
        preConfirm: () => {
            const val = Number(document.getElementById('swalCantidadStock').value);
            if (!Number.isInteger(val) || val < 1) swal.showValidationMessage('Ingrese una cantidad entera mayor a 0.');
            return val;
        }
    }).then(result => {
        if (!result.value) return;
        const data = new FormData();
        data.append('idProducto', id);
        data.append('txtCantidad', result.value);
        data.append('csrf', typeof CSRF_TOKEN === 'undefined' ? '' : CSRF_TOKEN);
        productoRequest(base_url + '/Productos/setStock', data)
            .then(res => { swal('Stock', res.msg, 'success'); tableProductos.ajax.reload(); })
            .catch(error => swal('Atención', error.msg || 'No fue posible aumentar el stock.', 'error'));
    });
}

function deleteProducto(id) {
    swal({ title: 'Eliminar producto', text: 'El producto dejará de estar disponible para futuras operaciones.', type: 'warning', showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar' }, confirmed => {
        if (!confirmed) return;
        const data = new FormData(); data.append('idProducto', id); data.append('csrf', typeof CSRF_TOKEN === 'undefined' ? '' : CSRF_TOKEN);
        productoRequest(base_url + '/Productos/delProducto', data).then(result => { swal('Productos', result.msg, 'success'); tableProductos.ajax.reload(); }).catch(error => swal('Atención', error.msg || 'No fue posible eliminar el producto.', 'error'));
    });
}