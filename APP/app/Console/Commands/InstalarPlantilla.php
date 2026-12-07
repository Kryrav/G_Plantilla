<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class InstalarPlantilla extends Command
{
    protected $signature = 'app:instalar';

    protected $description = 'Prepara la base local y los catálogos sin regenerar claves ni borrar registros';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Este instalador de la plantilla se utiliza únicamente en entorno local.');

            return self::FAILURE;
        }
        if (! config('app.key') && $this->call('key:generate') !== self::SUCCESS) {
            return self::FAILURE;
        }
        if (config('database.default') === 'mysql' && $this->call('app:crear-base') !== self::SUCCESS) {
            return self::FAILURE;
        }
        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        return $this->call('db:seed', ['--force' => true]);
    }
}
