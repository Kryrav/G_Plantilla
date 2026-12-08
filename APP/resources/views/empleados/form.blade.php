@extends('layouts.panel')
@section('title', 'Empleados')
@section('content')
    <div class="security-page">
        <header class="page-heading">
            <div>
                <a class="security-back text-link" href="{{ $employee->exists ? route('empleados.show', $employee) : route('empleados.index') }}">← Volver</a>
                <h1>{{ $employee->exists ? 'Editar empleado' : 'Nuevo empleado' }}</h1>
                @if($data->exists)<p>{{ $data->name }}</p>@endif
            </div>
        </header>

        @if(!$employee->exists && !$data->exists)
            <section class="security-section" aria-labelledby="buscar-persona">
                <h2 id="buscar-persona">Buscar una ficha personal existente</h2>
                <form class="security-filters" method="GET" action="{{ route('empleados.create') }}">
                    <label>Nombre o documento<input type="search" name="buscar_persona" maxlength="100" value="{{ $search }}" required></label>
                    <button type="submit" class="button secondary">Buscar</button>
                </form>
                @if($search !== '')
                    <div class="identity-matches">
                        @forelse($matches as $match)
                            <div><span>{{ $match->name }} @if($match->numero_documento) · {{ $match->tipo_documento }} {{ $match->numero_documento }} @endif</span>
                                <a class="text-link" href="{{ route('empleados.create', ['persona' => $match->id]) }}">Usar ficha</a></div>
                        @empty
                            <p class="security-help">No hay fichas disponibles que coincidan con la búsqueda.</p>
                        @endforelse
                    </div>
                @endif
            </section>
        @endif

        <form method="POST" action="{{ $employee->exists ? route('empleados.update', $employee) : route('empleados.store') }}">
            @csrf
            @if($employee->exists) @method('PUT') @endif
            <div class="security-editor employee-editor">
                <nav class="security-editor-nav" aria-label="Secciones de la ficha">
                    <a href="#datos-personales">Datos personales</a>
                    <a href="#datos-laborales">Datos laborales</a>
                </nav>
                <div class="security-sections">
                    <section class="security-section" id="datos-personales" tabindex="-1">
                        <h2>Datos personales</h2>
                        @if($data->exists && !$employee->exists)
                            <input type="hidden" name="id_persona_datos" value="{{ $data->id }}">
                            <p>{{ $data->name }} @if($data->numero_documento) · {{ $data->tipo_documento }} {{ $data->numero_documento }} @endif</p>
                            <a class="text-link" href="{{ route('empleados.create') }}">Elegir otra ficha</a>
                        @else
                            <div class="form-grid">
                                @foreach(['nombre' => ['Nombre', 'text', 80], 'apellido' => ['Apellido', 'text', 100], 'correo_contacto' => ['Correo de contacto', 'email', 255], 'celular' => ['Celular', 'tel', 30]] as $key => [$label, $type, $max])
                                    <div>
                                        <label for="empleado-{{ $key }}">{{ $label }}</label>
                                        <input id="empleado-{{ $key }}" type="{{ $type }}" name="{{ $key }}" maxlength="{{ $max }}" value="{{ old($key, $data->$key) }}" @required(in_array($key, ['nombre', 'apellido']))>
                                        @error($key)<p class="field-error">{{ $message }}</p>@enderror
                                    </div>
                                @endforeach
                                <div>
                                    <label for="tipo-documento">Tipo de documento</label>
                                    <select id="tipo-documento" name="tipo_documento">
                                        <option value="">Sin documento</option>
                                        @foreach(['CI' => 'Carnet de identidad', 'PASAPORTE' => 'Pasaporte', 'OTRO' => 'Otro'] as $value => $label)
                                            <option value="{{ $value }}" @selected(old('tipo_documento', $data->tipo_documento) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('tipo_documento')<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="numero-documento">Número de documento</label>
                                    <input id="numero-documento" name="numero_documento" maxlength="30" value="{{ old('numero_documento', $data->numero_documento) }}">
                                    @error('numero_documento')<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        @endif
                    </section>
                    <section class="security-section" id="datos-laborales" tabindex="-1">
                        <h2>Datos laborales</h2>
                        <div class="form-grid">
                            @foreach(['codigo_empleado' => ['Código de empleado', 40], 'cargo' => ['Cargo', 100]] as $key => [$label, $max])
                                <div>
                                    <label for="{{ $key }}">{{ $label }}</label>
                                    <input id="{{ $key }}" name="{{ $key }}" maxlength="{{ $max }}" value="{{ old($key, $employee->$key) }}" required>
                                    @error($key)<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                            <div>
                                <label for="sucursal-laboral">Sucursal laboral</label>
                                <select id="sucursal-laboral" name="id_sucursal_laboral" required>
                                    <option value="">Selecciona una sucursal activa</option>
                                    @foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(old('id_sucursal_laboral', $employee->id_sucursal_laboral) == $branch->id)>{{ $branch->nombre }}</option>@endforeach
                                </select>
                                @error('id_sucursal_laboral')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="fecha-ingreso">Fecha de ingreso</label>
                                <input id="fecha-ingreso" name="fecha_ingreso" type="date" max="{{ today()->toDateString() }}" value="{{ old('fecha_ingreso', $employee->fecha_ingreso?->toDateString()) }}" required>
                                @error('fecha_ingreso')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>
                </div>
            </div>
            <div class="security-savebar">
                <a class="button secondary" href="{{ $employee->exists ? route('empleados.show', $employee) : route('empleados.index') }}">Cancelar</a>
                <button type="submit" class="button">Guardar empleado</button>
            </div>
        </form>
    </div>
@endsection
