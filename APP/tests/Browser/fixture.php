<?php

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Contracts\Console\Kernel;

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

$logo = imagecreatetruecolor(96, 96);
imagefill($logo, 0, 0, imagecolorallocate($logo, 19, 124, 116));
imagestring($logo, 5, 38, 40, 'NS', imagecolorallocate($logo, 255, 255, 255));
imagepng($logo, getenv('E2E_DATABASE').'.png');
imagedestroy($logo);
