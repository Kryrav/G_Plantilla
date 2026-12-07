/* ========================================================================
 * functions_pedidos.js — Pedidos unificado
 * Registro/edición de pedidos + historial (ver, confirmar, editar, borrar,
 * cancelar). El stock se descuenta al CONFIRMAR, no al registrar.
 * El CATÁLOGO (búsqueda, filtros, tarjetas, stock) NO vive aquí: es el
 * componente compartido CatalogoHelper (functions_catalogo.js) + el partial
 * Views/Template/Partials/catalogo_productos.php.
 * ======================================================================== */
(function () {
  'use strict';

  var csrf = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

  var cart = {};            // id_producto -> {id,nombre,precio,unidad,cantidad}
  var editingId = 0;
  var catalogo = null;      // componente catálogo (CatalogoHelper.crear)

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

  function fmt(n) {
    return 'Bs ' + Number(n).toFixed(2);
  }

  function fmtFecha(f) {
    if (!f) return '-';
    var d = String(f);
    return d.slice(0, 16).replace('T', ' ');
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

  function unidadNombre(id) {
    if (!id) return null;
    var u = UNIDADES.filter(function (x) { return String(x.id) === String(id); })[0];
    return u ? (u.nombre || u.abreviatura || '') : null;
  }
  /* ------------------------- CARRO ------------------------- */

  // Callback del componente catálogo: ya validó el stock, aquí solo se arma el carrito.
  function agregarAlCarrito(id) {
    var p = catalogo.porId(id);
    if (!p) return;
    if (cart[id]) {
      cart[id].cantidad++;
    } else {
      cart[id] = { id: p.id_producto, nombre: p.nombre, precio: p.precio_venta, unidad: p.id_unidad_medida || 0, cantidad: 1 };
    }
    renderCart();
  }

  // La cantidad la valida el componente (fijarCantidad ajusta al stock disponible).
  function setQty(id, q) {
    if (!cart[id]) return;
    var qOk = catalogo.fijarCantidad(cart[id].id, q);
    if (qOk < 1) { delete cart[id]; } else { cart[id].cantidad = qOk; }
    renderCart();
  }


  function renderCart() {
    var ids = Object.keys(cart);
    $('#cartEmpty').toggle(ids.length === 0);
    var $c = $('#cartItems');
    $c.empty();
    var sub = 0, qtyTotal = 0;

    // El selector de presentación solo se dibuja si hay unidades de medida
    // cargadas. Si no las hay, la línea queda igual que en Ventas.
    var conUnidades = UNIDADES.length > 0;

    ids.forEach(function (id) {
      var x = cart[id];
      var line = x.precio * x.cantidad;
      sub += line;
      qtyTotal += x.cantidad;
      var $li = $('<li class="list-group-item px-0 py-2"></li>');

      var $opts = '';
      if (conUnidades) {
        UNIDADES.forEach(function (u) {
          $opts += '<option value="' + u.id + '"' + (String(x.unidad) === String(u.id) ? ' selected' : '') + '>' +
            $('<span>').text(u.nombre || u.abreviatura).html() + '</option>';
        });
      }

      var $botones =
        '<div class="d-flex align-items-center">' +
          '<button type="button" class="btn btn-sm btn-outline-secondary qty-btn" data-id="' + id + '" data-d="-1"><i class="fa fa-minus"></i></button>' +
          '<span class="px-2 font-weight-bold">' + x.cantidad + '</span>' +
          '<button type="button" class="btn btn-sm btn-outline-secondary qty-btn" data-id="' + id + '" data-d="1"><i class="fa fa-plus"></i></button>' +
          '<button type="button" class="btn btn-sm btn-outline-danger ml-1 qty-del" data-id="' + id + '" title="Quitar"><i class="fa fa-trash"></i></button>' +
        '</div>';

      $li.append(
        '<div class="d-flex justify-content-between">' +
          '<span class="font-weight-bold text-truncate pr-2">' + $('<span>').text(x.nombre).html() + '</span>' +
          '<span class="font-weight-bold">' + fmt(line) + '</span>' +
        '</div>' +
        '<div class="d-flex justify-content-between align-items-center mt-1">' +
          '<span class="text-muted small">' + fmt(x.precio) + ' c/u</span>' +
          (conUnidades
            ? '<select class="form-control form-control-sm col-5 unidad-item" data-id="' + id + '" title="Presentación">' + $opts + '</select>'
            : '') +
          $botones +
        '</div>'
      );
      $c.append($li);
    });
    $('#lblSubtotal').text(fmt(sub));
    $('#lblTotal').text(fmt(sub));
    $('#cartCount').text(qtyTotal + ' ' + (qtyTotal === 1 ? 'producto' : 'productos'));
    actualizarCambioPedido();

    // Refresca los "+" del catálogo (deshabilita los que ya llegaron al stock)
    if (catalogo) catalogo.refrescar();
  }

  function cartTotal() {
    var t = 0;
    Object.keys(cart).forEach(function (id) {
      var x = cart[id];
      t += x.precio * x.cantidad;
    });
    return t;
  }

  /* ------------------------- FECHA / HORA PROGRAMADA -------------------------
   * Zona horaria: Bolivia (America/La_Paz, UTC-4, misma que Cochabamba).
   * Un solo control:
   *  - Campo de fecha (calendario, hoy por defecto) = día de entrega.
   *  - Reloj en vivo con la hora actual de Bolivia.
   *  - "Entrega en": un único campo de horas/minutos (incrementable con +/−).
   *  - Entrega estimada calculada.
   *  Si el día elegido es HOY → se guarda fecha de hoy + hora (ahora + duración).
   *  Si el día elegido es FUTURO → se guarda ese día completo (sin hora).
   * ---------------------------------------------------------------------- */

  var TZ_BOLIVIA_MIN = 240; // America/La_Paz = UTC-04:00

  function boliviaNow() {
    var d = new Date();
    return new Date(d.getTime() - TZ_BOLIVIA_MIN * 60000);
  }

  function pad2(n) { return ('0' + n).slice(-2); }

  function ymd(d) {
    return d.getUTCFullYear() + '-' + pad2(d.getUTCMonth() + 1) + '-' + pad2(d.getUTCDate());
  }

  function hoyBolivia() {
    return ymd(boliviaNow());
  }

  function fmtDiaDDMM(d) {
    return pad2(d.getUTCDate()) + '/' + pad2(d.getUTCMonth() + 1) + '/' + d.getUTCFullYear();
  }

  /* ---------- Duración (único campo "Entrega en") ---------- */

  // Lee el campo de duración y devuelve minutos (acepta "2", "3", "2:30", "2,5").
  function duracionMinutos() {
    var v = String($('#durTexto').val()).trim();
    if (!v) return 0;
    if (v.indexOf(':') !== -1) {
      var p = v.split(':');
      return (parseInt(p[0], 10) || 0) * 60 + (parseInt(p[1], 10) || 0);
    }
    var n = parseFloat(v.replace(',', '.'));
    if (isNaN(n) || n < 0) return 0;
    return Math.round(n * 60);
  }

  function formatearDuracion(min) {
    if (min < 0) min = 0;
    return Math.floor(min / 60) + ':' + pad2(min % 60);
  }

  // Fecha/hora resultante = ahora (Bolivia) + duración
  function entregaCalculada() {
    var d = boliviaNow();
    d.setUTCMinutes(d.getUTCMinutes() + duracionMinutos());
    return d;
  }

  function actualizarRelojBolivia() {
    var now = boliviaNow();
    $('#horaActualCrono').text(pad2(now.getUTCHours()) + ':' + pad2(now.getUTCMinutes()));
    $('#hoyCrono').text(fmtDiaDDMM(now));
  }

  /* ---------- Cálculo unificado ---------- */

  function recalcularProgramacion() {
    actualizarRelojBolivia();

    var f = $('#fechaProgramada').val() || hoyBolivia();
    var hoy = hoyBolivia();
    var d = entregaCalculada();
    var entregaHora = pad2(d.getUTCHours()) + ':' + pad2(d.getUTCMinutes());

    if (f === hoy) {
      // Mismo día: guarda fecha y hora resultantes de la suma (puede cruzar medianoche)
      $('#fechaPedidoHidden').val(ymd(d));
      $('#horaProgramada').val(entregaHora + ':00');
      $('#cronoEntrega').text(fmtDiaDDMM(d) + ' ' + entregaHora);
    } else {
      // Día futuro elegido por el usuario → día completo
      $('#fechaPedidoHidden').val(f);
      $('#horaProgramada').val('');
      $('#cronoEntrega').text(fmtDDMMDeISO(f) + ' (día completo)');
    }
  }

  function fmtDDMMDeISO(iso) {
    var p = String(iso).split('-');
    return pad2(+p[2]) + '/' + pad2(+p[1]) + '/' + p[0];
  }

  function resetProgramacion() {
    $('#fechaProgramada').val(hoyBolivia());
    $('#durTexto').val('1:00');
    $('#fechaPedidoHidden').val('');
    $('#horaProgramada').val('');
    recalcularProgramacion();
  }

  // Al editar un pedido existente
  function aplicarProgramacionExistente(fechaISO, hora) {
    var f = fechaISO ? String(fechaISO).slice(0, 10) : hoyBolivia();
    $('#fechaProgramada').val(f);

    if (f === hoyBolivia()) {
      // Días completos: recalcular desde su hora (si ya pasó, 1:00 por defecto)
      var hms = String(hora || '').split(':');
      var ph = parseInt(hms[0], 10) || 0;
      var pm = parseInt(hms[1], 10) || 0;
      var now = boliviaNow();
      var delta = (ph * 60 + pm) - (now.getUTCHours() * 60 + now.getUTCMinutes());
      $('#durTexto').val(formatearDuracion(delta > 10 ? delta : 60));
    } else {
      $('#durTexto').val('0');
    }
    recalcularProgramacion();
  }

  function validarProgramacion() {
    var f = $('#fechaProgramada').val();
    if (!f) { swal('Pedidos', 'Seleccione el día de entrega', 'warning'); return false; }
    if (f < hoyBolivia()) { swal('Pedidos', 'La fecha programada ya pasó', 'warning'); return false; }
    if (f === hoyBolivia() && duracionMinutos() <= 0) {
      swal('Pedidos', 'Indique las horas/minutos para la entrega', 'warning');
      return false;
    }
    return true;
  }

  function getProgramacion() {
    recalcularProgramacion();
    return {
      fecha: $('#fechaPedidoHidden').val(),
      hora: $('#horaProgramada').val()
    };
  }

  /* ------------------------- PAGO / CAMBIO DEL CLIENTE ------------------------- */

  var cobroAbono = null; // helper Recibido/Cambio (CobroHelper.crear)

  function actualizarCambioPedido() {
    var conAbono = $('#selPago').val() !== '0';
    $('#bloqueAbono').toggleClass('d-none', !conAbono);
    if (!cobroAbono) {
      cobroAbono = CobroHelper.crear({
        recibidoSel: '#recibidoAbono',
        cambioSel: '#lblCambioPedido',
        getBase: cartTotal,
        esEfectivo: function () { return $('#selPago').val() === '0' || $('#selPago option:selected').attr('data-efectivo') === '1'; }
      });
    }
    cobroAbono.recalcular();
  }

  /* ------------------------- GUARDAR (registrar / actualizar) ------------------------- */

  function buildPayload() {
    var items = [], unidades = [];
    Object.keys(cart).forEach(function (id) {
      var x = cart[id];
      items.push({ id_producto: x.id, cantidad: x.cantidad, precio: x.precio });
      unidades.push(x.unidad || 0);
    });
    $('#pedidoItems').val(JSON.stringify(items));
    $('#pedidoUnidades').val(JSON.stringify(unidades));
    // El abono cubre el TOTAL del pedido (si hay método de pago). Sin método -> sin abono.
    $('#montoPedidoHidden').val(($('#selPago').val() !== '0') ? cartTotal().toFixed(2) : '0');
  }

  var guardandoPedido = false;
  function guardar() {
    if (guardandoPedido) return;
    buildPayload();
    getProgramacion(); // sincroniza fecha/hora ocultas según el modo activo
    if (!$('#selCliente').val()) { swal('Pedidos', 'Seleccione el cliente', 'warning'); return; }
    if (!validarProgramacion()) return;
    if ($('#selPago').val() !== '0') {
      var total = cartTotal();
      if (total <= 0) { swal('Pedidos', 'Agregue al menos un producto para registrar el pago', 'warning'); return; }
      if (cobroAbono && !cobroAbono.valido()) { $('#recibidoAbono')[0].reportValidity(); return; }
      var rec = Number($('#recibidoAbono').val()) || 0;
      if (rec < total - 0.001) {
        swal('Pedidos', 'El monto recibido (Bs ' + rec.toFixed(2) + ') es menor que el total (Bs ' + total.toFixed(2) + ')', 'warning');
        return;
      }
    }

    guardandoPedido=true;
    var btn = $('#btnRegistrar');
    var txt = btn.html();
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');

    var url = editingId > 0 ? base_url + '/Pedidos/updatePedido' : base_url + '/Pedidos/setPedido';
    var form = document.getElementById('pedidoForm');
    (editingId > 0 ? fetch(url, { method:'POST',body:new FormData(form) }).then(function(r){return r.json();}) : OperacionUI.enviar('pedido','/Pedidos/setPedido',new FormData(form)))
      .then(function (d) {
        if (!d.status) { guardandoPedido=false; btn.prop('disabled',false).html(txt); }
        if (d.status) {
          swal('Pedidos', d.msg, 'success');
          setTimeout(function () {
            $('#modalPedidoForm').modal('hide');
            varTabla().ajax.reload();
          }, 1200);
        } else {
          swal('Pedidos', d.msg, 'error');
        }
      })
      .catch(function (e) { guardandoPedido=false; btn.prop('disabled', false).html(txt); swal('Pedidos', e.message || 'Sin confirmación; recargue para consultar.', 'error'); });
  }

  /* ------------------------- MODO EDICIÓN ------------------------- */

  function abrirModal() {
    guardandoPedido=false; $('#btnRegistrar').prop('disabled',false);
    $('#formTitulo').html('<i class="fa fa-file-invoice"></i> Nuevo pedido');
    $('#btnRegistrar').html('<i class="fa fa-check-circle"></i> REGISTRAR PEDIDO');
    $('#btnCancelarEdicion').addClass('d-none');
    resetProgramacion();
    $('#modalPedidoForm').modal('show');
    setTimeout(function () { $('#buscarPedido').focus(); }, 400);
  }

  function salirEdicion() {
    editingId = 0;
    cart = {};
    $('#idPedido').val(0);
    $('#selCliente').val('').selectpicker('refresh');
    $('#observaciones').val('');
    $('#recibidoAbono').val('');
    $('#selPago').val('0');
    resetProgramacion();
    actualizarCambioPedido();
    $('#formTitulo').html('<i class="fa fa-file-invoice"></i> Nuevo pedido');
    $('#btnRegistrar').html('<i class="fa fa-check-circle"></i> REGISTRAR PEDIDO');
    $('#btnCancelarEdicion').addClass('d-none');
    renderCart();
  }

  function limpiarFormulario() {
    editingId = 0;
    cart = {};
    $('#idPedido').val(0);
    $('#selCliente').val('').selectpicker('refresh');
    $('#observaciones').val('');
    $('#recibidoAbono').val('');
    $('#selPago').val('0');
    resetProgramacion();
    actualizarCambioPedido();
    renderCart();
  }

  function entrarEdicion(idPedido) {
    guardandoPedido=false; $('#btnRegistrar').prop('disabled',false);
    Promise.all([
      fetch(base_url + '/Pedidos/getPedido?id_pedido=' + idPedido, { headers: { 'Accept': 'application/json' } }),
      fetch(base_url + '/Pedidos/getDetalle?id_pedido=' + idPedido, { headers: { 'Accept': 'application/json' } })
    ])
      .then(function (rs) { return Promise.all(rs.map(function (r) { return r.json(); })); })
      .then(function (arr) {
        var p = (arr[0] && arr[0].status && arr[0].data) ? arr[0].data : null;
        var det = (arr[1] && arr[1].status && Array.isArray(arr[1].data)) ? arr[1].data : null;
        if (!p || !det) { swal('Pedidos', 'No se pudo cargar el pedido', 'error'); return; }
        if (p.estado !== 'pendiente' && p.estado !== 'confirmado') {
          swal('Pedidos', 'Solo se pueden editar pedidos pendientes o confirmados', 'warning');
          return;
        }

        limpiarFormulario();
        editingId = idPedido;
        $('#idPedido').val(idPedido);
        $('#selCliente').val(p.id_cliente).selectpicker('refresh');
        $('#observaciones').val(p.observaciones || '');
        aplicarProgramacionExistente(p.fecha_programada, p.hora_programada);

        det.forEach(function (x) {
          cart[x.id_producto] = {
            id: x.id_producto,
            nombre: x.producto,
            precio: Number(x.precio_unitario),
            unidad: x.id_unidad_medida || 0,
            cantidad: Number(x.cantidad)
          };
        });

        $('#formTitulo').html('<i class="fa fa-pencil"></i> Editando pedido ' + p.numero_pedido);
        $('#btnRegistrar').html('<i class="fa fa-save"></i> ACTUALIZAR PEDIDO');
        $('#btnCancelarEdicion').removeClass('d-none');
        $('#modalPedidoForm').modal('show');
        renderCart();
      })
      .catch(function () { swal('Pedidos', 'Error de conexión', 'error'); });
  }

  /* ------------------------- HISTORIAL ------------------------- */

  function acciones(id, e) {
    var ver = '<button type="button" class="btn btn-sm btn-outline-secondary" data-open="' + id + '" title="Ver detalle"><i class="fa fa-eye"></i></button>';
    var conf = e === 'pendiente'
      ? '<button type="button" class="btn btn-sm btn-outline-primary" data-confirmar="' + id + '" title="Confirmar (descuenta stock)"><i class="fa fa-check"></i></button>'
      : '';
    var edit = (e === 'pendiente' || e === 'confirmado')
      ? '<button type="button" class="btn btn-sm btn-outline-info" data-editar="' + id + '" title="Editar pedido"><i class="fa fa-pencil"></i></button>'
      : '';
    var canc = (e === 'pendiente' || e === 'confirmado')
      ? '<button type="button" class="btn btn-sm btn-outline-danger" data-cancelar="' + id + '" title="Cancelar"><i class="fa fa-times"></i></button>'
      : '';
    var del = e !== 'cancelado'
      ? '<button type="button" class="btn btn-sm btn-outline-danger" data-borrar="' + id + '" title="Borrar"><i class="fa fa-trash"></i></button>'
      : '';
    return '<div class="btn-group btn-group-sm">' + ver + conf + edit + canc + del + '</div>';
  }

  var tabla = null;
  function varTabla() {
    if (tabla) return tabla;
    tabla = $('#tablePedidos').DataTable({
      ajax: { url: base_url + '/Pedidos/getPedidos', dataSrc: '' },
      columns: [
        { data: 'numero_pedido' },
        { data: 'fecha_pedido', render: fmtFecha },
        {
          data: null,
          render: function (d) { return (d.fecha_programada || '-') + (d.hora_programada ? ' ' + d.hora_programada : ''); }
        },
        { data: 'cliente', render: function (d) { return $('<span>').text(d || '').html(); } },
        { data: 'total', render: fmt },
        {
          data: null,
          render: function (d) {
            var total = Number(d.total) || 0;
            var pagado = Number(d.pagado) || 0;
            return pagado >= total
              ? '<span class="badge badge-success">Pagado</span>'
              : '<span class="badge badge-secondary">Pagado ' + fmt(pagado) + '</span>';
          }
        },
        {
          data: null,
          render: function (d) {
            var cambio = Number(d.cambio) || 0;
            return cambio > 0
              ? '<span class="badge badge-warning">Con cambio: Bs ' + fmt(cambio) + '</span>'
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
    return tabla;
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
        return fetch(base_url + '/Pedidos/getPagosPedido?id_pedido=' + idPedido, { headers: { 'Accept': 'application/json' } });
      })
      .then(function (r) { return r.json(); })
      .then(function (p) {
        var xs = p.data || [];
        if (xs.length) {
          var filas = xs.map(function (x) {
            return '<tr>' +
              '<td>' + $('<span>').text(x.forma_pago || 'Pago').html() + '</td>' +
              '<td class="text-right">' + fmt(x.monto) + '</td>' +
              '<td class="text-right">' + fmt(Number(x.cambio) || 0) + '</td>' +
              '<td>' + fmtFecha(x.fecha) + '</td>' +
              '<td>' + (x.estado === 'pagado' ? '<span class="badge badge-success">Pagado</span>' : $('<span>').text(x.estado).html()) + '</td>' +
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

  function confirmar(idPedido) {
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
      form.append('id_pedido', idPedido);
      fetch(base_url + '/Pedidos/confirmar', { method: 'POST', body: form })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          swal('Pedidos', d.msg, d.status ? 'success' : 'error');
          if (d.status) setTimeout(function () { varTabla().ajax.reload(); }, 1300);
        })
        .catch(function () { swal('Pedidos', 'Error de conexión', 'error'); });
    });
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

  function borrar(idPedido) {
    swal({
      title: 'Borrar pedido',
      text: 'El pedido se eliminará definitivamente del historial. Si tenía stock descontado, se repondrá.',
      type: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, borrar',
      cancelButtonText: 'No',
      confirmButtonColor: '#dc3545'
    }, function (ok) {
      if (!ok) return;
      var form = new FormData();
      form.append('csrf', csrf);
      form.append('id_pedido', idPedido);
      fetch(base_url + '/Pedidos/deletePedido', { method: 'POST', body: form })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          swal('Pedidos', d.msg, d.status ? 'success' : 'error');
          if (d.status) setTimeout(function () { varTabla().ajax.reload(); }, 1300);
        })
        .catch(function () { swal('Pedidos', 'Error de conexión', 'error'); });
    });
  }

  /* ------------------------- EVENTOS ------------------------- */

  $(function () {
    catalogo = CatalogoHelper.crear({
      productos: PRODUCTOS,
      buscarSel: '#buscarPedido',
      mostrarUnidad: true,
      cargarDesde: '/Pedidos/getProductos',
      cargarUnidadesDesde: '/Pedidos/getUnidades',
      getCantidad: function (id) { return cart[id] ? cart[id].cantidad : 0; },
      onAgregar: agregarAlCarrito,
      avisa: function (msg) { swal('Pedidos', msg, 'warning'); },
      onRecargado: function (r) {
        PRODUCTOS = r.productos;
        if (r.unidades) UNIDADES = r.unidades;
        // Si el stock del servidor bajó por debajo de lo que ya está en el
        // carrito, se recorta la línea para no dejar nada por encima del stock.
        Object.keys(cart).forEach(function (id) {
          var p = catalogo.porId(id);
          var nueva = p ? catalogo.fijarCantidad(id, cart[id].cantidad) : 0;
          if (nueva < 1) {
            delete cart[id];
          } else {
            cart[id].cantidad = nueva;
            cart[id].precio = p.precio_venta;
          }
        });
        renderCart();
      }
    });
    renderCart();
    varTabla();

    $('#btnNuevoPedido').on('click', function () {
      limpiarFormulario();
      abrirModal();
    });

    $('#fechaProgramada').on('change', function () {
      recalcularProgramacion();
    });

    $('#durTexto').on('input', function () {
      var min = duracionMinutos();
      $('#durTexto').val(formatearDuracion(min));
      recalcularProgramacion();
    });

    $(document).on('click', '[data-dur]', function () {
      var min = duracionMinutos() + (parseInt($(this).attr('data-dur'), 10) || 0);
      $('#durTexto').val(formatearDuracion(min));
      recalcularProgramacion();
    });

    $('#recibidoAbono').on('input', actualizarCambioPedido);
    $('#selPago').on('change', actualizarCambioPedido);

    setInterval(actualizarRelojBolivia, 30000);

    $('#modalPedidoForm').on('hidden.bs.modal', function () {
      limpiarFormulario();
    });

    $(document).on('click', '.qty-btn[data-d="1"]', function () {
      setQty($(this).attr('data-id'), cart[$(this).attr('data-id')].cantidad + 1);
    });

    $(document).on('click', '.qty-btn[data-d="-1"]', function () {
      setQty($(this).attr('data-id'), cart[$(this).attr('data-id')].cantidad - 1);
    });

    $(document).on('change', '.unidad-item', function () {
      var id = $(this).attr('data-id');
      if (cart[id]) cart[id].unidad = parseInt($(this).val(), 10) || 0;
    });

    $(document).on('click', '.qty-del', function () {
      delete cart[$(this).attr('data-id')];
      renderCart();
    });

    $('#btnVaciar').on('click', function () {
      if (!Object.keys(cart).length) return;
      swal({
        title: 'Vaciar pedido',
        text: 'Se eliminarán todos los productos del pedido actual.',
        type: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, vaciar',
        cancelButtonText: 'Cancelar'
      }, function (ok) {
        if (ok) { cart = {}; renderCart(); }
      });
    });

    $('#pedidoForm').on('submit', function (e) {
      e.preventDefault();
      if (!Object.keys(cart).length) { swal('Pedidos', 'Agregue al menos un producto', 'warning'); return; }
      guardar();
    });

    /* --- historial: acciones --- */
    $(document).on('click', '#tablePedidos [data-open]', function () {
      verPedido($(this).attr('data-open'));
    });

    $(document).on('click', '#tablePedidos [data-confirmar]', function () {
      confirmar($(this).attr('data-confirmar'));
    });

    $(document).on('click', '#tablePedidos [data-cancelar]', function () {
      cancelar($(this).attr('data-cancelar'));
    });

    $(document).on('click', '#tablePedidos [data-editar]', function () {
      entrarEdicion($(this).attr('data-editar'));
    });

    $(document).on('click', '#tablePedidos [data-borrar]', function () {
      borrar($(this).attr('data-borrar'));
    });

    $('#btnCancelarEdicion').on('click', function () {
      swal({
        title: 'Cancelar edición',
        text: 'Se descartarán los cambios en el pedido.',
        type: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, descartar',
        cancelButtonText: 'No'
      }, function (ok) {
        if (ok) salirEdicion();
      });
    });
  });

  /* ------------------------- NUEVO CLIENTE ------------------------- */
  $('#formNuevoCliente').on('submit', function (e) {
    e.preventDefault();
    var $f = $(this);
    var nombre = $('#nuevoNombre').val().trim();
    var doc = $('#nuevoDoc').val().trim();
    var email = $('#nuevoEmail').val().trim();
    $f.find('.has-error').removeClass('has-error');
    $f.find('.invalid-feedback').remove();
    var err = false;
    [[$('#nuevoNombre'), !nombre, 'El nombre es obligatorio'],
     [$('#nuevoDoc'), !doc, 'El documento es obligatorio'],
     [$('#nuevoEmail'), !!email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email), 'Email no válido']]
      .forEach(function (e2) {
        if (e2[1]) {
          e2[0].closest('.form-group').addClass('has-error');
          $('<div class="invalid-feedback d-block text-danger">' + e2[2] + '</div>').appendTo(e2[0].closest('.form-group'));
          err = true;
        }
      });
    if (err) return;
    var btn = $f.find('button[type="submit"]');
    var txt = btn.html();
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');
    fetch(base_url + '/Clientes/setCliente', { method: 'POST', headers: { 'Accept': 'application/json' }, body: new FormData($f[0]) })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        btn.prop('disabled', false).html(txt);
        if (!d.status) { swal('Clientes', d.msg || 'No fue posible guardar', 'error'); return; }
        $('#modalNuevoCliente').modal('hide');
        swal('Clientes', 'Cliente creado correctamente.', 'success');
        refrescarClientes(d.id);
      })
      .catch(function () { btn.prop('disabled', false).html(txt); swal('Clientes', 'Error de conexión', 'error'); });
  });

  $('#modalNuevoCliente').on('hidden.bs.modal', function () {
    $('#formNuevoCliente')[0].reset();
  });

  function refrescarClientes(selId) {
    fetch(base_url + '/Pedidos/getClientes', { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.status || !Array.isArray(d.data)) return;
        var $sel = $('#selCliente');
        $sel.empty().append('<option value="">Seleccione el cliente</option>');
        d.data.forEach(function (c) {
          var label = (c.nombre || '') + ' ' + (c.apellido || '');
          var $o = $('<option></option>').attr('value', c.id_cliente).text(label.trim());
          if (selId && String(c.id_cliente) === String(selId)) $o.attr('selected', 'selected');
          $sel.append($o);
        });
        if ($sel.data('selectpicker')) {
          $sel.selectpicker('refresh');
          $sel.parent().find('.bs-searchbox input').val('');
        }
      })
      .catch(function () {});
  }
})();