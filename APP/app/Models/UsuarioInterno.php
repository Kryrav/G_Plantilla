<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\TwoFactorAuthenticatable;

class UsuarioInterno extends Authenticatable
{
    use Notifiable, TwoFactorAuthenticatable;

    protected $table = 'usuario_interno';

    protected $primaryKey = 'id_persona';

    protected $guarded = [];

    protected $attributes = ['status' => 1, 'auth_version' => 1, 'must_change_password' => true];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'status' => 'integer', 'id_rol' => 'integer', 'auth_version' => 'integer', 'must_change_password' => 'boolean', 'two_factor_confirmed_at' => 'datetime'];
    }

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'idrol');
    }

    public function datos(): BelongsTo
    {
        return $this->belongsTo(PersonaDatos::class, 'id_persona_datos');
    }

    public static function crearConIdentidad(array $attributes): self
    {
        return DB::transaction(function () use ($attributes) {
            $personal = Arr::only($attributes, ['nombre', 'apellido']);
            $identity = PersonaDatos::create($personal);

            return $identity->cuenta()->create(Arr::except($attributes, array_keys($personal)));
        });
    }

    public function sucursales()
    {
        return $this->belongsToMany(Sucursal::class, 'persona_sucursal', 'id_usuario', 'id_sucursal')->withPivot('activo')->withTimestamps();
    }

    public function sucursalPredeterminada()
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal_default');
    }

    public function getNameAttribute(): string
    {
        return $this->datos?->name ?? '';
    }
}
