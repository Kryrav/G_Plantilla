<?php

class PedidosModel extends Mysql
{
    public $ultimaReposicion = false;
    public $ultimoError = '';

    function __construct()
    {
        parent::__construct();
    }

    /* ------------------------------------------------------------------------
     * Catálogos para la pantalla de nuevo pedido
     * ---------------------------------------------------------------------- */

    function productos()
    {
        return $this->select_all('SELECT p.id_producto,p.nombre,COALESCE(u.nombre,"") unidad,p.precio_venta,p.id_categoria,c.nombre categoria,COALESCE(s.cantidad_disponible,0) stock FROM producto p LEFT JOIN categoria c ON c.id_categoria=p.id_categoria LEFT JOIN unidad_medida u ON u.id=p.id_unidad_medida LEFT JOIN stock_actual s ON s.id_producto=p.id_producto AND s.id_sucursal=1 WHERE p.activo=1 AND p.eliminado_en IS NULL ORDER BY p.nombre');
    }

    function unidades()
    {
        return $this->select_all('SELECT id,nombre,abreviatura,valor FROM unidad_medida WHERE activo=1 AND eliminado_en IS NULL ORDER BY valor,nombre');
    }

    function clientes()
    {
        return $this->select_all('SELECT id_cliente,nombre,apellido FROM cliente WHERE activo=1 AND eliminado_en IS NULL ORDER BY nombre');
    }

    function pagos()
    {
        return (new VentasModel())->pagos();
    }

    /* ------------------------------------------------------------------------
     * Correlativo PED-AAAA-000000
     * ---------------------------------------------------------------------- */

    function correlativo()
    {
        $g = $this->select('SELECT gestion FROM gestion WHERE status=1 AND cerrada=0 ORDER BY gestion DESC LIMIT 1');
        $anio = (int)($g['gestion'] ?? date('Y'));
        $row = $this->select('SELECT ultimo FROM correlativo WHERE clave=? AND gestion=? FOR UPDATE', ['PEDIDO', $anio]);
        if ($row) {
            $n = (int)$row['ultimo'] + 1;
            $this->update('UPDATE correlativo SET ultimo=? WHERE clave=? AND gestion=?', [$n, 'PEDIDO', $anio]);
        } else {
            $n = 1;
            $this->insert('INSERT INTO correlativo(clave,gestion,ultimo) VALUES(?,?,?)', ['PEDIDO', $anio, $n]);
        }
        return 'PED-' . $anio . '-' . str_pad((string)$n, 6, '0', STR_PAD_LEFT);
    }

    /* ------------------------------------------------------------------------
     * Stock disponible vs lo pedido (para el check de entrega)
     * ---------------------------------------------------------------------- */

    function stockCheck(int $idPedido): array
    {
        return $this->select_all(
            'SELECT d.id_producto,
                    SUM(d.cantidad) pedido,
                    COALESCE(s.cantidad_disponible,0) stock,
                    (COALESCE(s.cantidad_disponible,0) - SUM(d.cantidad)) disponible
             FROM detalle_pedido d
             LEFT JOIN stock_actual s ON s.id_producto=d.id_producto AND s.id_sucursal=1
             WHERE d.id_pedido=?
             GROUP BY d.id_producto
             ORDER BY disponible ASC',
            [$idPedido]
        );
    }

    /* ------------------------------------------------------------------------
     * Registrar pedido (cabecera + detalle + programación + pago)
     * El stock NO se descuenta aquí: solo al confirmar (estado confirmado)
     * ---------------------------------------------------------------------- */

