<?php
headerAdmin($data);
?>
<main class="app-content">
  <div class="app-title">
    <h1><i class="fa fa-clipboard-list"></i> <?= $data['page_title'] ?></h1>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="<?= base_url(); ?>/pedidos">Pedidos</a></li>
      <li class="breadcrumb-item active">Historial de pedidos</li>
    </ul>
  </div>

  <!-- ============ HISTORIAL (inicio de la vista) ============ -->
  <div class="tile">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 class="mb-0"><i class="fa fa-history"></i> Historial de pedidos</h5>
      <button type="button" id="btnNuevoPedido" class="btn btn-primary"><i class="fa fa-plus"></i> Nuevo pedido</button>
    </div>
    <table id="tablePedidos" class="table table-bordered table-hover">
      <thead>
        <tr>
          <th>Pedido</th>
          <th>Fecha</th>
          <th>Programado</th>
          <th>Cliente</th>
          <th>Total</th>
          <th>Pagado</th>
          <th>Cambio</th>
          <th>Estado</th>
          <th class="text-center">Acciones</th>
        </tr>
      </thead>
    </table>
  </div>
</main>

<!-- ============ MODAL NUEVO/EDITAR PEDIDO ============ -->
<div class="modal fade" id="modalPedidoForm" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formTitulo"><i class="fa fa-file-invoice"></i> Nuevo pedido</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button>
      </div>
      <div class="modal-body py-3">
        <div class="row">
          <!-- IZQUIERDA: catálogo de productos -->
          <div class="col-lg-7 d-flex">
            <div class="w-100 d-flex flex-column mb-2">
              <?php
              // COMPONENTE CATÁLOGO (compartido con Ventas)
              $catBuscarId = 'buscarPedido';
              $catAltGrid  = 'max-height:440px';
              include app_views_path('Template/Partials/catalogo_productos.php');
              ?>
            </div>
          </div>

          <!-- DERECHA: formulario del pedido (mismo diseño que el ticket de Ventas) -->
          <div class="col-lg-5 d-flex">
            <div class="card w-100 mb-0">
              <form id="pedidoForm" class="d-flex flex-column h-100">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id_pedido" id="idPedido" value="0">
                <input type="hidden" name="items" id="pedidoItems">
                <input type="hidden" name="unidades" id="pedidoUnidades">

                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                  <strong><i class="fa fa-file-invoice"></i> Pedido</strong>
                  <span id="cartCount" class="badge badge-primary">0 productos</span>
                </div>

                <div class="card-body">
                  <div class="form-group mb-2">
                    <label for="selCliente"><i class="fa fa-user"></i> Cliente *</label>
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

                  <div class="form-group mb-2">
                    <label><i class="fa fa-clock-o"></i> Programado para *</label>

                    <div class="form-group mb-1">
                      <label class="small text-muted mb-1">Día de entrega</label>
                      <input type="date" class="form-control" id="fechaProgramada" min="<?= date('Y-m-d'); ?>" required>
                    </div>

                    <div class="d-flex justify-content-between align-items-center bg-light border rounded px-2 py-1 mb-2">
                      <span class="text-muted small">Hora actual (Bolivia): <strong id="horaActualCrono">--:--</strong></span>
                      <span class="text-muted small">Hoy: <strong id="hoyCrono">--/--/----</strong></span>
                    </div>

                    <div class="form-group mb-1">
                      <label class="small text-muted mb-1">Entrega en</label>
                      <div class="input-group">
                        <div class="input-group-prepend">
                          <button type="button" class="btn btn-outline-secondary" data-dur="-15" title="Menos 15 minutos"><i class="fa fa-minus"></i></button>
                        </div>
                        <input type="text" class="form-control text-center font-weight-bold" id="durTexto" value="1:00" placeholder="1:00">
                        <div class="input-group-append">
                          <button type="button" class="btn btn-outline-secondary" data-dur="15" title="Más 15 minutos"><i class="fa fa-plus"></i></button>
                        </div>
                      </div>
                      <small class="form-text text-muted">Horas y minutos desde ahora. Escribe "2", "3" o "2:30".</small>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="text-muted small">Entrega estimada:</span>
                      <span class="font-weight-bold" id="cronoEntrega">--/--/---- --:--</span>
                    </div>

                    <!-- Valores reales a enviar (los llena JS según el modo activo) -->
                    <input type="hidden" name="fecha_programada" id="fechaPedidoHidden">
                    <input type="hidden" name="hora_programada" id="horaProgramada">
                  </div>

                  <div class="form-group mb-2">
                    <label for="selPago"><i class="fa fa-money"></i> Método de pago</label>
                    <select class="form-control" name="pago" id="selPago">
                      <option value="0">Sin abono (queda pendiente)</option>
                      <?php foreach ($data['pagos'] as $p): ?>
                        <option value="<?= (int)$p['id_forma_pago']; ?>" data-efectivo="<?= (int)$p['es_efectivo']; ?>"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div id="bloqueAbono" class="d-none">
                    <div class="form-group mb-2">
                      <label for="recibidoAbono"><i class="fa fa-hand-o-right"></i> Recibido (Bs) *</label>
                      <input type="text" inputmode="decimal" class="form-control" name="recibido" id="recibidoAbono" placeholder="Monto recibido" autocomplete="off">
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                      <span class="text-muted small">Cambio del cliente:</span>
                      <span class="font-weight-bold text-success" id="lblCambioPedido">Bs 0.00</span>
                    </div>
                  </div>
                  <input type="hidden" name="monto" id="montoPedidoHidden" value="0">
                  <small class="form-text text-muted mb-2">El stock se descuenta al <strong>confirmar</strong>, no al crear.</small>

                  <div class="form-group mb-0">
                    <label for="observaciones"><i class="fa fa-comment"></i> Observaciones</label>
                    <textarea class="form-control" name="observaciones" id="observaciones" rows="2" placeholder="Notas del pedido..."></textarea>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer d-flex">
        <button type="button" id="btnVaciar" class="btn btn-outline-secondary"><i class="fa fa-eraser"></i> Vaciar</button>
        <button type="button" id="btnCancelarEdicion" class="btn btn-outline-secondary d-none"><i class="fa fa-times"></i> Cancelar edición</button>
        <button type="submit" id="btnRegistrar" form="pedidoForm" class="btn btn-primary btn-lg ml-auto">
          <i class="fa fa-check-circle"></i> REGISTRAR PEDIDO
        </button>
      </div>
    </div>
  </div>
</div>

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

<!-- ============ MODAL VER DETALLE ============ -->
<div class="modal fade" id="modalPedido" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa fa-file-invoice"></i> Pedido <span id="pedidoNumero"></span></h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div id="detalleContenido"></div>
        <div id="pagosContenido" class="mt-3"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
let PRODUCTOS = <?= json_encode($data['productos'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
let UNIDADES  = <?= json_encode($data['unidades'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
</script>
<?php footerAdmin($data); ?>