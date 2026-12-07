<?php headerAdmin($data); ?>
<main class="app-content">
  <div class="app-title">
    <h1><i class="fa fa-list"></i> <?= $data['page_title'] ?></h1>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="<?= base_url(); ?>/ventas">Ventas</a></li>
      <li class="breadcrumb-item active">Historial de ventas</li>
    </ul>
  </div>

  <div class="tile">
    <table id="tableVentas" class="table table-bordered table-hover">
      <thead>
        <tr>
          <th>Ticket</th>
          <th>Fecha</th>
          <th>Cliente</th>
          <th>Usuario</th>
          <th>Subtotal</th>
          <th>IVA</th>
          <th>Total</th>
          <th>Estado</th>
        </tr>
      </thead>
    </table>
  </div>
</main>
<?php footerAdmin($data); ?>