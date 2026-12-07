<!-- ============================================================
     Modal Nuevo/Editar Rol — diseño v2.2
     Hooks preservados para functions_roles.js:
       #modalFormRol · .modal-header (headerRegister/headerUpdate)
       #titleModal · #formRol · #idRol · #txtNombre · #txtDescripcion
       #listStatus · #btnActionForm · #btnText
============================================================= -->
<div class="modal fade" id="modalFormRol" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content border-0 shadow">

      <div class="modal-header headerRegister">
        <div class="modal-head-flex">
          <div class="modal-head-icon"><i class="fas fa-user-tag fa-lg"></i></div>
          <div class="modal-head-title">
            <h5 id="titleModal">Nuevo Rol</h5>
            <small>Define el nombre y estado del rol</small>
          </div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body pt-4">
          <div class="tile border-0">
            <div class="tile-body rol-form">
              <form id="formRol" name="formRol">

                <input type="hidden" id="idRol" name="idRol" value="">
                <!-- CSRF piloto Fase 1: generado por sesión en Roles::index() -->
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

                <div class="form-group">
                  <label for="txtNombre">Nombre del rol <span class="rol-required">*</span></label>
                  <div class="input-group">
                    <div class="input-group-prepend">
                      <span class="input-group-text"><i class="fas fa-id-badge"></i></span>
                    </div>
                    <input class="form-control" id="txtNombre" name="txtNombre" type="text"
                           placeholder="Ej. Secretaría, Docente, Tutor…" maxlength="45" required>
                  </div>
                  <small class="rol-help"><i class="fas fa-info-circle mr-1"></i>Debe ser único en el sistema.</small>
                </div>

                <div class="form-group">
                  <label for="txtDescripcion">Descripción <span class="rol-required">*</span></label>
                  <div class="input-group">
                    <div class="input-group-prepend">
                      <span class="input-group-text"><i class="fas fa-align-left"></i></span>
                    </div>
                    <textarea class="form-control" id="txtDescripcion" name="txtDescripcion" rows="2"
                              placeholder="¿Qué funciones cumple este rol?" maxlength="120" required></textarea>
                  </div>
                  <small class="rol-help"><i class="fas fa-info-circle mr-1"></i>Breve descripción visible en la lista (máx. 120 caracteres).</small>
                </div>

                <div class="form-group">
                  <label>Estado <span class="rol-required">*</span></label>

                  <!-- SUGERENCIA UX aplicada: switch en lugar de select.
                       Patrón hidden-first + checkbox con el MISMO name:
                       PHP recibe '0' (unchecked, solo hidden) o '1' (checked,
                       última ocurrencia gana) sin cambios en el controlador.
                       El id #listStatus se conserva para el JS existente. -->
                  <div class="d-flex align-items-center justify-content-between border rounded p-3"
                       style="background:#f8f9fc;">
                    <input type="hidden" name="listStatus" value="0">
                    <div class="custom-control custom-switch">
                      <input type="checkbox" class="custom-control-input" id="listStatus"
                             name="listStatus" value="1" checked>
                      <label class="custom-control-label font-weight-bold" for="listStatus">
                        Rol activo
                      </label>
                    </div>
                    <span class="rol-help mb-0" id="listStatusHint">
                      <i class="fas fa-check-circle text-success mr-1"></i>Los usuarios pueden acceder
                    </span>
                  </div>
                  <small class="rol-help"><i class="fas fa-shield-alt mr-1"></i>Desactivar no elimina el rol: queda como historial sin acceso.</small>
                </div>

                <!-- FIX UX: botones DENTRO del <form> (v2.2 los había movido
                     fuera con atributo form=; aunque válido en especificación,
                     es la única diferencia con el flujo que funcionaba y se
                     elimina como variable de riesgo). -->
                <div class="modal-footer border-0 pt-3 pb-0">
                  <button id="btnActionForm" class="btn btn-primary px-4" type="submit">
                    <i class="fa fa-fw fa-lg fa-check-circle"></i><span id="btnText">Guardar</span>
                  </button>
                  <a class="btn btn-light border px-4" href="#" data-dismiss="modal">
                    <i class="fa fa-fw fa-lg fa-times-circle"></i>Cancelar
                  </a>
                </div>

              </form>
            </div>
          </div>
      </div>

    </div>
  </div>
</div>
