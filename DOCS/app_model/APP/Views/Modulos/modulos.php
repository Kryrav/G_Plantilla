<?php
/**
 * Views/Modulos/modulos.php - Vista gestión de módulos del sistema
 * Sistema CleanMVC - Módulo automatización Fase 1
 * Hooks: #tableModulos, getModal('modalModulos'), openModal()
 */
headerAdmin($data);
getModal('modalModulos', $data);

$esSuperadmin = (int)($_SESSION['userData']['idrol'] ?? 0) === 1;
$puedeCrear    = $esSuperadmin || !empty($_SESSION['permisosMod']['w']);
$puedeEditar   = $esSuperadmin || !empty($_SESSION['permisosMod']['u']);
$puedeEliminar = $esSuperadmin || !empty($_SESSION['permisosMod']['d']);

$stats = $data['mod_stats'] ?? ['total'=>0,'activos'=>0,'inactivos'=>0];
?>
<div id="contentAjax"></div>

<main class="app-content">
  <?php include app_views_path('Template/Partials/page_header.php'); ?>

  <!-- Tarjetas resumen -->
  <div class="row mb-4">
    <div class="col-12 col-md-4 mb-3 mb-md-0">
      <div class="rol-stat rol-stat-total"><i class="fas fa-puzzle-piece"></i>
        <div><div class="num"><?= (int)$stats['total']; ?></div><div class="lbl">Módulos totales</div></div>
      </div>
    </div>
    <div class="col-12 col-md-4 mb-3 mb-md-0">
      <div class="rol-stat rol-stat-act"><i class="fas fa-check-circle"></i>
        <div><div class="num"><?= (int)$stats['activos']; ?></div><div class="lbl">Activos / Implementados</div></div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="rol-stat rol-stat-ina"><i class="fas fa-pause-circle"></i>
        <div><div class="num"><?= (int)$stats['inactivos']; ?></div><div class="lbl">Inactivos / Pendientes</div></div>
      </div>
    </div>
  </div>

  <!-- Info automatización -->
  <div class="row mb-3">
    <div class="col-12">
      <div class="tile p-3" style="border-left:4px solid #2c5282;">
        <h5><i class="fas fa-info-circle text-primary"></i> ¿Cómo funciona la automatización?</h5>
        <p class="mb-1">Cada fila es una entrada en <code>modulo</code> (identidad + permisos; aquí se auto-crean para <strong>Administrador</strong> <code>r/w/u/d=1</code>). El sidebar <b>no</b> lee esta tabla: <code>MenuMap::items()</code> lo construye desde <code>menu_item</code> (<b>Gestión Menú</b>); el <b>Scaffolding</b> crea ambas filas automáticamente.</p>
        <p class="mb-0"><small><code>ruta</code>= URL base (<code>/usuarios</code>), <code>icono</code>= FontAwesome (<code>fa-users</code>), <code>orden</code>= posición sidebar, <code>implemented</code>= visible en menú.</small></p>
      </div>
    </div>
  </div>

  <!-- Tabla -->
  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="tile-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <span class="rol-hint">
              <i class="fas fa-info-circle mr-1"></i>
              La exportación (Excel/PDF) está integrada. Use <i class="fas fa-code text-warning"></i> para scaffolding (Fase 2).
            </span>
            <?php if ($puedeCrear && $puedeEditar): ?>
              <span class="rol-hint"><i class="fas fa-pencil-alt text-primary ml-1 mr-1"></i>Editar <i class="far fa-trash-alt text-danger ml-2 mr-1"></i>Eliminar</span>
            <?php endif; ?>
          </div>

          <div class="table-responsive">
            <table class="table table-hover table-bordered rol-table align-middle" id="tableModulos" width="100%">
              <thead>
                <tr>
                  <th class="text-center"><i class="fas fa-hashtag"></i> ID</th>
                  <th><i class="fas fa-puzzle-piece"></i> Título</th>
                  <th><i class="fas fa-link"></i> Ruta</th>
                  <th class="text-center"><i class="fas fa-icons"></i> Icono</th>
                  <th class="text-center"><i class="fas fa-tag"></i> Tipo</th>
                  <th class="text-center"><i class="fas fa-sort-numeric-up"></i> Orden</th>
                  <th class="text-center"><i class="fas fa-toggle-on"></i> Estado</th>
                  <th class="text-center"><i class="fas fa-check"></i> Implementado</th>
                  <th class="text-center"><i class="fas fa-cogs"></i> Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </div>
</main>
<?php footerAdmin($data); ?>
