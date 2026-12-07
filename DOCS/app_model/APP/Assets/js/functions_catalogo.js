/* ========================================================================
 * functions_catalogo.js — COMPONENTE CATÁLOGO DE PRODUCTOS
 * Compartido por Ventas y Pedidos.
 *
 * HTML que este componente controla (partial catalogo_productos.php):
 *   #<buscarSel>         input de búsqueda
 *   #filtrosCategorias   chips de categoría
 *   #productGrid         tarjetas de producto con botón "+"
 *
 * REGLAS que viven aquí (idénticas en ambos módulos):
 *   - filtrar por nombre y por categoría
 *   - badge de stock (Agotado / N disp.)
 *   - el "+" se deshabilita si el producto está agotado O si el carrito ya
 *     tiene tanto como el stock disponible
 *   - Enter en el buscador agrega el primer producto visible
 *
 * Lo que NO hace (eso es de cada módulo): armar el carrito, cobrar, guardar.
 * Eso se resuelve con los callbacks que recibe la página.
 *
 * USO:
 *   catalogo = CatalogoHelper.crear({
 *     productos:     PRODUCTOS,          // array de la vista
 *     buscarSel:     '#buscarVenta',     // opcional
 *     mostrarUnidad: true,               // muestra la unidad en la tarjeta
 *     getCantidad:   function (id) { return cart[id] ? cart[id].cantidad : 0; },
 *     onAgregar:     function (id) { agregarAlCarrito(id); },
 *     avisa:         function (msg) { swal('Ventas', msg, 'warning'); }
 *   });
 *
 * API devuelta:
 *   refrescar()            repinta el grid (llamar tras cada cambio del carrito)
 *   agregar(id)            agrega validando stock
 *   fijarCantidad(id, q)   valida/ajusta la cantidad contra el stock (0 = quitar)
 *   porId(id) / stockDe(p) consultas
 * ======================================================================== */
