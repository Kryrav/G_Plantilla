<?php
declare(strict_types=1);
// Incremental y explícita. No ejecutar install.sql para actualizar una base con datos.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$options=getopt('', ['database:', 'config:']);
if (empty($options['database']) || !preg_match('/^[a-zA-Z0-9_]+$/D', $options['database'])) {
    fwrite(STDERR,"Uso: php 20261206_etapa1_integridad.php --database=BASE [--config=RUTA_CONFIG]\n"); exit(1);
}
require $options['config'] ?? __DIR__.'/../../Config/Config.php';
if ($options['database'] !== DB_NAME) { fwrite(STDERR,"La base solicitada no coincide con Config.php.\n");exit(1); }
$db=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASSWORD,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
function columna(PDO $db,string $table,string $column,string $definition):void {
    $q=$db->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');$q->execute([$table,$column]);
    if(!$q->fetchColumn()) $db->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
}
foreach(['stock_actual','movimiento_inventario','venta','pedido','caja_sesion'] as $table) columna($db,$table,'id_sucursal',$table==='stock_actual'?'BIGINT NOT NULL DEFAULT 1':'BIGINT NULL');
$pk=$db->query("SELECT COLUMN_NAME FROM information_schema.key_column_usage WHERE table_schema=DATABASE() AND table_name='stock_actual' AND constraint_name='PRIMARY' ORDER BY ORDINAL_POSITION")->fetchAll(PDO::FETCH_COLUMN);
if($pk===['id_producto']) $db->exec('ALTER TABLE stock_actual DROP PRIMARY KEY, ADD PRIMARY KEY(id_producto,id_sucursal)');
elseif($pk!==['id_producto','id_sucursal']) throw new RuntimeException('Clave de stock no reconocida; revisar manualmente.');
columna($db,'forma_pago','es_efectivo','TINYINT NULL');
$db->exec("UPDATE forma_pago SET es_efectivo=CASE WHEN nombre='Efectivo' THEN 1 ELSE 0 END WHERE es_efectivo IS NULL AND nombre IN ('Efectivo','Tarjeta de Crédito','Tarjeta de Débito','QR / CoDi','Crédito','Transferencia')");
foreach(['pago_venta','pedido_pago'] as $table) columna($db,$table,'id_sesion','BIGINT NULL');
columna($db,'caja_sesion','efectivo_esperado','DECIMAL(12,2) NULL');
columna($db,'caja_sesion','version_operacion','TINYINT NOT NULL DEFAULT 1');
$db->exec("CREATE TABLE IF NOT EXISTS operacion_idempotente (
 id_usuario BIGINT NOT NULL,operacion VARCHAR(40) NOT NULL,clave VARCHAR(80) NOT NULL,huella CHAR(64) NOT NULL,resultado JSON NULL,fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id_usuario,operacion,clave),FOREIGN KEY(id_usuario) REFERENCES persona(id_persona)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$db->exec("CREATE TABLE IF NOT EXISTS caja_movimiento (
 id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,id_sesion BIGINT NOT NULL,id_usuario BIGINT NOT NULL,id_forma_pago BIGINT NULL,
 tipo ENUM('venta','abono','ingreso','retiro','devolucion') NOT NULL,monto DECIMAL(12,2) NOT NULL,efectivo TINYINT NOT NULL,
 origen VARCHAR(80) NOT NULL UNIQUE,motivo VARCHAR(255) NULL,fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(id_sesion) REFERENCES caja_sesion(id_sesion),FOREIGN KEY(id_usuario) REFERENCES persona(id_persona),FOREIGN KEY(id_forma_pago) REFERENCES forma_pago(id_forma_pago),CHECK(monto>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo 'Esquema etapa 1 verificado en '.DB_NAME.'. No se reasignaron pagos ni movimientos históricos.'.PHP_EOL;