    private function registrarInterno(int $usuario, int $cliente, array $items, array $unidades, string $fechaProgramada, string $horaProgramada, int $pago, $monto, $recibido, string $observaciones)
    {
        if (!$this->beginTransaction()) return false;

        try {
            Operacion::cliente($cliente);
            $monto = Operacion::decimal(Operacion::dinero($monto));
            $recibido = Operacion::decimal(Operacion::dinero($recibido));
            // Fecha/hora programada: no puede estar en el pasado (zona Bolivia America/La_Paz, UTC-4)
            if ($fechaProgramada !== '') {
                $hoy = date('Y-m-d');
                if ($fechaProgramada < $hoy) throw new Exception('Fecha programada en el pasado');
                if ($fechaProgramada === $hoy && $horaProgramada !== '' && $horaProgramada <= date('H:i')) throw new Exception('Hora programada en el pasado');
            }

            $subtotal = 0;
            $rows = [];

            foreach ($items as $i => $x) {
                $id = (int)($x['id_producto'] ?? 0);
                $q  = Operacion::entero($x['cantidad'] ?? null);
                $un = (int)($unidades[$i] ?? 0);
                if ($id < 1 || $q < 1) throw new Exception('Producto inválido');

                // El precio sale de la BD, nunca del POST. Antes se usaba
                // $x['precio'], con lo que un cliente podia mandar cualquier
                // monto (incluso 0.01) y el pedido quedaba montado sobre ese valor.
                $prod = $this->select('SELECT nombre, precio_venta, activo FROM producto WHERE id_producto=? AND eliminado_en IS NULL', [$id]);
                if (!$prod) throw new Exception('Producto inexistente');
                if ((int)$prod['activo'] !== 1) throw new Exception('Producto inactivo: ' . $prod['nombre']);

                if (!isset($x['precio']) || Operacion::dinero($x['precio']) !== Operacion::dinero($prod['precio_venta'])) throw new DomainException('El precio cambió. Actualice el catálogo antes de confirmar.');
                $precio = (float)$prod['precio_venta'];
                if ($precio <= 0) throw new Exception('Producto sin precio de venta: ' . $prod['nombre']);

                $sub = round($q * $precio, 2);
                $subtotal += $sub;
                $rows[] = [$id, $un, $q, $precio, $sub];
            }
            if (!$rows) throw new Exception('Sin productos');

            $subtotal = round($subtotal, 2);
            $total = $subtotal;
            $numero = $this->correlativo();

            $p = $this->insert(
                'INSERT INTO pedido(numero_pedido,id_cliente,id_usuario,subtotal,total,estado,observaciones,id_sucursal) VALUES(?,?,?,?,?,?,?,?)',
                [$numero, $cliente, $usuario, $subtotal, $total, 'pendiente', $observaciones ?: null, Operacion::SUCURSAL]
            );
            if (!$p) throw new Exception('Pedido no insertado');

            foreach ($rows as [$id, $un, $q, $pUnit, $sub]) {
                $this->insert(
                    'INSERT INTO detalle_pedido(id_pedido,id_producto,id_unidad_medida,cantidad,precio_unitario,subtotal) VALUES(?,?,?,?,?,?)',
                    [$p, $id, $un ?: null, $q, $pUnit, $sub]
                );
            }

            // Programación: siempre una fila (fecha de entrega programada)
            if ($fechaProgramada !== '') {
                $this->insert(
                    'INSERT INTO pedido_programacion(id_pedido,fecha_programada,hora_programada,estado) VALUES(?,?,?,?)',
                    [$p, $fechaProgramada, $horaProgramada !== '' ? $horaProgramada : null, 'programado']
                );
            }

            if ((float)$monto > 0) $this->abono((int)$p, $pago, $monto, $recibido, $usuario);

            $this->commit();
            return $p;

        } catch (Throwable $e) {
            $this->rollback();
            $this->ultimoError = $e->getMessage();
            error_log('[PedidosModel] ' . $e->getMessage());
            return false;
        }
    }

    /* ------------------------------------------------------------------------
     * Transiciones de estado del pedido.
     *
     * Todas pasan por bloquearFila(): abre la transaccion ANTES del SELECT
     * ... FOR UPDATE. Antes el FOR UPDATE se ejecutaba fuera de la transaccion
     * (autocommit), por lo que el lock se liberaba al terminar la sentencia y
     * dos peticiones simultaneas podian leer el mismo estado y descontar stock
     * dos veces.
     * ---------------------------------------------------------------------- */

    /**
     * Inicia transaccion y bloquea la fila del pedido.
     *
     * @return array|false Fila del pedido con el lock tomado, o false.
     */
    private function bloquearFila(int $idPedido)
    {
        if ($idPedido <= 0) return false;
        if (!$this->beginTransaction()) return false;

        $pedido = $this->select(
            'SELECT id_pedido, estado FROM pedido WHERE id_pedido=? AND eliminado_en IS NULL AND (id_sucursal=1 OR id_sucursal IS NULL) FOR UPDATE',
            [$idPedido]
        );
        if (!$pedido) {
            $this->rollback();
            return false;
        }
        return $pedido;
    }

