<?php

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'sqlite' || ! str_contains(config('database.connections.sqlite.database'), 'browser-')) {
    throw new RuntimeException('Las cuentas de navegador solo se crean en su base SQLite aislada.');
}
foreach (['admin' => 'administrador', 'operador' => 'operador-sucursal', 'inicial' => 'usuario', 'revisor' => 'administrador'] as $username => $roleCode) {
    $branch = Sucursal::where('codigo', $username === 'operador' ? 'NORTE' : 'CENTRAL')->firstOrFail();
    $user = UsuarioInterno::crearConIdentidad(['nombre' => ucfirst($username), 'apellido' => 'Navegador', 'usuario' => $username, 'email' => $username.'@example.test', 'password' => getenv('E2E_PASSWORD'), 'id_rol' => Rol::where('codigo', $roleCode)->value('idrol'), 'id_sucursal_default' => $branch->id, 'must_change_password' => $username === 'inicial']);
    $user->sucursales()->sync(($username === 'admin' ? Sucursal::all() : collect([$branch]))->mapWithKeys(fn ($b) => [$b->id => ['activo' => true]])->all());
}

$revisor = UsuarioInterno::where('usuario', 'revisor')->firstOrFail();
$sucursal = Sucursal::findOrFail($revisor->id_sucursal_default);
$ahora = now($sucursal->zona_horaria);
DB::table('permisos')->where('rolid', $revisor->id_rol)->whereIn('moduloid',
    DB::table('modulo')->whereIn('codigo', ['operacion-comercial', 'caja', 'pedidos'])->select('idmodulo'),
)->update(['w' => true, 'u' => true]);
$turno = DB::table('turno')->insertGetId([
    'id_institucion' => $sucursal->id_institucion, 'id_sucursal' => $sucursal->id,
    'codigo' => 'PRUEBA-POS', 'nombre' => 'Turno de prueba POS', 'orden' => 1,
    'hora_inicio' => '08:00:00', 'hora_fin' => '17:00:00',
], 'id_turno');
DB::table('turno_asignacion')->insert([
    'id_institucion' => $sucursal->id_institucion, 'id_sucursal' => $sucursal->id, 'id_turno' => $turno,
    'id_usuario' => $revisor->getKey(), 'fecha' => $ahora->toDateString(),
]);
$categoria = DB::table('categoria')->insertGetId(['nombre' => 'Mercadería de ensayo POS'], 'id_categoria');
$producto = DB::table('producto')->insertGetId([
    'id_categoria' => $categoria, 'nombre' => 'Mercadería prueba cobro', 'unidad_base' => 'unidad',
    'precio_venta' => '5.50', 'precio_compra' => '4.00', 'requiere_lote' => true,
], 'id_producto');
DB::table('producto_presentacion')->insert([
    'id_producto' => $producto, 'nombre' => 'Paquete prueba de cobro', 'codigo_barras' => 'E2E-PAQUETE-06',
    'modo' => 'automatico', 'unidades_por_presentacion' => 6,
]);
$lote = DB::table('lote_inventario')->insertGetId([
    'id_producto' => $producto, 'id_sucursal' => $sucursal->id, 'codigo_lote' => 'E2E-POS',
    'fecha_vencimiento' => $ahora->copy()->addDays(7)->toDateString(), 'costo_unitario' => '4.00',
], 'id_lote');
DB::table('movimiento_inventario')->insert([
    'id_producto' => $producto, 'id_lote' => $lote, 'id_persona' => $revisor->getKey(),
    'id_sucursal' => $sucursal->id, 'tipo' => 'ajuste_entrada', 'cantidad' => 12, 'fecha_movimiento' => $ahora->toDateTimeString(),
]);

$logo = imagecreatetruecolor(96, 96);
imagefill($logo, 0, 0, imagecolorallocate($logo, 19, 124, 116));
imagestring($logo, 5, 38, 40, 'NS', imagecolorallocate($logo, 255, 255, 255));
imagepng($logo, getenv('E2E_DATABASE').'.png');
imagedestroy($logo);
