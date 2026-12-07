/* ========================================================================
 * functions_historial_pedidos.js — Historial de pedidos (DataTable sobre getPedidos)
 * Acciones por fila: ver detalle, cancelar (reposa stock si estaba confirmado).
 * ======================================================================== */
(function () {
  'use strict';

  var csrf = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

  var langEs = {
    processing: 'Procesando...',
    search: 'Buscar:',
    lengthMenu: 'Mostrar _MENU_ registros',
    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
    infoEmpty: 'Mostrando 0 a 0 de 0 registros',
    infoFiltered: '(filtrado de _MAX_ en total)',
    thousands: ',',
    zeroRecords: 'No se encontraron registros',
    emptyTable: 'No hay pedidos registrados',
    paginate: { first: 'Primero', previous: 'Anterior', next: 'Siguiente', last: 'Último' }
  };

  function money(d) {
    return 'Bs ' + Number(d).toFixed(2);
  }

  function estado(d) {
    var map = {
      pendiente: '<span class="badge badge-warning">Pendiente</span>',
      confirmado: '<span class="badge badge-primary">Confirmado</span>',
      entregado: '<span class="badge badge-success">Entregado</span>',
      cancelado: '<span class="badge badge-danger">Cancelado</span>'
    };
    return map[d] || d;
  }

  function acciones(id, e) {
    var dias = e === 'pendiente'
      ? '<button type="button" class="btn btn-sm btn-outline-primary" data-confirmar="' + id + '" title="Confirmar (descuenta stock)"><i class="fa fa-check"></i></button>'
      : '';
    var canc = (e === 'pendiente' || e === 'confirmado')
      ? '<button type="button" class="btn btn-sm btn-outline-danger" data-cancelar="' + id + '" title="Cancelar"><i class="fa fa-times"></i></button>'
      : '';
    return '<div class="btn-group">' +
      '<button type="button" class="btn btn-sm btn-outline-secondary" data-open="' + id + '" title="Ver detalle"><i class="fa fa-eye"></i></button>' +
      dias + canc +
    '</div>';
  }

  function varTabla() {
    return $('#tablePedidos').DataTable({
      ajax: { url: base_url + '/Pedidos/getPedidos', dataSrc: '' },
      columns: [
        { data: 'numero_pedido' },
        { data: 'fecha_pedido' },
        { data: 'fecha_programada' },
        { data: 'cliente', render: function (d) { return $('<span>').text(d || '').html(); } },
        { data: 'usuario' },
        { data: 'total', render: money },
        {
          data: null,
          render: function (d) {
            var total = Number(d.total) || 0;
            var pagado = Number(d.pagado) || 0;
            return pagado >= total
              ? '<span class="badge badge-success">Pagado</span>'
              : '<span class="badge badge-secondary">Pagado ' + money(pagado) + '</span>';
          }
        },
        {
          data: null,
          render: function (d) {
            var cambio = Number(d.cambio) || 0;
            return cambio > 0
              ? '<span class="badge badge-warning">Con cambio: Bs ' + money(cambio) + '</span>'
              : '<span class="badge badge-secondary">Sin cambio</span>';
          }
        },
        { data: 'estado', render: estado },
        {
          data: null,
          render: function (d) { return acciones(d.id_pedido, d.estado); }
        }
      ],
      order: [[0, 'desc']],
      language: langEs,
      pageLength: 25
    });
  }

  function verPedido(idPedido) {
    fetch(base_url + '/Pedidos/getDetalle?id_pedido=' + idPedido, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.status || !Array.isArray(d.data)) { swal('Pedidos', 'Error al cargar detalle', 'error'); return; }
        var filas = d.data.map(function (x) {
          return '<tr>' +
            '<td>' + $('<span>').text(x.producto).html() + '</td>' +
            '<td>' + (x.unidad ? $('<span>').text(x.unidad).html() : '-') + '</td>' +
            '<td class="text-right">' + x.cantidad + '</td>' +
            '<td class="text-right">' + money(x.precio_unitario) + '</td>' +
            '<td class="text-right font-weight-bold">' + money(x.subtotal) + '</td>' +
          '</tr>';
        }).join('');
        $('#detalleContenido').html(
          '<table class="table table-sm">' +
            '<thead><tr><th>Producto</th><th>Presentación</th><th class="text-right">Cant.</th>' +
            '<th class="text-right">Precio</th><th class="text-right">Subtotal</th></tr></thead>' +
            '<tbody>' + filas + '</tbody>' +
          '</table>'
        );

        return fetch(base_url + '/Pedidos/getPagosPedido?id_pedido=' + idPedido, { headers: { 'Accept': 'application/json' } });
      })
      .then(function (r) { return r.json(); })
      .then(function (p) {
        var xs = p.data || [];
        if (xs.length) {
          var filas = xs.map(function (x) {
            return '<tr>' +
              '<td>' + $('<span>').text(x.forma_pago || 'Pago').html() + '</td>' +
              '<td class="text-right">' + money(x.monto) + '</td>' +
              '<td class="text-right">' + money(Number(x.cambio) || 0) + '</td>' +
              '<td>' + (x.fecha || '') + '</td>' +
              '<td>' + (x.estado === 'pagado' ? '<span class="badge badge-success">Pagado</span>' : x.estado) + '</td>' +
            '</tr>';
          }).join('');
          $('#pagosContenido').html('<h6><i class="fa fa-money"></i> Pagos registrados</h6><table class="table table-sm">' +
            '<thead><tr><th>Forma</th><th class="text-right">Monto</th><th class="text-right">Cambio</th><th>Fecha</th><th>Estado</th></tr></thead>' +
            '<tbody>' + filas + '</tbody></table>');
        } else {
          $('#pagosContenido').html('<div class="text-muted"><i class="fa fa-money"></i> Sin pagos registrados.</div>');
        }
        $('#pedidoNumero').text('#' + idPedido);
        $('#modalPedido').modal('show');
      })
      .catch(function () { swal('Pedidos', 'Error de conexión', 'error'); });
  }

  function cancelar(idPedido) {
    swal({
      title: 'Cancelar pedido',
      text: 'El pedido se cancelará. Si tenía stock descontado, se repondrá.',
      type: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, cancelar',
      cancelButtonText: 'No'
    }, function (ok) {
      if (!ok) return;
      var form = new FormData();
      form.append('csrf', csrf);
      form.append('id_pedido', idPedido);
      fetch(base_url + '/Pedidos/cancelar', { method: 'POST', body: form })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          swal('Pedidos', d.msg, d.status ? 'success' : 'error');
          if (d.status) setTimeout(function () { varTabla().ajax.reload(); }, 1300);
        })
        .catch(function () { swal('Pedidos', 'Error de conexión', 'error'); });
    });
  }

  $(function () {
    varTabla();

    $(document).on('click', '#tablePedidos [data-open]', function () {
      verPedido($(this).attr('data-open'));
    });

    $(document).on('click', '#tablePedidos [data-cancelar]', function () {
      cancelar($(this).attr('data-cancelar'));
    });

    $(document).on('click', '#tablePedidos [data-confirmar]', function () {
      var id = $(this).attr('data-confirmar');
      swal({
        title: 'Confirmar pedido',
        text: 'Se descontará el stock de los productos del pedido.',
        type: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, confirmar',
        cancelButtonText: 'Cancelar'
      }, function (ok) {
        if (!ok) return;
        var form = new FormData();
        form.append('csrf', csrf);
        form.append('id_pedido', id);
        fetch(base_url + '/Pedidos/confirmar', { method: 'POST', body: form })
          .then(function (r) { return r.json(); })
          .then(function (d) {
            swal('Pedidos', d.msg, d.status ? 'success' : 'error');
            if (d.status) setTimeout(function () { varTabla().ajax.reload(); }, 1300);
          })
          .catch(function () { swal('Pedidos', 'Error de conexión', 'error'); });
      });
    });
  });
})();