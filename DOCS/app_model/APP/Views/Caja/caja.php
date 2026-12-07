<?php
headerAdmin($data);
$caja   = $data['caja'] ?? null;
$nombre = htmlspecialchars($data['usuario_actual'] ?? '', ENT_QUOTES, 'UTF-8');
$login  = htmlspecialchars($data['login_actual'] ?? '', ENT_QUOTES, 'UTF-8');
$rol    = htmlspecialchars($data['rol_actual'] ?? '', ENT_QUOTES, 'UTF-8');
$csrf   = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<main class="app-content">
  <div class="app-title">
    <h1><i class="fa fa-cash-register"></i> <?= $data['page_title'] ?></h1>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="<?= base_url(); ?>/caja">Ventas</a></li>
      <li class="breadcrumb-item active">Caja</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-lg-6 d-flex">
      <div class="card w-100 mb-3">
        <div class="card-header bg-white">
          <strong><i class="fa fa-cash-register"></i> Estado de caja</strong>
        </div>
        <div class="card-body">
          <?php if ($caja): ?>
            <div class="form-group">
              <label>Cajero</label>
              <input class="form-control" value="<?= $nombre; ?> — <<?= $login; ?>> (<?= $rol; ?>)" readonly tabindex="-1">
            </div>
            <div class="row">
              <div class="col-md-6"><label>Apertura</label>
                <input class="form-control text-muted" readonly tabindex="-1" value="<?= htmlspecialchars($caja['fecha_apertura'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
              </div>
              <div class="col-md-3"><label>Monto inicial</label>
                <input class="form-control text-right font-weight-bold" readonly tabindex="-1" value="Bs <?= number_format((float)($caja['monto_inicial'] ?? 0), 2, '.', ','); ?>">
              </div>
              <div class="col-md-3"><label>Total ventas</label>
                <input class="form-control text-right font-weight-bold" readonly tabindex="-1" value="Bs <?= number_format((float)($caja['total_ventas'] ?? 0), 2, '.', ','); ?>">
              </div>
            </div>
            <div class="alert alert-info mt-3 mb-2">
              Efectivo esperado en caja: <strong>Bs <?= !empty($caja['requiere_conciliacion']) ? 'Pendiente de conciliación histórica' : number_format((float)$caja['efectivo_calculado'], 2, '.', ','); ?></strong>
              <?php if (!empty($caja['observaciones'])): ?>
                <div class="text-muted small mt-1"><?= htmlspecialchars($caja['observaciones'], ENT_QUOTES, 'UTF-8'); ?></div>
              <?php endif; ?>
            </div>
            <form id="cerrar" class="mt-2">
              <input type="hidden" name="csrf" value="<?= $csrf; ?>">
              <div class="form-group">
                <label for="cerrarMonto">Monto final a declarar (efectivo contado)</label>
                <input type="number" step="0.01" min="0" class="form-control" name="monto" id="cerrarMonto" required
                       placeholder="Billetes y monedas que hay en la caja">
              </div>
              <button class="btn btn-danger btn-block" <?= !empty($caja['requiere_conciliacion']) ? 'disabled' : '' ?>><i class="fa fa-lock"></i> Cerrar caja</button>
            </form>
          <?php else: ?>
            <div class="alert alert-secondary">
              <i class="fa fa-info-circle"></i> No hay caja abierta para este usuario. Abra una para poder registrar ventas.
            </div>
            <form id="abrir">
              <input type="hidden" name="csrf" value="<?= $csrf; ?>">
              <div class="form-group">
                <label><i class="fa fa-user"></i> Cajero (se registra automáticamente)</label>
                <input class="form-control font-weight-bold" value="<?= $nombre; ?> — <<?= $login; ?>> (<?= $rol; ?>)" readonly tabindex="-1">
              </div>
              <div class="form-group">
                <label for="montoInicial">Monto inicial (Bs)</label>
                <input type="number" step="0.01" min="0" class="form-control" name="monto" id="montoInicial" required placeholder="Fondo de caja al abrir">
              </div>
              <div class="form-group">
                <label for="cajaObs">Observaciones (opcional)</label>
                <input type="text" class="form-control" name="obs" id="cajaObs" maxlength="255" placeholder="Turno, notas...">
              </div>
              <button class="btn btn-primary btn-block"><i class="fa fa-unlock"></i> Abrir caja</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-6 d-flex">
      <div class="card w-100 mb-3">
        <div class="card-header bg-white">
          <strong><i class="fa fa-list"></i> Registros recientes de caja</strong>
        </div>
        <div class="card-body p-0">
          <table id="tableCaja" class="table table-bordered table-hover mb-0">
            <thead>
              <tr>
                <th>Fecha apertura</th>
                <th>Cajero</th>
                <th>Monto inicial</th>
                <th>Total ventas</th>
                <th>M. final</th>
                <th>Dif.</th>
                <th>Cierre</th>
                <th>Estado</th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>
<?php footerAdmin($data); ?>