let tableProveedores;

function proveedorRequest(url, formData) {
    return fetch(url, { method: 'POST', body: formData }).then(async response => {
        const data = await response.json().catch(() => ({ status: false, msg: 'Respuesta inválida del servidor.' }));
        if (!response.ok) throw data;
        return data;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    tableProveedores = $('#tableProveedores').DataTable({
        ajax: { url: base_url + '/Proveedores/getProveedores', dataSrc: '' },
        columns: [{ data: 'id_proveedor' }, { data: 'ruc' }, { data: 'razon_social' }, { data: 'nombre_contacto' }, { data: 'telefono' }, { data: 'correo' }, { data: 'activo', className: 'text-center' }, { data: 'options', className: 'text-center', orderable: false }],
        language: { url: '//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json' }, order: [[2, 'asc']], responsive: true
    });
    document.querySelector('#formProveedor')?.addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.currentTarget;
        if (!form.txtRuc.value.trim() || !form.txtRazonSocial.value.trim()) { swal('Atención', 'Complete RUC y razón social.', 'warning'); return; }
        const button = document.querySelector('#btnSaveProveedor'); button.disabled = true;
        try {
            const result = await proveedorRequest(base_url + '/Proveedores/setProveedor', new FormData(form));
            $('#modalProveedor').modal('hide'); swal('Proveedores', result.msg, 'success'); tableProveedores.ajax.reload();
        } catch (error) { swal('Atención', error.msg || 'No fue posible guardar el proveedor.', 'error'); }
        finally { button.disabled = false; }
    });
});

function openProveedorModal() {
    const form = document.querySelector('#formProveedor'); form.reset();
    document.querySelector('#idProveedor').value = '';
    document.querySelector('#proveedorModalTitle').textContent = 'Nuevo proveedor';
    $('#modalProveedor').modal('show');
}

function editProveedor(id) {
    fetch(base_url + '/Proveedores/getProveedor/' + id).then(r => r.json()).then(result => {
        if (!result.status) throw result;
        const item = result.data;
        document.querySelector('#idProveedor').value = item.id_proveedor;
        document.querySelector('#txtRuc').value = item.ruc;
        document.querySelector('#txtRazonSocial').value = item.razon_social;
        document.querySelector('#txtContacto').value = item.nombre_contacto || '';
        document.querySelector('#txtTelefono').value = item.telefono || '';
        document.querySelector('#txtCorreo').value = item.correo || '';
        document.querySelector('#txtDireccion').value = item.direccion || '';
        document.querySelector('#listActivo').value = item.activo;
        document.querySelector('#proveedorModalTitle').textContent = 'Editar proveedor';
        $('#modalProveedor').modal('show');
    }).catch(error => swal('Atención', error.msg || 'No fue posible cargar el proveedor.', 'error'));
}

function deleteProveedor(id) {
    swal({ title: 'Eliminar proveedor', text: 'El proveedor dejará de estar disponible para nuevos productos.', type: 'warning', showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar' }, confirmed => {
        if (!confirmed) return;
        const data = new FormData(); data.append('idProveedor', id); data.append('csrf', typeof CSRF_TOKEN === 'undefined' ? '' : CSRF_TOKEN);
        proveedorRequest(base_url + '/Proveedores/delProveedor', data).then(result => { swal('Proveedores', result.msg, 'success'); tableProveedores.ajax.reload(); }).catch(error => swal('Atención', error.msg || 'No fue posible eliminar el proveedor.', 'error'));
    });
}