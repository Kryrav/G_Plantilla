/* ========================================================================
 * functions_ventas.js — Nueva venta (ticket de cobro)
 * El CATÁLOGO (búsqueda, filtros, tarjetas, stock) NO vive aquí: es el
 * componente compartido CatalogoHelper (functions_catalogo.js) + el partial
 * Views/Template/Partials/catalogo_productos.php.
 * Usa solo PRODUCTOS inyectado desde la vista y los endpoints
 * existentes: Ventas/setVenta (guardar) y Caja/abrir dentro del módulo Caja.
 * ======================================================================== */
(function () {
  'use strict';

  var cart = {};            // id_producto -> {id,nombre,precio,stock,cantidad}
  var totalActual = 0;      // total del ticket (base para calcular cambio)
  var cobro = null;         // helper Recibido/Cambio (CobroHelper.crear)
  var catalogo = null;      // componente catálogo (CatalogoHelper.crear)

  function fmt(n) {
    return 'Bs ' + Number(n).toFixed(2);
  }

  /* ------------------------- CARRO ------------------------- */

  // Callback del componente catálogo: ya validó el stock, aquí solo se arma el carrito.
  function agregarAlCarrito(id) {
    var p = catalogo.porId(id);
    if (!p) return;
    if (cart[id]) {
      cart[id].cantidad++;
    } else {
      cart[id] = { id: p.id_producto, nombre: p.nombre, precio: p.precio_venta, stock: p.stock | 0, cantidad: 1 };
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
    ids.forEach(function (id) {
      var x = cart[id];
      var line = x.precio * x.cantidad;
      sub += line;
      qtyTotal += x.cantidad;

      var $li = $('<li class="list-group-item px-0 py-2"></li>');
      $li.append(
        '<div class="d-flex justify-content-between">' +
          '<span class="font-weight-bold text-truncate pr-2">' + $('<span>').text(x.nombre).html() + '</span>' +
          '<span class="font-weight-bold">' + fmt(line) + '</span>' +
        '</div>' +
        '<div class="d-flex justify-content-between align-items-center mt-1">' +
          '<span class="text-muted small">' + fmt(x.precio) + ' c/u</span>' +
          '<div class="d-flex align-items-center">' +
            '<button type="button" class="btn btn-sm btn-outline-secondary qty-btn" data-id="' + id + '" data-d="-1"><i class="fa fa-minus"></i></button>' +
            '<span class="px-2 font-weight-bold">' + x.cantidad + '</span>' +
            '<button type="button" class="btn btn-sm btn-outline-secondary qty-btn" data-id="' + id + '" data-d="1"><i class="fa fa-plus"></i></button>' +
            '<button type="button" class="btn btn-sm btn-outline-danger ml-1 qty-del" data-id="' + id + '" title="Quitar"><i class="fa fa-trash"></i></button>' +
          '</div>' +
        '</div>'
      );
      $c.append($li);
    });

    totalActual = sub;
    $('#lblSubtotal').text(fmt(sub));
    $('#lblTotal').text(fmt(sub));
    $('#cartCount').text(qtyTotal + ' ' + (qtyTotal === 1 ? 'producto' : 'productos'));

    // El Recibido lo escribe el usuario (sin rellenado automático)
    if (cobro) cobro.recalcular();

    // Refresca los "+" del catálogo (deshabilita los queYa llegaron al stock)
    if (catalogo) catalogo.refrescar();
  }

  /* ------------------------- COBRAR ------------------------- */

  var cobrando = false;
  function cobrar() {
    if (cobrando) return;
    if (!document.getElementById('ventaForm').reportValidity()) return;
    var items = Object.keys(cart).map(function (id) {
      var x = cart[id];
      return { id_producto: x.id, cantidad: x.cantidad, precio: x.precio };
    });
    if (!items.length) { swal('Ventas', 'Agregue al menos un producto', 'warning'); return; }
    if (cobro && !cobro.valido()) { $('#montoRecibido')[0].reportValidity(); return; }
    var rec = Number($('#montoRecibido').val()) || 0;
    if (rec < totalActual - 0.001) {
      swal('Ventas', 'El monto recibido (Bs ' + Number(rec).toFixed(2) + ') es menor que el total (Bs ' + totalActual.toFixed(2) + ')', 'warning');
      return;
    }
    $('#ventaItems').val(JSON.stringify(items));

    var form = document.getElementById('ventaForm');
    cobrando = true; $('#btnCobrar').prop('disabled', true);
    OperacionUI.enviar('venta', '/Ventas/setVenta', new FormData(form))
      .then(function (d) {
        swal('Ventas', d.msg, d.status ? 'success' : 'error');
        if (d.status) { setTimeout(function () { window.location.reload(); }, 1500); }
        else { cobrando=false; $('#btnCobrar').prop('disabled',false); }
      })
      .catch(function (e) { cobrando=false; $('#btnCobrar').prop('disabled',false); swal('Ventas', e.message || 'Sin confirmación: reintente el mismo cobro o recargue para consultar.', 'error'); });
  }

  /* ------------------------- EVENTOS ------------------------- */

  $(function () {
    cobro = CobroHelper.crear({
      recibidoSel: '#montoRecibido',
      cambioSel: '#lblCambio',
      getBase: function () { return totalActual; },
      esEfectivo: function () { return $('#selPago option:selected').attr('data-efectivo') === '1'; }
    });

    catalogo = CatalogoHelper.crear({
      productos: PRODUCTOS,
      buscarSel: '#buscarVenta',
      cargarDesde: '/Ventas/getProductos',
      getCantidad: function (id) { return cart[id] ? cart[id].cantidad : 0; },
      onAgregar: agregarAlCarrito,
      avisa: function (msg) { swal('Ventas', msg, 'warning'); },
      onRecargado: function (r) {
        PRODUCTOS = r.productos;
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

    $('#selPago').on('change', function () { if (cobro) cobro.recalcular(); });
    renderCart();

    $('#montoRecibido').on('keydown', function (e) {
      // Enter en "recibido" cobra directamente
      if (e.key === 'Enter') { e.preventDefault(); cobrar(); }
    });

    $(document).on('click', '.qty-btn[data-d="1"]', function () {
      setQty($(this).attr('data-id'), cart[$(this).attr('data-id')].cantidad + 1);
    });

    $(document).on('click', '.qty-btn[data-d="-1"]', function () {
      setQty($(this).attr('data-id'), cart[$(this).attr('data-id')].cantidad - 1);
    });

    $(document).on('click', '.qty-del', function () {
      delete cart[$(this).attr('data-id')];
      renderCart();
    });

    $('#btnCancelar').on('click', function () {
      if (!Object.keys(cart).length) return;
      swal({
        title: 'Vaciar ticket',
        text: 'Se eliminarán todos los productos del ticket actual.',
        type: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, vaciar',
        cancelButtonText: 'Cancelar'
      }, function (ok) {
        if (ok) { cart = {}; renderCart(); }
      });
    });

    $('#ventaForm').on('submit', function (e) {
      e.preventDefault();
      cobrar();
    });
  });

  /* =================================================================
   * NUEVO CLIENTE — modal #modalNuevoCliente → Clientes/setCliente
   * Tras crear, re-carga la lista de clientes y selecciona el nuevo.
   * ================================================================= */
  $('#modalNuevoCliente').on('hidden.bs.modal', function () {
    $('#formNuevoCliente')[0].reset();
    $(this).find('.has-error').removeClass('has-error');
  });

  $('#selCliente').on('change', function () {
    $("#btnNuevoCliente").toggle(this.value === '');
  });

  if ($('#selCliente').val() === '') $('#btnNuevoCliente').show();

  $('#formNuevoCliente').on('submit', function (e) {
    e.preventDefault();
    var $f = $(this);
    var btn = $f.find('button[type="submit"]');

    function cleanErrors() {
      $f.find('.has-error').removeClass('has-error');
      $f.find('.invalid-feedback').remove();
    }

    function markErr($el, msg) {
      var $wrap = $el.closest('.form-group');
      $wrap.addClass('has-error');
      $wrap.find('.invalid-feedback').remove();
      $('<div class="invalid-feedback d-block text-danger">' + $('<span>').text(msg).html() + '</div>')
        .appendTo($wrap);
    }

    var ok = true;
    var nombre = $('#nuevoNombre').val().trim();
    var doc = $('#nuevoDoc').val().trim();
    var tel = $('#nuevoTel').val().trim();
    var email = $('#nuevoEmail').val().trim();

    cleanErrors();
    if (!nombre) { markErr($('#nuevoNombre'), 'El nombre es obligatorio'); ok = false; }
    if (!doc) { markErr($('#nuevoDoc'), 'El documento es obligatorio'); ok = false; }
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { markErr($('#nuevoEmail'), 'Email no válido'); ok = false; }
    if (!ok) return;

    var btnTxt = btn.html();
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');

    fetch(base_url + '/Clientes/setCliente', {
      method: 'POST',
      headers: { 'Accept': 'application/json' },
      body: new FormData($f[0])
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        btn.prop('disabled', false).html(btnTxt);
        if (!d.status) { swal('Clientes', d.msg || 'No fue posible guardar', 'error'); return; }
        $('#modalNuevoCliente').modal('hide');
        swal('Clientes', 'Cliente creado correctamente.', 'success');
        refrescarClientes(d.id);
      })
      .catch(function () { btn.prop('disabled', false).html(btnTxt); swal('Clientes', 'Error de conexión', 'error'); });
  });

  function refrescarClientes(selId) {
    fetch(base_url + '/Ventas/getClientes', { headers: { 'Accept': 'application/json' } })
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
        $("#btnNuevoCliente").show();
      })
      .catch(function () {});
  }
})();