<?php
headerAdmin($data);
getModal('modalProductos', $data);
$isAdmin = (int) ($_SESSION['userData']['idrol'] ?? 0) === 1;
$canCreate = $isAdmin || !empty($_SESSION['permisosMod']['w']);
$stats = $data['producto_stats'] ?? ['total' => 0, 'activos' => 0, 'inactivos' => 0];
?>
<main class="app-content">
  <div class="app-title">
    <div><h1><i class="fa fa-cubes"></i> Productos</h1><p>Gestiona el catálogo, unidades de medida, stock y niveles mínimos de inventario.</p></div>
    <ul class="app-breadcrumb breadcrumb"><li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li><li class="breadcrumb-item"><a href="<?= base_url(); ?>/categorias">Inventario</a></li><li class="breadcrumb-item">Productos</li></ul>
  </div>
  <div class="row mb-3">
    <div class="col-md-3 mb-2"><div class="widget-small primary coloured-icon"><i class="icon fa fa-cubes fa-3x"></i><div class="info"><h4>Total</h4><p><b><?= (int) $stats['total']; ?></b></p></div></div></div>
    <div class="col-md-3 mb-2"><div class="widget-small success coloured-icon"><i class="icon fa fa-check fa-3x"></i><div class="info"><h4>Activos</h4><p><b><?= (int) $stats['activos']; ?></b></p></div></div></div>
    <div class="col-md-3 mb-2"><div class="widget-small warning coloured-icon"><i class="icon fa fa-pause fa-3x"></i><div class="info"><h4>Inactivos</h4><p><b><?= (int) $stats['inactivos']; ?></b></p></div></div></div>
    <div class="col-md-3 mb-2"><div class="widget-small danger coloured-icon"><i class="icon fa fa-exclamation-triangle fa-3x"></i><div class="info"><h4>Stock bajo</h4><p><b><?= (int) ($stats['stock_bajo'] ?? 0); ?></b></p></div></div></div>
  </div>
  <div class="tile">
    <div class="tile-title-w-btn"><h3 class="title">Listado de productos</h3><?php if ($canCreate): ?><button class="btn btn-primary" type="button" onclick="openProductoModal()"><i class="fa fa-plus"></i> Nuevo producto</button><?php endif; ?></div>
    <div class="tile-body table-responsive">
      <table class="table table-hover table-bordered" id="tableProductos"><thead><tr><th>ID</th><th>Código</th><th>Producto</th><th>Categoría</th><th>Unidad</th><th>Proveedor</th><th>Compra</th><th>Venta</th><th>Stock</th><th>Stock mín.</th><th>Estado</th><th>Acciones</th></tr></thead><tbody></tbody></table>
    </div>
  </div>
</main>
<?php footerAdmin($data); ?>