var CatalogoHelper = (function () {
  'use strict';

  function esc(s) {
    return $('<span>').text(s == null ? '' : s).html();
  }

  function fmtBs(n) {
    return 'Bs ' + (Number(n) || 0).toFixed(2);
  }

  function crear(opts) {
    opts = opts || {};

    var productos = opts.productos || [];
    var $buscar = $(opts.buscarSel || '#buscarCatalogo');
    var $chips = $(opts.chipsSel || '#filtrosCategorias');
    var $grid = $(opts.gridSel || '#productGrid');
    var mostrarUnidad = opts.mostrarUnidad === true;
    var getCantidad = typeof opts.getCantidad === 'function' ? opts.getCantidad : function () { return 0; };
    var onAgregar = typeof opts.onAgregar === 'function' ? opts.onAgregar : function () {};
    var avisa = typeof opts.avisa === 'function' ? opts.avisa : function () {};
    var fuenteCatalogo = opts.cargarDesde || '';
    var fuenteUnidades = opts.cargarUnidadesDesde || '';
    var onRecargado = typeof opts.onRecargado === 'function' ? opts.onRecargado : function () {};

    var filtroTexto = '';
    var filtroCat = 'todos';   // 'todos' | id de categoría | 'sin'

    /* ------------------------- consultas ------------------------- */

    function keyCat(p) {
      return p.id_categoria == null ? 'sin' : String(p.id_categoria);
    }

    function stockDe(p) {
      return p.stock | 0;
    }

    function porId(id) {
      return productos.filter(function (x) {
        return String(x.id_producto) === String(id);
      })[0] || null;
    }

    function enCarrito(p) {
      return getCantidad(p.id_producto) | 0;
    }

    function visibles() {
      var t = filtroTexto.trim().toLowerCase();
      return productos.filter(function (p) {
        var okT = !t || (p.nombre || '').toLowerCase().indexOf(t) !== -1;
        var okC = filtroCat === 'todos' || keyCat(p) === filtroCat;
        return okT && okC;
      });
    }

    /* ------------------------- pintado ------------------------- */

    function badgeStock(p) {
      var s = stockDe(p);
      if (s <= 0) return '<span class="badge badge-danger">Agotado</span>';
      if (s <= 5) return '<span class="badge badge-warning">' + s + ' disp.</span>';
      return '<span class="badge badge-success">' + s + ' disp.</span>';
    }

    function pintarGrid() {
      var vis = visibles();
      $grid.empty();

      if (!vis.length) {
        $grid.html('<div class="col-12 text-center text-muted py-4">Sin productos para mostrar.</div>');
        return;
      }

      vis.forEach(function (p) {
        var s = stockDe(p);
        var agotado = s <= 0;
        var alMaximo = !agotado && enCarrito(p) >= s;
        var bloqueado = agotado || alMaximo;
        var extra = (mostrarUnidad && p.unidad) ? ' &middot; ' + esc(p.unidad) : '';

        var $card = $('<div class="card h-100 position-relative"></div>');
        $card.append(
          '<div class="card-body p-2">' +
            '<div class="d-flex justify-content-between align-items-start">' +
              '<h6 class="card-title mb-0 pr-1" title="' + esc(p.nombre) + '">' +
                esc(p.nombre) +
              '</h6>' +
              badgeStock(p) +
            '</div>' +
            '<div class="d-flex justify-content-between align-items-center mt-2">' +
              '<div>' +
                '<div class="font-weight-bold" style="font-size:1.1rem">' + fmtBs(p.precio_venta) + '</div>' +
                '<small class="text-muted">' + esc(p.categoria || 'Sin categoría') + extra + '</small>' +
              '</div>' +
              '<button type="button" class="btn btn-primary btn-sm btn-add" data-id="' + p.id_producto + '"' +
                (bloqueado ? ' disabled' : '') + '><i class="fa fa-plus"></i></button>' +
            '</div>' +
          '</div>'
        );

        if (bloqueado) $card.addClass('opacity-50');
        $grid.append($('<div class="col-md-6 col-xl-4 mb-2"></div>').append($card));
      });
    }

    function pintarActivo() {
      $chips.find('.chip-cat').each(function () {
        var on = ($(this).attr('data-cat') === filtroCat);
        $(this).toggleClass('btn-primary text-white', on).toggleClass('btn-light border', !on);
      });
    }

    function pintarChips() {
      var cats = {};
      var nombreCat = {};
      productos.forEach(function (p) {
        var key = keyCat(p);
        cats[key] = (cats[key] || 0) + 1;
        nombreCat[key] = p.categoria || 'Sin categoría';
      });

      $chips.empty();
      $('<button type="button" class="btn btn-sm mr-1 mb-1 chip-cat"></button>')
        .attr('data-cat', 'todos')
        .text('Todos (' + productos.length + ')')
        .appendTo($chips);

      Object.keys(cats).sort().forEach(function (key) {
        $('<button type="button" class="btn btn-sm btn-light border mr-1 mb-1 chip-cat"></button>')
          .attr('data-cat', key)
          .text(esc(nombreCat[key]) + ' (' + cats[key] + ')')
          .appendTo($chips);
      });

      pintarActivo();
    }

    /* ------------------------- reglas de stock ------------------------- */

    // Agrega al carrito (callback de la página) validando el stock.
    function agregar(id) {
      var p = porId(id);
      if (!p) return false;

      var s = stockDe(p);
      if (s <= 0) {
        avisa('Producto agotado');
        return false;
      }
      if (enCarrito(p) >= s) {
        avisa('Stock disponible: ' + s + ' unidades de ' + p.nombre);
        return false;
      }

      onAgregar(p.id_producto);
      pintarGrid();
      return true;
    }

    // Ajusta la cantidad pedida al stock disponible.
    // Devuelve la cantidad válida, o 0 si hay que quitar la línea.
    function fijarCantidad(id, q) {
      var p = porId(id);
      var s = p ? stockDe(p) : 0;
      if (q < 1) return 0;
      if (q > s) {
        avisa('Stock disponible: ' + s + ' unidades de ' + (p ? p.nombre : ''));
        return s;
      }
      return q;
    }

    /* ------------------------- recarga desde el servidor ------------------------- */

    // Vuelve a pedir productos y unidades al servidor. Necesario porque el
    // catálogo se arma con el array que la vista incrustó al cargar la página:
    // si otro usuario (o el mismo en otra pestaña) crea un producto, aquí no
    // aparecía hasta recargar con F5.
    function recargar(silencioso) {
      if (!fuenteCatalogo) {
        return Promise.resolve(false);
      }
      var tareas = [fetch(base_url + fuenteCatalogo, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (res) { return res && res.status ? res.data : []; })];

      if (fuenteUnidades) {
        tareas.push(fetch(base_url + fuenteUnidades, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
          .then(function (r) { return r.json(); })
          .then(function (res) { return res && res.status ? res.data : []; }));
      }

      return Promise.all(tareas).then(function (r) {
        productos = Array.isArray(r[0]) ? r[0] : [];
        if (fuenteUnidades && Array.isArray(r[1])) {
          onRecargado({ productos: productos, unidades: r[1] });
        } else {
          onRecargado({ productos: productos, unidades: null });
        }
        pintarChips();
        pintarGrid();
        if (!silencioso) {
          avisa('Catálogo actualizado: ' + productos.length + ' producto(s)');
        }
        return true;
      }).catch(function (e) {
        if (!silencioso) avisa('No se pudo actualizar el catálogo');
        return false;
      });
    }

    /* ------------------------- eventos ------------------------- */

    $buscar.on('input', function () {
      filtroTexto = $(this).val();
      pintarGrid();
    }).on('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      var vis = visibles();
      if (vis.length) agregar(vis[0].id_producto);
    });

    $chips.on('click', '.chip-cat', function () {
      filtroCat = $(this).attr('data-cat');
      pintarActivo();
      pintarGrid();
    });

    $grid.on('click', '.btn-add', function () {
      agregar($(this).attr('data-id'));
    });

    // Botón "recargar catálogo" del partial (si existe).
    $(document).on('click', '[data-catalogo-recargar]', function (e) {
      e.preventDefault();
      var $btn = $(this);
      var unlock = function () {
        $btn.prop('disabled', false).find('i').removeClass('fa-spin');
      };
      $btn.prop('disabled', true).find('i').addClass('fa-spin');
      // recargar() devuelve una Promise nativa, no un Deferred de jQuery:
      // no tiene .always(), así que se resuelve en ambos casos con then.
      Promise.resolve(recargar(false)).then(unlock, unlock);
    });

    pintarChips();
    pintarGrid();

    return {
      refrescar: pintarGrid,
      agregar: agregar,
      fijarCantidad: fijarCantidad,
      porId: porId,
      stockDe: stockDe,
      recargar: recargar
    };
  }

  return { crear: crear };
})();
