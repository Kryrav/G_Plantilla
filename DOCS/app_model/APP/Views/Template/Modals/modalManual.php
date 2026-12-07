<!-- Modal Manual autogenerado - Fase 2 CRUD -->
<div class="modal fade" id="modalFormManual" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header headerRegister">
        <h5 class="modal-title"><i class="fa fa-cube"></i> Manual</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <form id="formManual" name="formManual" class="needs-validation" novalidate>
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="id" value="">
          <div class="form-group">
            <label>Nombre <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="nombre" required maxlength="100">
            <div class="invalid-feedback">El nombre es obligatorio</div>
          </div>
          <div class="form-group">
            <label>Descripción</label>
            <textarea class="form-control" name="descripcion" rows="2" maxlength="255"></textarea>
          </div>
          <div class="form-group">
            <label>Estado</label>
            <select class="form-control" name="status"><option value="1">Activo</option><option value="0">Inactivo</option></select>
          </div>
          <div class="tile-footer bg-light p-3 rounded">
            <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-save"></i> Guardar</button>
            <button type="button" class="btn btn-danger btn-block" data-dismiss="modal"><i class="fa fa-times"></i> Cancelar</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>