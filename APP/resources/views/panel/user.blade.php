@extends('layouts.panel')
@section('title', 'Usuarios y asignaciones')
@section('content')
    @php
        $retry = old('_editor') === 'usuario';
        $checkedBranches = $retry ? (array) old('sucursales', []) : $assignedBranches;
        $checkedTerminals = $retry ? (array) old('terminales', []) : $assignedTerminals;
        $ownAccount = $record->exists && (int) $record->getKey() === (int) auth()->id();
    @endphp
    <div class="security-page">
        <header class="page-heading">
            <div>
                <a class="security-back text-link" href="{{ route('usuarios.index') }}">← Volver a usuarios</a>
                <h1>{{ $record->exists ? 'Editar usuario' : 'Nuevo usuario' }}</h1>
                @if($record->exists)<p>{{ $record->name }} · {{ '@'.$record->usuario }}</p>@endif
            </div>
        </header>

        <form method="POST" action="{{ $record->exists ? route('usuarios.update', $record) : route('usuarios.store') }}"
              data-confirm-when="deactivate" data-confirm-field="status" data-confirm-original="{{ $record->exists ? (int) $record->status : 0 }}"
              data-confirm-title="¿Restringir el acceso de este usuario?"
              data-confirm-message="El usuario dejará de tener acceso activo y sus sesiones se revocarán al guardar."
              data-confirm-button="Guardar y restringir acceso">
            @csrf
            @if($record->exists) @method('PUT') @endif
            <input type="hidden" name="_editor" value="usuario">
            @if($employee)<input type="hidden" name="id_empleado" value="{{ $employee->id }}">@endif

            <div class="security-editor">
                <nav class="security-editor-nav" aria-label="Secciones del usuario">
                    <a href="#cuenta">Datos de la cuenta</a>
                    <a href="#acceso">Rol y estado</a>
                    <a href="#asignaciones">Sucursales y terminales</a>
                </nav>
                <div class="security-sections">
                    <section id="cuenta" class="security-section" aria-labelledby="cuenta-title" tabindex="-1">
                        <h2 id="cuenta-title">Datos de la cuenta</h2>
                        @if($employee || $record->exists)
                            <p class="security-help">Ficha personal: <strong>{{ $employee?->datos->name ?? $record->name }}</strong>.
                                @if($employee)
                                    <a class="text-link" href="{{ route('empleados.show', $employee) }}">Ver ficha laboral</a>
                                @elseif($record->datos->empleado)
                                    @can('module', ['empleados'])<a class="text-link" href="{{ route('empleados.show', $record->datos->empleado) }}">Ver ficha laboral</a>@endcan
                                @else
                                    @can('module', ['empleados', 'w'])<a class="text-link" href="{{ route('empleados.create', ['persona' => $record->id_persona_datos]) }}">Registrar como empleado</a>@endcan
                                @endif
                            </p>
                        @endif
                        <p class="security-help">Usa el nombre de usuario para ingresar y el correo de acceso para recuperar la contraseña.</p>
                        <div class="form-grid">
                            @php
                                $fields = ['usuario' => ['Nombre de usuario', 50, 'text'], 'email' => ['Correo', 255, 'email']];
                                if (!$employee && !$record->exists) {
                                    $fields = ['nombre' => ['Nombre', 80, 'text'], 'apellido' => ['Apellido', 100, 'text']] + $fields;
                                }
                            @endphp
                            @foreach($fields as $key => [$label, $max, $type])
                                <div>
                                    <label for="user-{{ $key }}">{{ $label }}</label>
                                    <input id="user-{{ $key }}" name="{{ $key }}" type="{{ $type }}" maxlength="{{ $max }}"
                                           value="{{ old($key, $record->$key) }}" required
                                           @error($key) aria-invalid="true" aria-describedby="user-error-{{ $key }}" @enderror>
                                    @error($key)<p class="field-error" id="user-error-{{ $key }}">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                            <div class="security-full">
                                <label for="user-password">{{ $record->exists ? 'Nueva contraseña (opcional)' : 'Contraseña inicial' }}</label>
                                <input id="user-password" name="password" type="password" minlength="12" autocomplete="new-password"
                                       aria-describedby="user-password-help @error('password') user-error-password @enderror"
                                       @required(!$record->exists) @error('password') aria-invalid="true" @enderror>
                                <p class="security-help" id="user-password-help">
                                    {{ $record->exists ? 'Déjala vacía para conservar la contraseña actual. ' : '' }}Usa al menos 12 caracteres, con mayúsculas, minúsculas y números. El usuario deberá cambiarla al ingresar.
                                </p>
                                @error('password')<p class="field-error" id="user-error-password">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <section id="acceso" class="security-section" aria-labelledby="acceso-title" tabindex="-1">
                        <h2 id="acceso-title">Rol y estado</h2>
                        @if($ownAccount)
                            <p class="notice info">Tu propio rol y estado están protegidos. Puedes editar los datos de tu cuenta y sus asignaciones.</p>
                            <input type="hidden" name="id_rol" value="{{ $record->id_rol }}">
                            <input type="hidden" name="status" value="{{ $record->status }}">
                        @else
                            <p class="security-help">El rol define los permisos. Solo las cuentas activas pueden ingresar.</p>
                        @endif
                        <div class="form-grid">
                            <div>
                                <label for="user-role">Rol</label>
                                <select id="user-role" @unless($ownAccount) name="id_rol" required @endunless @disabled($ownAccount)>
                                    <option value="">Selecciona un rol</option>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->getKey() }}" @selected(($ownAccount ? $record->id_rol : old('id_rol', $record->id_rol)) == $role->getKey())>{{ $role->nombrerol }}</option>
                                    @endforeach
                                </select>
                                @error('id_rol')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="user-status">Estado</label>
                                <select id="user-status" @unless($ownAccount) name="status" @endunless @disabled($ownAccount)>
                                    @foreach([1 => 'Activo', 2 => 'Pendiente', 0 => 'Inactivo'] as $value => $label)
                                        <option value="{{ $value }}" @selected(($ownAccount ? $record->status : old('status', $record->status)) == $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('status')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <section id="asignaciones" class="security-section" aria-labelledby="asignaciones-title" tabindex="-1">
                        <h2 id="asignaciones-title">Sucursales y terminales</h2>
                        <p class="security-help">Asigna al menos una sucursal. La predeterminada será la primera que se abra al iniciar sesión.</p>
                        <fieldset class="security-options">
                            <legend>Sucursales asignadas</legend>
                            <div class="security-checks">
                                @forelse($branches as $branch)
                                    <label class="security-check"><input type="checkbox" name="sucursales[]" value="{{ $branch->id }}" @checked(in_array($branch->id, $checkedBranches))>{{ $branch->nombre }}</label>
                                @empty
                                    <p class="security-help">No hay sucursales activas para asignar.</p>
                                @endforelse
                            </div>
                            @error('sucursales')<p class="field-error">{{ $message }}</p>@enderror
                            @error('sucursales.*')<p class="field-error">{{ $message }}</p>@enderror
                        </fieldset>
                        <label for="user-default-branch">Sucursal predeterminada</label>
                        <select id="user-default-branch" name="id_sucursal_default" required
                                @error('id_sucursal_default') aria-invalid="true" aria-describedby="user-error-branch" @enderror>
                            <option value="">Selecciona una sucursal asignada</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('id_sucursal_default', $record->id_sucursal_default) == $branch->id)>{{ $branch->nombre }}</option>
                            @endforeach
                        </select>
                        @error('id_sucursal_default')<p class="field-error" id="user-error-branch">{{ $message }}</p>@enderror

                        <fieldset class="security-options">
                            <legend>Terminales autorizadas (opcional)</legend>
                            <p class="security-help">Selecciona terminales de las sucursales asignadas.</p>
                            @forelse($branches->filter(fn ($branch) => $terminals->has($branch->id)) as $branch)
                                <div class="security-terminal-group">
                                    <h3>{{ $branch->nombre }}</h3>
                                    <div class="security-checks">
                                        @foreach($terminals[$branch->id] as $terminal)
                                            <label class="security-check"><input type="checkbox" name="terminales[]" value="{{ $terminal->id }}" @checked(in_array($terminal->id, $checkedTerminals))>{{ $terminal->nombre }}</label>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <p class="security-help">No hay terminales activas disponibles.</p>
                            @endforelse
                            @error('terminales')<p class="field-error">{{ $message }}</p>@enderror
                            @error('terminales.*')<p class="field-error">{{ $message }}</p>@enderror
                        </fieldset>
                    </section>
                </div>
            </div>
            <div class="security-savebar">
                <a class="button secondary" href="{{ route('usuarios.index') }}">Cancelar</a>
                <button class="button" type="submit">Guardar usuario</button>
            </div>
        </form>
    </div>
@endsection
