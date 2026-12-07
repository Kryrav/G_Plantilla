<div class="modal fade" id="modalCategoria" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document"><div class="modal-content">
    <div class="modal-header headerRegister">
      <h5 class="modal-title" id="categoriaModalTitle">Nueva categoría</h5>
      <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
    </div>
    <form id="formCategoria" novalidate>
      <div class="modal-body">
        <input type="hidden" id="idCategoria" name="idCategoria" value="">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <div class="form-group"><label for="txtNombre">Nombre <span class="text-danger">*</span></label><input class="form-control" id="txtNombre" name="txtNombre" maxlength="100" required></div>
        <div class="form-group"><label for="txtDescripcion">Descripción</label><textarea class="form-control" id="txtDescripcion" name="txtDescripcion" rows="3" maxlength="500"></textarea></div>
        <div class="form-group"><label for="listActivo">Estado <span class="text-danger">*</span></label><select class="form-control" id="listActivo" name="listActivo"><option value="1">Activa</option><option value="0">Inactiva</option></select></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button><button class="btn btn-primary" id="btnSaveCategoria" type="submit"><i class="fa fa-save"></i> Guardar</button></div>
    </form>
  </div></div>
</div>