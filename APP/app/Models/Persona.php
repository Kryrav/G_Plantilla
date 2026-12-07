<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class Persona extends Authenticatable
{
    use Notifiable, TwoFactorAuthenticatable;

    protected $table = 'persona';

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
        return trim($this->nombre.' '.$this->apellido);
    }
}
