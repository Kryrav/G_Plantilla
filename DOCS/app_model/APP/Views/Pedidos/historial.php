<?php headerAdmin($data); ?>
<main class="app-content">
  <div class="app-title">
    <h1><i class="fa fa-history"></i> <?= $data['page_title'] ?></h1>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="<?= base_url(); ?>/pedidos">Pedidos</a></li>
      <li class="breadcrumb-item active">Historial de pedidos</li>
    </ul>
  </div>

  <div class="tile">
    <table id="tablePedidos" class="table table-bordered table-hover">
      <thead>
        <tr>
          <th>Pedido</th>
          <th>Fecha</th>
          <th>Programado</th>
          <th>Cliente</th>
          <th>Usuario</th>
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
<?php footerAdmin($data); ?>