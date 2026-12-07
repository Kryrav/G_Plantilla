<?php
headerAdmin($data);
getModal('modalProveedores', $data);
$isAdmin = (int) ($_SESSION['userData']['idrol'] ?? 0) === 1;
$canCreate = $isAdmin || !empty($_SESSION['permisosMod']['w']);
$stats = $data['proveedor_stats'] ?? ['total' => 0, 'activos' => 0, 'inactivos' => 0];
?>
<main class="app-content">
  <div class="app-title">
    <div><h1><i class="fa fa-truck"></i> Proveedores</h1><p>Administra los proveedores de productos e inventario.</p></div>
    <ul class="app-breadcrumb breadcrumb"><li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li><li class="breadcrumb-item"><a href="<?= base_url(); ?>/categorias">Inventario</a></li><li class="breadcrumb-item">Proveedores</li></ul>
  </div>
  <div class="row mb-3">
    <div class="col-md-4 mb-2"><div class="widget-small primary coloured-icon"><i class="icon fa fa-truck fa-3x"></i><div class="info"><h4>Total</h4><p><b><?= (int) $stats['total']; ?></b></p></div></div></div>
    <div class="col-md-4 mb-2"><div class="widget-small success coloured-icon"><i class="icon fa fa-check fa-3x"></i><div class="info"><h4>Activos</h4><p><b><?= (int) $stats['activos']; ?></b></p></div></div></div>
    <div class="col-md-4 mb-2"><div class="widget-small warning coloured-icon"><i class="icon fa fa-pause fa-3x"></i><div class="info"><h4>Inactivos</h4><p><b><?= (int) $stats['inactivos']; ?></b></p></div></div></div>
  </div>
  <div class="tile">
    <div class="tile-title-w-btn"><h3 class="title">Listado de proveedores</h3><?php if ($canCreate): ?><button class="btn btn-primary" type="button" onclick="openProveedorModal()"><i class="fa fa-plus"></i> Nuevo proveedor</button><?php endif; ?></div>
    <div class="tile-body table-responsive">
      <table class="table table-hover table-bordered" id="tableProveedores"><thead><tr><th>ID</th><th>RUC</th><th>Razón social</th><th>Contacto</th><th>Teléfono</th><th>Correo</th><th class="text-center">Estado</th><th class="text-center">Acciones</th></tr></thead><tbody></tbody></table>
    </div>
  </div>
</main>
<?php footerAdmin($data); ?>