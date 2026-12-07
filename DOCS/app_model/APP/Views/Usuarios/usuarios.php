<?php 
/**
 * Views/Usuarios/usuarios.php — Vista estándar v2.0 módulo usuarios
 * Hooks preservados: #tableUsuarios · getModal('modalUsuarios') · openModal()
 * Mejoras: encabezado institucional, tarjetas resumen, hint de permisos,
 * tabla estilizada; botones de exportación ya integrados en DataTable.
 */
headerAdmin($data); 
getModal('modalUsuarios', $data);

$esSuperadmin = (int)($_SESSION['userData']['idrol'] ?? 0) === 1;
$puedeCrear    = $esSuperadmin || !empty($_SESSION['permisosMod']['w']);
$puedeEditar   = $esSuperadmin || !empty($_SESSION['permisosMod']['u']);
$puedeEliminar = $esSuperadmin || !empty($_SESSION['permisosMod']['d']);
$soloLectura   = !$puedeCrear && !$puedeEditar && !$puedeEliminar;

$stats = $data['usu_stats'] ?? ['total'=>0,'activos'=>0,'inactivos'=>0];
?>
<div id="contentAjax"></div>

<main class="app-content">
  <?php include app_views_path('Template/Partials/page_header.php'); ?>

  <!-- Tarjetas resumen -->
  <div class="row mb-4">
    <div class="col-12 col-md-4 mb-3 mb-md-0">
      <div class="rol-stat rol-stat-total"><i class="fas fa-users"></i>
        <div><div class="num"><?= (int)$stats['total']; ?></div><div class="lbl">Usuarios totales</div></div>
      </div>
    </div>
    <div class="col-12 col-md-4 mb-3 mb-md-0">
      <div class="rol-stat rol-stat-act"><i class="fas fa-user-check"></i>
        <div><div class="num"><?= (int)$stats['activos']; ?></div><div class="lbl">Activos</div></div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="rol-stat rol-stat-ina"><i class="fas fa-user-slash"></i>
        <div><div class="num"><?= (int)$stats['inactivos']; ?></div><div class="lbl">Inactivos</div></div>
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
              La exportación (Excel/PDF) está integrada en los controles de la tabla.
            </span>
            <?php if ($soloLectura): ?>
              <span class="badge badge-warning rol-readonly-badge"><i class="fas fa-eye mr-1"></i>Solo lectura</span>
            <?php else: ?>
              <span class="rol-hint">
                <?php if($puedeEditar): ?><i class="fas fa-pencil-alt text-primary ml-1 mr-1"></i>Editar<?php endif; ?>
                <?php if($puedeEliminar): ?><i class="far fa-trash-alt text-danger ml-2 mr-1"></i>Eliminar<?php endif; ?>
              </span>
            <?php endif; ?>
          </div>

          <div class="table-responsive">
            <table class="table table-hover table-bordered rol-table align-middle" id="tableUsuarios" width="100%">
              <thead>
                <tr>
                  <th><i class="fas fa-id-card"></i>CI</th>
                  <th><i class="fas fa-user"></i>Nombres</th>
                  <th><i class="fas fa-user"></i>Apellidos</th>
                  <th><i class="fas fa-envelope"></i>Email</th>
                  <th><i class="fas fa-phone"></i>Teléfono</th>
                  <th><i class="fas fa-user-tag"></i>Rol</th>
                  <th class="text-center"><i class="fas fa-toggle-on"></i>Estado</th>
                  <th class="text-center"><i class="fas fa-cogs"></i>Acciones</th>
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
