<!-- ============================================================
     Modal de Permisos por Rol — diseño v2.2
     Hooks/contratos preservados:
       .modalPermisos · #formPermisos · #idrol · name="modulos[i][r|w|u|d]"
     Novedades visuales: título con nombre del rol, barra de acciones
       rápidas (bind en functions_roles.js), leyenda de permisos,
       aria-labels en toggles.
============================================================= -->
<?php $nombreRol = htmlspecialchars($data['nombrerol'] ?? ('ID ' . $data['idrol']), ENT_QUOTES, 'UTF-8'); ?>
<div class="modal fade modalPermisos" tabindex="-1" role="dialog" aria-labelledby="permisosModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content border-0 shadow">

        <div class="modal-header" style="background:linear-gradient(135deg,#5a3d7a,#8e6bbf);">
            <div class="modal-head-flex">
              <div class="modal-head-icon"><i class="fas fa-key fa-lg"></i></div>
              <div class="modal-head-title">
                <h5 class="h4 mb-0" id="permisosModalTitle">Permisos del rol</h5>
                <small>Rol: <strong><?= $nombreRol ?></strong></small>
              </div>
            </div>
            <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
              <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <div class="modal-body">
            <div class="col-md-12 px-0">
              <div class="tile border-0">

                <!-- Barra de acciones rápidas (F3 usabilidad) -->
                <div class="perm-actions-bar">
                  <span class="lbl"><i class="fas fa-magic mr-1"></i>Acciones rápidas:</span>
                  <button type="button" class="btn btn-sm btn-outline-secondary perm-bulk" data-mode="all">
                    <i class="fas fa-check-double mr-1"></i>Marcar todo
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-secondary perm-bulk" data-mode="none">
                    <i class="fas fa-eraser mr-1"></i>Quitar todo
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-info perm-bulk" data-mode="read">
                    <i class="fas fa-eye mr-1"></i>Solo lectura
                  </button>

                  <form action="" id="formPermisos" name="formPermisos" class="w-100 mt-2">
                    <input type="hidden" id="idrol" name="idrol" value="<?= (int) $data['idrol']; ?>" required="">
                    <!-- CSRF piloto Fase 1 -->
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="table-responsive">
                      <table class="table perm-table mb-2">
                        <thead>
                          <tr>
                            <th style="width:40px">#</th>
                            <th>Módulo</th>
                            <th class="perm-th"><span class="perm-dot perm-dot-r"></span>Ver</th>
                            <th class="perm-th"><span class="perm-dot perm-dot-w"></span>Crear</th>
                            <th class="perm-th"><span class="perm-dot perm-dot-u"></span>Actualizar</th>
                            <th class="perm-th"><span class="perm-dot perm-dot-d"></span>Eliminar</th>
                          </tr>
                        </thead>
                        <tbody>
                            <?php 
                                $no = 1;
                                $modulos = $data['modulos'];
                                foreach ($modulos as $i => $modulo):

                                    $permisos = $modulo['permisos'];
                                    $rCheck = $permisos['r'] == 1 ? " checked " : "";
                                    $wCheck = $permisos['w'] == 1 ? " checked " : "";
                                    $uCheck = $permisos['u'] == 1 ? " checked " : "";
                                    $dCheck = $permisos['d'] == 1 ? " checked " : "";

                                    $idmod   = (int) $modulo['idmodulo'];
                                    $titulo  = htmlspecialchars($modulo['titulo'], ENT_QUOTES, 'UTF-8');
                                    $descMod = htmlspecialchars($modulo['descripcion'] ?? '', ENT_QUOTES, 'UTF-8');
                            ?>
                          <tr>
                            <td class="text-muted"><?= $no++; ?></td>
                            <td>
                              <?= $titulo ?>
                              <?php if ($descMod !== ''): ?>
                                <div class="perm-mod-desc"><?= $descMod ?></div>
                              <?php endif; ?>
                              <input type="hidden" name="modulos[<?= $i; ?>][idmodulo]" value="<?= $idmod; ?>">
                            </td>
                            <td class="perm-toggle-cell"><div class="toggle-flip">
                                  <label>
                                    <input type="checkbox" name="modulos[<?= $i; ?>][r]" aria-label="<?= $titulo ?>: permiso de lectura" <?= $rCheck ?> ><span class="flip-indecator" data-toggle-on="ON" data-toggle-off="OFF"></span>
                                  </label>
                                </div>
                            </td>
                            <td class="perm-toggle-cell"><div class="toggle-flip">
                                  <label>
                                    <input type="checkbox" name="modulos[<?= $i; ?>][w]" aria-label="<?= $titulo ?>: permiso de creación" <?= $wCheck ?>><span class="flip-indecator" data-toggle-on="ON" data-toggle-off="OFF"></span>
                                  </label>
                                </div>
                            </td>
                            <td class="perm-toggle-cell"><div class="toggle-flip">
                                  <label>
                                    <input type="checkbox" name="modulos[<?= $i; ?>][u]" aria-label="<?= $titulo ?>: permiso de actualización" <?= $uCheck ?>><span class="flip-indecator" data-toggle-on="ON" data-toggle-off="OFF"></span>
                                  </label>
                                </div>
                            </td>
                            <td class="perm-toggle-cell"><div class="toggle-flip">
                                  <label>
                                    <input type="checkbox" name="modulos[<?= $i; ?>][d]" aria-label="<?= $titulo ?>: permiso de eliminación" <?= $dCheck ?>><span class="flip-indecator" data-toggle-on="ON" data-toggle-off="OFF"></span>
                                  </label>
                                </div>
                            </td>
                          </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>

                    <div class="text-center border-top pt-3">
                        <button class="btn btn-success px-4" type="submit">
                          <i class="fa fa-fw fa-lg fa-check-circle" aria-hidden="true"></i> Guardar permisos
                        </button>
                        <button class="btn btn-light border px-4" type="button" data-dismiss="modal">
                          <i class="app-menu__icon fas fa-sign-out-alt" aria-hidden="true"></i> Salir
                        </button>

                        <p class="perm-legend text-left mb-0 mt-3">
                          <span><span class="perm-dot perm-dot-r"></span><strong>Ver:</strong> acceder al módulo</span>
                          <span><span class="perm-dot perm-dot-w"></span><strong>Crear:</strong> registrar nuevos datos</span>
                          <span><span class="perm-dot perm-dot-u"></span><strong>Actualizar:</strong> modificar existentes</span>
                          <span><span class="perm-dot perm-dot-d"></span><strong>Eliminar:</strong> baja lógica de registros</span>
                        </p>
                    </div>
                  </form>
                </div>

              </div>
            </div>
        </div>

    </div>
  </div>
</div>
