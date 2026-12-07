<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PrepararBase extends Command
{
    protected $signature = 'app:crear-base';

    protected $description = 'Crea la base aislada de APP si aún no existe; no elimina datos';

    public function handle(): int
    {
        $config = config('database.connections.mysql');
        $database = $config['database'];
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $database)) {
            $this->error('Nombre de base no válido.');

            return self::FAILURE;
        }
        $config['database'] = null;
        DB::build($config)->statement('CREATE DATABASE IF NOT EXISTS `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $this->info('Base disponible: '.$database);

        return self::SUCCESS;
    }
}
