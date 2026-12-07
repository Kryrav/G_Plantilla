<?php headerAdmin($data); ?>
<main class="app-content">
  <div class="app-title">
    <h1><i class="fa fa-calendar-check-o"></i> <?= $data['page_title'] ?></h1>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="<?= base_url(); ?>/pedidos">Pedidos</a></li>
      <li class="breadcrumb-item active">Calendario de entregas</li>
    </ul>
  </div>

  <!-- ============ CALENDARIO REAL DE MES ============ -->
  <div class="tile">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <button type="button" class="btn btn-outline-secondary" id="btnMesAnt" title="Mes anterior"><i class="fa fa-chevron-left"></i></button>
      <h4 class="mb-0 text-capitalize" id="tituloMes"></h4>
      <button type="button" class="btn btn-outline-secondary" id="btnMesSig" title="Mes siguiente"><i class="fa fa-chevron-right"></i></button>
    </div>
    <div id="calendarioGrid"></div>
    <div id="vacioMes" class="text-muted text-center py-3 d-none">
      <i class="fa fa-calendar-o"></i> No hay entregas programadas en este mes.
    </div>
  </div>

  <!-- ============ VENCIDOS / RETRASOS ============ -->
  <div class="tile">
    <h5 class="mb-3 text-danger"><i class="fa fa-exclamation-circle"></i> Pedidos retrasados</h5>
    <div id="pedidosVencidos" class="row"></div>
    <div id="vacioVencidos" class="text-muted text-center py-3 d-none"><i class="fa fa-clock-o"></i> Sin pedidos retrasados.</div>
  </div>
</main>

<!-- ============ MODAL PEDIDOS DEL DÍA ============ -->
<div class="modal fade" id="modalDia" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa fa-calendar"></i> Entregas del <span id="diaTitulo"></span></h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div id="pedidosDia" class="row"></div>
        <div id="vacioDia" class="text-muted text-center py-3 d-none"><i class="fa fa-check-circle"></i> Sin entregas en este día.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- ============ MODAL VER PEDIDO ============ -->
<div class="modal fade" id="modalPedido" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa fa-file-invoice"></i> Pedido <span id="pedidoNumero"></span></h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div id="detalleContenido"></div>
      </div>
      <div class="modal-footer" id="pedidoOpciones"></div>
    </div>
  </div>
</div>

<?php footerAdmin($data); ?>