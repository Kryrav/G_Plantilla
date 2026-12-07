<?php
class CajaModel extends Mysql
{
    public string $ultimoError='';
    function __construct(){parent::__construct();}
    function actual($u){
        $box=$this->select("SELECT * FROM caja_sesion WHERE id_usuario=? AND estado='abierta' AND (id_sucursal=1 OR id_sucursal IS NULL) ORDER BY id_sesion DESC LIMIT 1",[$u]);
        if($box){$box['requiere_conciliacion']=$this->legado($box);$box['efectivo_calculado']=$box['requiere_conciliacion']?null:$this->efectivo($box);}
        return $box;
    }
    private function legado(array $box): bool {
        // Un turno anterior sin todos los vínculos no puede reconstruirse por suposición.
        $linked=Operacion::sql("SELECT COALESCE(SUM(monto),0) FROM caja_movimiento WHERE id_sesion=? AND tipo='venta'",[$box['id_sesion']])->fetchColumn();
        if(Operacion::dinero($linked)!==Operacion::dinero($box['total_ventas'])) return true;
        return (bool)Operacion::sql("SELECT 1 FROM pedido_pago WHERE usuario_registra=? AND id_sesion IS NULL AND fecha>=? LIMIT 1",[$box['id_usuario'],$box['fecha_apertura']])->fetchColumn();
    }
    private function efectivo(array $box): string {
        $net=Operacion::sql("SELECT COALESCE(SUM(CASE WHEN tipo IN ('retiro','devolucion') THEN -monto ELSE monto END),0) FROM caja_movimiento WHERE id_sesion=? AND efectivo=1",[$box['id_sesion']])->fetchColumn();
        $net=(string)$net;
        $netCents=str_starts_with($net,'-') ? -Operacion::dinero(substr($net,1)) : Operacion::dinero($net);
        $amount=Operacion::dinero($box['monto_inicial'])+$netCents;
        return Operacion::decimal($amount);
    }
    function abrir($u,$m,$o){
        try{return Operacion::transaccion(function()use($u,$m,$o){
            $amount=Operacion::dinero($m);
            Operacion::sql('SELECT id_persona FROM persona WHERE id_persona=? FOR UPDATE',[$u]);
            if($this->actual($u)) return 'exists';
            Operacion::sql('INSERT INTO caja_sesion(id_usuario,monto_inicial,observaciones,id_sucursal,version_operacion) VALUES(?,?,?,?,?)',[$u,Operacion::decimal($amount),$o?:null,Operacion::SUCURSAL,2]);
            return (int)Conexion::conect()->lastInsertId();
        });}catch(Throwable $e){$this->ultimoError=$e instanceof DomainException?$e->getMessage():'No fue posible abrir caja.';return false;}
    }
    function cerrar($u,$m){
        try{return Operacion::transaccion(function()use($u,$m){
            $declared=Operacion::dinero($m);$box=Operacion::caja((int)$u);
            if($this->legado($box)) throw new DomainException('Este turno tiene cobros históricos sin conciliar. No se cerrará con un saldo supuesto.');
            $expected=$this->efectivo($box);$delta=$declared-Operacion::dinero($expected);$difference=($delta<0?'-':'').Operacion::decimal(abs($delta));
            Operacion::sql("UPDATE caja_sesion SET fecha_cierre=NOW(),monto_final_declarado=?,efectivo_esperado=?,diferencia=?,estado='cerrada' WHERE id_sesion=? AND estado='abierta'",[Operacion::decimal($declared),$expected,$difference,$box['id_sesion']]);
            return true;
        });}catch(Throwable $e){$this->ultimoError=$e instanceof DomainException?$e->getMessage():'No fue posible cerrar caja.';return false;}
    }
    function historial($usuario=null){return $this->select_all('SELECT cs.*,CONCAT(p.nombre,\' \',p.apellido) nombre_usuario,p.usuario login,r.nombrerol FROM caja_sesion cs JOIN persona p ON p.id_persona=cs.id_usuario LEFT JOIN rol r ON r.idrol=p.id_rol'.($usuario===null?'':' WHERE cs.id_usuario='.(int)$usuario).' ORDER BY cs.id_sesion DESC');}
}