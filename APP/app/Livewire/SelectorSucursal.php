<?php

namespace App\Livewire;

use App\Services\AccesoUsuario;
use App\Services\Auditoria;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SelectorSucursal extends Component
{
    public string $sucursal = '';

    #[Locked]
    public bool $enProductos = false;

    public function mount(bool $enProductos = false): void
    {
        $this->sucursal = (string) session('sucursal_id', '');
        $this->enProductos = $enProductos;
    }

    public function updatedSucursal(string $value)
    {
        abort_unless(auth()->check() && ctype_digit($value) && app(AccesoUsuario::class)->pertenece(auth()->user(), (int) $value), 403);
        session(['sucursal_id' => (int) $value]);
        app(Auditoria::class)->registrar('contexto.cambiar_sucursal', 'sucursal:'.$value, [], (int) $value);
        session()->flash('status', 'Sucursal activa actualizada.');
        session()->flash('status_type', 'info');

        return $this->redirectRoute($this->enProductos ? 'catalogo-productos.index' : 'dashboard.index');
    }

    public function render()
    {
        return view('livewire.selector-sucursal', ['branches' => auth()->user()->sucursales()->where('sucursal.activo', true)->wherePivot('activo', true)->get()]);
    }
}
