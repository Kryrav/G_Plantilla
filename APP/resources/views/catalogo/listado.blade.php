@php

    $columnas = match ($seccion) {
        'categorias' => ['nombre' => 'Categoría', 'descripcion' => 'Descripción'],
        'unidades' => ['codigo' => 'Código', 'nombre' => 'Unidad', 'simbolo' => 'Símbolo'],
        'proveedores' => ['razon_social' => 'Razón social', 'ruc' => 'Documento fiscal', 'nombre_contacto' => 'Contacto', 'telefono' => 'Teléfono'],

    };
    $acciones = $puedeEditar || $puedeDesactivar;
@endphp

<div class="catalog-table-wrap" tabindex="0" role="region" aria-label="Registros de {{ $secciones[$seccion] }}">
    <table class="catalog-table">
        <thead><tr>
            @foreach($columnas as $titulo)<th scope="col">{{ $titulo }}</th>@endforeach
            <th scope="col">Estado</th>
            @if($acciones)<th scope="col" class="actions">Acciones</th>@endif
        </tr></thead>
        <tbody>
        @forelse($registros as $registro)
            <tr>
                @foreach($columnas as $campo => $titulo)
                    <td>
                        @if($loop->first)<strong>{{ $registro->$campo }}</strong>@else{{ filled($registro->$campo) ? $registro->$campo : '—' }}@endif
                    </td>
                @endforeach
                <td><span @class(['pill-status', 'off' => !$registro->activo])><span class="dot"></span>{{ $registro->activo ? 'Activo' : 'Inactivo' }}</span></td>
                @if($acciones)
                    <td class="actions">
                        @if($puedeEditar)
                            <a class="btn-sm" href="{{ route($rutaRecurso.'.edit', $parametrosRecurso + ['id' => $registro->$clave]) }}">Editar</a>
                        @endif
                        @if($registro->activo ? $puedeDesactivar : $puedeEditar)
                            @include('catalogo.accion-estado')
                        @endif
                    </td>
                @endif
            </tr>
        @empty
            <tr>
                <td colspan="{{ count($columnas) + 1 + (int) $acciones }}">
                    No hay registros para esta consulta.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
