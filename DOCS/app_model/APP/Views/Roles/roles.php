<?php 
/**
 * Views/Roles/roles.php — Vista del módulo de roles (diseño v2.2)
 * Mejoras visuales sin tocar contratos funcionales:
 *   • Encabezado con icono y subtítulo contextual.
 *   • Tarjetas resumen (total / activos / inactivos) provistas por el controlador.
 *   • Tabla con encabezados iconográficos y estado de permisos del usuario.
 * Hooks preservados para functions_roles.js:
 *   #tableRoles · #contentAjax · botón openModal() · getModal('modalRoles')
 */
headerAdmin($data); 
getModal('modalRoles', $data);

// Permisos efectivos para la UI (superadmin = todo)
$esSuperadmin = (int)($_SESSION['userData']['idrol'] ?? 0) === 1;
$puedeCrear    = $esSuperadmin || !empty($_SESSION['permisosMod']['w']);
$puedeEditar   = $esSuperadmin || !empty($_SESSION['permisosMod']['u']);
$puedeEliminar = $esSuperadmin || !empty($_SESSION['permisosMod']['d']);
$soloLectura   = !$puedeCrear && !$puedeEditar && !$puedeEliminar;

$stats = $data['rol_stats'] ?? ['total' => 0, 'activos' => 0, 'inactivos' => 0];
?>

<div id="contentAjax"></div> 

<main class="app-content">
  <?php include app_views_path('Template/Partials/page_header.php'); ?>

  <!-- ===================== Tarjetas resumen ===================== -->
  <div class="row mb-4">
    <div class="col-12 col-md-4 mb-3 mb-md-0">
      <div class="rol-stat rol-stat-total">
        <i class="fas fa-layer-group"></i>
        <div>
          <div class="num" id="statTotal"><?= (int) $stats['total']; ?></div>
          <div class="lbl">Roles totales</div>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-4 mb-3 mb-md-0">
      <div class="rol-stat rol-stat-act">
        <i class="fas fa-check-circle"></i>
        <div>
          <div class="num" id="statActivos"><?= (int) $stats['activos']; ?></div>
          <div class="lbl">Activos</div>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="rol-stat rol-stat-ina">
        <i class="fas fa-pause-circle"></i>
        <div>
          <div class="num" id="statInactivos"><?= (int) $stats['inactivos']; ?></div>
          <div class="lbl">Inactivos</div>
        </div>
      </div>
    </div>
  </div>

  <!-- ===================== Tabla ===================== -->
  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="tile-body">

          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <span class="rol-hint">
              <i class="fas fa-info-circle mr-1"></i>
              El rol <strong>Administrador</strong> es parte del sistema y no puede modificarse.
            </span>
            <?php if ($soloLectura): ?>
              <span class="badge badge-warning rol-readonly-badge">
                <i class="fas fa-eye mr-1"></i>Solo lectura
              </span>
            <?php else: ?>
              <span class="rol-hint">
                <?php if($puedeCrear): ?><i class="fas fa-plus-circle text-success mr-1"></i>Crear<?php endif; ?>
                <?php if($puedeEditar): ?><i class="fas fa-pencil-alt text-primary ml-2 mr-1"></i>Editar<?php endif; ?>
                <?php if($puedeEliminar): ?><i class="far fa-trash-alt text-danger ml-2 mr-1"></i>Eliminar<?php endif; ?>
              </span>
            <?php endif; ?>
          </div>

          <div class="table-responsive">
            <table class="table table-hover table-bordered rol-table align-middle" id="tableRoles">
              <thead>
                <tr>
                  <th><i class="fas fa-hashtag"></i>ID</th>
                  <th><i class="fas fa-user-tag"></i>Nombre</th>
                  <th><i class="fas fa-align-left"></i>Descripción</th>
                  <th class="text-center"><i class="fas fa-toggle-on"></i>Estado</th>
                  <th class="text-center"><i class="fas fa-cogs"></i>Acciones</th>
                </tr>
              </thead>
              <tbody>
              </tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </div>
</main>
<?php footerAdmin($data); ?>
