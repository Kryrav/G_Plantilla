<?php
/**
 * modalMenuItem.php - Modales de gestión del menú
 * Sistema CleanMVC - Menú independiente de módulos
 *
 * Contiene:
 *   1. #modalFormMenuItem - Formulario crear/editar (pestañas Formulario | Ayuda)
 *   2. #modalViewMenuItem - Vista de detalle (solo lectura)
 *
 * REGLAS DOCUMENTADAS EN LA PESTAÑA AYUDA (ver #tabMenuAyuda):
 *   Grupos (sin módulo, ruta # auto, solo raíz) e hijos (con módulo, padre raíz).
 *   Lógica espejo en Menu.php::setMenuItem — mantener sincronizado.
 */

$csrfToken = $_SESSION['csrf_token'] ?? '';
?>

<!-- =====================================================================
     MODAL 1: Formulario Crear/Editar Elemento del Menú
     ================================================================== -->
<div class="modal fade" id="modalFormMenuItem" tabindex="-1" role="dialog" aria-labelledby="modalTitleMenuItem" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitleMenuItem">Nuevo Elemento del Menú</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formMenuItem" onsubmit="return false;">
                <div class="modal-body">
                    <input type="hidden" id="idMenuItem" name="idMenuItem" value="0">
                    <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tabMenuForm" role="tab"><i class="fas fa-edit"></i> Formulario</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabMenuAyuda" role="tab"><i class="fas fa-question-circle"></i> Ayuda Grupos</a></li>
                    </ul>
                    <div class="tab-content p-3 border border-top-0 rounded-bottom mb-3">
                    <div class="tab-pane fade show active" id="tabMenuForm" role="tabpanel">
                    <div id="menuSummary" class="alert alert-info"><i class="fas fa-info-circle mr-1"></i>Elige el módulo para ver un resumen de lo que se guardará.</div>

                    <!-- Fila 1: Título + Icono -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="txtTitulo">Título <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="txtTitulo" name="txtTitulo"
                                       placeholder="Ej: Dashboard, Usuarios, Reportes" maxlength="60" required>
                                <small class="form-text text-muted">Solo la etiqueta que se ve. No cambia la URL ni los permisos (2-60)</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="txtIcono">Icono FontAwesome</label>
                                <input type="text" class="form-control" id="txtIcono" name="txtIcono"
                                       placeholder="fa-cube" maxlength="30">
                                <small class="form-text text-muted">Formato: fa-xxx (ej: fa-dashboard, fa-users)</small>
                            </div>
                        </div>
                    </div>

                    <!-- Fila 2: Ruta + Orden -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="txtRuta">Ruta</label>
                                <input type="text" class="form-control" id="txtRuta" name="txtRuta"
                                       placeholder="/ruta o # para grupo" maxlength="60">
                                <small class="form-text text-muted">Se hereda del módulo si se deja vacía. Grupos usan # (auto)</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="txtOrden">Orden</label>
                                <input type="number" class="form-control" id="txtOrden" name="txtOrden"
                                       min="0" max="999" value="10">
                                <small class="form-text text-muted">Posición en el menú (0-999). Usar huecos de 10</small>
                            </div>
                        </div>
                    </div>

                    <!-- Fila 3: Módulo + Padre -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="listModulo">Módulo asociado (define enlace y permiso)</label>
                                <select class="form-control" id="listModulo" name="listModulo">
                                    <option value="">-- Sin módulo (grupo/contenedor) --</option>
                                </select>
                                <small class="form-text text-muted">Vacío = grupo. Al elegir, auto-completa ruta e icono del módulo</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="listParent">Grupo contenedor (padre)</label>
                                <select class="form-control" id="listParent" name="listParent">
                                    <option value="">-- Raíz (nivel superior) --</option>
                                </select>
                                <small class="form-text text-muted">Solo elementos raíz (el menú tiene 2 niveles)</small>
                            </div>
                        </div>
                    </div>

                    <!-- Fila 4: Estado + Checkboxes -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="listStatus">Estado</label>
                                <select class="form-control" id="listStatus" name="listStatus">
                                    <option value="1">Activo</option>
                                    <option value="0">Inactivo</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mt-4">
                                <div class="custom-control custom-switch">
                                    <input class="custom-control-input" type="checkbox" id="chkVisible" name="chkVisible" checked>
                                    <label class="custom-control-label" for="chkVisible">Visible en el menú</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mt-4">
                                <div class="custom-control custom-switch">
                                    <input class="custom-control-input" type="checkbox" id="chkImplemented" name="chkImplemented" checked>
                                    <label class="custom-control-label" for="chkImplemented">Implementado (tiene controlador)</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    </div><!-- /tabMenuForm -->
                    <div class="tab-pane fade" id="tabMenuAyuda" role="tabpanel">
                        <div class="alert alert-primary"><i class="fas fa-book"></i> <b>Grupos e hijos (2 niveles)</b> — El grupo solo agrupa; el enlace funcional vive en cada hijo.</div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="thead-light"><tr><th width="22%">Campo</th><th>Qué hace</th><th>Cómo configurarlo</th></tr></thead>
                                <tbody>
                                    <tr><td><code>Módulo</code></td><td>Vacío = <b>grupo</b> contenedor (ruta <code>#</code> automática, solo raíz). Con valor = <b>hijo</b> con enlace al módulo.</td><td>Para agrupar deja <code>-- Sin módulo --</code>. Para un enlace elige el módulo: <b>ruta e icono se auto-completan</b>.</td></tr>
                                    <tr><td><code>Padre</code></td><td>Nivel superior (<code>-- Raíz --</code>) o grupo que lo contiene. El menú renderiza <b>2 niveles</b>.</td><td>Solo aparecen elementos <b>raíz</b>. Un elemento con hijos no puede pasar a ser hijo.</td></tr>
                                    <tr><td><code>Ruta</code></td><td>URL del enlace. En grupos siempre <code>#</code>.</td><td>En hijos se <b>hereda del módulo</b> si se deja vacía. Si la ruta aún no tiene controlador, se guarda como <b>no implementado</b> (oculto hasta crearlo).</td></tr>
                                    <tr><td><code>Orden</code></td><td>Posición entre hermanos (0-999).</td><td>Usar huecos de 10 para insertar intermedios.</td></tr>
                                    <tr><td><code>Visible / Estado</code></td><td>Ocultan sin borrar (<code>visible=0</code> o <code>status=0</code>).</td><td>Para pausar un enlace sin perder su configuración.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="alert alert-info small"><i class="fas fa-lightbulb"></i> <b>Título ≠ Módulo ≠ Ruta:</b> el <b>título</b> es solo la etiqueta; el <b>módulo</b> autoriza (permiso <code>r</code>) y da la ruta por defecto; la <b>ruta</b> es la URL que se abre. Mezclarlos (ej: título <code>Dashboard</code> con módulo <code>Usuarios</code> y ruta <code>/users</code>) crea enlaces muertos: revisa siempre el resumen del formulario.</div>
                        <div class="alert alert-warning mb-0 small"><b>Visible en el sidebar requiere:</b> <code>status=1</code> + <code>visible=1</code> + <code>implemented=1</code> + permiso <code>r</code> del módulo. El grupo sin módulo se muestra si tiene <b>≥1 hijo legible</b>. <b>Permisos</b> no tiene página propia (da 404): se gestiona en <b>Roles → Permisos</b>, no crearle ítem de menú.</div>
                    </div><!-- /tabMenuAyuda -->
                    </div><!-- /tab-content -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary" id="btnSaveMenuItem">
                        <i class="fas fa-save mr-1"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =====================================================================
     MODAL 2: Vista de Detalle (Solo Lectura)
     ================================================================== -->
<div class="modal fade" id="modalViewMenuItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Detalle del Elemento del Menú</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered">
                    <tbody>
                        <tr><th style="width:35%">ID</th><td id="viewId"></td></tr>
                        <tr><th>Título</th><td id="viewTitulo"></td></tr>
                        <tr><th>Icono</th><td id="viewIcono"></td></tr>
                        <tr><th>Ruta</th><td id="viewRuta"></td></tr>
                        <tr><th>Módulo</th><td id="viewModulo"></td></tr>
                        <tr><th>Padre</th><td id="viewPadre"></td></tr>
                        <tr><th>Orden</th><td id="viewOrden"></td></tr>
                        <tr><th>Visible</th><td id="viewVisible"></td></tr>
                        <tr><th>Implementado</th><td id="viewImplemented"></td></tr>
                        <tr><th>Estado</th><td id="viewStatus"></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