    /**
     * Confirma pedido -> descuenta stock general + escribe movimiento_inventario
     * (NO depende del pago: se confirma aunque quede saldo pendiente)
     *
     * Solo se descuenta UNA vez: repetir la operacion sobre un pedido ya
     * confirmado es un no-op. Antes 'confirmado' no estaba en la lista de
     * estados bloqueados, de modo que un segundo clic en "Confirmar" volvia a
     * descontar el stock.
     */
    function confirmar(int $idPedido, int $usuario): bool
    {
        $this->ultimoError = '';
        $pedido = $this->bloquearFila($idPedido);
        if ($pedido === false) {
            $this->ultimoError = 'El pedido no existe.';
            return false;
        }

        $estado = (string) $pedido['estado'];

        // Idempotente: ya confirmado, no se toca el stock.
        if ($estado === 'confirmado') {
            $this->commit();
            return true;
        }
        if (in_array($estado, ['entregado', 'cancelado'], true)) {
            $this->rollback();
            $this->ultimoError = $estado === 'cancelado'
                ? 'El pedido esta cancelado: no se puede confirmar.'
                : 'El pedido ya fue entregado: no se puede confirmar.';
            return false;
        }

        try {
            $detalles = $this->select_all('SELECT id_producto,SUM(cantidad) q FROM detalle_pedido WHERE id_pedido=? GROUP BY id_producto ORDER BY id_producto', [$idPedido]);
            if (!$detalles) throw new Exception('Sin detalle');

            foreach ($detalles as $d) {
                $id = (int)$d['id_producto'];
                $q  = (int)$d['q'];
                if ($q <= 0) throw new Exception('Cantidad inválida en el detalle');
                Inventario::mover($id, $usuario, 'salida', $q, 'PEDIDO-' . $idPedido, 'Confirmación de pedido');
            }

            $this->update('UPDATE pedido SET estado=?, fecha_update=NOW() WHERE id_pedido=?', ['confirmado', $idPedido]);
            $this->update('UPDATE pedido_programacion SET estado=? WHERE id_pedido=?', ['en_proceso', $idPedido]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('[PedidosModel] confirmar: ' . $e->getMessage());
            return false;
        }
    }

    /* ------------------------------------------------------------------------
     * Entregar pedido -> fecha_entrega + estado programacion entregado
     *
     * Solo se entrega un pedido CONFIRMADO. Antes no habia ninguna validacion
     * de estado: entregar un pedido 'pendiente' (cuyo stock nunca se desconto)
     * hacia que cancelar() repusiera stock inexistente, creando mercaderia
     * desde cero.
     * ---------------------------------------------------------------------- */

    function entregar(int $idPedido): bool
    {
        $this->ultimoError = '';
        $pedido = $this->bloquearFila($idPedido);
        if ($pedido === false) {
            $this->ultimoError = 'El pedido no existe.';
            return false;
        }

        $estado = (string) $pedido['estado'];

        // Idempotente: ya entregado.
        if ($estado === 'entregado') {
            $this->commit();
            return true;
        }
        if ($estado !== 'confirmado') {
            $this->rollback();
            $this->ultimoError = $estado === 'pendiente'
                ? 'El pedido aun no esta confirmado: confirmalo antes de entregarlo.'
                : 'El pedido esta cancelado: no se puede entregar.';
            return false;
        }

        try {
            $this->update("UPDATE pedido_programacion SET fecha_entrega=CURDATE(), estado='entregado' WHERE id_pedido=?", [$idPedido]);
            $this->update("UPDATE pedido SET estado='entregado', fecha_update=NOW() WHERE id_pedido=?", [$idPedido]);
            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('[PedidosModel] entregar: ' . $e->getMessage());
            return false;
        }
    }

    /* ------------------------------------------------------------------------
     * Cancelar pedido -> repone stock SOLO si realmente fue descontado
     * ---------------------------------------------------------------------- */

    /**
     * Repone el stock de un pedido SOLO de lo que el kardex demuestra que salio.
     *
     * Se apoya en la evidencia (movimientos) y no en el campo `estado`, asi que
     * es idempotente: si ya se repuso, la entrada previa lo cancela y no vuelve
     * a sumar. Evita crear mercaderia desde cero cuando el stock nunca salio.
     *
     * @param string $prefijoReferencia 'CANCEL-' o 'DELETE-'
     * @param array  $detalles filas id_producto/q
     */
    private function reponerPorKardex(int $idPedido, int $usuario, array $detalles, string $prefijoReferencia): void
    {
        foreach ($detalles as $d) {
            $id=(int)$d['id_producto'];
            $net=Operacion::sql("SELECT COALESCE(SUM(CASE WHEN tipo='salida' THEN cantidad ELSE -cantidad END),0)
                FROM movimiento_inventario WHERE id_producto=? AND (id_sucursal=? OR id_sucursal IS NULL)
                AND referencia IN (?,?,?,?) AND tipo IN ('salida','entrada')",
                [$id,Operacion::SUCURSAL,'PEDIDO-'.$idPedido,'EDIT-'.$idPedido,'CANCEL-'.$idPedido,'DELETE-'.$idPedido])->fetchColumn();
            if((float)$net<=0) continue;
            Inventario::mover($id,$usuario,'entrada',$net,$prefijoReferencia.$idPedido,'Reposición de pedido');
            $this->ultimaReposicion=true;
        }
    }
    function cancelar(int $idPedido, int $usuario): bool
    {
        $this->ultimoError = '';
        $this->ultimaReposicion = false;
        $pedido = $this->bloquearFila($idPedido);
        if ($pedido === false) {
            $this->ultimoError = 'El pedido no existe.';
            return false;
        }

        if ((string) $pedido['estado'] === 'cancelado') {
            $this->commit();
            return true;
        }

        try {
            if ((float)Operacion::sql("SELECT COALESCE(SUM(monto),0) FROM pedido_pago WHERE id_pedido=? AND estado='pagado'", [$idPedido])->fetchColumn() > 0) throw new DomainException('El pedido tiene abonos: se requiere resolver la devolución antes de cancelar.');
            // La reposicion se decide por EVIDENCIA en el kardex, no por el
            // campo estado: solo repone productos que tengan una 'salida' de
            // este pedido y que no hayan sido repuestos antes.
            $detalles = $this->select_all('SELECT id_producto,SUM(cantidad) q FROM detalle_pedido WHERE id_pedido=? GROUP BY id_producto ORDER BY id_producto', [$idPedido]);
            $this->reponerPorKardex($idPedido, $usuario, $detalles, 'CANCEL-');

            $this->update("UPDATE pedido SET estado='cancelado', fecha_update=NOW() WHERE id_pedido=?", [$idPedido]);
            $this->update("UPDATE pedido_programacion SET estado='cancelado' WHERE id_pedido=?", [$idPedido]);
            $this->update("UPDATE pedido_pago SET estado='cancelado' WHERE id_pedido=?", [$idPedido]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            $this->ultimoError=$e instanceof DomainException ? $e->getMessage() : 'No se pudo cancelar el pedido.';
            error_log('[PedidosModel] cancelar: ' . $e->getMessage());
            return false;
        }
    }

    /* ------------------------------------------------------------------------
     * Registro de pago adicional / registro de pago al confirmar
     * ---------------------------------------------------------------------- */

    function registrar(int $usuario,int $cliente,array $items,array $unidades,string $fechaProgramada,string $horaProgramada,int $pago,$monto,$recibido,string $observaciones,$clave=null)
    {
        try {
            return Operacion::unica($usuario,'pedido',$clave,[$cliente,$items,$unidades,$fechaProgramada,$horaProgramada,$pago,$monto,$recibido,$observaciones],function()use($usuario,$cliente,$items,$unidades,$fechaProgramada,$horaProgramada,$pago,$monto,$recibido,$observaciones){
                $id=$this->registrarInterno($usuario,$cliente,$items,$unidades,$fechaProgramada,$horaProgramada,$pago,$monto,$recibido,$observaciones);
                if(!$id)throw new DomainException($this->ultimoError?:'No se pudo registrar el pedido.');
                return (int)$id;
            });
        }catch(Throwable $e){$this->ultimoError=$e instanceof DomainException?$e->getMessage():'No se pudo registrar el pedido.';return false;}
    }

    private function abono(int $idPedido,int $formaPago,$monto,$recibido,int $usuario): int
    {
        $box=Operacion::caja($usuario);
        $pedido=Operacion::sql('SELECT total,estado FROM pedido WHERE id_pedido=? AND eliminado_en IS NULL AND (id_sucursal=1 OR id_sucursal IS NULL) FOR UPDATE',[$idPedido])->fetch(PDO::FETCH_ASSOC);
        if(!$pedido||$pedido['estado']==='cancelado')throw new DomainException('Pedido no disponible para recibir pagos.');
        $amount=Operacion::dinero($monto);$received=Operacion::dinero($recibido);$method=Operacion::medio($formaPago);$change=Operacion::cambio($amount,$received,$method);
        $paid=Operacion::dinero(Operacion::sql("SELECT COALESCE(SUM(monto),0) FROM pedido_pago WHERE id_pedido=? AND estado='pagado'",[$idPedido])->fetchColumn());
        if($amount>Operacion::dinero($pedido['total'])-$paid)throw new DomainException('El abono supera el saldo pendiente.');
        Operacion::sql("INSERT INTO pedido_pago(id_pedido,id_forma_pago,monto,monto_recibido,cambio,estado,usuario_registra,id_sesion) VALUES(?,?,?,?,?,'pagado',?,?)",[$idPedido,$formaPago,Operacion::decimal($amount),Operacion::decimal($received),Operacion::decimal($change),$usuario,$box['id_sesion']]);
        $id=(int)Conexion::conect()->lastInsertId();
        Operacion::movimientoCaja($box,$usuario,$method,'abono',$amount,'ABONO-'.$id);
        return $id;
    }

    function pagar(int $idPedido,int $formaPago,$monto,$recibido,int $usuario,$clave=null): bool
    {
        try{
            Operacion::unica($usuario,'abono',$clave,[$idPedido,$formaPago,Operacion::dinero($monto),Operacion::dinero($recibido)],fn()=>$this->abono($idPedido,$formaPago,$monto,$recibido,$usuario));
            return true;
        }catch(Throwable $e){$this->ultimoError=$e instanceof DomainException?$e->getMessage():'No se pudo registrar el abono.';return false;}
    }
    function pagosDePedido(int $idPedido): array
    {
        return $this->select_all(
            'SELECT pp.id_pago,pp.monto,pp.monto_recibido,pp.cambio,pp.estado,pp.fecha,fp.nombre forma_pago FROM pedido_pago pp LEFT JOIN forma_pago fp ON fp.id_forma_pago=pp.id_forma_pago WHERE pp.id_pedido=? ORDER BY pp.fecha',
            [$idPedido]
        );
    }

    /* ------------------------------------------------------------------------
     * Pedido completo (cabecera + programación) para editar
     * ---------------------------------------------------------------------- */

    function getPedido(int $idPedido)
    {
        return $this->select(
            'SELECT p.id_pedido,p.numero_pedido,p.id_cliente,p.estado,p.subtotal,p.total,p.observaciones,
                    pr.fecha_programada,pr.hora_programada
             FROM pedido p
             LEFT JOIN pedido_programacion pr ON pr.id_pedido=p.id_pedido
             WHERE p.id_pedido=? AND p.eliminado_en IS NULL',
            [$idPedido]
        );
    }

    /* ------------------------------------------------------------------------
     * Editar pedido: cabecera + detalle + programación
     *
     * Editable en 'pendiente' (nada descontado todavia) y en 'confirmado'.
     * En 'confirmado' el stock YA se habia descontado por la confirmacion, asi
     * que se reconcilia la diferencia contra el kardex: lo que se agrega se
     * descuenta, lo que se quita se repone, con referencia 'EDIT-{id}'.
     * Antes no se tocaba el stock en ningun caso, de modo que editar un
     * pedido confirmado dejaba el detalle y el inventario desincronizados.
     * ---------------------------------------------------------------------- */

    function updatePedido(int $idPedido, int $cliente, array $items, array $unidades, string $fechaProgramada, string $horaProgramada, string $observaciones, int $usuario = 0)
    {
        $this->ultimoError = '';
        $pedido = $this->bloquearFila($idPedido);
        if ($pedido === false) {
            $this->ultimoError = 'El pedido no existe.';
            return false;
        }

        $estado = (string) $pedido['estado'];
        if (in_array($estado, ['entregado', 'cancelado'], true)) {
            $this->rollback();
            $this->ultimoError = 'Un pedido ' . $estado . ' no se puede editar.';
            return false;
        }

        try {
            $subtotal = 0;
            $rows = [];
            $nuevoDetalle = [];

            foreach ($items as $i => $x) {
                $id = (int)($x['id_producto'] ?? 0);
                $q  = Operacion::entero($x['cantidad'] ?? null);
                $un = (int)($unidades[$i] ?? 0);
                if ($id < 1 || $q < 1) throw new Exception('Producto inválido');

                $prod = $this->select('SELECT nombre, precio_venta, activo FROM producto WHERE id_producto=? AND eliminado_en IS NULL', [$id]);
                if (!$prod) throw new Exception('Producto inexistente');
                if ((int)$prod['activo'] !== 1) throw new Exception('Producto inactivo: ' . $prod['nombre']);

                if (!isset($x['precio']) || Operacion::dinero($x['precio']) !== Operacion::dinero($prod['precio_venta'])) throw new DomainException('El precio cambió. Actualice el catálogo antes de confirmar.');
                $precio = (float)$prod['precio_venta'];
                if ($precio <= 0) throw new Exception('Producto sin precio de venta: ' . $prod['nombre']);

                $sub = round($q * $precio, 2);
                $subtotal += $sub;
                $rows[] = [$id, $un, $q, $precio, $sub];
                $nuevoDetalle[$id] = ($nuevoDetalle[$id] ?? 0) + $q;
            }
            if (!$rows) throw new Exception('Sin productos');
            $subtotal = round($subtotal, 2);
            $abonado=(float)Operacion::sql("SELECT COALESCE(SUM(monto),0) FROM pedido_pago WHERE id_pedido=? AND estado='pagado'",[$idPedido])->fetchColumn();
            if ($subtotal < $abonado) throw new DomainException('El nuevo total no puede ser menor que los abonos registrados.');

            // --- Reconciliacion de stock (solo si el pedido ya esta confirmado)
            if ($estado === 'confirmado') {
                $viejoDetalle = [];
                $previos = $this->select_all('SELECT id_producto,SUM(cantidad) q FROM detalle_pedido WHERE id_pedido=? GROUP BY id_producto ORDER BY id_producto', [$idPedido]);
                foreach ($previos as $o) {
                    $viejoDetalle[(int)$o['id_producto']] = (int)$o['q'];
                }

                $ref = 'EDIT-' . $idPedido;
                $ids = array_unique(array_merge(array_keys($viejoDetalle), array_keys($nuevoDetalle))); sort($ids, SORT_NUMERIC);
                foreach ($ids as $idProd) {
                    $delta = ($nuevoDetalle[$idProd] ?? 0) - ($viejoDetalle[$idProd] ?? 0);
                    if ($delta === 0) continue;

                    Inventario::mover((int)$idProd, $usuario, $delta > 0 ? 'salida' : 'entrada', abs($delta), $ref, 'Edición de pedido');
                }
            }

            $this->update('UPDATE pedido SET id_cliente=?,subtotal=?,total=?,observaciones=?,fecha_update=NOW() WHERE id_pedido=?', [$cliente, $subtotal, $subtotal, $observaciones ?: null, $idPedido]);
            $this->update('DELETE FROM detalle_pedido WHERE id_pedido=?', [$idPedido]);
            foreach ($rows as [$id, $un, $q, $pUnit, $sub]) {
                $this->insert('INSERT INTO detalle_pedido(id_pedido,id_producto,id_unidad_medida,cantidad,precio_unitario,subtotal) VALUES(?,?,?,?,?,?)', [$idPedido, $id, $un ?: null, $q, $pUnit, $sub]);
            }
            if ($fechaProgramada !== '') {
                $existe = $this->select('SELECT id FROM pedido_programacion WHERE id_pedido=?', [$idPedido]);
                $hora = $horaProgramada !== '' ? $horaProgramada : null;
                if ($existe) {
                    $this->update('UPDATE pedido_programacion SET fecha_programada=?,hora_programada=? WHERE id_pedido=?', [$fechaProgramada, $hora, $idPedido]);
                } else {
                    $this->insert('INSERT INTO pedido_programacion(id_pedido,fecha_programada,hora_programada,estado) VALUES(?,?,?,?)', [$idPedido, $fechaProgramada, $hora, 'programado']);
                }
            }

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            $this->ultimoError = $e->getMessage();
            error_log('[PedidosModel] updatePedido: ' . $e->getMessage());
            return false;
        }
    }

    /* ------------------------------------------------------------------------
     * Borrar pedido (soft delete) → si estaba confirmado/entregado repone stock
     * ---------------------------------------------------------------------- */

    function deletePedido(int $idPedido, int $usuario): bool
    {
        $this->ultimoError = '';
        $this->ultimaReposicion = false;
        $pedido = $this->bloquearFila($idPedido);
        if ($pedido === false) {
            $this->ultimoError = 'El pedido no existe.';
            return false;
        }

        try {
            if ((float)Operacion::sql("SELECT COALESCE(SUM(monto),0) FROM pedido_pago WHERE id_pedido=? AND estado='pagado'", [$idPedido])->fetchColumn() > 0) throw new DomainException('El pedido tiene abonos: no se puede eliminar sin resolverlos.');
            // Misma regla que cancelar(): reponer solo lo que el kardex prueba
            // que salio. Antes se restitia en bloque a todo el detalle si el
            // estado era confirmado/entregado, sin comprobar la salida, lo que
            // hacia que borrar un pedido ya repuesto inflara el inventario.
            $detalles = $this->select_all('SELECT id_producto,SUM(cantidad) q FROM detalle_pedido WHERE id_pedido=? GROUP BY id_producto ORDER BY id_producto', [$idPedido]);
            $this->reponerPorKardex($idPedido, $usuario, $detalles, 'DELETE-');

            $this->update("UPDATE pedido SET eliminado_en=NOW(), estado='cancelado', fecha_update=NOW() WHERE id_pedido=?", [$idPedido]);
            $this->update("UPDATE pedido_programacion SET estado='cancelado', fecha_entrega=CURDATE() WHERE id_pedido=?", [$idPedido]);
            $this->update("UPDATE pedido_pago SET estado='cancelado' WHERE id_pedido=?", [$idPedido]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('[PedidosModel] deletePedido: ' . $e->getMessage());
            return false;
        }
    }

    /* ------------------------------------------------------------------------
     * Consultas: historial y calendario
     * ---------------------------------------------------------------------- */

    function all()
    {
        return $this->select_all(
            "SELECT p.*,CONCAT(c.nombre,' ',COALESCE(c.apellido,'')) cliente,c.telefono telefono_cliente,CONCAT(u.nombre,' ',u.apellido) usuario,
                    (SELECT COUNT(*) FROM pedido_pago pp WHERE pp.id_pedido=p.id_pedido AND pp.estado='pagado') AS pagos,
                    (SELECT COALESCE(SUM(pp.monto),0) FROM pedido_pago pp WHERE pp.id_pedido=p.id_pedido AND pp.estado='pagado') AS pagado,
                    (SELECT COALESCE(SUM(pp.cambio),0) FROM pedido_pago pp WHERE pp.id_pedido=p.id_pedido AND pp.estado='pagado') AS cambio,
                    pr.fecha_programada,pr.hora_programada,pr.fecha_entrega
             FROM pedido p
             JOIN persona u ON u.id_persona=p.id_usuario
             LEFT JOIN cliente c ON c.id_cliente=p.id_cliente
             LEFT JOIN pedido_programacion pr ON pr.id_pedido=p.id_pedido
             WHERE p.eliminado_en IS NULL
             ORDER BY p.id_pedido DESC"
        );
    }

    function detalle(int $idPedido): array
    {
        return $this->select_all(
            'SELECT d.id_detalle,d.id_producto,d.id_unidad_medida,d.cantidad,d.precio_unitario,d.subtotal,p.nombre producto,COALESCE(u.nombre,"") unidad
             FROM detalle_pedido d
             JOIN producto p ON p.id_producto=d.id_producto
             LEFT JOIN unidad_medida u ON u.id=d.id_unidad_medida
             WHERE d.id_pedido=?',
            [$idPedido]
        );
    }

    function calendario(string $desde, string $hasta): array
    {
        return $this->select_all(
            "SELECT p.id_pedido,p.numero_pedido,p.estado estado_pedido,
                    pp.fecha_programada,pp.hora_programada,pp.fecha_entrega,pp.estado estado_prog,
                    CONCAT(c.nombre,' ',COALESCE(c.apellido,'')) cliente,c.telefono,
                    (SELECT COUNT(*) FROM pedido_pago ppg WHERE ppg.id_pedido=p.id_pedido AND ppg.estado='pagado') AS pagos,
                    p.total
             FROM pedido p
             JOIN pedido_programacion pp ON pp.id_pedido=p.id_pedido
             JOIN cliente c ON c.id_cliente=p.id_cliente
             WHERE p.eliminado_en IS NULL
               AND pp.fecha_programada IS NOT NULL
               AND pp.estado IN ('programado','en_proceso')
               AND pp.fecha_programada BETWEEN ? AND ?
             ORDER BY pp.fecha_programada,pp.hora_programada,p.id_pedido",
            [$desde, $hasta]
        );
    }

    /**
     * Todos los pedidos activos (sin filtro de estado) de un rango, con su día,
     * para armar el calendario real (badge por día al hacer click).
     */
    function porDia(string $desde, string $hasta): array
    {
        return $this->select_all(
            "SELECT p.id_pedido,p.numero_pedido,p.estado estado_pedido,
                    pp.fecha_programada,pp.hora_programada,pp.estado estado_prog,
                    CONCAT(c.nombre,' ',COALESCE(c.apellido,'')) cliente,c.telefono,
                    (SELECT COUNT(*) FROM pedido_pago ppg WHERE ppg.id_pedido=p.id_pedido AND ppg.estado='pagado') AS pagos,
                    p.total
             FROM pedido p
             JOIN pedido_programacion pp ON pp.id_pedido=p.id_pedido
             JOIN cliente c ON c.id_cliente=p.id_cliente
             WHERE p.eliminado_en IS NULL
               AND pp.fecha_programada IS NOT NULL
               AND pp.fecha_programada BETWEEN ? AND ?
             ORDER BY pp.fecha_programada,pp.hora_programada,p.id_pedido",
            [$desde, $hasta]
        );
    }

    /** Pedidos vencidos: fecha pasada O el mismo día con hora ya superada. */
    function vencidos(): array
    {
        return $this->select_all(
            "SELECT p.id_pedido,p.numero_pedido,p.estado estado_pedido,
                    pp.fecha_programada,pp.hora_programada,pp.estado estado_prog,
                    CASE WHEN pp.fecha_programada < CURDATE()
                         THEN DATEDIFF(CURDATE(),pp.fecha_programada)
                         ELSE 0 END AS dias_retraso,
                    CONCAT(c.nombre,' ',COALESCE(c.apellido,'')) cliente,c.telefono,
                    (SELECT COUNT(*) FROM pedido_pago ppg WHERE ppg.id_pedido=p.id_pedido AND ppg.estado='pagado') AS pagos,
                    p.total
             FROM pedido p
             JOIN pedido_programacion pp ON pp.id_pedido=p.id_pedido
             JOIN cliente c ON c.id_cliente=p.id_cliente
             WHERE p.eliminado_en IS NULL
               AND pp.estado IN ('programado','en_proceso')
               AND pp.fecha_programada IS NOT NULL
               AND (pp.fecha_programada < CURDATE()
                    OR (pp.fecha_programada = CURDATE() AND pp.hora_programada IS NOT NULL AND pp.hora_programada <= CURTIME()))
             ORDER BY pp.fecha_programada,pp.hora_programada"
        );
    }
}