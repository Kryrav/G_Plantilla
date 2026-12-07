let tableCategorias;

function categoriaRequest(url, formData) {
    return fetch(url, { method: 'POST', body: formData })
        .then(async response => {
            const data = await response.json().catch(() => ({ status: false, msg: 'Respuesta inválida del servidor.' }));
            if (!response.ok) throw data;
            return data;
        });
}

document.addEventListener('DOMContentLoaded', () => {
    tableCategorias = $('#tableCategorias').DataTable({
        ajax: { url: base_url + '/Categorias/getCategorias', dataSrc: '' },
        columns: [
            { data: 'id_categoria' }, { data: 'nombre' }, { data: 'descripcion' },
            { data: 'activo', className: 'text-center' }, { data: 'options', className: 'text-center', orderable: false }
        ],
        language: { url: '//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json' },
        order: [[1, 'asc']], responsive: true
    });

    document.querySelector('#formCategoria')?.addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.currentTarget;
        if (!form.txtNombre.value.trim()) { swal('Atención', 'Ingrese el nombre de la categoría.', 'warning'); return; }
        const button = document.querySelector('#btnSaveCategoria');
        button.disabled = true;
        try {
            const result = await categoriaRequest(base_url + '/Categorias/setCategoria', new FormData(form));
            $('#modalCategoria').modal('hide');
            swal('Categorías', result.msg, 'success');
            tableCategorias.ajax.reload();
        } catch (error) {
            if (error && error.status === 403) { setTimeout(() => window.location = base_url + '/login', 1000); }
            swal('Atención', error.msg || 'No fue posible guardar la categoría.', 'error');
        } finally { button.disabled = false; }
    });
});

function openCategoriaModal() {
    const form = document.querySelector('#formCategoria');
    form.reset();
    document.querySelector('#idCategoria').value = '';
    document.querySelector('#categoriaModalTitle').textContent = 'Nueva categoría';
    $('#modalCategoria').modal('show');
}

function editCategoria(id) {
    fetch(base_url + '/Categorias/getCategoria/' + id).then(r => r.json()).then(result => {
        if (!result.status) throw result;
        const item = result.data;
        document.querySelector('#idCategoria').value = item.id_categoria;
        document.querySelector('#txtNombre').value = item.nombre;
        document.querySelector('#txtDescripcion').value = item.descripcion || '';
        document.querySelector('#listActivo').value = item.activo;
        document.querySelector('#categoriaModalTitle').textContent = 'Editar categoría';
        $('#modalCategoria').modal('show');
    }).catch(error => swal('Atención', error.msg || 'No fue posible cargar la categoría.', 'error'));
}

function deleteCategoria(id) {
    swal({ title: 'Eliminar categoría', text: 'La categoría dejará de estar disponible para nuevos productos.', type: 'warning', showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar' }, confirmed => {
        if (!confirmed) return;
        const data = new FormData();
        data.append('idCategoria', id);
        data.append('csrf', typeof CSRF_TOKEN === 'undefined' ? '' : CSRF_TOKEN);
        categoriaRequest(base_url + '/Categorias/delCategoria', data).then(result => {
            swal('Categorías', result.msg, 'success');
            tableCategorias.ajax.reload();
        }).catch(error => swal('Atención', error.msg || 'No fue posible eliminar la categoría.', 'error'));
    });
}