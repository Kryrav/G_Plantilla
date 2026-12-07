/* ========================================================================
 * functions_calendario.js — Calendario real de mes (entregas de pedidos)
 * Grilla mensual con badge de nº de entregas por día; clic en un día →
 * modal con los pedidos de ese día. Sección de retrasados.
 * Acciones: ver, confirmar (descuenta stock), entregar, registrar pago.
 * ======================================================================== */
(function () {
  'use strict';

  var csrf = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';
  var mesActual = '';
  var pedidosCache = [];   // pedidos del mes visible (ya con estado_prog)
  var vencidosCache = [];

  var DIAS = ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa'];
  var MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
               'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

  function fmt(n) {
    return 'Bs ' + Number(n).toFixed(2);
  }

  // Fecha de "hoy" en Bolivia (America/La_Paz = UTC-4) como YYYY-MM-DD.
  function hoyBolivia() {
    var d = new Date(new Date().getTime() - 240 * 60000);
    return d.getUTCFullYear() + '-' + ('0' + (d.getUTCMonth() + 1)).slice(-2) + '-' + ('0' + d.getUTCDate()).slice(-2);
  }

  // Hora actual en Bolivia HH:MM.
  function horaBolivia() {
    var d = new Date(new Date().getTime() - 240 * 60000);
    return ('0' + d.getUTCHours()).slice(-2) + ':' + ('0' + d.getUTCMinutes()).slice(-2);
  }

  function estadoBadge(p) {
    var m = {
      pendiente: '<span class="badge badge-warning">Pendiente</span>',
      confirmado: '<span class="badge badge-primary">Confirmado</span>',
      entregado: '<span class="badge badge-success">Entregado</span>',
      cancelado: '<span class="badge badge-danger">Cancelado</span>'
    };
    return m[p] || p;
  }

  function pagoBadge(n) {
    return n > 0
      ? '<span class="badge badge-success">Pagado</span>'
      : '<span class="badge badge-secondary">Sin pago</span>';
  }

  function cardP(p, retraso) {
    var ret = retraso !== undefined && retraso !== 0
      ? '<div class="text-danger small mb-1"><i class="fa fa-exclamation-circle"></i> Retraso de ' + retraso + ' día(s)</div>'
      : (p.hora_pasada
        ? '<div class="text-danger small mb-1"><i class="fa fa-exclamation-circle"></i> Hora programada ya pasada</div>'
        : '');
    var hora = p.hora_programada ? '<span class="badge badge-light border">🕐 ' + $('<span>').text(p.hora_programada).html() + '</span>' : '';
    return '<div class="col-md-6 col-xl-4 mb-2">' +
        '<div class="card h-100' + (p.estado_pedido === 'pendiente' ? ' border-warning' : '') + '">' +
          '<div class="card-header d-flex justify-content-between align-items-center py-2">' +
            '<strong class="text-truncate pr-2">' + $('<span>').text(p.numero_pedido).html() + '</strong>' +
            estadoBadge(p.estado_pedido) +
          '</div>' +
          '<div class="card-body">' + ret +
            '<div class="font-weight-bold">' + $('<span>').text(p.cliente).html() + '</div>' +
            '<small class="text-muted d-block">' + (p.telefono ? '<i class="fa fa-phone"></i> ' + $('<span>').text(p.telefono).html() : '') + '</small>' +
            '<div class="small mt-1">' + pagoBadge(p.pagos) + ' ' + hora + '</div>' +
            '<div class="mt-2 d-flex justify-content-between align-items-center">' +
              '<span class="font-weight-bold">' + fmt(p.total) + '</span>' +
            '</div>' +
          '</div>' +
          '<div class="card-footer bg-white py-2">' +
            '<div class="btn-group btn-block">' +
              '<button type="button" class="btn btn-sm btn-outline-secondary" data-open="' + p.id_pedido + '" title="Ver detalle"><i class="fa fa-eye"></i></button>' +
              (p.estado_pedido === 'pendiente'
                ? '<button type="button" class="btn btn-sm btn-primary" data-confirmar="' + p.id_pedido + '" title="Confirmar (descuenta stock)"><i class="fa fa-check"></i> Confirmar</button>'
                : '') +
              (p.estado_pedido === 'confirmado'
                ? '<button type="button" class="btn btn-sm btn-success" data-entregar="' + p.id_pedido + '" title="Registrar entrega"><i class="fa fa-truck"></i> Entregar</button>'
                : '') +
            '</div>' +
          '</div>' +
        '</div>' +
      '</div>';
  }

  /* ------------------------- CALENDARIO MES ------------------------- */

  function navegar(offset) {
    var p = mesActual.split('-');
    var d = new Date(+p[0], +p[1] - 1, 1);
    d.setMonth(d.getMonth() + offset);
    cargar(formatoMes(d));
  }

  function formatoMes(d) {
    return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2);
  }

  function renderCalendario(pedidos) {
    var y = parseInt(mesActual.slice(0, 4), 10);
    var m = parseInt(mesActual.slice(5, 7), 10) - 1;
    var numDias = new Date(y, m + 1, 0).getDate();
    var inicio = new Date(y, m, 1).getDay();          // 0=Dom
    var hoyStr = hoyBolivia();

    // conteo por día
    var byDate = {};
    pedidos.forEach(function (p) { byDate[p.fecha_programada] = (byDate[p.fecha_programada] || 0) + 1; });

    var $grid = $('#calendarioGrid').empty();
    $('#tituloMes').text(MESES[m] + ' ' + y);

    var $head = $('<div class="row text-center font-weight-bold mb-1 d-none d-md-flex"></div>');
    DIAS.forEach(function (d) {
      $head.append('<div class="col calendario-col">' + d + '</div>');
    });
    $grid.append($head);

    // Celda de día
    function celda(dia, esMes) {
      var fecha = y + '-' + ('0' + (m + 1)).slice(-2) + '-' + ('0' + dia).slice(-2);
      var n = byDate[fecha] || 0;
      var $celda = $('<div class="col calendario-col border rounded py-2 m-1 text-center"></div>');
      if (!esMes) $celda.addClass('text-muted bg-light');
      if (fecha === hoyStr) $celda.addClass('calendario-hoy');
      $celda.append('<div class="small font-weight-bold">' + dia + '</div>');
      if (n > 0) {
        $('<span class="calendario-badge badge badge-primary" data-fecha="' + fecha + '" title="Ver entregas del día">' + n + '</span>').appendTo($celda);
      }
      return $celda;
    }

    // días previos del mes anterior (para completar la semana)
    var prev = new Date(y, m, 0).getDate();
    var $row = $('<div class="row"></div>');
    for (var i = inicio - 1; i >= 0; i--) {
      $row.append(celda(prev - i, false));
    }
    for (var d = 1; d <= numDias; d++) {
      $row.append(celda(d, true));
      if ((inicio + d) % 7 === 0) { $grid.append($row); $row = $('<div class="row"></div>'); }
    }
    if ($row.children().length) $grid.append($row);

    $('#vacioMes').toggleClass('d-none', pedidos.length > 0);
  }

  function renderVencidos() {
    $('#pedidosVencidos').empty().append(vencidosCache.map(function (p) {
      return cardP(p, p.dias_retraso | 0);
    }).join(''));
    $('#vacioVencidos').toggleClass('d-none', vencidosCache.length > 0);
  }

  function cargar(mes) {
    mesActual = mes || mesActual || formatoMes(new Date());
    fetch(base_url + '/Pedidos/getCalendario?mes=' + mesActual, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        mesActual = d.mes || mesActual;
        var hh = horaBolivia();
        var hoy = hoyBolivia();

        vencidosCache = d.vencidos || [];
        vencidosCache.forEach(function (p) { p.hora_pasada = (p.dias_retraso | 0) === 0; });

        pedidosCache = (d.pedidos || []).map(function (p) {
          p.hora_pasada = false;
          if (p.fecha_programada === hoy && p.hora_programada && p.estado_pedido !== 'entregado') {
            p.hora_pasada = p.hora_programada <= hh;
          }
          return p;
        });

        renderCalendario(pedidosCache);
        renderVencidos();
      })
      .catch(function () { swal('Pedidos', 'Error de conexión', 'error'); });
  }

  /* ------------------------- MODAL DEL DÍA ------------------------- */

  function verDia(fecha) {
    var arr = pedidosCache.filter(function (p) { return p.fecha_programada === fecha; });
    var partes = fecha.split('-');
    var fechaTxt = partes[2] + '/' + partes[1] + '/' + partes[0];
    $('#diaTitulo').text(fechaTxt);
    $('#pedidosDia').empty().append(arr.map(function (p) { return cardP(p); }).join(''));
    $('#vacioDia').toggleClass('d-none', arr.length > 0);
    $('#modalDia').modal('show');
  }

  /* ------------------------- ACCIONES ------------------------- */

  function accion(action, idPedido, extra) {
    var form = new FormData();
    form.append('csrf', csrf);
    form.append('id_pedido', idPedido);
    if (extra) Object.keys(extra).forEach(function (k) { form.append(k, extra[k]); });
    fetch(base_url + '/Pedidos/' + action, { method: 'POST', body: form })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        swal('Pedidos', d.msg, d.status ? 'success' : 'error');
        if (d.status) setTimeout(function () { cargar(); }, 1300);
      })
      .catch(function () { swal('Pedidos', 'Error de conexión', 'error'); });
  }

  function verPedido(idPedido) {
    fetch(base_url + '/Pedidos/getDetalle?id_pedido=' + idPedido, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.status || !Array.isArray(d.data)) return;
        var filas = d.data.map(function (x) {
          return '<tr>' +
            '<td>' + $('<span>').text(x.producto).html() + '</td>' +
            '<td>' + (x.unidad ? $('<span>').text(x.unidad).html() : '-') + '</td>' +
            '<td class="text-right">' + x.cantidad + '</td>' +
            '<td class="text-right">' + fmt(x.precio_unitario) + '</td>' +
            '<td class="text-right font-weight-bold">' + fmt(x.subtotal) + '</td>' +
          '</tr>';
        }).join('');
        $('#detalleContenido').html(
          '<table class="table table-sm">' +
            '<thead><tr><th>Producto</th><th>Presentación</th><th class="text-right">Cant.</th>' +
            '<th class="text-right">Precio</th><th class="text-right">Subtotal</th></tr></thead>' +
            '<tbody>' + filas + '</tbody>' +
          '</table>'
        );
        $('#pedidoNumero').text('#' + idPedido);
        $('#pedidoOpciones').html(
          '<button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cerrar</button>' +
          '<button type="button" class="btn btn-sm btn-success ml-1" data-pagar="' + idPedido + '"><i class="fa fa-money"></i> Registrar pago</button>'
        );
        $('#modalPedido').modal('show');
      })
      .catch(function () { swal('Pedidos', 'Error al cargar detalle', 'error'); });
  }

  function formPago(idPedido) {
    swal({
      title: 'Registrar pago',
      text: 'Monto a registrar (Bs):',
      type: 'input',
      input: 'number',
      inputAttributes: { min: '1', step: '0.01', value: '0' },
      showCancelButton: true,
      confirmButtonText: 'Registrar',
      cancelButtonText: 'Cancelar',
      closeOnConfirm: false
    }, function (monto) {
      if (monto === false || !monto || Number(monto) <= 0) return swal('Pedidos', 'Monto inválido', 'error');
      var form = new FormData();
      form.append('csrf', csrf);
      form.append('id_pedido', idPedido);
      form.append('pago', '1');
      form.append('monto', monto);
      fetch(base_url + '/Pedidos/setPago', { method: 'POST', body: form })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          swal('Pedidos', d.msg, d.status ? 'success' : 'error');
          if (d.status) setTimeout(function () { cargar(); }, 1300);
        })
        .catch(function () { swal('Pedidos', 'Error de conexión', 'error'); });
    });
  }

  /* ------------------------- EVENTOS ------------------------- */

  $(function () {
    cargar();

    $('#btnMesAnt').on('click', function () { navegar(-1); });
    $('#btnMesSig').on('click', function () { navegar(1); });

    $(document).on('click', '.calendario-badge', function () {
      verDia($(this).attr('data-fecha'));
    });

    $(document).on('click', '[data-confirmar]', function () {
      var id = $(this).attr('data-confirmar');
      swal({
        title: 'Confirmar pedido',
        text: 'Se descontará el stock de los productos del pedido.',
        type: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, confirmar',
        cancelButtonText: 'Cancelar'
      }, function (ok) { if (ok) accion('confirmar', id); });
    });

    $(document).on('click', '[data-entregar]', function () {
      var id = $(this).attr('data-entregar');
      swal({
        title: 'Registrar entrega',
        text: 'Confirma la entrega del pedido.',
        type: 'info',
        showCancelButton: true,
        confirmButtonText: 'Sí, entregado',
        cancelButtonText: 'Cancelar'
      }, function (ok) { if (ok) accion('entregar', id); });
    });

    $(document).on('click', '[data-open]', function () { verPedido($(this).attr('data-open')); });
    $(document).on('click', '[data-pagar]', function () { formPago($(this).attr('data-pagar')); });
  });
})();