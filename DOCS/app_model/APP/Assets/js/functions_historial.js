/* ========================================================================
 * functions_historial.js — Historial de ventas (DataTable sobre getVentas)
 * ======================================================================== */
(function () {
  'use strict';

  var langEs = {
    processing: 'Procesando...',
    search: 'Buscar:',
    lengthMenu: 'Mostrar _MENU_ registros',
    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
    infoEmpty: 'Mostrando 0 a 0 de 0 registros',
    infoFiltered: '(filtrado de _MAX_ en total)',
    thousands: ',',
    zeroRecords: 'No se encontraron registros',
    emptyTable: 'No hay ventas registradas',
    paginate: { first: 'Primero', previous: 'Anterior', next: 'Siguiente', last: 'Último' }
  };

  function money(d, t) {
    return 'Bs ' + Number(d).toFixed(2);
  }

  function estado(d) {
    var map = {
      pagada: '<span class="badge badge-success">Pagada</span>',
      anulada: '<span class="badge badge-danger">Anulada</span>',
      pendiente: '<span class="badge badge-warning">Pendiente</span>'
    };
    return map[d] || d;
  }

  $(function () {
    $('#tableVentas').DataTable({
      ajax: { url: base_url + '/Ventas/getVentas', dataSrc: '' },
      columns: [
        { data: 'numero_ticket' },
        { data: 'fecha_venta' },
        { data: 'cliente', render: function (d) { return $('<span>').text(d || 'Cliente ocasional').html(); } },
        { data: 'usuario' },
        { data: 'subtotal', render: money },
        { data: 'iva', render: money },
        { data: 'total', render: money },
        { data: 'estado', render: estado }
      ],
      order: [[0, 'desc']],
      language: langEs,
      pageLength: 25
    });
  });
})();