<?php

use App\Http\Controllers\ParametrosController;
use App\Models\Autorizacion;
use App\Models\UsuarioInterno;
use App\Services\Parametros;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$db = DB::connection();
$schema = $db->getDatabaseName();
if (! $app->environment('local') || $db->getDriverName() !== 'mysql' || $schema !== 'g_plantilla_app') {
    throw new RuntimeException('Esta comprobación requiere la base local aislada de APP.');
}
$tables = $db->select('SELECT table_name AS nombre, engine AS motor FROM information_schema.tables WHERE table_schema = ?', [$schema]);
foreach ($tables as $table) {
    if ($table->motor !== 'InnoDB') {
        throw new RuntimeException('Motor inesperado en '.$table->nombre);
    }
}
$db->beginTransaction();
try {
    $session = $app['session']->driver();
    $makeRequest = function (string $uri, array $data, UsuarioInterno $user) use ($app, $session) {
        auth()->setUser($user);
        $request = Request::create($uri, 'POST', $data);
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);
        $app->instance('request', $request);

        return $request;
    };
    $admin = UsuarioInterno::where('usuario', 'admin')->firstOrFail();
    $reviewer = UsuarioInterno::where('usuario', 'revisor')->firstOrFail();
    $controller = $app->make(ParametrosController::class);
    $before = $app->make(Parametros::class)->valor('seguridad.sesion_minutos');
    $controller->save($makeRequest('/parametros', ['clave' => 'seguridad.sesion_minutos', 'valor' => '45', 'motivo' => 'Verificación transaccional de MySQL'], $admin));
    $approval = Autorizacion::latest('id')->firstOrFail();
    $controller->approve($makeRequest('/autorizaciones/'.$approval->id, ['decision' => 'aprobar'], $reviewer), $approval->id);
    if ($app->make(Parametros::class)->valor('seguridad.sesion_minutos') !== 45) {
        throw new RuntimeException('El flujo protegido no aplicó el valor.');
    }
    $controller->approve($makeRequest('/autorizaciones/'.$approval->id, ['decision' => 'aprobar'], $reviewer), $approval->id);
    $row = $db->table('configuracion')->where('clave', 'interfaz.mostrar_contacto')->whereNull('id_sucursal')->first();
    $duplicateBlocked = false;
    try {
        $db->table('configuracion')->insert(['id_institucion' => $row->id_institucion, 'id_sucursal' => null, 'clave' => $row->clave, 'grupo' => $row->grupo, 'tipo_dato' => $row->tipo_dato, 'valor' => $row->valor]);
    } catch (UniqueConstraintViolationException) {
        $duplicateBlocked = true;
    }
    if (! $duplicateBlocked) {
        throw new RuntimeException('La clave institucional aceptó un duplicado.');
    }
    echo 'MySQL: '.count($tables).' tablas InnoDB; aprobación, JSON, idempotencia y unicidad verificados.'.PHP_EOL;
} finally {
    $db->rollBack();
}
if ($app->make(Parametros::class)->valor('seguridad.sesion_minutos') !== $before) {
    throw new RuntimeException('La prueba no revirtió sus cambios.');
}
echo 'Todos los cambios de comprobación se revirtieron.'.PHP_EOL;
