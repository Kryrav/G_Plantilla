<div class="op-grid" data-pedido-linea>
    <label>Producto<select name="lineas[{{ $indice }}][id_producto]" required data-pedido-producto>
        <option value="">Selecciona</option>
        @foreach($productos as $producto)
            <option value="{{ $producto->getKey() }}" data-unidad="{{ $producto->unidad_base }}" @selected(($linea['id_producto'] ?? null) == $producto->getKey())>{{ $producto->nombre }} · {{ $producto->unidad_base }}</option>
        @endforeach
    </select></label>
    <label>Presentación<select name="lineas[{{ $indice }}][id_presentacion]" data-pedido-presentacion>
        <option value="">Unidad base</option>
        @foreach($presentaciones as $presentacion)
            <option value="{{ $presentacion->getKey() }}" data-producto="{{ $presentacion->id_producto }}" @selected(($linea['id_presentacion'] ?? null) == $presentacion->getKey())>{{ $presentacion->nombre }}</option>
        @endforeach
    </select></label>
    <label>Cantidad<input type="number" name="lineas[{{ $indice }}][cantidad]" min="0.001" step="0.001" value="{{ $linea['cantidad'] ?? 1 }}" required data-pedido-cantidad></label>
    <div class="actions"><button class="button secondary" type="button" data-pedido-quitar>Quitar</button></div>
</div>
