<!-- Modal Formulario Módulo -->
<div class="modal fade" id="modalFormModulo" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header headerRegister">
                <h5 class="modal-title" id="titleModal">
                    <i class="fas fa-puzzle-piece"></i> Nuevo Módulo
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Doble cartilla: Formulario | Ayuda -->
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tabModuloForm" role="tab"><i class="fas fa-edit"></i> Formulario</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabModuloAyuda" role="tab"><i class="fas fa-question-circle"></i> Ayuda Campos</a></li>
                </ul>
                <div class="tab-content p-3 border border-top-0 rounded-bottom mb-3">
                    <div class="tab-pane fade show active" id="tabModuloForm" role="tabpanel">
                <form id="formModulo" name="formModulo" class="form-horizontal needs-validation" novalidate accept-charset="UTF-8">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" id="idModulo" name="idModulo" value="">

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Campos con <span class="text-danger">*</span> obligatorios. <small>Ver pestaña <b>Ayuda Campos</b> para detalle de cada campo.</small>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label for="txtTitulo">Título <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="txtTitulo" name="txtTitulo" placeholder="Ej: Gestión Módulos" required maxlength="60">
                            <div class="invalid-feedback">El título es obligatorio (3-60 chars)</div>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="txtOrden">Orden <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="txtOrden" name="txtOrden" placeholder="Ej: 80" value="0" required min="0" max="999">
                            <small class="form-text text-muted">Posición sidebar</small>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="txtRuta">Ruta <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="txtRuta" name="txtRuta" placeholder="Ej: /modulos" required maxlength="60" pattern="^/[a-z0-9_\-/]+$">
                            <small class="form-text text-muted">Minúsculas, <code>/</code> inicial, ej: <code>/inventario</code> <span class="text-danger d-none" id="rutaError">Formato inválido</span></small>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="txtIcono">Icono FontAwesome</label>
                            <input type="text" class="form-control" id="txtIcono" name="txtIcono" placeholder="Ej: fa-puzzle-piece" pattern="^fa-[a-z0-9\-]+$">
                            <small class="form-text text-muted">Prefijo <code>fa-</code> (ej: <code>fa-cube</code>) <i class="fa fa-puzzle-piece"></i> <span class="text-danger d-none" id="iconoError">Formato fa-xxx</span></small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="txtDescripcion">Descripción</label>
                        <textarea class="form-control" id="txtDescripcion" name="txtDescripcion" rows="2" placeholder="Descripción breve del módulo" maxlength="255"></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label for="listTipo">Tipo <span class="text-danger">*</span></label>
                            <select class="form-control selectpicker" id="listTipo" name="tipo" required>
                                <option value="modulo">Módulo (con controlador)</option>
                                <option value="grupo">Grupo (solo pestaña)</option>
                            </select>
                            <small class="form-text text-muted">Grupo no necesita ruta</small>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="listStatus">Estado <span class="text-danger">*</span></label>
                            <select class="form-control selectpicker" id="listStatus" name="listStatus" required>
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="chkImplemented">Implementado</label>
                            <div class="custom-control custom-checkbox mt-2">
                                <input type="checkbox" class="custom-control-input" id="chkImplemented" name="chkImplemented" value="1" checked>
                                <label class="custom-control-label" for="chkImplemented">Visible en menú</label>
                            </div>
                            <small class="form-text text-muted">Desmarcar para ocultar</small>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="listParent">Módulo Padre</label>
                            <select class="form-control selectpicker" data-live-search="true" id="listParent" name="listParent">
                                <option value="">-- Raíz --</option>
                            </select>
                            <small class="form-text text-muted">Treeview</small>
                        </div>
                    </div>

                    <div class="tile-footer bg-light p-3 mt-3 rounded">
                        <div class="row">
                            <div class="col-md-6">
                                <button id="btnActionForm" class="btn btn-primary btn-block" type="submit">
                                    <i class="fa fa-save"></i> <span id="btnText">Guardar</span>
                                </button>
                            </div>
                            <div class="col-md-6">
                                <button class="btn btn-danger btn-block" type="button" data-dismiss="modal">
                                    <i class="fa fa-times"></i> Cancelar
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
                    </div><!-- /tabModuloForm -->
                    <div class="tab-pane fade" id="tabModuloAyuda" role="tabpanel">
                        <div class="alert alert-primary"><i class="fas fa-book"></i> <b>Guía de configuración</b> — Cada campo controla un aspecto de <code>modulo</code> y <code>MenuMap.php</code>.</div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="thead-light"><tr><th width="20%">Campo</th><th>Qué hace</th><th>Cómo configurarlo</th></tr></thead>
                                <tbody>
                                    <tr><td><code>Título *</code></td><td>Label visible en <code>nav_admin.php</code> sidebar y título. Único en BD.</td><td>3-60 chars, Pascal/Capitalize, ej <code>Gestión Módulos</code>. Evitar duplicados.</td></tr>
                                    <tr><td><code>Ruta *</code></td><td>URL base `url('/ruta')` -> `http://.../APP/ruta`. Debe coincidir con `Controllers/{Nombre}.php`.</td><td>Minúsculas, iniciar con <code>/</code>, ej <code>/inventario</code>. Sin espacios. Vacío = 404.</td></tr>
                                    <tr><td><code>Icono</code></td><td>Clase FontAwesome `nav_admin.php:62` `<i class="fa fa-...">`</td><td>Con prefijo `fa-`, ej <code>fa-puzzle-piece</code>, <code>fa-cube</code>. Lista <a href="https://fontawesome.com/v4.7.0/icons/" target="_blank">fa 4.7</a></td></tr>
                                    <tr><td><code>Descripción</code></td><td>Texto ayuda interno, no visible en menú.</td><td>Opcional, max 255, ej <code>Gestión de inventario</code></td></tr>
                                    <tr><td><code>Orden *</code></td><td>Posición `ORDER BY orden ASC` `MenuMap.php:175`. Huecos 10 permiten insertar intermedios.</td><td>0-999, ej `Dashboard 10, Usuarios 20, Gestión 30`. Menor = arriba.</td></tr>
                                    <tr><td><code>Estado</code></td><td>`status` 1=Activo (visible si resto ok) / 0=Inactivo (oculto en todos lados, `WHERE status!=0`).</td><td>Activo para producción, Inactivo para deshabilitar sin borrar.</td></tr>
                                    <tr><td><code>Implementado</code></td><td>`implemented` 1=Sí / 0=No (WIP). `nav_admin.php:40` oculta si 0 aunque `status=1`.</td><td>Marcar Sí solo cuando `Controller` existe. Desmarcar para ocultar mientras desarrollas.</td></tr>
                                    <tr><td><code>Módulo Padre</code></td><td>`parent_id` jerarquía treeview `MenuMap.php:180` hijos dinámicos. `NULL` = Raíz top-level.</td><td>`-- Raíz --` = nivel superior. Seleccionar padre (ej `Catastro`) para que aparezca como submenú bajo él. Requiere `F5` para ver cambio.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="alert alert-warning mb-2"><b>Visible en menú requiere:</b> <code>status=1</code> + <code>implemented=1</code> + <code>isRouteImplemented(route) true</code> (`Controllers/{Segment}.php` existe) + <code>canRead(modId) r</code> permiso. Si falta uno, no se lista.</div>

                        <div class="card border-info">
                            <div class="card-header bg-info text-white py-1"><i class="fas fa-sitemap"></i> Cómo crear títulos, asignar controlador y hacer hijos (paso a paso)</div>
                            <div class="card-body p-2 small">
                                <p class="mb-2"><b>Concepto clave:</b> <code>Título</code> es solo etiqueta del menú. <code>Ruta</code> es la URL (<code>/inventario</code>) que el <code>Router Load.php:74</code> convierte en <code>Controllers/Inventario.php</code> <code>class Inventario</code>. Son independientes pero deben coincidir.</p>
                                <ol class="mb-2 pl-3">
                                    <li><b>Crear título padre (ej: Inventario):</b> <code>Nuevo Módulo</code> → <code>Título=Inventario</code> <code>Ruta=/inventario</code> <code>Icono=fa-cubes</code> <code>Parent=-- Raíz --</code> → <code>Guardar</code> → crea fila <code>modulo id 9</code>. Aún sin controlador, <code>MenuMap</code> lo oculta (<code>isRouteImplemented false</code>).</li>
                                    <li><b>Asignar controlador:</b> <code>Scaffolding</code> → <code>Nombre=Inventario</code> (PascalCase, sin espacios, 3-30 chars) → <code>Generar</code> → crea <code>Controllers/Inventario.php</code> + <code>Views/Inventario/inventario.php</code> + tabla. Ahora <code>isRouteImplemented('/inventario') true</code> → <code>F5</code> ya aparece en menú (si <code>r</code>).</li>
                                    <li><b>Crear título hijo (ej: Catálogo bajo Inventario):</b> <code>Nuevo Módulo</code> → <code>Título=Catálogo</code> <code>Ruta=/catalogo</code> <code>Parent=Inventario (id 9)</code> → <code>Guardar</code> → fila <code>modulo id 10 parent_id 9</code>. <code>MenuMap</code> lo agrupa como <code>children</code> de <code>Inventario</code> (treeview).</li>
                                    <li><b>Asignar controlador diferente al hijo:</b> <code>Scaffolding</code> → <code>Nombre=Catalogo</code> → genera <code>Controllers/Catalogo.php</code> (distinto de <code>Inventario.php</code>). Cada hijo tiene <b>su propio Controller/Model/View/JS</b> independiente, no comparte el del padre.</li>
                                </ol>
                                <div class="alert alert-light border small mb-0">
                                    <b>Ejemplo real:</b><br>
                                    <code>Inventario (id 9, /inventario, Raíz)</code> → Controller <code>Inventario.php</code> → <code>GET /inventario</code><br>
                                    <code>Catálogo (id 10, /catalogo, parent 9)</code> → Controller <code>Catalogo.php</code> → <code>GET /catalogo</code> (aparece como submenú bajo Inventario)<br>
                                    <b>Error que viste:</b> Cambiaste <code>Título</code> a <code>1</code> (falla <code>min:3</code>) y/o <code>Ruta</code> a <code>/1</code> (ruta debe iniciar con letra, Controller <code>1.php</code> inválido) → <code>404 Controlador no encontrado</code>. Usa <code>Título=Dt Prueba</code> <code>Ruta=/dt_prueba</code> (lower) y scaffolding <code>DtPrueba</code> (PascalCase).
                                </div>
                            </div>
                        </div>
                    </div>
                </div><!-- /tab-content -->
            </div>
        </div>
    </div>
