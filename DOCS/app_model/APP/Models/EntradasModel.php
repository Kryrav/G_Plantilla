<?php
class EntradasModel extends Mysql
{
    public string $ultimoError='';
    public function __construct(){parent::__construct();}
    public function productos():array{return $this->select_all('SELECT id_producto,nombre,precio_compra FROM producto WHERE activo=1 AND eliminado_en IS NULL ORDER BY nombre');}
    public function proveedores():array{return $this->select_all('SELECT id_proveedor,razon_social FROM proveedor WHERE activo=1 AND eliminado_en IS NULL ORDER BY razon_social');}
    public function listado():array{return $this->select_all("SELECT e.id_entrada,e.numero_documento,e.fecha_entrada,e.total,e.estado,p.razon_social,CONCAT(u.nombre,' ',u.apellido) usuario,COUNT(d.id_detalle_entrada) items FROM entrada_inventario e JOIN proveedor p ON p.id_proveedor=e.id_proveedor JOIN persona u ON u.id_persona=e.id_usuario LEFT JOIN detalle_entrada_inventario d ON d.id_entrada=e.id_entrada GROUP BY e.id_entrada ORDER BY e.id_entrada DESC");}
    public function registrar(int $usuario,int $proveedor,string $documento,?string $observaciones,array $items,$clave=null){
        try {
            if(!$items||count($items)>500) throw new DomainException('Agregue productos válidos.');
            $rows=[];$total=0;
            foreach($items as $item){
                if(!is_array($item)) throw new DomainException('Detalle inválido.');
                $id=Operacion::entero($item['id_producto']??null);$q=Operacion::entero($item['cantidad']??null);$cost=Operacion::dinero($item['costo']??null);$sub=$cost*$q;$total+=$sub;Operacion::decimal($total);$rows[]=[$id,$q,$cost,$sub];
            }
            usort($rows,fn($a,$b)=>$a[0]<=>$b[0]);
            return Operacion::unica($usuario,'entrada',$clave,[$proveedor,$documento,$observaciones,$rows],function()use($usuario,$proveedor,$documento,$observaciones,$rows,$total){
                if(!Operacion::sql('SELECT id_proveedor FROM proveedor WHERE id_proveedor=? AND activo=1 AND eliminado_en IS NULL',[$proveedor])->fetch()) throw new DomainException('Proveedor no disponible.');
                Operacion::sql('INSERT INTO entrada_inventario(id_proveedor,id_usuario,numero_documento,observaciones,total) VALUES(?,?,?,?,?)',[$proveedor,$usuario,$documento?:null,$observaciones,Operacion::decimal($total)]);
                $id=(int)Conexion::conect()->lastInsertId();
                foreach($rows as [$product,$q,$cost,$sub]){
                    $p=Operacion::sql('SELECT activo FROM producto WHERE id_producto=? AND eliminado_en IS NULL FOR UPDATE',[$product])->fetchColumn();
                    if(!$p)throw new DomainException('Producto no disponible.');
                    Operacion::sql('INSERT INTO detalle_entrada_inventario(id_entrada,id_producto,cantidad,costo_unitario,subtotal) VALUES(?,?,?,?,?)',[$id,$product,$q,Operacion::decimal($cost),Operacion::decimal($sub)]);
                    Inventario::mover($product,$usuario,'entrada',$q,'ENT-'.$id,$documento?:'Recepción de inventario');
                }
                return $id;
            });
        }catch(Throwable $e){$this->ultimoError=$e instanceof DomainException?$e->getMessage():'No fue posible registrar la entrada.';error_log('[Entradas] '.$e->getMessage());return false;}
    }
}