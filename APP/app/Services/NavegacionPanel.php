<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Modulo;
use App\Models\UsuarioInterno;
use Illuminate\Support\Collection;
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
        $direct = [];

        foreach ($visible->whereNull('parent_id') as $parent) {
            if ($link = $this->link($parent, $modules, $user)) {
                $direct[] = $link;
            }

            $items = [];
            foreach ($children->get($parent->getKey(), []) as $item) {
                if ($link = $this->link($item, $modules, $user)) {
                    $items[] = $link;
                }
            }
            if ($items !== []) {
                $groups[] = ['titulo' => $parent->titulo, 'items' => $items];
            }
        }

        if ($direct !== []) {
            array_unshift($groups, ['titulo' => 'Accesos directos', 'items' => $direct]);
        }

        return $groups;
    }

    private function link(MenuItem $item, Collection $modules, UsuarioInterno $user): ?array
    {
        $module = $modules->get($item->modulo_id);
        $omitidos = [];
        foreach (config('plantilla.modules') as $code => $def) {
            if (($def['navegacion'] ?? true) === false) {
                $omitidos[$code] = true;
            }
        }
        if (! $module || isset($omitidos[$module->codigo]) || blank($item->ruta_nombre) || $item->ruta_nombre !== $module->ruta_nombre
            || ! Route::has($item->ruta_nombre) || ! $this->access->permite($user, $module->codigo)) {
            return null;
        }

        return ['codigo' => $module->codigo, 'titulo' => $item->titulo, 'ruta' => $item->ruta_nombre];
    }
}
