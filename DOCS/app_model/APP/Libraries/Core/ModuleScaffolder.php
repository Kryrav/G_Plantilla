<?php
// ============================================================================
// ModuleScaffolder.php - Generador de módulos CleanMVC (Fase 2)
// Crea estructura MVC básica para un nuevo módulo a partir de plantilla
// Uso: (new ModuleScaffolder())->generate('Inventario', ['titulo'=>'Inventario', 'ruta'=>'/inventario'])
// ============================================================================

class ModuleScaffolder
{
    private string $basePath;

    public function __construct(string $basePath = null)
    {
        // APP/ es base por defecto (donde está index.php)
        $this->basePath = $basePath ?? dirname(__DIR__, 2); // APP/
    }

    /**
     * Genera ficheros para un nuevo módulo.
     *
     * @param string $nombre PascalCase ej: Inventario
     * @param array $opts ['titulo'=>..., 'ruta'=>..., 'icono'=>..., 'descripcion'=>...]
     * @return array ['success'=>bool, 'files'=>array, 'message'=>string]
     */
    public function generate(string $nombre, array $opts = []): array
    {
        $nombre = ucfirst(trim($nombre));
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]{2,30}$/', $nombre)) {
            return ['success'=>false, 'message'=>'Nombre inválido. Use PascalCase 3-30 chars'];
        }

        $lower = strtolower($nombre);
        $titulo = $opts['titulo'] ?? $nombre;
        $ruta = $opts['ruta'] ?? '/' . $lower;
        $icono = $opts['icono'] ?? 'fa-cube';
        $descripcion = $opts['descripcion'] ?? "Gestión de {$titulo}";
        $tabla = $opts['tabla'] ?? $lower;

        $files = [];
        $errors = [];

        // 1. Controller
        $ctrlPath = $this->basePath . "/Controllers/{$nombre}.php";
        if (is_file($ctrlPath)) {
            $errors[] = "Controller ya existe: {$ctrlPath}";
        } else {
            $content = $this->templateController($nombre, $lower, $titulo);
            if ($this->writeFile($ctrlPath, $content)) {
                $files[] = "Controllers/{$nombre}.php";
            } else {
                $errors[] = "No se pudo crear Controller";
            }
        }

        // 2. Model
        $modelPath = $this->basePath . "/Models/{$nombre}Model.php";
        if (is_file($modelPath)) {
            $errors[] = "Model ya existe: {$modelPath}";
        } else {
            $content = $this->templateModel($nombre, $tabla);
            if ($this->writeFile($modelPath, $content)) {
                $files[] = "Models/{$nombre}Model.php";
            } else {
                $errors[] = "No se pudo crear Model";
            }
        }

        // 3. View directorio + archivo
        $viewDir = $this->basePath . "/Views/{$nombre}";
        if (!is_dir($viewDir)) {
            @mkdir($viewDir, 0777, true);
        }
        $viewPath = $viewDir . "/{$lower}.php";
        if (is_file($viewPath)) {
            $errors[] = "View ya existe: {$viewPath}";
        } else {
            $content = $this->templateView($nombre, $lower, $titulo);
            if ($this->writeFile($viewPath, $content)) {
                $files[] = "Views/{$nombre}/{$lower}.php";
            } else {
                $errors[] = "No se pudo crear View";
            }
        }

        // 4. JS
        $jsPath = $this->basePath . "/Assets/js/functions_{$lower}.js";
        if (is_file($jsPath)) {
            $errors[] = "JS ya existe: {$jsPath}";
        } else {
            $content = $this->templateJs($nombre, $lower);
            if ($this->writeFile($jsPath, $content)) {
                $files[] = "Assets/js/functions_{$lower}.js";
            } else {
                $errors[] = "No se pudo crear JS";
            }
        }

        // 5. Modal
        $modalPath = $this->basePath . "/Views/Template/Modals/modal" . $nombre . ".php";
        if (is_file($modalPath)) {
            $errors[] = "Modal ya existe";
        } else {
            $content = $this->templateModal($nombre, $lower);
            if ($this->writeFile($modalPath, $content)) {
                $files[] = "Views/Template/Modals/modal{$nombre}.php";
            } else {
                $errors[] = "No se pudo crear Modal";
            }
        }

        // 6. SQL migración tabla base
        $sqlPath = $this->basePath . "/Database/migrations/create_{$lower}_table.sql";
        $sqlExecuted = false;
        if (!is_file($sqlPath)) {
            $content = $this->templateSql($tabla, $titulo);
            @mkdir(dirname($sqlPath), 0777, true);
            if ($this->writeFile($sqlPath, $content)) {
                $files[] = "Database/migrations/create_{$lower}_table.sql";
                // Intentar ejecutar inmediatamente la migración (Fase 2 auto)
                try {
                    if (class_exists('Conexion')) {
                        $pdo = Conexion::getInstance()->getConnection();
                        $pdo->exec($content);
                        $sqlExecuted = true;
                    }
                } catch (Throwable $e) {
                    error_log("[Scaffolder] No se pudo ejecutar migración {$tabla}: " . $e->getMessage());
                }
            }
        } else {
            // Si ya existe, intentar ejecutar si tabla no existe
            try {
                if (class_exists('Conexion')) {
                    $pdo = Conexion::getInstance()->getConnection();
                    $check = $pdo->query("SHOW TABLES LIKE '{$tabla}'")->fetch();
                    if (!$check) {
                        $sql = file_get_contents($sqlPath);
                        $pdo->exec($sql);
                        $sqlExecuted = true;
                    }
                }
            } catch (Throwable $e) {}
        }

        if (!empty($errors) && empty($files)) {
            return ['success'=>false, 'message'=>implode('; ', $errors), 'files'=>[]];
        }

        $msg = empty($errors)
            ? "Módulo {$nombre} generado: " . count($files) . " ficheros"
            : "Módulo {$nombre} parcial: " . implode('; ', $errors);

        return ['success'=>!empty($files), 'message'=>$msg, 'files'=>$files, 'errors'=>$errors];
    }

    private function writeFile(string $path, string $content): bool
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        return file_put_contents($path, $content) !== false;
    }

    private function templateController(string $nombre, string $lower, string $titulo): string
    {
        $gen = date('Y-m-d H:i');
        return <<<PHP
 <?php
/**
 * {$nombre}.php - Controlador autogenerado por ModuleScaffolder
 * Título: {$titulo} | Ruta: /{$lower} | Tabla: {$lower}
 * Generado: {$gen}
 * ============================================================================
 * CONTROL DE ACCESO Y PERMISOS - Documentado para el equipo
 * ============================================================================
 * 1. requireLogin() en __construct: si \$_SESSION['login'] vacío -> header Location /login + exit
 *    (Controllers.php:54). Sin esto, acceso anónimo llega al método.
 * 2. getPermisos(\$modId): carga \$_SESSION['permisos'][idmodulo]=[r,w,u,d] y \$_SESSION['permisosMod']
 *    desde PermisosModel.php:119 SELECT JOIN modulo. \$modId se resuelve dinámicamente
 *    por ruta '/{$lower}' para no hardcodear MOD_*. Si no existe fila permisos, r=0.
 * 3. requirePermiso('r'|'w'|'u'|'d'): en cada método, superadmin idrol1 bypass, sino
 *    empty(permisosMod[key]) -> jsonResponse 403. Usar 'r' para index/get, 'w' crear, 'u' editar, 'd' borrar.
 * 4. requireCsrf(): en POST (set/del) compara hash_equals(\$_SESSION['csrf_token'], \$_POST['csrf'])
 *    Token 64hex generado en index() si empty. Modal debe tener <input name="csrf" value="<?= htmlspecialchars(\$_SESSION['csrf_token']) ?>">
 * 5. Configurar permisos: Gestión Módulos -> Scaffolding crea fila modulo (id N) + auto permisos (1,N,1,1,1,1)
 *    para Admin + entrada en menu_item para el sidebar. Si generas archivos manualmente, crea la fila
 *    modulo con la misma ruta '/{$lower}' para obtener id N.
 *    Para otros roles: Roles -> Permisos -> marcar r/w/u/d para N -> POST /permisos/setPermisos -> nav_admin canRead(N) r
 *    NOTA: \$modId=0 (sin fila modulo) => getPermisos(0) vacío => solo superadmin (idrol 1) accede.
 * ============================================================================
 */

class {$nombre} extends Controllers
{
    public function __construct()
    {
        parent::__construct();
        \$this->requireLogin();
        // Permiso dinámico: busca idmodulo por ruta (evita hardcode MOD_*).
        // Si la fila modulo aún no existe (\$modId=0), getPermisos(0) deja permisosMod vacío:
        // solo superadmin accede hasta registrar el módulo en Gestión Módulos.
        \$modId = \$this->resolveModuloId('/{$lower}');
        getPermisos(\$modId);
    }

    private function resolveModuloId(string \$ruta): int
    {
        try {
            \$row = \$this->model->select("SELECT idmodulo FROM modulo WHERE ruta = ? LIMIT 1", [\$ruta]);
            return (int)(\$row['idmodulo'] ?? 0);
        } catch (Throwable \$e) { return 0; }
    }

    private function requirePermiso(string \$key): void
    {
        if ((int)(\$_SESSION['userData']['idrol'] ?? 0) === 1) { return; }
        if (empty(\$_SESSION['permisosMod'][\$key])) {
            \$this->jsonResponse(['status'=>false,'msg'=>'No tiene permisos para esta acción'], 403);
        }
    }

    private function requireCsrf(): void
    {
        \$enviado = \$_POST['csrf'] ?? '';
        \$sesion = \$_SESSION['csrf_token'] ?? '';
        if (\$sesion === '' || !hash_equals(\$sesion, \$enviado)) {
            \$this->jsonResponse(['status'=>false,'msg'=>'Token de seguridad inválido. Recargue la página'], 403);
        }
    }

    public function index()
    {
        \$this->requirePermiso('r');
        if (empty(\$_SESSION['csrf_token'])) { \$_SESSION['csrf_token'] = token(); }
        \$data['page_tag'] = "{$titulo}";
        \$data['page_title'] = "{$titulo}";
        \$data['page_name'] = "{$lower}";
        \$data['page_functions_js'] = "functions_{$lower}.js";
        \$data['header'] = [
            'icon' => 'fa-cube',
            'title' => '{$titulo}',
            'sub' => 'Gestión de {$titulo}',
            'actions' => '<button class="btn btn-primary ml-3 align-self-center" type="button" onclick="openModal{$nombre}();"><i class="fas fa-plus-circle mr-1"></i> Nuevo</button>'
        ];
        \$this->views->getView(\$this, "{$lower}", \$data);
    }

    public function get{$nombre}s(): void
    {
        \$this->requirePermiso('r');
        if (isset(\$_POST['draw'])) {
            \$draw = (int)(\$_POST['draw'] ?? 0);
            \$start = max(0, (int)(\$_POST['start'] ?? 0));
            \$length = (int)(\$_POST['length'] ?? 10);
            if (\$length <=0 || \$length>100) { \$length=10; }
            \$search = substr(trim((string)(\$_POST['search']['value'] ?? '')),0,80);
            \$orderIdx = (int)(\$_POST['order'][0]['column'] ?? 0);
            \$orderDir = strtolower((string)(\$_POST['order'][0]['dir'] ?? 'asc'))==='desc'?'DESC':'ASC';
            \$columns = ['id','nombre','status'];
            \$orderCol = \$columns[\$orderIdx] ?? 'id';
            \$recordsTotal = method_exists(\$this->model,'count{$nombre}s') ? \$this->model->count{$nombre}s('') : 0;
            \$recordsFiltered = \$search==='' ? \$recordsTotal : (method_exists(\$this->model,'count{$nombre}s') ? \$this->model->count{$nombre}s(\$search) : 0);
            \$rows = method_exists(\$this->model,'select{$nombre}sPaginated') ? \$this->model->select{$nombre}sPaginated(\$start,\$length,\$search,\$orderCol,\$orderDir) : [];
            foreach (\$rows as \$i=>\$row) {
                \$rows[\$i]['status'] = ((int)\$row['status']===1) ? '<span class="badge badge-success">Activo</span>' : '<span class="badge badge-danger">Inactivo</span>';
                \$rows[\$i]['options'] = '<div class="text-center"><button class="btn btn-info btn-sm" onclick="fntView{$nombre}('.(int)\$row['id'].')"><i class="far fa-eye"></i></button> <button class="btn btn-primary btn-sm" onclick="fntEdit{$nombre}('.(int)\$row['id'].')"><i class="fas fa-pencil-alt"></i></button> <button class="btn btn-danger btn-sm" onclick="fntDel{$nombre}('.(int)\$row['id'].')"><i class="far fa-trash-alt"></i></button></div>';
            }
            \$this->jsonResponse(['draw'=>\$draw,'recordsTotal'=>\$recordsTotal,'recordsFiltered'=>\$recordsFiltered,'data'=>\$rows]);
        }
        \$data = method_exists(\$this->model,'select{$nombre}s') ? \$this->model->select{$nombre}s() : [];
        \$this->jsonResponse(\$data);
    }

    public function get{$nombre}(int \$id): void
    {
        \$this->requirePermiso('r');
        if (\$id<=0) { \$this->jsonResponse(['status'=>false,'msg'=>'ID inválido'],400); }
        \$data = \$this->model->getById(\$id);
        if (empty(\$data)) { \$this->jsonResponse(['status'=>false,'msg'=>'No encontrado'],404); }
        \$this->jsonResponse(['status'=>true,'data'=>\$data]);
    }

    public function set{$nombre}(): void
    {
        if (\$_SERVER['REQUEST_METHOD'] !== 'POST') { \$this->jsonResponse(['status'=>false,'msg'=>'Método no permitido'],405); }
        \$this->requireCsrf();
        \$id = (int)(\$_POST['id'] ?? 0);
        \$this->requirePermiso(\$id===0?'w':'u');
        \$nombreVal = strClean(\$_POST['nombre'] ?? '');
        if (\$nombreVal==='') { \$this->jsonResponse(['status'=>false,'msg'=>'El nombre es obligatorio'],400); }
        \$data = ['nombre'=>\$nombreVal, 'descripcion'=>strClean(\$_POST['descripcion'] ?? ''), 'status'=>(int)(\$_POST['status'] ?? 1)];
        try {
            \$result = \$id===0 ? \$this->model->insert{$nombre}(\$data) : \$this->model->update{$nombre}(\$id, \$data);
            switch (\$result['status'] ?? RESPONSE_ERROR) {
                case RESPONSE_SUCCESS:
                    \$this->jsonResponse(['status'=>true,'msg'=>\$result['message'] ?? 'Guardado correctamente']);
                    break;
                case RESPONSE_EXISTS:
                    \$this->jsonResponse(['status'=>false,'msg'=>\$result['message'] ?? 'Ya existe'],400);
                    break;
                default:
                    \$extra = isset(\$result['errors']) ? ' Revise: '.implode(', ', array_keys(\$result['errors'])).'.' : '';
                    \$this->jsonResponse(['status'=>false,'msg'=>(\$result['message'] ?? 'No fue posible guardar').\$extra],400);
            }
        } catch (Throwable \$e) {
            error_log("[{$nombre}] set: ".\$e->getMessage());
            \$this->jsonResponse(['status'=>false,'msg'=>'Error interno'],500);
        }
    }

    public function del{$nombre}(): void
    {
        if (\$_SERVER['REQUEST_METHOD'] !== 'POST') { \$this->jsonResponse(['status'=>false,'msg'=>'Método no permitido'],405); }
        \$this->requirePermiso('d');
        \$this->requireCsrf();
        \$id = (int)(\$_POST['id'] ?? 0);
        if (\$id<=0) { \$this->jsonResponse(['status'=>false,'msg'=>'ID inválido'],400); }
        \$ok = \$this->model->deleteById(\$id);
        if (\$ok) { \$this->jsonResponse(['status'=>true,'msg'=>'Eliminado correctamente']); }
        \$this->jsonResponse(['status'=>false,'msg'=>'No se pudo eliminar'],400);
    }
}
PHP;
    }

    private function templateModel(string $nombre, string $tabla): string
    {
        return <<<PHP
<?php
/**
 * {$nombre}Model.php - Modelo autogenerado
 * Tabla: {$tabla} | Extiende BaseModel (table, allowedFields, rules, validate)
 * ============================================================================
 * PERMISOS: Este modelo NO gestiona permisos (lo hace Controller via getPermisos).
 * El Controller resuelve idmodulo por ruta y carga \$_SESSION['permisosMod'].
 * Para que Roles vea este módulo, debe existir fila modulo (id N, ruta /{$tabla})
 * y permisos (rolid, N, r/w/u/d). Gestión Módulos lo crea auto para Admin.
 * ============================================================================
 */

class {$nombre}Model extends BaseModel
{
    protected \$table = '{$tabla}';
    protected \$primaryKey = 'id';
    protected \$allowedFields = ['nombre','descripcion','status'];
    protected \$rules = [
        'nombre' => 'required|min:2|max:100|unique',
        'descripcion' => 'max:255',
        'status' => 'required|int'
    ];

    public function __construct()
    {
        parent::__construct();
    }

    public function count{$nombre}s(string \$search=''): int
    {
        try {
            \$sql = "SELECT COUNT(*) AS total FROM {\$this->table} WHERE status != 0";
            \$params=[];
            if(trim(\$search)!==''){
                \$sql .= " AND (nombre LIKE ? OR descripcion LIKE ?)";
                \$like='%'.trim(\$search).'%';
                \$params= [\$like,\$like];
            }
            \$row=\$this->select(\$sql,\$params);
            return (int)(\$row['total'] ?? 0);
        } catch(Exception \$e){ return 0; }
    }

    public function select{$nombre}sPaginated(int \$start,int \$length,string \$search,string \$orderCol,string \$orderDir): array
    {
        try {
            \$allowed=['id','nombre','status'];
            if(!in_array(\$orderCol,\$allowed,true)){\$orderCol='id';}
            \$orderDir=strtoupper(\$orderDir)==='DESC'?'DESC':'ASC';
            \$start=max(0,\$start); \$length=(int)\$length; if(\$length<=0||\$length>100){\$length=10;}
            \$sql="SELECT * FROM {\$this->table} WHERE status != 0";
            \$params=[];
            if(trim(\$search)!==''){
                \$sql .= " AND (nombre LIKE ? OR descripcion LIKE ?)";
                \$like='%'.trim(\$search).'%';
                \$params= [\$like,\$like];
            }
            \$sql .= " ORDER BY {\$orderCol} {\$orderDir} LIMIT ? OFFSET ?";
            \$params[]=\$length; \$params[]=\$start;
            return \$this->select_all(\$sql,\$params);
        } catch(Exception \$e){ return []; }
    }

    public function select{$nombre}s(): array
    {
        return \$this->select_all("SELECT * FROM {\$this->table} WHERE status != 0 ORDER BY id DESC");
    }

    public function insert{$nombre}(array \$data): array
    {
        \$errors = \$this->validate(\$data);
        if (!empty(\$errors)) { return ['status'=>RESPONSE_ERROR, 'message'=>'Errores de validación', 'errors'=>\$errors]; }
        try {
            \$sql = "INSERT INTO {\$this->table} (nombre, descripcion, status) VALUES (?, ?, ?)";
            \$params = [\$data['nombre'], \$data['descripcion'] ?? null, (int)(\$data['status'] ?? 1)];
            \$id = \$this->insert(\$sql, \$params);
            if (\$id === false) { return ['status'=>RESPONSE_ERROR, 'message'=>'No fue posible guardar']; }
            return ['status'=>RESPONSE_SUCCESS, 'message'=>'Creado correctamente', 'data'=>['id'=>\$id]];
        } catch (Exception \$e) {
            if (strpos(\$e->getMessage(), 'Duplicate') !== false) { return ['status'=>RESPONSE_EXISTS, 'message'=>'Ya existe un registro con ese nombre']; }
            error_log("[{$nombre}Model] insert: ".\$e->getMessage());
            return ['status'=>RESPONSE_ERROR, 'message'=>'Error al guardar'];
        }
    }

    public function update{$nombre}(int \$id, array \$data): array
    {
        \$existe = \$this->getById(\$id);
        if (!\$existe) { return ['status'=>RESPONSE_NOT_FOUND, 'message'=>'No encontrado']; }
        \$data[\$this->primaryKey] = \$id;
        \$errors = \$this->validate(\$data, true);
        if (!empty(\$errors)) { return ['status'=>RESPONSE_ERROR, 'message'=>'Errores de validación', 'errors'=>\$errors]; }
        try {
            \$final = [];
            foreach (\$this->allowedFields as \$f) { \$final[\$f] = array_key_exists(\$f, \$data) ? \$data[\$f] : (\$existe[\$f] ?? null); }
            \$sql = "UPDATE {\$this->table} SET nombre=?, descripcion=?, status=? WHERE {\$this->primaryKey}=?";
            \$params = [\$final['nombre'], \$final['descripcion'], (int)(\$final['status'] ?? 1), \$id];
            \$ok = \$this->update(\$sql, \$params);
            return \$ok ? ['status'=>RESPONSE_SUCCESS, 'message'=>'Actualizado correctamente'] : ['status'=>RESPONSE_ERROR, 'message'=>'No fue posible actualizar'];
        } catch (Exception \$e) {
            if (strpos(\$e->getMessage(), 'Duplicate') !== false) { return ['status'=>RESPONSE_EXISTS, 'message'=>'Ya existe un registro con ese nombre']; }
            error_log("[{$nombre}Model] update: ".\$e->getMessage());
            return ['status'=>RESPONSE_ERROR, 'message'=>'Error al actualizar'];
        }
    }
}
PHP;
    }

    private function templateView(string $nombre, string $lower, string $titulo): string
    {
        return <<<PHP
<?php
/**
 * Views/{$nombre}/{$lower}.php - Vista autogenerada con partial estándar
 * Requiere: headerAdmin, page_header partial, footerAdmin, modal{$nombre}
 * Header viene desde Controller::index() via \$data['header'] (icon/title/sub/actions)
 * Permisos en vista: usa \$canRead = !empty(\$_SESSION['permisosMod']['w']) para ocultar botones
 * Ej: <?php if(\$canRead): ?><button onclick="openModal{$nombre}()">Nuevo</button><?php endif; ?>
 * No olvides getModal('modal{$nombre}',\$data) para que el JS encuentre #form{$nombre}
 */
headerAdmin(\$data);
getModal('modal{$nombre}', \$data);
?>
<main class="app-content">
<?php include app_views_path('Template/Partials/page_header.php'); // lee \$data['header'] ?>
  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="tile-body">
          <div class="table-responsive">
            <table class="table table-hover table-bordered rol-table" id="table{$nombre}" width="100%">
              <thead><tr><th>ID</th><th>Nombre</th><th>Descripción</th><th>Estado</th><th class="text-center">Acciones</th></tr></thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php footerAdmin(\$data); ?>
PHP;
    }

    private function templateJs(string $nombre, string $lower): string
    {
        return <<<JS
/**
 * functions_{$lower}.js - JS autogenerado para {$nombre}
 * Patrón: functions_modulos.js ServerSide
 * Permisos: JS no decide permisos, solo oculta botones si PHP no los renderizó.
 * CSRF: FormData incluye <input name="csrf" value="<?= htmlspecialchars(\$_SESSION['csrf_token']) ?>"> y se envía via fetch
 *       Controller valida hash_equals. Si falta, 403 Token inválido.
 */
let table{$nombre};
function setLoading{$nombre}(on){ try{ var el = document.querySelector("#divLoading"); if(el){ el.style.display = on ? "flex" : "none"; } }catch(e){} }

document.addEventListener('DOMContentLoaded', function(){
    if(document.querySelector("#table{$nombre}")){
        initDataTable{$nombre}();
    }
    let form = document.querySelector("#form{$nombre}");
    if(form){
        form.onsubmit = async function(e){
            e.preventDefault();
            let nombre = form.querySelector('[name=\"nombre\"]')?.value.trim();
            if(!nombre){ swal("Atención","El nombre es obligatorio","warning"); return; }
            setLoading{$nombre}(true);
            try{
                let fd = new FormData(form);
                let r = await fetch(base_url + "/{$nombre}/set{$nombre}", {method:"POST", body:fd});
                let data = await r.json();
                setLoading{$nombre}(false);
                if(data.status){
                    if(table{$nombre}) table{$nombre}.ajax.reload(null,false);
                    \$('#modalForm{$nombre}').modal('hide');
                    form.reset();
                    swal("Éxito", data.msg, "success");
                } else swal("Error", data.msg, "error");
            } catch(err){ setLoading{$nombre}(false); swal("Error", err.message, "error"); }
        };
    }
});

function initDataTable{$nombre}(){
    if(\$.fn.DataTable.isDataTable('#table{$nombre}')) \$('#table{$nombre}').DataTable().destroy();
    table{$nombre} = \$('#table{$nombre}').DataTable({
        processing:true, serverSide:true,
        language:{url:"//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"},
        ajax:{url: base_url + "/{$nombre}/get{$nombre}s", type:"POST", dataSrc:"data"},
        columns:[
            {data:"id", className:"text-center"},
            {data:"nombre"},
            {data:"descripcion"},
            {data:"status", className:"text-center"},
            {data:"options", className:"text-center", orderable:false}
        ],
        dom:"<'row'<'col-sm-6'l><'col-sm-6'f>><'row'<'col-sm-12'tr>><'row'<'col-sm-5'i><'col-sm-7'p>>",
        responsive:true, bDestroy:true, iDisplayLength:10, order:[[0,"desc"]]
    });
    window["table{$nombre}"] = table{$nombre};
}

function fntView{$nombre}(id){
    fetch(base_url + "/{$nombre}/get{$nombre}/"+id).then(r=>r.json()).then(d=>{
        if(d.status){ swal("Detalle", JSON.stringify(d.data), "info"); } else swal("Error", d.msg, "error");
    });
}
function fntEdit{$nombre}(id){
    fetch(base_url + "/{$nombre}/get{$nombre}/"+id).then(r=>r.json()).then(d=>{
        if(d.status){
            let m=d.data;
            document.querySelector("#form{$nombre} [name='id']").value = m.id;
            document.querySelector("#form{$nombre} [name='nombre']").value = m.nombre;
            document.querySelector("#form{$nombre} [name='descripcion']").value = m.descripcion;
            \$('#modalForm{$nombre}').modal('show');
        }
    });
}
function fntDel{$nombre}(id){
    swal({title:"Eliminar", text:"¿Eliminar registro?", type:"warning", showCancelButton:true, confirmButtonText:"Sí"}, function(isConfirm){
        if(isConfirm){
            let fd=new FormData(); fd.append("id",id); fd.append("csrf", typeof CSRF_TOKEN!=="undefined"?CSRF_TOKEN:"");
            fetch(base_url + "/{$nombre}/del{$nombre}", {method:"POST", body:fd}).then(r=>r.json()).then(d=>{
                if(d.status){ table{$nombre}.ajax.reload(); swal("Eliminado", d.msg, "success"); } else swal("Error", d.msg, "error");
            });
        }
    });
}
function openModal{$nombre}(){
    let form=document.querySelector("#form{$nombre}");
    if(form){ form.reset(); let idField=form.querySelector("[name='id']"); if(idField) idField.value=""; }
    \$('#modalForm{$nombre}').modal('show');
}
JS;
    }

    private function templateModal(string $nombre, string $lower): string
    {
        return <<<PHP
<!-- Modal {$nombre} autogenerado - Fase 2 CRUD
     Permisos: El Controller decide si muestra botón Nuevo/Editar/Borrar según permisosMod.
     Este modal siempre incluye csrf hidden para que JS lo envíe y Controller valide requireCsrf().
     Si falta csrf, el POST dará 403 Token inválido.
-->
<div class="modal fade" id="modalForm{$nombre}" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header headerRegister">
        <h5 class="modal-title"><i class="fa fa-cube"></i> {$nombre}</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <form id="form{$nombre}" name="form{$nombre}" class="needs-validation" novalidate>
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(\$_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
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
PHP;
    }

    private function templateSql(string $tabla, string $titulo): string
    {
        return <<<SQL
-- Migración autogenerada para {$titulo} (tabla {$tabla})
CREATE TABLE IF NOT EXISTS `{$tabla}` (
  `id` BIGINT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL,
  `descripcion` TEXT,
  `status` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;
    }
}
