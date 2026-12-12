<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compra', function (Blueprint $table) {
            $table->id('id_compra');
            $table->foreignId('id_sucursal')->constrained('sucursal')->restrictOnDelete();
            $table->unsignedSmallInteger('gestion');
            $table->foreignId('id_proveedor')->constrained('proveedor', 'id_proveedor')->restrictOnDelete();
            $table->foreignId('registrado_por')->constrained('usuario_interno', 'id_persona')->restrictOnDelete();
            $table->string('folio', 32);
            $table->string('numero_documento', 50)->nullable();
            $table->string('proveedor_nombre', 200);
            $table->dateTime('fecha_compra');
            $table->enum('estado', ['registrada', 'parcial', 'recibida', 'anulada'])->default('registrada');
            $table->decimal('total_compra', 12, 2);
            $table->text('observaciones')->nullable();
            $table->dateTime('anulado_en')->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('usuario_interno', 'id_persona')->restrictOnDelete();
            $table->string('motivo_anulacion', 250)->nullable();
            $table->timestamps();

            $table->unique(['id_sucursal', 'gestion', 'folio'], 'compra_folio_sucursal_unico');
            $table->index(['id_sucursal', 'estado', 'fecha_compra'], 'compra_contexto_estado');
            $table->foreign(['id_sucursal', 'gestion'], 'compra_sucursal_gestion_fk')
                ->references(['id_sucursal', 'gestion'])->on('gestion_sucursal')->restrictOnDelete();
        });

        Schema::create('detalle_compra', function (Blueprint $table) {
            $table->id('id_detalle_compra');
            $table->foreignId('id_compra')->constrained('compra', 'id_compra')->restrictOnDelete();
            $table->foreignId('id_producto')->constrained('producto', 'id_producto')->restrictOnDelete();
            $table->unsignedBigInteger('id_producto_presentacion');
            $table->string('producto_nombre', 150);
            $table->string('presentacion_nombre', 100);
            $table->string('unidad_base', 24);
            $table->decimal('cantidad_paquetes', 15, 3);
            $table->decimal('unidades_por_paquete', 15, 3);
            $table->decimal('costo_por_paquete', 12, 2);
            $table->decimal('subtotal', 12, 2);

            $table->unique(['id_compra', 'id_producto_presentacion'], 'compra_presentacion_unica');
            $table->foreign(['id_producto_presentacion', 'id_producto'], 'compra_presentacion_producto_fk')
                ->references(['id', 'id_producto'])->on('producto_presentacion')->restrictOnDelete();
        });

        // Se usan columnas añadidas y controles de integridad para conservar los triggers de instalaciones SQLite.
        Schema::table('entrada_inventario', function (Blueprint $table) {
            $table->unsignedBigInteger('id_compra')->nullable()->index('recepcion_compra_index');
            $table->unsignedSmallInteger('gestion')->nullable();
            $table->string('folio', 32)->nullable();
            $table->string('proveedor_nombre', 200)->nullable();
            $table->dateTime('anulado_en')->nullable();
            $table->unsignedBigInteger('anulado_por')->nullable();
            $table->string('motivo_anulacion', 250)->nullable();
            $table->unique(['id_sucursal', 'gestion', 'folio'], 'recepcion_folio_contexto_unico');
        });
        Schema::table('detalle_entrada_inventario', function (Blueprint $table) {
            $table->unsignedBigInteger('id_detalle_compra')->nullable()->index('recepcion_detalle_compra_index');
            $table->string('producto_nombre', 150)->nullable();
            $table->string('presentacion_nombre', 100)->nullable();
            $table->string('unidad_base_recepcion', 24)->nullable();
        });

        $this->protecciones();
        $admin = DB::table('rol')->where('codigo', 'administrador')->value('idrol');
        $modulo = DB::table('modulo')->where('codigo', 'abastecimiento')->value('idmodulo');
        if ($admin && $modulo && DB::table('rol_capacidad')->where([
            'id_rol' => $admin, 'capacidad' => 'abastecimiento', 'alcance' => 'global',
        ])->exists()) {
            DB::table('permisos')->where([
                'rolid' => $admin, 'moduloid' => $modulo, 'r' => true, 'w' => false, 'u' => false, 'd' => false,
            ])->update(['w' => true, 'u' => true, 'd' => true]);
        }
    }

    private function protecciones(): void
    {
        $this->guard('compra', 'INSERT', "NEW.estado <> 'registrada' OR NEW.total_compra < 0",
            'La compra debe iniciar registrada y con un total válido.');
        $this->guard('compra', 'UPDATE', "OLD.estado = 'anulada' OR NEW.id_sucursal <> OLD.id_sucursal OR NEW.gestion <> OLD.gestion
            OR NEW.id_proveedor <> OLD.id_proveedor OR NEW.registrado_por <> OLD.registrado_por OR NEW.folio <> OLD.folio
            OR NEW.fecha_compra <> OLD.fecha_compra OR NEW.total_compra <> OLD.total_compra
            OR COALESCE(NEW.numero_documento, '') <> COALESCE(OLD.numero_documento, '')
            OR (NEW.estado = 'anulada' AND (NEW.anulado_por IS NULL OR NEW.anulado_en IS NULL
                OR NULLIF(TRIM(NEW.motivo_anulacion), '') IS NULL
                OR EXISTS (SELECT 1 FROM entrada_inventario e WHERE e.id_compra = OLD.id_compra AND e.estado = 'registrada')))",
            'Conserva el documento de compra y anula primero sus recepciones aplicadas.');
        $this->guard('compra', 'DELETE', '1 = 1', 'Conserva el historial de compra.');
        $this->guard('detalle_compra', 'INSERT', "NEW.cantidad_paquetes <= 0 OR NEW.unidades_por_paquete <= 0
            OR NEW.costo_por_paquete < 0 OR NEW.subtotal <> ROUND(NEW.cantidad_paquetes * NEW.costo_por_paquete, 2)
            OR NOT EXISTS (SELECT 1 FROM compra c WHERE c.id_compra = NEW.id_compra AND c.estado = 'registrada')",
            'El detalle de compra requiere cantidades, costo y subtotal válidos.');
        $this->guard('detalle_compra', 'UPDATE', '1 = 1', 'Conserva la descripción y condiciones históricas de la compra.');
        $this->guard('detalle_compra', 'DELETE', '1 = 1', 'Conserva el historial de compra.');

        $this->guard('entrada_inventario', 'INSERT', "(
            NEW.folio IS NOT NULL AND (NEW.gestion IS NULL OR NEW.estado <> 'registrada'
                OR NOT EXISTS (SELECT 1 FROM gestion_sucursal gs JOIN gestion g ON gs.gestion = g.gestion
                    WHERE gs.gestion = NEW.gestion AND gs.id_sucursal = NEW.id_sucursal AND gs.cerrada = 0
                    AND g.status = 1 AND DATE(NEW.fecha_entrada) BETWEEN g.fecha_inicio AND g.fecha_fin)))
            OR (NEW.id_compra IS NOT NULL AND NOT EXISTS (SELECT 1 FROM compra c WHERE c.id_compra = NEW.id_compra
                AND c.id_sucursal = NEW.id_sucursal AND c.id_proveedor = NEW.id_proveedor AND c.estado IN ('registrada','parcial')))",
            'La recepción requiere gestión vigente y una compra abierta de su sucursal y proveedor.');
        $this->guard('entrada_inventario', 'UPDATE', "COALESCE(NEW.id_compra,0) <> COALESCE(OLD.id_compra,0) OR (
            OLD.folio IS NOT NULL AND (OLD.estado = 'anulada' OR NEW.id_sucursal <> OLD.id_sucursal
                OR NEW.id_proveedor <> OLD.id_proveedor OR NEW.id_persona <> OLD.id_persona OR NEW.fecha_entrada <> OLD.fecha_entrada
                OR COALESCE(NEW.gestion,0) <> COALESCE(OLD.gestion,0) OR COALESCE(NEW.folio,'') <> OLD.folio
                OR NEW.total_compra <> OLD.total_compra
                OR (NEW.estado = 'anulada' AND (NEW.anulado_en IS NULL OR NULLIF(TRIM(NEW.motivo_anulacion),'') IS NULL
                    OR NOT EXISTS (SELECT 1 FROM usuario_interno u WHERE u.id_persona = NEW.anulado_por)))))",
            'La recepción aplicada conserva su contexto y requiere responsable y motivo al anularse.');
        $this->guard('entrada_inventario', 'DELETE', 'OLD.folio IS NOT NULL OR OLD.id_compra IS NOT NULL', 'Conserva el historial de recepción.');

        $this->guard('detalle_entrada_inventario', 'INSERT', "(NEW.id_detalle_compra IS NULL AND EXISTS (
            SELECT 1 FROM entrada_inventario e WHERE e.id_entrada = NEW.id_entrada AND e.id_compra IS NOT NULL))
            OR (NEW.id_detalle_compra IS NOT NULL AND NOT EXISTS (
                SELECT 1 FROM detalle_compra d JOIN entrada_inventario e ON e.id_compra = d.id_compra
                WHERE d.id_detalle_compra = NEW.id_detalle_compra AND e.id_entrada = NEW.id_entrada
                  AND e.estado = 'registrada' AND d.id_producto = NEW.id_producto AND d.id_producto_presentacion = NEW.id_producto_presentacion
                  AND d.unidades_por_paquete = NEW.unidades_por_paquete AND d.costo_por_paquete = NEW.costo_por_paquete
                  AND d.cantidad_paquetes >= ROUND(NEW.cantidad_paquetes + COALESCE((
                    SELECT SUM(r.cantidad_paquetes) FROM detalle_entrada_inventario r JOIN entrada_inventario h ON h.id_entrada = r.id_entrada
                    WHERE r.id_detalle_compra = NEW.id_detalle_compra AND h.estado = 'registrada'),0),3)))",
            'El renglón debe corresponder a la compra y respetar su cantidad pendiente.');
        $this->guard('detalle_entrada_inventario', 'UPDATE',
            'COALESCE(NEW.id_detalle_compra,0) <> COALESCE(OLD.id_detalle_compra,0)',
            'El renglón conserva el vínculo con la compra.');
    }

    private function guard(string $tabla, string $evento, string $condicion, string $mensaje): void
    {
        $cuerpo = DB::getDriverName() === 'sqlite'
            ? "SELECT RAISE(ABORT, '$mensaje') WHERE $condicion;"
            : "IF $condicion THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '$mensaje'; END IF;";
        $nombre = 'ab_'.strtolower($evento).'_'.$tabla;
        DB::unprepared("CREATE TRIGGER $nombre BEFORE $evento ON $tabla FOR EACH ROW BEGIN $cuerpo END");
    }

    public function down(): void
    {
        throw new LogicException('Restaura el respaldo anterior para conservar los documentos de abastecimiento.');
    }
};
