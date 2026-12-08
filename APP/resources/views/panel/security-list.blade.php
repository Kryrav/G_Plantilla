@extends('layouts.panel')
@section('title', config('plantilla.modules')[$module]['titulo'])
@section('content')
    @php
        $canCreate = Gate::allows('module', [$module, 'w']);
        $canEdit = Gate::allows('module', [$module, 'u']);
    @endphp
    <div class="security-page">
        <header class="page-heading">
            <div>
                <h1>{{ config('plantilla.modules')[$module]['titulo'] }}</h1>
                <p>{{ $isUsers ? 'Administra las cuentas, sus roles y las sucursales a las que pueden acceder.' : 'Define qué puede hacer cada rol y en qué ámbito puede hacerlo.' }}</p>
            </div>
            @if($canCreate)
                <a class="button" href="{{ route($module.'.create') }}">{{ $isUsers ? '+ Nuevo usuario' : '+ Nuevo rol' }}</a>
            @endif
        </header>

        <div class="security-stats" aria-label="Resumen por estado">
            <a class="security-stat" href="{{ route($module.'.index', ['q' => $search]) }}" @if($state === '') aria-current="true" @endif>
                <span>{{ $isUsers ? 'Usuarios totales' : 'Roles totales' }}</span>
                <strong>{{ $counts->sum() }}</strong>
            </a>
            @foreach($states as $value => $label)
                <a class="security-stat" href="{{ route($module.'.index', ['q' => $search, 'estado' => $value]) }}" @if($state === (string) $value) aria-current="true" @endif>
                    <span><span class="security-dot state-{{ $value }}" aria-hidden="true"></span>{{ [1 => 'Activos', 2 => 'Pendientes', 0 => 'Inactivos'][$value] }}</span>
                    <strong>{{ $counts->get($value, 0) }}</strong>
                </a>
            @endforeach
        </div>

        <section class="card security-list">
            <header class="security-list-header">
                <form method="GET" action="{{ route($module.'.index') }}" class="security-filters">
                    <label>Buscar
                        <input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="{{ $isUsers ? 'Nombre, usuario o correo' : 'Nombre, código o descripción' }}">
                    </label>
                    <div>
                        <label for="security-state">Estado</label>
                        <select id="security-state" name="estado">
                            <option value="">Todos</option>
                            @foreach($states as $value => $label)
                                <option value="{{ $value }}" @selected($state === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="button secondary" type="submit">Filtrar</button>
                    @if($search !== '' || $state !== '')
                        <a class="text-link" href="{{ route($module.'.index') }}">Limpiar</a>
                    @endif
                </form>
                @unless($canCreate || $canEdit)
                    <span class="security-chip">Solo lectura</span>
                @endunless
            </header>

            <div class="table-scroll" tabindex="0" role="region" aria-label="{{ $isUsers ? 'Listado de usuarios' : 'Listado de roles' }}">
                <table class="security-table">
                    <caption class="sr-only">{{ $isUsers ? 'Usuarios y asignaciones' : 'Roles y permisos' }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">{{ $isUsers ? 'Usuario' : 'Rol' }}</th>
                            @if($isUsers)
                                <th scope="col">Rol</th><th scope="col">Sucursal predeterminada</th>
                            @else
                                <th scope="col">Descripción</th>
                            @endif
                            <th scope="col">Estado</th>
                            @if($canEdit)<th scope="col">Acciones</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                            <tr>
                                <td>
                                    <div class="security-person">
                                        @if($isUsers)
                                            <span class="security-initials" aria-hidden="true">{{ mb_strtoupper(mb_substr($record->datos->nombre, 0, 1).mb_substr($record->datos->apellido, 0, 1)) }}</span>
                                        @endif
                                        <div>
                                            <strong>{{ $isUsers ? $record->name : $record->nombrerol }}</strong>
                                            @if($isUsers)
                                                <small>{{ '@'.$record->usuario }} · {{ $record->email }}</small>
                                            @else
                                                <small>{{ $record->codigo }}</small>
                                                @if($record->codigo === 'administrador')<span class="security-chip">Rol del sistema</span>@endif
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                @if($isUsers)
                                    <td>{{ $record->rol?->nombrerol ?? 'Sin rol' }}</td>
                                    <td>{{ $record->sucursalPredeterminada?->nombre ?? 'Sin asignar' }}</td>
                                @else
                                    <td class="security-description">{{ $record->descripcion ?: '—' }}</td>
                                @endif
                                <td><span class="security-chip state-{{ (int) $record->status }}">{{ $states[(int) $record->status] ?? 'Sin estado' }}</span></td>
                                @if($canEdit)
                                    <td>
                                        @php($editUrl = route($module.'.edit', $record->getKey()))
                                        <div class="security-row-actions">
                                            @if($isUsers || (int) $record->getKey() !== auth()->user()->id_rol)
                                                <a class="text-link" href="{{ $editUrl }}">Editar</a>
                                            @endif
                                            @unless($isUsers)
                                                <a class="text-link" href="{{ $editUrl }}#permisos">{{ (int) $record->getKey() === auth()->user()->id_rol ? 'Ver permisos' : 'Permisos' }}</a>
                                            @endunless
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ ($isUsers ? 4 : 3) + (int) $canEdit }}" class="empty">No se encontraron {{ $isUsers ? 'usuarios' : 'roles' }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $records->links() }}</div>
        </section>
    </div>
@endsection
