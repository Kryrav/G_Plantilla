<?php
class Operaciones extends Controllers
{
    public function __construct() { parent::__construct(); $this->requireLogin(); }
    public function estado(): void
    {
        $operation=$_GET['operacion']??'';
        $modules=['venta'=>MenuMap::MOD_VENTAS,'entrada'=>MenuMap::MOD_ALMACENES,'pedido'=>MenuMap::MOD_PEDIDOS,'abono'=>MenuMap::MOD_PEDIDOS];
        if(!is_string($operation)||!isset($modules[$operation])) $this->jsonResponse(['status'=>false,'msg'=>'Operación inválida'],400);
        getPermisos($modules[$operation]);$this->requirePermiso('w');
        try {
            $key=Operacion::clave($_GET['clave']??null);
            $row=Operacion::sql('SELECT resultado FROM operacion_idempotente WHERE id_usuario=? AND operacion=? AND clave=?',[(int)$_SESSION['idUser'],$operation,$key])->fetch(PDO::FETCH_ASSOC);
            $this->jsonResponse(['status'=>true,'encontrada'=>$row&&$row['resultado']!==null,'resultado'=>$row&&$row['resultado']!==null?json_decode($row['resultado'],true):null]);
        }catch(DomainException $e){$this->jsonResponse(['status'=>false,'msg'=>$e->getMessage()],400);}
    }
}
