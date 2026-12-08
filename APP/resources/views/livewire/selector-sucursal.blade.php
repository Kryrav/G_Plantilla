<div class="branch-selector branch-context" wire:loading.class="branch-switching" wire:target="sucursal">
    <span class="branch-context-dot" aria-hidden="true"></span>
    <div class="branch-context-field">
        <label for="active-branch">Sucursal activa</label>
        <select id="active-branch" wire:model.live="sucursal" wire:loading.attr="disabled" wire:target="sucursal" @disabled($branches->isEmpty())>
            <option value="" disabled>{{ $branches->isEmpty() ? 'Sin sucursal asignada' : 'Seleccionar sucursal' }}</option>
            @foreach($branches as $branch)
                <option value="{{ $branch->id }}">{{ $branch->nombre }}</option>
            @endforeach
        </select>
    </div>
    <span wire:loading wire:target="sucursal" class="sr-only" role="status">Actualizando sucursal…</span>
</div>