</div>

<!-- Modal Ver Módulo -->
<div class="modal fade" id="modalViewModulo" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-puzzle-piece"></i> Detalle Módulo</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered table-striped">
                    <tr><th width="35%"><i class="fas fa-tag"></i> Título:</th><td id="celTitulo">-</td></tr>
                    <tr><th><i class="fas fa-link"></i> Ruta:</th><td id="celRuta">-</td></tr>
                    <tr><th><i class="fas fa-icons"></i> Icono:</th><td id="celIcono">-</td></tr>
                    <tr><th><i class="fas fa-sort-numeric-up"></i> Orden:</th><td id="celOrden">-</td></tr>
                    <tr><th><i class="fas fa-info"></i> Descripción:</th><td id="celDescripcion">-</td></tr>
                    <tr><th><i class="fas fa-toggle-on"></i> Estado:</th><td id="celEstado">-</td></tr>
                    <tr><th><i class="fas fa-check"></i> Implementado:</th><td id="celImplemented">-</td></tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fa fa-times"></i> Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Scaffolding con doble cartilla -->
<div class="modal fade" id="modalScaffold" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="fas fa-code"></i> Generar Scaffolding</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tabScaffoldForm" role="tab"><i class="fas fa-magic"></i> Generar</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabScaffoldAyuda" role="tab"><i class="fas fa-book"></i> Detalle Scaffolding</a></li>
                </ul>
                <div class="tab-content p-3 border border-top-0 rounded-bottom">
                    <div class="tab-pane fade show active" id="tabScaffoldForm" role="tabpanel">
                        <form id="formScaffold" name="formScaffold" accept-charset="UTF-8">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i> Fase 2: genera plantilla MVC lista para personalizar.
                            </div>
                            <div class="form-group">
                                <label for="txtScaffoldNombre">Nombre Módulo <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="txtScaffoldNombre" name="txtScaffoldNombre" placeholder="Ej: Inventario" required pattern="[A-Za-z][A-Za-z0-9_]{2,30}">
                                <small class="form-text text-muted">PascalCase: <code>Inventario</code> -> <code>Controllers/Inventario.php</code> + <code>Models/InventarioModel.php</code></small>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-warning btn-block"><i class="fas fa-magic"></i> Generar Módulo</button>
                            </div>
                        </form>
                        <div id="scaffoldResult" class="mt-3" style="display:none;">
                            <div class="alert alert-success"><i class="fas fa-check"></i> Archivos creados:</div>
                            <pre class="bg-light p-3" id="scaffoldFiles"></pre>
                            <small class="text-muted">La fila en <b>Gestión Módulos</b>, los permisos de <b>Administrador</b> y la entrada en <b>Gestión Menú</b> se crean automáticamente. Solo falta asignar permisos a otros roles y pulsar <code>F5</code>.</small>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="tabScaffoldAyuda" role="tabpanel">
                        <div class="alert alert-info"><i class="fas fa-cogs"></i> <b>Guía completa - Qué hace cada parte y cómo implementarla</b></div>

                        <div class="card mb-3 border-primary">
                            <div class="card-header bg-primary text-white"><i class="fas fa-route"></i> Flujo recomendado (2 fases)</div>
                            <div class="card-body p-2">
                                <ol class="mb-0 pl-3">
                                    <li><b>Generar (aquí, todo en uno):</b> Escribe <code>Inventario</code> (PascalCase) y pulsa <b>Generar</b>. Esto crea la fila <code>modulo</code> (<code>/inventario</code>), los permisos <code>Admin r/w/u/d</code>, los 6 ficheros, la tabla <code>inventario</code> vía <code>PDO exec</code> y la entrada en <code>menu_item</code> para el sidebar. Si la fila ya existía (creada antes en <b>Nuevo Módulo</b>), se reutiliza.</li>
                                    <li><b>Permisos:</b> Ve a <code>Roles → Permisos</code> y marca <code>r/w/u/d</code> del nuevo módulo para cada rol que deba verlo (el super admin ya tiene acceso).</li>
                                    <li><b>Personaliza:</b> Edita <code>allowedFields/rules</code> y vistas/JS según tu negocio y haz <code>F5</code>.</li>
                                </ol>
                            </div>
                        </div>

                        <h6><i class="fas fa-layer-group text-primary"></i> Detalle archivo por archivo</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="thead-light"><tr><th width="28%">Archivo Generado</th><th width="36%">Qué hace (qué crea)</th><th>Cómo implementarlo correctamente</th></tr></thead>
                                <tbody>
                                    <tr>
                                        <td><code>Controllers/{Nombre}.php</code><br><small class="text-muted">Ej: <code>Inventario.php</code></small></td>
                                        <td>Clase <code>{Nombre} extends Controllers</code> con 5 métodos listos: <code>index()</code> (vista), <code>get{Nombre}s()</code> ServerSide `draw/start/length/search/order` -> `count/selectPaginated` + `formatStatus/options`, <code>get{Nombre}(id)</code> `getById`, <code>set{Nombre}()</code> `POST+CSRF w/u` `strClean+validate`, <code>del{Nombre}()</code> `d+CSRF` `deleteById`. Guards <code>requireLogin, requirePermiso('r/w/u/d'), requireCsrf, getPermisos(MOD_*)</code></td>
                                        <td><b>1)</b> Nada que cambiar a mano: el controlador resuelve el <code>idmodulo</code> por <code>ruta</code> (<code>resolveModuloId('/inventario')</code>) sin constantes <code>MOD_*</code>. Solo verifica que exista la fila <code>SELECT idmodulo FROM modulo WHERE ruta='/inventario'</code> (el Scaffolding ya la crea).<br><b>2)</b> La <code>ruta</code> en <code>modulo</code> debe coincidir con <code>class Inventario</code> -> <code>/inventario</code> (Router `Load.php` `ucfirst` segment).<br><b>3)</b> Añade validación extra si tu tabla tiene más campos.</td>
                                    </tr>
                                    <tr>
                                        <td><code>Models/{Nombre}Model.php</code><br><small>Ej: <code>InventarioModel.php</code></small></td>
                                        <td><code>extends BaseModel</code> <code>table={lower} (ej inventario), pk=id, allowedFields=[nombre,descripcion,status], rules nombre required|unique</code> + métodos <code>count{Nombre}s(search), select{Nombre}sPaginated(start,length...), select{Nombre}s(), insert{Nombre}(data), update{Nombre}(id,data)</code> con <code>validate()</code> `RESPONSE_SUCCESS/EXISTS/ERROR`</td>
                                        <td>Añade tus columnas a <code>allowedFields</code> y <code>rules</code> (ej: <code>'precio'=>'required|numeric'</code>). Si añades columnas, ejecuta <code>ALTER TABLE inventario ADD COLUMN precio DECIMAL(10,2)</code> o edita la migración y re-ejecuta. El <code>table</code> debe coincidir con el SQL generado.</td>
                                    </tr>
                                    <tr>
                                        <td><code>Views/{Nombre}/{lower}.php</code></td>
                                        <td><code>headerAdmin($data); getModal('modal{Nombre}'); tile + table#table{Nombre} (ID|Nombre|Descripción|Estado|Acciones) + footerAdmin</code> DataTables `serverSide`</td>
                                        <td>Personaliza <code>&lt;th&gt;</code> según tu <code>SELECT *</code>. El <code>id="table{Nombre}"</code> debe coincidir con <code>functions_{lower}.js: table{Nombre}</code>. Hook <code>$data['page_functions_js']='functions_{lower}.js'</code> ya enlazado en `Controllers`.</td>
                                    </tr>
                                    <tr>
                                        <td><code>Assets/js/functions_{lower}.js</code></td>
                                        <td><code>initDataTable{Nombre}()</code> `POST /{Nombre}/get{Nombre}s dataSrc data`, `initForm` `fetch POST /{Nombre}/set{Nombre} FormData+csrf`, `fntView/Edit/Del(openModal)` con `safeSelectRefresh`, `swal`</td>
                                        <td>Ajusta <code>columns: [{data:"id"}, {data:"nombre"}...]</code> al orden de tu <code>SELECT</code>. Añade validación `if(!precio) swal...`. Usa siempre <code>base_url + "/{Nombre}/..."</code> y <code>CSRF_TOKEN</code> de <code>footer_admin.php:5</code>.</td>
                                    </tr>
                                    <tr>
                                        <td><code>Views/Template/Modals/modal{Nombre}.php</code></td>
                                        <td><code>#modalForm{Nombre}</code> form `csrf (hidden) + id (hidden) + nombre* + descripcion + status` + `headerRegister`</td>
                                        <td>Añade `<input name="precio">` según `allowedFields`. Mantén `name="csrf"` y `name="id"` (el JS y Controller los esperan). Si usas `selectpicker`, añade `class="selectpicker"` y `safeSelectRefresh` en `shown.bs.modal`.</td>
                                    </tr>
                                    <tr>
                                        <td><code>Database/migrations/create_{lower}_table.sql</code></td>
                                        <td><code>CREATE TABLE IF NOT EXISTS {tabla} (id PK, nombre VARCHAR100, descripcion TEXT, status TINYINT, created_at DATETIME)</code> `utf8mb4_unicode_ci`</td>
                                        <td><b>Ya ejecutado</b> automáticamente vía <code>ModuleScaffolder.php:130</code> `PDO exec` si tabla no existía. Para añadir campos: edita el `.sql` y ejecuta <code>mysql --default-character-set=utf8mb4 &lt; Database/migrations/create_{lower}_table.sql</code> o crea nueva migración <code>ALTER TABLE</code>.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="card border-success mb-2">
                            <div class="card-header bg-success text-white py-1"><i class="fas fa-check-circle"></i> Checklist post-generación (hazlo en orden)</div>
                            <div class="card-body p-2">
                                <ol class="mb-0 pl-3 small">
                                    <li>Verifica 6 ficheros en <code>Controllers/Models/Views/Assets/Database</code> (lista arriba en verde tras generar).</li>
                                    <li>Si no creaste fila en <b>Gestión Módulos</b>, créala ahora: <code>Título=Inventario, Ruta=/inventario, Icono=fa-cubes, Orden=85, Implemented=Sí</code>.</li>
                                    <li>Asigna permisos: <code>Roles</code> -> tu rol -> marca <code>r/w/u/d</code> para el nuevo <code>idmodulo</code> (o usa super admin <code>naraservices</code> que tiene bypass).</li>
                                    <li><code>F5</code> -> debe aparecer en sidebar <code>nav_admin.php</code> si <code>status1+implemented1+isRouteImplemented true</code> (existe <code>Controllers/Inventario.php</code>).</li>
                                    <li>Entra <code>/inventario</code> -> verás plantilla DataTables vacía + botón <b>Nuevo</b> -> crea un registro de prueba -> debe guardarse sin <code>500</code>.</li>
                                    <li>Personaliza: añade columnas en tabla + <code>allowedFields/rules</code> + vista <code>&lt;th&gt;</code> + JS <code>columns</code> + modal inputs.</li>
                                </ol>
                            </div>
                        </div>
                        <div class="alert alert-warning mb-0 small"><i class="fas fa-exclamation-triangle"></i> <b>Errores comunes:</b> <code>404</code> -> ruta no coincide con `Controllers/{Nombre}.php` (Router `ucfirst`); <code>403</code> -> falta permiso `r` en `permisos`; <code>500 Error interno</code> -> revisa `php_error.log` y `BaseModel validate` (campo `unique` duplicado); menú no aparece -> revisa `implemented=1`, `status=1` y que `Controllers/{Nombre}.php` exista (`isRouteImplemented`).</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
