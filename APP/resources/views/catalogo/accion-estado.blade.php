<form method="POST" action="{{ route($rutaRecurso.'.estado', $parametrosRecurso + ['id' => $registro->$clave]) }}" class="inline-block"
    @if($registro->activo)
        data-confirm-title="¿Desactivar este registro?"
        data-confirm-message="El registro dejará de estar disponible para nuevas operaciones. Se conservará su historial."
        data-confirm-button="Desactivar"
    @endif>
    @csrf
    @method('PATCH')
    <input type="hidden" name="activo" value="{{ $registro->activo ? '0' : '1' }}">
    <button class="btn-sm {{ $registro->activo ? 'warn' : 'primary' }}" type="submit">
        @if($mostrarIconoEstado ?? false)<i data-lucide="{{ $registro->activo ? 'circle-minus' : 'circle-check' }}" aria-hidden="true"></i>@endif
        {{ $registro->activo ? 'Desactivar' : 'Activar' }}
    </button>
</form>
