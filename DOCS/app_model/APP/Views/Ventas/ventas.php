<?php
headerAdmin($data);
$cajaAbierta = !empty($data['caja']);
?>
<main class="app-content">
  <div class="app-title">
    <h1><i class="fa fa-shopping-cart"></i> <?= $data['page_title'] ?></h1>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="<?= base_url(); ?>/ventas">Ventas</a></li>
      <li class="breadcrumb-item active">Nueva venta</li>
    </ul>
  </div>

  <?php if (!$cajaAbierta): ?>
    <div class="alert alert-warning">
      <i class="fa fa-exclamation-triangle"></i> Debe <a class="alert-link" href="<?= base_url(); ?>/caja">abrir la caja</a> antes de poder vender.
    </div>
  <?php endif; ?>

  <div class="row">
    <!-- ============ PANEL IZQUIERDO: catálogo de productos (búsqueda + filtros) ============ -->
    <div class="col-lg-7 d-flex">
      <div class="card w-100 mb-3">
        <div class="card-body p-2">
          <?php
          // COMPONENTE CATÁLOGO (compartido con Pedidos)
          $catBuscarId  = 'buscarVenta';
          $catAltGrid   = 'max-height:calc(100vh - 400px)';
          $catAutofocus = true;
          include app_views_path('Template/Partials/catalogo_productos.php');
          ?>
        </div>
      </div>
    </div>

    <!-- ============ PANEL DERECHO: ticket / cobro ============ -->
    <div class="col-lg-5 d-flex">
      <div class="card w-100 mb-3">
        <form id="ventaForm" class="d-flex flex-column h-100">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="items" id="ventaItems">

          <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong><i class="fa fa-receipt"></i> Ticket</strong>
            <span id="cartCount" class="badge badge-primary">0 productos</span>
          </div>

          <div class="card-body">
            <div class="form-group mb-2">
              <label for="selCliente"><i class="fa fa-user"></i> Cliente</label>
              <div class="input-group">
                <select class="form-control selectpicker" name="cliente" id="selCliente" data-live-search="true" required>
                  <option value="">Seleccione el cliente</option>
                  <?php foreach ($data['clientes'] as $c): ?>
                    <option value="<?= (int)$c['id_cliente']; ?>"><?= htmlspecialchars(trim($c['nombre'] . ' ' . ($c['apellido'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="input-group-append">
                  <button type="button" class="btn btn-outline-primary" id="btnNuevoCliente" data-toggle="modal" data-target="#modalNuevoCliente" title="Registrar nuevo cliente"><i class="fa fa-user-plus"></i></button>
                </div>
              </div>
            </div>

            <div id="cartEmpty" class="text-center text-muted py-4">
              <i class="fa fa-cart-arrow-down fa-2x"></i>
              <p class="mb-0">Sin productos aún. Busque en el catálogo y presione "+".</p>
            </div>
            <ul id="cartItems" class="list-group list-group-flush"></ul>

            <hr>
            <table class="table table-sm mb-3">
              <tbody>
                <tr><td>Subtotal</td><td class="text-right font-weight-bold" id="lblSubtotal">Bs 0.00</td></tr>
                <tr class="table-active"><td class="h5 mb-0">TOTAL A PAGAR</td><td class="text-right" id="lblTotal" style="font-size:1.6rem">Bs 0.00</td></tr>
              </tbody>
            </table>

            <div class="form-group mb-0">
              <label for="selPago"><i class="fa fa-money"></i> Método de cobro</label>
              <select class="form-control" name="pago" id="selPago">
                <?php foreach ($data['pagos'] as $p): ?>
                  <option value="<?= (int)$p['id_forma_pago']; ?>" data-efectivo="<?= (int)$p['es_efectivo']; ?>"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group mb-2">
              <label for="montoRecibido"><i class="fa fa-hand-o-right"></i> Recibido (Bs) *</label>
              <input type="text" inputmode="decimal" class="form-control" name="recibido" id="montoRecibido" placeholder="Monto recibido" autocomplete="off">
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <span class="text-muted small">Cambio a devolver:</span>
              <span class="font-weight-bold text-success" id="lblCambio">Bs 0.00</span>
            </div>
          </div>
          <div class="card-footer">
            <button type="submit" id="btnCobrar" class="btn btn-primary btn-lg btn-block" <?= $cajaAbierta ? '' : 'disabled'; ?>>
              <i class="fa fa-check-circle"></i> COBRAR Y REGISTRAR VENTA
            </button>
            <button type="button" id="btnCancelar" class="btn btn-outline-secondary btn-block mt-2">
              <i class="fa fa-times"></i> Vaciar ticket
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>

<!-- ============ MODAL NUEVO CLIENTE ============ -->
<div class="modal fade" id="modalNuevoCliente" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form id="formNuevoCliente" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="idCliente" id="idCliente" value="0">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fa fa-user-plus"></i> Registrar nuevo cliente</h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label for="nuevoNombre">Nombre *</label>
            <input type="text" class="form-control" name="nombre" id="nuevoNombre" placeholder="Nombre">
          </div>
          <div class="form-group">
            <label for="nuevoApellido">Apellido</label>
            <input type="text" class="form-control" name="apellido" id="nuevoApellido" placeholder="Apellido">
          </div>
          <div class="row">
            <div class="col-5">
              <div class="form-group">
                <label for="nuevoTipo">Tipo doc. *</label>
                <select class="form-control" name="tipo" id="nuevoTipo">
                  <option value="CI" selected>CI</option>
                  <option value="NIT">NIT</option>
                  <option value="PASAPORTE">PASAPORTE</option>
                </select>
              </div>
            </div>
            <div class="col-7">
              <div class="form-group">
                <label for="nuevoDoc">Nº documento *</label>
                <input type="text" class="form-control" name="doc" id="nuevoDoc" placeholder="Documento">
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-6">
              <div class="form-group">
                <label for="nuevoTel">Teléfono</label>
                <input type="tel" class="form-control" name="tel" id="nuevoTel" placeholder="Teléfono">
              </div>
            </div>
            <div class="col-6">
              <div class="form-group">
                <label for="nuevoEmail">Email</label>
                <input type="email" class="form-control" name="email" id="nuevoEmail" placeholder="Email">
              </div>
            </div>
          </div>
          <div class="form-group">
            <label for="nuevoDir">Dirección</label>
            <input type="text" class="form-control" name="dir" id="nuevoDir" placeholder="Dirección">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Guardar cliente</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  let PRODUCTOS = <?= json_encode($data['productos'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
</script>
<?php footerAdmin($data); ?>