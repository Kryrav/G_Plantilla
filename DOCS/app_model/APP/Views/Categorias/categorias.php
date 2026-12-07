<?php
headerAdmin($data);
getModal('modalCategorias', $data);

$isAdmin = (int) ($_SESSION['userData']['idrol'] ?? 0) === 1;
$canCreate = $isAdmin || !empty($_SESSION['permisosMod']['w']);
$stats = $data['categoria_stats'] ?? ['total' => 0, 'activos' => 0, 'inactivos' => 0];
?>
<main class="app-content">
  <div class="app-title">
    <div>
      <h1><i class="fa fa-tags"></i> Categorías</h1>
      <p>Organiza los productos de la tienda.</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="<?= base_url(); ?>/categorias">Inventario</a></li>
      <li class="breadcrumb-item">Categorías</li>
    </ul>
  </div>

  <div class="row mb-3">
    <div class="col-md-4 mb-2"><div class="widget-small primary coloured-icon"><i class="icon fa fa-tags fa-3x"></i><div class="info"><h4>Total</h4><p><b id="statTotal"><?= (int) $stats['total']; ?></b></p></div></div></div>
    <div class="col-md-4 mb-2"><div class="widget-small success coloured-icon"><i class="icon fa fa-check fa-3x"></i><div class="info"><h4>Activas</h4><p><b id="statActivas"><?= (int) $stats['activos']; ?></b></p></div></div></div>
    <div class="col-md-4 mb-2"><div class="widget-small warning coloured-icon"><i class="icon fa fa-pause fa-3x"></i><div class="info"><h4>Inactivas</h4><p><b id="statInactivas"><?= (int) $stats['inactivos']; ?></b></p></div></div></div>
  </div>

  <div class="tile">
    <div class="tile-title-w-btn">
      <h3 class="title">Listado de categorías</h3>
      <?php if ($canCreate): ?><button class="btn btn-primary" type="button" onclick="openCategoriaModal()"><i class="fa fa-plus"></i> Nueva categoría</button><?php endif; ?>
    </div>
    <div class="tile-body table-responsive">
      <table class="table table-hover table-bordered" id="tableCategorias">
        <thead><tr><th>ID</th><th>Nombre</th><th>Descripción</th><th class="text-center">Estado</th><th class="text-center">Acciones</th></tr></thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</main>
<?php footerAdmin($data); ?>