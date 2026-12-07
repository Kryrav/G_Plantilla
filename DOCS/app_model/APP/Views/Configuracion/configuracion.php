<?php
headerAdmin($data);

$inst = $data['institucion'] ?? [];
$isAdmin = (int) ($_SESSION['userData']['idrol'] ?? 0) === 1;
$canEdit = $isAdmin || !empty($_SESSION['permisosMod']['u']);
?>
<main class="app-content">
  <div class="app-title">
    <div>
      <h1><i class="fa fa-cogs"></i> Configuración del Sistema</h1>
      <p>Datos institucionales que aparecen en el home, login y reportes.</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="<?= base_url(); ?>">Inicio</a></li>
      <li class="breadcrumb-item">Configuración</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-8 offset-md-2">
      <div class="tile">
        <div class="tile-title-w-btn">
          <h3 class="title"><i class="fa fa-building"></i> Datos de la Institución</h3>
        </div>
        <div class="tile-body">
          <form id="formInstitucion" method="POST">
            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="control-label">Nombre *</label>
                  <input class="form-control" type="text" name="txtNombre" id="txtNombre"
                         value="<?= htmlspecialchars($inst['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                         maxlength="150" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="control-label">Sigla</label>
                  <input class="form-control" type="text" name="txtSigla" id="txtSigla"
                         value="<?= htmlspecialchars($inst['sigla'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                         maxlength="30">
                </div>
              </div>
            </div>

            <div class="form-group">
              <label class="control-label">Eslogan</label>
              <input class="form-control" type="text" name="txtEslogan" id="txtEslogan"
                     value="<?= htmlspecialchars($inst['eslogan'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                     maxlength="200">
            </div>

            <div class="form-group">
              <label class="control-label">Descripción <small class="text-muted">(bloque "¿Quiénes somos?")</small></label>
              <textarea class="form-control" name="txtDescripcion" id="txtDescripcion" rows="3"><?= htmlspecialchars($inst['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="control-label">Misión</label>
                  <textarea class="form-control" name="txtMision" id="txtMision" rows="4"><?= htmlspecialchars($inst['mision'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="control-label">Visión</label>
                  <textarea class="form-control" name="txtVision" id="txtVision" rows="4"><?= htmlspecialchars($inst['vision'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="control-label">Dirección</label>
                  <input class="form-control" type="text" name="txtDireccion" id="txtDireccion"
                         value="<?= htmlspecialchars($inst['direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="control-label">Teléfono</label>
                  <input class="form-control" type="text" name="txtTelefono" id="txtTelefono"
                         value="<?= htmlspecialchars($inst['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
              </div>
            </div>

            <div class="form-group">
              <label class="control-label">Enlace de Maps</label>
              <input class="form-control" type="url" name="txtMapsUrl" id="txtMapsUrl"
                     value="<?= htmlspecialchars($inst['maps_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                     placeholder="https://maps.app.goo.gl/...">
              <small class="form-text text-muted">
                Se usa al hacer clic en la dirección. Si lo dejas vacío, el enlace
                se arma solo con el texto de la dirección.
              </small>
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="control-label">Email</label>
                  <input class="form-control" type="email" name="txtEmail" id="txtEmail"
                         value="<?= htmlspecialchars($inst['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="control-label">Sitio Web</label>
                  <input class="form-control" type="text" name="txtSitioWeb" id="txtSitioWeb"
                         value="<?= htmlspecialchars($inst['sitio_web'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
              </div>
            </div>

            <div class="form-group">
              <label class="control-label">Horario de Atención</label>
              <input class="form-control" type="text" name="txtHorario" id="txtHorario"
                     value="<?= htmlspecialchars($inst['horario_atencion'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <?php if ($canEdit): ?>
            <div class="form-group mt-4">
              <button type="submit" class="btn btn-primary" id="btnSaveConfig">
                <i class="fa fa-save"></i> Guardar Configuración
              </button>
            </div>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
<?php footerAdmin($data); ?>
