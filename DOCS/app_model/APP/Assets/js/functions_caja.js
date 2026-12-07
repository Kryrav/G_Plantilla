/* ========================================================================
 * functions_caja.js — Apertura/cierre de caja + historial de registros
 * Usa el endpoint existente Caja/abrir|cerrar y el nuevo Caja/getRegistros.
 * ======================================================================== */
(function () {
  'use strict';

  var langEs = {
    processing: 'Procesando...',
    search: 'Buscar:',
    lengthMenu: 'Mostrar _MENU_ registros',
    info: 'Mostrando _START_ a _END_ de _TOTAL_',
    infoEmpty: 'Mostrando 0 a 0 de 0',
    infoFiltered: '(filtrado de _MAX_ en total)',
    zeroRecords: 'No se encontraron registros',
    emptyTable: 'Aún no hay aperturas de caja',
    paginate: { first: 'Primero', previous: 'Anterior', next: 'Siguiente', last: 'Último' }
  };

  function bs(d) {
    return 'Bs ' + Number(d).toFixed(2);
  }

  function estado(d) {
    return d === 'cerrada'
      ? '<span class="badge badge-secondary">Cerrada</span>'
      : '<span class="badge badge-success">Abierta</span>';
  }

  function fecha(d) {
    return d ? $('<span>').text(d).html() : '<span class="text-muted">—</span>';
  }

  function dif(d) {
    if (d === null || d === undefined || d === '') return '<span class="text-muted">—</span>';
    var n = Number(d);
    var cls = n < 0 ? 'text-danger font-weight-bold' : (n > 0 ? 'text-success font-weight-bold' : 'font-weight-bold');
    return '<span class="' + cls + '">' + bs(n) + '</span>';
  }

  $(function () {
    $('#abrir').on('submit', function (e) {
      e.preventDefault();
      fetch(base_url + '/Caja/abrir', { method: 'POST', body: new FormData(this) })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          swal('Caja', d.msg, d.status ? 'success' : 'error');
          if (d.status) setTimeout(function () { window.location.reload(); }, 700);
        });
    });

    $('#cerrar').on('submit', function (e) {
      e.preventDefault();
      fetch(base_url + '/Caja/cerrar', { method: 'POST', body: new FormData(this) })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          swal('Caja', d.msg, d.status ? 'success' : 'error');
          if (d.status) setTimeout(function () { window.location.reload(); }, 700);
        });
    });

    $('#tableCaja').DataTable({
      ajax: { url: base_url + '/Caja/getRegistros', dataSrc: '' },
      columns: [
        { data: 'fecha_apertura', render: fecha },
        { data: 'nombre_usuario' },
        { data: 'monto_inicial', render: bs },
        { data: 'total_ventas', render: bs },
        { data: 'monto_final_declarado', render: fecha },
        { data: 'diferencia', render: dif },
        { data: 'fecha_cierre', render: fecha },
        { data: 'estado', render: estado }
      ],
      order: [[0, 'desc']],
      language: langEs,
      pageLength: 25
    });
  });
})();