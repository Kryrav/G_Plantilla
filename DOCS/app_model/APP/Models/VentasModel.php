<?php
class VentasModel extends Mysql
{
    public string $ultimoError = '';
    function __construct() { parent::__construct(); }
    function productos() {
        return $this->select_all('SELECT p.id_producto,p.nombre,COALESCE(u.nombre,"") unidad,p.precio_venta,p.id_categoria,c.nombre categoria,COALESCE(s.cantidad_disponible,0) stock FROM producto p LEFT JOIN categoria c ON c.id_categoria=p.id_categoria LEFT JOIN unidad_medida u ON u.id=p.id_unidad_medida LEFT JOIN stock_actual s ON s.id_producto=p.id_producto AND s.id_sucursal=1 WHERE p.activo=1 AND p.eliminado_en IS NULL ORDER BY p.nombre');
    }
    function iva() { $cfg=$this->select("SELECT valor FROM configuracion WHERE tipo='iva' AND status=1 LIMIT 1"); return (float)($cfg['valor']??13); }
    function clientes() { return $this->select_all('SELECT id_cliente,nombre,apellido FROM cliente WHERE activo=1 AND eliminado_en IS NULL ORDER BY nombre'); }
    function pagos() { return $this->select_all("SELECT id_forma_pago,nombre,es_efectivo FROM forma_pago WHERE activo=1 AND es_efectivo IS NOT NULL AND nombre NOT IN ('Crédito','Credito')"); }
    function caja($u) { return $this->select("SELECT id_sesion FROM caja_sesion WHERE id_usuario=? AND estado='abierta' AND (id_sucursal=1 OR id_sucursal IS NULL)",[$u]); }
    function correlativo() {
        $g=$this->select('SELECT gestion FROM gestion WHERE status=1 AND cerrada=0 ORDER BY gestion DESC LIMIT 1');
        $year=(int)($g['gestion']??date('Y'));
        Operacion::sql('INSERT INTO correlativo(clave,gestion,ultimo) VALUES(?,?,0) ON DUPLICATE KEY UPDATE clave=clave',['TICKET',$year]);
        $n=(int)Operacion::sql('SELECT ultimo FROM correlativo WHERE clave=? AND gestion=? FOR UPDATE',['TICKET',$year])->fetchColumn()+1;
        Operacion::sql('UPDATE correlativo SET ultimo=? WHERE clave=? AND gestion=?',[$n,'TICKET',$year]);
        return 'TICKET-'.$year.'-'.str_pad((string)$n,6,'0',STR_PAD_LEFT);
    }
    function registrar($u,$cliente,$pago,$recibido,$items,$clave=null) {
        $this->ultimoError='';
        try {
            if(!is_array($items)||!$items||count($items)>500) throw new DomainException('Agregue productos válidos.');
            $received=Operacion::dinero($recibido); $group=[]; $prices=[];
            foreach($items as $x) {
                if(!is_array($x)) throw new DomainException('Detalle inválido.');
                $id=Operacion::entero($x['id_producto']??null);$q=Operacion::entero($x['cantidad']??null);
                if(!array_key_exists('precio',$x)) throw new DomainException('Actualice el catálogo antes de cobrar.');
                $price=Operacion::dinero($x['precio']);
                if(isset($prices[$id])&&$prices[$id]!==$price) throw new DomainException('Precios inconsistentes en el ticket.');
                $group[$id]=($group[$id]??0)+$q;Operacion::entero($group[$id]);$prices[$id]=$price;
            }
            ksort($group,SORT_NUMERIC); ksort($prices,SORT_NUMERIC);
            return Operacion::unica((int)$u,'venta',$clave,[(int)$cliente,(int)$pago,$received,$group,$prices],function()use($u,$cliente,$pago,$received,$group,$prices){
                $box=Operacion::caja((int)$u); Operacion::cliente((int)$cliente);$method=Operacion::medio((int)$pago);
                $rows=[];$total=0;
                foreach($group as $id=>$q) {
                    $p=Operacion::sql('SELECT precio_venta,activo,eliminado_en FROM producto WHERE id_producto=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
                    if(!$p||!(int)$p['activo']||$p['eliminado_en']!==null) throw new DomainException('Producto no disponible.');
                    $price=Operacion::dinero($p['precio_venta']);
                    if($price!==$prices[$id]) throw new DomainException('El precio cambió. Actualice el catálogo, revise el total y confirme nuevamente.');
                    if($price<=0) throw new DomainException('Producto sin precio válido.');
                    $sub=$price*$q; Operacion::decimal($sub);$total+=$sub;Operacion::decimal($total);$rows[]=[$id,$q,$price,$sub];
                }
                $change=Operacion::cambio($total,$received,$method);$number=$this->correlativo();
                $rate=$this->iva();$tax=(int)round($total*$rate/(100+$rate));
                Operacion::sql('INSERT INTO venta(numero_ticket,id_usuario,id_cliente,subtotal,iva,total,id_sucursal) VALUES(?,?,?,?,?,?,?)',[$number,$u,$cliente,Operacion::decimal($total),Operacion::decimal($tax),Operacion::decimal($total),Operacion::SUCURSAL]);
                $id=(int)Conexion::conect()->lastInsertId();
                foreach($rows as [$product,$q,$price,$sub]) {
                    Operacion::sql('INSERT INTO detalle_venta(id_venta,id_producto,cantidad,precio_unitario,subtotal) VALUES(?,?,?,?,?)',[$id,$product,$q,Operacion::decimal($price),Operacion::decimal($sub)]);
                    Inventario::mover($product,(int)$u,'salida',$q,'VTA-'.$id,'Venta '.$number);
                }
                Operacion::sql('INSERT INTO pago_venta(id_venta,id_forma_pago,monto,monto_recibido,id_sesion) VALUES(?,?,?,?,?)',[$id,$pago,Operacion::decimal($total),Operacion::decimal($received),$box['id_sesion']]);
                Operacion::movimientoCaja($box,(int)$u,$method,'venta',$total,'VTA-'.$id);
                return ['id'=>$id,'numero_ticket'=>$number,'total'=>Operacion::decimal($total),'recibido'=>Operacion::decimal($received),'cambio'=>Operacion::decimal($change)];
            });
        } catch(Throwable $e) { $this->ultimoError=$e instanceof DomainException?$e->getMessage():'No se pudo registrar la venta.';error_log('[Ventas] '.$e->getMessage());return false; }
    }
    function all() { return $this->select_all("SELECT v.*,CONCAT(u.nombre,' ',u.apellido) usuario,CONCAT(c.nombre,' ',COALESCE(c.apellido,'')) cliente FROM venta v JOIN persona u ON u.id_persona=v.id_usuario LEFT JOIN cliente c ON c.id_cliente=v.id_cliente ORDER BY v.id_venta DESC"); }
}