@extends('layouts.panel')
@section('title', 'Roles y permisos')
@section('content')
    @php
        $ownRole = $record->exists && (int) $record->getKey() === auth()->user()->id_rol;
        $isSystemRole = $record->codigo === 'administrador';
        $retry = old('_editor') === 'rol';
        $submittedScopes = (array) old('alcances', []);
        $actions = ['r' => 'Ver', 'w' => 'Crear', 'u' => 'Editar', 'd' => 'Desactivar'];
        $scopeOptions = ['' => 'Sin acceso', 'propio' => 'Propio', 'sucursal' => 'Sucursal', 'global' => 'Global institucional'];
    @endphp
    <div class="security-page">
        <header class="page-heading">
            <div>
                <a class="security-back text-link" href="{{ route('roles.index') }}">← Volver a roles</a>
                <h1>{{ $ownRole ? 'Consultar rol' : ($record->exists ? 'Editar rol' : 'Nuevo rol') }}</h1>
                @if($record->exists)<p>{{ $record->nombrerol }} · {{ $record->codigo }}</p>@endif
            </div>
        </header>
        @if($ownRole)
            <p class="notice info">Este rol concede tu propio acceso. Puedes consultar sus permisos y alcances.</p>
        @elseif($isSystemRole)
            <p class="notice info">El rol Administrador debe permanecer activo y conservar los permisos esenciales de seguridad.</p>
        @endif

        <form method="POST" action="{{ $record->exists ? route('roles.update', $record) : route('roles.store') }}"
              @if($record->exists && !$ownRole)
                  data-confirm-title="¿Guardar los cambios de permisos?"
                  data-confirm-message="Los nuevos permisos se aplicarán a los usuarios de este rol y sus sesiones anteriores perderán validez."
                  data-confirm-button="Guardar permisos"
              @endif>
            @csrf
            @if($record->exists) @method('PUT') @endif
            <input type="hidden" name="_editor" value="rol">
            <div class="security-editor">
                <nav class="security-editor-nav" aria-label="Secciones del rol">
                    <a href="#datos-rol">Datos del rol</a>
                    <a href="#permisos">Permisos por módulo</a>
                    <a href="#alcances">Capacidades y alcance</a>
                </nav>
                <div class="security-sections">
                    <section id="datos-rol" class="security-section" aria-labelledby="datos-rol-title" tabindex="-1">
                        <h2 id="datos-rol-title">Datos del rol</h2>
                        <fieldset class="security-fields" @disabled($ownRole)>
                            <legend class="sr-only">Identificación y estado del rol</legend>
                            <div class="form-grid">
                                @foreach(['nombrerol' => ['Nombre del rol', 80], 'codigo' => ['Código', 50]] as $key => [$label, $max])
                                    <div>
                                        <label for="role-{{ $key }}">{{ $label }}</label>
                                        <input id="role-{{ $key }}" name="{{ $key }}" value="{{ old($key, $record->$key) }}" maxlength="{{ $max }}" required
                                               @error($key) aria-invalid="true" aria-describedby="role-error-{{ $key }}" @enderror>
                                        @error($key)<p class="field-error" id="role-error-{{ $key }}">{{ $message }}</p>@enderror
                                    </div>
                                @endforeach
                                <div class="security-full">
                                    <label for="role-description">Descripción (opcional)</label>
                                    <textarea id="role-description" name="descripcion" rows="3" maxlength="1000">{{ old('descripcion', $record->descripcion) }}</textarea>
                                    @error('descripcion')<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="role-status">Estado</label>
                                    <select id="role-status" name="status">
                                        <option value="1" @selected((int) old('status', $record->status ?? true) === 1)>Activo</option>
                                        <option value="0" @selected((int) old('status', $record->status ?? true) === 0)>Inactivo</option>
                                    </select>
                                    @error('status')<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </fieldset>
                    </section>

                    <section id="permisos" class="security-section" aria-labelledby="permisos-title" tabindex="-1">
                        <h2 id="permisos-title">Permisos por módulo</h2>
                        <p class="security-help">Marca las acciones que el rol podrá realizar en cada módulo y asigna el alcance correspondiente en la sección siguiente.</p>
                        <dl class="security-legend">
                            <div><dt>Ver</dt><dd>Consultar datos</dd></div>
                            <div><dt>Crear</dt><dd>Registrar datos</dd></div>
                            <div><dt>Editar</dt><dd>Modificar registros</dd></div>
                            <div><dt>Desactivar</dt><dd>Restringir o dar de baja</dd></div>
                        </dl>
                        <fieldset class="security-fields" @disabled($ownRole)>
                            <legend class="sr-only">Matriz de permisos</legend>
                            @foreach($moduleGroups as $group => $modules)
                                <div class="security-matrix-group" data-permission-group>
                                    <div class="security-group-heading">
                                        <h3 id="permission-group-{{ $loop->index }}">{{ $group }}</h3>
                                        @unless($ownRole || $isSystemRole)
                                            <button type="button" class="text-link" hidden data-permission-readonly aria-label="Solo lectura en {{ $group }}">Solo lectura</button>
                                        @endunless
                                    </div>
                                    <div class="table-scroll" tabindex="0" role="region" aria-labelledby="permission-group-{{ $loop->index }}">
                                        <table class="security-matrix" aria-labelledby="permission-group-{{ $loop->index }}">
                                            <thead><tr><th scope="col">Módulo</th>@foreach($actions as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
                                            <tbody>
                                                @foreach($modules as $module)
                                                    <tr>
                                                        <th scope="row"><strong>{{ $module->titulo }}</strong><small>Capacidad: {{ $module->capacidad_base }}</small></th>
                                                        @foreach($actions as $flag => $label)
                                                            <td><label class="security-permission-cell">
                                                                <span class="sr-only">{{ $module->titulo }}: {{ $label }}</span>
                                                                <input type="checkbox" name="permisos[{{ $module->getKey() }}][{{ $flag }}]" value="1" data-permission-flag="{{ $flag }}"
                                                                       @checked($retry ? (bool) old('permisos.'.$module->getKey().'.'.$flag, false) : ($permissions->get($module->getKey())?->$flag ?? false))>
                                                            </label></td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        </fieldset>
                    </section>

                    <section id="alcances" class="security-section" aria-labelledby="alcances-title" tabindex="-1">
                        <h2 id="alcances-title">Capacidades y alcance</h2>
                        <p class="security-help">El alcance define qué datos cubren los permisos. Elige entre datos propios, los de la sucursal o los de toda la institución.</p>
                        <fieldset class="security-fields" @disabled($ownRole)>
                            <legend class="sr-only">Alcance por capacidad</legend>
                            <div class="form-grid">
                                @foreach($capabilities as $capability)
                                    <div>
                                        <label for="scope-{{ $loop->index }}">{{ $capability->descripcion }}</label>
                                        <p class="security-help"><code>{{ $capability->codigo }}</code></p>
                                        <select id="scope-{{ $loop->index }}" name="alcances[{{ $capability->codigo }}]">
                                            @php($selected = $retry ? ($submittedScopes[$capability->codigo] ?? '') : ($scopes[$capability->codigo] ?? ''))
                                            @foreach($scopeOptions as $value => $label)
                                                <option value="{{ $value }}" @selected(($selected ?? '') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    </section>
                </div>
            </div>
            @unless($ownRole)
                <div class="security-savebar">
                    <a class="button secondary" href="{{ route('roles.index') }}">Cancelar</a>
                    <button class="button" type="submit">Guardar rol y permisos</button>
                </div>
            @endunless
        </form>
    </div>
@endsection
