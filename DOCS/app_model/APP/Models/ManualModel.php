<?php
/**
 * ManualModel.php - Modelo autogenerado
 * Tabla: manual
 * Extiende BaseModel: CRUD genérico + validación declarativa
 */

class ManualModel extends BaseModel
{
    protected $table = 'manual';
    protected $primaryKey = 'id';
    protected $allowedFields = ['nombre','descripcion','status'];
    protected $rules = [
        'nombre' => 'required|min:2|max:100|unique',
        'descripcion' => 'max:255',
        'status' => 'required|int'
    ];

    public function __construct()
    {
        parent::__construct();
    }

    public function countManuals(string $search=''): int
    {
        try {
            $sql = "SELECT COUNT(*) AS total FROM {$this->table} WHERE status != 0";
            $params=[];
            if(trim($search)!==''){
                $sql .= " AND (nombre LIKE ? OR descripcion LIKE ?)";
                $like='%'.trim($search).'%';
                $params= [$like,$like];
            }
            $row=$this->select($sql,$params);
            return (int)($row['total'] ?? 0);
        } catch(Exception $e){ return 0; }
    }

    public function selectManualsPaginated(int $start,int $length,string $search,string $orderCol,string $orderDir): array
    {
        try {
            $allowed=['id','nombre','status'];
            if(!in_array($orderCol,$allowed,true)){$orderCol='id';}
            $orderDir=strtoupper($orderDir)==='DESC'?'DESC':'ASC';
            $start=max(0,$start); $length=(int)$length; if($length<=0||$length>100){$length=10;}
            $sql="SELECT * FROM {$this->table} WHERE status != 0";
            $params=[];
            if(trim($search)!==''){
                $sql .= " AND (nombre LIKE ? OR descripcion LIKE ?)";
                $like='%'.trim($search).'%';
                $params= [$like,$like];
            }
            $sql .= " ORDER BY {$orderCol} {$orderDir} LIMIT ? OFFSET ?";
            $params[]=$length; $params[]=$start;
            return $this->select_all($sql,$params);
        } catch(Exception $e){ return []; }
    }

    public function selectManuals(): array
    {
        return $this->select_all("SELECT * FROM {$this->table} WHERE status != 0 ORDER BY id DESC");
    }

    public function insertManual(array $data): array
    {
        $errors = $this->validate($data);
        if (!empty($errors)) { return ['status'=>RESPONSE_ERROR, 'message'=>'Errores de validación', 'errors'=>$errors]; }
        try {
            $sql = "INSERT INTO {$this->table} (nombre, descripcion, status) VALUES (?, ?, ?)";
            $params = [$data['nombre'], $data['descripcion'] ?? null, (int)($data['status'] ?? 1)];
            $id = $this->insert($sql, $params);
            if ($id === false) { return ['status'=>RESPONSE_ERROR, 'message'=>'No fue posible guardar']; }
            return ['status'=>RESPONSE_SUCCESS, 'message'=>'Creado correctamente', 'data'=>['id'=>$id]];
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) { return ['status'=>RESPONSE_EXISTS, 'message'=>'Ya existe un registro con ese nombre']; }
            error_log("[ManualModel] insert: ".$e->getMessage());
            return ['status'=>RESPONSE_ERROR, 'message'=>'Error al guardar'];
        }
    }

    public function updateManual(int $id, array $data): array
    {
        $existe = $this->getById($id);
        if (!$existe) { return ['status'=>RESPONSE_NOT_FOUND, 'message'=>'No encontrado']; }
        $data[$this->primaryKey] = $id;
        $errors = $this->validate($data, true);
        if (!empty($errors)) { return ['status'=>RESPONSE_ERROR, 'message'=>'Errores de validación', 'errors'=>$errors]; }
        try {
            $final = [];
            foreach ($this->allowedFields as $f) { $final[$f] = array_key_exists($f, $data) ? $data[$f] : ($existe[$f] ?? null); }
            $sql = "UPDATE {$this->table} SET nombre=?, descripcion=?, status=? WHERE {$this->primaryKey}=?";
            $params = [$final['nombre'], $final['descripcion'], (int)($final['status'] ?? 1), $id];
            $ok = $this->update($sql, $params);
            return $ok ? ['status'=>RESPONSE_SUCCESS, 'message'=>'Actualizado correctamente'] : ['status'=>RESPONSE_ERROR, 'message'=>'No fue posible actualizar'];
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) { return ['status'=>RESPONSE_EXISTS, 'message'=>'Ya existe un registro con ese nombre']; }
            error_log("[ManualModel] update: ".$e->getMessage());
            return ['status'=>RESPONSE_ERROR, 'message'=>'Error al actualizar'];
        }
    }
}