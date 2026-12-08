<?php

namespace App\Console\Commands;

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Services\Auditoria;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UsuarioInicial extends Command
{
    protected $signature = 'app:usuario-inicial {usuario=admin} {--rol=administrador} {--sucursal=}';

    protected $description = 'Aprovisiona una cuenta local con contraseña aleatoria y cambio obligatorio';

    public function handle(): int
    {
        $username = $this->argument('usuario');
        if (! preg_match('/^[a-z0-9_-]{3,40}$/', $username) || UsuarioInterno::where('usuario', $username)->exists()) {
            $this->error('Usuario inválido o ya existente. No se modificó ninguna cuenta.');

            return self::FAILURE;
        }
        $role = Rol::where('codigo', $this->option('rol'))->firstOrFail();
        $branches = Sucursal::where('activo', true)->when($this->option('sucursal'), fn ($q) => $q->where('codigo', $this->option('sucursal')))->get();
        if ($branches->isEmpty()) {
            $this->error('No hay sucursales disponibles.');

            return self::FAILURE;
        }
        $password = 'Ns7!'.Str::random(20);
        DB::transaction(function () use ($username, $role, $branches, $password) {
            $user = UsuarioInterno::crearConIdentidad(['nombre' => ucfirst($username), 'apellido' => 'Plantilla', 'usuario' => $username, 'email' => $username.'@example.test', 'password' => $password, 'id_rol' => $role->getKey(), 'id_sucursal_default' => $branches->first()->id, 'must_change_password' => true]);
            $user->sucursales()->sync($branches->mapWithKeys(fn ($b) => [$b->id => ['activo' => true]])->all());
            app(Auditoria::class)->registrar('usuario.aprovisionar', 'persona:'.$user->getKey(), ['usuario' => $username, 'rol' => $role->codigo]);
        });
        Storage::disk('local')->put('acceso-'.$username.'.txt', "Acceso local inicial\nURL: ".config('app.url')."/login\nUsuario: ".$username."\nContraseña temporal: ".$password."\nCambiar en el primer acceso. Eliminar este archivo después de usarlo.\n");
        $this->info('Cuenta creada. Credenciales en storage/app/private/acceso-'.$username.'.txt');

        return self::SUCCESS;
    }
}
