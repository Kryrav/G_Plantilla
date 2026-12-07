<?php
/**
 * Manual.php - Controlador autogenerado por ModuleScaffolder
 * Título: Manual Desarrollador | Ruta: /manual
 * Generado: {date('Y-m-d H:i')}
 */

class Manual extends Controllers
{
    public function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        getPermisos(MenuMap::MOD_MANUAL);
    }

    public function index()
    {
        $this->requirePermiso('r');
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = token(); }
        $data['page_tag'] = "Manual del Desarrollador - CleanMVC";
        $data['page_title'] = "Manual del Desarrollador";
        $data['page_name'] = "manual";
        $data['page_functions_js'] = ""; // Manual es estático, no necesita DataTables
        $data['header'] = [
            'icon' => 'fa-book',
            'title' => 'Manual del Desarrollador',
            'sub' => 'Guía completa - Framework CleanMVC v1.0-base | Plantilla de enseñanza',
            'actions' => '<a href="'.url('/modulos').'" class="btn btn-outline-primary ml-3 align-self-center"><i class="fas fa-puzzle-piece"></i> Gestión Módulos</a>'
        ];
        $this->views->getView($this, "manual", $data);
    }

    /**
     * Vista extensible por sección: /manual/seccion/intro
     * Cada sección tiene su propio View en Views/Manual/secciones/{slug}.php
     * Permite desarrollo independiente y profundo por tema
     */
    public function seccion(string $slug = ''): void
    {
        $this->requirePermiso('r');
        $slug = strtolower(trim($slug));
        $slug = preg_replace('/[^a-z0-9_\-]/', '', $slug);
        $allowed = ['intro','estructura','arquitectura','flujo','config','bd','modelos','controladores','vistas','helpers','seguridad','crear','editar','herramientas','framework','auth','rbac','router','errores','datatables','uploads','correo','migraciones','entorno'];
        if ($slug === '' || !in_array($slug, $allowed, true)) {
            $this->jsonResponse(['status'=>false,'msg'=>'Sección no encontrada'], 404);
        }
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = token(); }
        $data['page_tag'] = "Manual - " . ucfirst($slug);
        $data['page_title'] = "Manual - " . ucfirst($slug);
        $data['page_name'] = "manual";
        $data['slug'] = $slug;
        // Cargar vista específica: Views/Manual/secciones/{slug}.php
        // Views.php espera Views/{Controller}/{view}.php, para subcarpeta usamos "secciones/{slug}"
        $this->views->getView($this, "secciones/{$slug}", $data);
    }

    public function getManuals(): void
    {
        $this->requirePermiso('r');
        if (isset($_POST['draw'])) {
            $draw = (int)($_POST['draw'] ?? 0);
            $start = max(0, (int)($_POST['start'] ?? 0));
            $length = (int)($_POST['length'] ?? 10);
            if ($length <=0 || $length>100) { $length=10; }
            $search = substr(trim((string)($_POST['search']['value'] ?? '')),0,80);
            $orderIdx = (int)($_POST['order'][0]['column'] ?? 0);
            $orderDir = strtolower((string)($_POST['order'][0]['dir'] ?? 'asc'))==='desc'?'DESC':'ASC';
            $columns = ['id','nombre','status'];
            $orderCol = $columns[$orderIdx] ?? 'id';
            $recordsTotal = method_exists($this->model,'countManuals') ? $this->model->countManuals('') : 0;
            $recordsFiltered = $search==='' ? $recordsTotal : (method_exists($this->model,'countManuals') ? $this->model->countManuals($search) : 0);
            $rows = method_exists($this->model,'selectManualsPaginated') ? $this->model->selectManualsPaginated($start,$length,$search,$orderCol,$orderDir) : [];
            foreach ($rows as $i=>$row) {
                $rows[$i]['status'] = ((int)$row['status']===1) ? '<span class="badge badge-success">Activo</span>' : '<span class="badge badge-danger">Inactivo</span>';
                $rows[$i]['options'] = '<div class="text-center"><button class="btn btn-info btn-sm" onclick="fntViewManual('.(int)$row['id'].')"><i class="far fa-eye"></i></button> <button class="btn btn-primary btn-sm" onclick="fntEditManual('.(int)$row['id'].')"><i class="fas fa-pencil-alt"></i></button> <button class="btn btn-danger btn-sm" onclick="fntDelManual('.(int)$row['id'].')"><i class="far fa-trash-alt"></i></button></div>';
            }
            $this->jsonResponse(['draw'=>$draw,'recordsTotal'=>$recordsTotal,'recordsFiltered'=>$recordsFiltered,'data'=>$rows]);
        }
        $data = method_exists($this->model,'selectManuals') ? $this->model->selectManuals() : [];
        $this->jsonResponse($data);
    }

    public function getManual(int $id): void
    {
        $this->requirePermiso('r');
        if ($id<=0) { $this->jsonResponse(['status'=>false,'msg'=>'ID inválido'],400); }
        $data = $this->model->getById($id);
        if (empty($data)) { $this->jsonResponse(['status'=>false,'msg'=>'No encontrado'],404); }
        $this->jsonResponse(['status'=>true,'data'=>$data]);
    }

    public function setManual(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonResponse(['status'=>false,'msg'=>'Método no permitido'],405); }
        $this->requireCsrf();
        $id = (int)($_POST['id'] ?? 0);
        $this->requirePermiso($id===0?'w':'u');
        $nombreVal = strClean($_POST['nombre'] ?? '');
        if ($nombreVal==='') { $this->jsonResponse(['status'=>false,'msg'=>'El nombre es obligatorio'],400); }
        $data = ['nombre'=>$nombreVal, 'descripcion'=>strClean($_POST['descripcion'] ?? ''), 'status'=>(int)($_POST['status'] ?? 1)];
        try {
            $result = $id===0 ? $this->model->insertManual($data) : $this->model->updateManual($id, $data);
            switch ($result['status'] ?? RESPONSE_ERROR) {
                case RESPONSE_SUCCESS:
                    $this->jsonResponse(['status'=>true,'msg'=>$result['message'] ?? 'Guardado correctamente']);
                    break;
                case RESPONSE_EXISTS:
                    $this->jsonResponse(['status'=>false,'msg'=>$result['message'] ?? 'Ya existe'],400);
                    break;
                default:
                    $extra = isset($result['errors']) ? ' Revise: '.implode(', ', array_keys($result['errors'])).'.' : '';
                    $this->jsonResponse(['status'=>false,'msg'=>($result['message'] ?? 'No fue posible guardar').$extra],400);
            }
        } catch (Throwable $e) {
            error_log("[Manual] set: ".$e->getMessage());
            $this->jsonResponse(['status'=>false,'msg'=>'Error interno'],500);
        }
    }

    public function delManual(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonResponse(['status'=>false,'msg'=>'Método no permitido'],405); }
        $this->requirePermiso('d');
        $this->requireCsrf();
        $id = (int)($_POST['id'] ?? 0);
        if ($id<=0) { $this->jsonResponse(['status'=>false,'msg'=>'ID inválido'],400); }
        $ok = $this->model->deleteById($id);
        if ($ok) { $this->jsonResponse(['status'=>true,'msg'=>'Eliminado correctamente']); }
        $this->jsonResponse(['status'=>false,'msg'=>'No se pudo eliminar'],400);
    }
}