@extends('layouts.panel')
@section('title', 'Empleados')
@section('content')
    <div class="security-page">
        <header class="page-heading">
            <div><h1>Empleados</h1><p>Consulta las fichas del personal, su sucursal y su estado de acceso.</p></div>
            @can('module', ['empleados', 'w'])
                <a class="button" href="{{ route('empleados.create') }}">+ Nuevo empleado</a>
            @endcan
        </header>
        <section class="card security-list">
            <header class="security-list-header">
                <form class="security-filters" method="GET" action="{{ route('empleados.index') }}">
                    <label>Buscar<input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Nombre, documento, código o cargo"></label>
                    <div>
                        <label for="estado-laboral">Estado laboral</label>
                        <select name="estado" id="estado-laboral">
                            <option value="">Todos</option>
                            @foreach($states as $key => $label)<option value="{{ $key }}" @selected($key === $state)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <button class="button secondary">Filtrar</button>
                    @if($search || $state)<a class="text-link" href="{{ route('empleados.index') }}">Limpiar</a>@endif
                </form>
            </header>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Listado de empleados">
                <table class="security-table">
                    <thead><tr><th scope="col">Empleado</th><th scope="col">Cargo</th><th scope="col">Sucursal laboral</th><th scope="col">Estado laboral</th><th scope="col">Acceso interno</th><th scope="col">Ficha</th></tr></thead>
                    <tbody>
                        @forelse($employees as $employee)
                            <tr>
                                <td><strong>{{ $employee->datos->name }}</strong><small class="block muted">{{ $employee->codigo_empleado ?? 'Código por confirmar' }}</small></td>
                                <td>{{ $employee->cargo ?? '—' }}</td>
                                <td>{{ $employee->sucursalLaboral?->nombre ?? 'Por asignar' }}</td>
                                <td><span @class(['security-chip', 'state-1' => $employee->estado_laboral === 'activo', 'state-0' => $employee->estado_laboral === 'baja', 'state-2' => $employee->estado_laboral === 'por_confirmar'])>{{ $states[$employee->estado_laboral] }}</span></td>
                                <td><span class="security-chip">{{ [0 => 'Inactivo', 1 => 'Activo', 2 => 'Pendiente'][$employee->datos->cuenta?->status] ?? 'Sin cuenta' }}</span></td>
                                <td><a class="text-link" href="{{ route('empleados.show', $employee) }}" aria-label="Ver ficha de {{ $employee->datos->name }}">Ver ficha</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">No se encontraron fichas de empleados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $employees->links() }}</div>
        </section>
    </div>
@endsection
