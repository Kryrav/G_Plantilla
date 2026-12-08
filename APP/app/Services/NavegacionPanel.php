<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Modulo;
use App\Models\UsuarioInterno;
use Illuminate\Support\Facades\Route;

class NavegacionPanel
{
    public function __construct(private AccesoUsuario $access) {}

    public function para(UsuarioInterno $user): array
    {
        $modules = Modulo::where('status', true)->where('implemented', true)->get()->keyBy('idmodulo');
        $visible = MenuItem::where('visible', true)->where('status', true)->where('implemented', true)->orderBy('orden')->get();
        $children = $visible->whereNotNull('parent_id')->groupBy('parent_id');
        $groups = [];

        foreach ($visible->whereNull('parent_id') as $parent) {
            $items = [];
            foreach ($children->get($parent->getKey(), []) as $item) {
                $module = $modules->get($item->modulo_id);
                if ($module && filled($item->ruta_nombre) && $item->ruta_nombre === $module->ruta_nombre && Route::has($item->ruta_nombre)
                    && $this->access->permite($user, $module->codigo)) {
                    $items[] = ['codigo' => $module->codigo, 'titulo' => $item->titulo, 'ruta' => $item->ruta_nombre];
                }
            }
            if ($items !== []) {
                $groups[] = ['titulo' => $parent->titulo, 'items' => $items];
            }
        }

        return $groups;
    }
}
