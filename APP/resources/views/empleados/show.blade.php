@extends('layouts.panel')
@section('title', 'Empleados')
@section('content')
    @php
        $states = ['activo' => 'Activo', 'baja' => 'Baja', 'por_confirmar' => 'Por confirmar'];
        $operations = ['empleado.crear' => 'Ficha creada', 'empleado.actualizar' => 'Ficha actualizada', 'empleado.baja' => 'Baja registrada', 'empleado.reingreso' => 'Reingreso registrado'];
    @endphp
    <div class="security-page">
        <header class="page-heading">
            <div>
                <a class="security-back text-link" href="{{ route('empleados.index') }}">← Volver a empleados</a>
                <h1>{{ $data->name }}</h1>
                <p>{{ $employee->cargo ?? 'Cargo por confirmar' }} · {{ $states[$employee->estado_laboral] }}</p>
            </div>
            @can('module', ['empleados', 'u'])<a class="button" href="{{ route('empleados.edit', $employee) }}">Editar ficha</a>@endcan
        </header>

        <div class="employee-details">
            <section class="security-section">
                <h2>Datos personales</h2>
                <dl class="profile-facts">
                    <div><dt>Documento</dt><dd>{{ $data->numero_documento ? $data->tipo_documento.' '.$data->numero_documento : 'Sin registrar' }}</dd></div>
                    <div><dt>Correo de contacto</dt><dd>{{ $data->correo_contacto ?? 'Sin registrar' }}</dd></div>
                    <div><dt>Celular</dt><dd>{{ $data->celular ?? 'Sin registrar' }}</dd></div>
                </dl>
            </section>
            <section class="security-section">
                <h2>Datos laborales</h2>
                <dl class="profile-facts">
                    <div><dt>Código</dt><dd>{{ $employee->codigo_empleado ?? 'Por confirmar' }}</dd></div>
                    <div><dt>Sucursal laboral</dt><dd>{{ $employee->sucursalLaboral?->nombre ?? 'Por asignar' }}</dd></div>
                    <div><dt>Fecha de ingreso</dt><dd>{{ $employee->fecha_ingreso?->format('d/m/Y') ?? 'Por confirmar' }}</dd></div>
                    @if($employee->estado_laboral === 'baja')
                        <div><dt>Fecha y motivo de baja</dt><dd>{{ $employee->fecha_baja?->format('d/m/Y') }} · {{ $employee->motivo_baja }}</dd></div>
                    @endif
                </dl>
            </section>
            <section class="security-section">
                <h2>Acceso al sistema</h2>
                @if($account)
                    <dl class="profile-facts">
                        <div><dt>Cuenta</dt><dd>{{ $account->usuario }}</dd></div>
                        <div><dt>Rol</dt><dd>{{ $account->rol?->nombrerol ?? 'Sin rol' }}</dd></div>
                        <div><dt>Estado de acceso</dt><dd>{{ [0 => 'Inactivo', 1 => 'Activo', 2 => 'Pendiente'][$account->status] ?? 'Sin estado' }}</dd></div>
                    </dl>
                    @can('module', ['usuarios', 'u'])
                        <a class="text-link security-back employee-action" href="{{ route('usuarios.edit', $account) }}">Administrar acceso</a>
                    @endcan
                @else
                    <p class="security-help">Esta ficha no tiene una cuenta interna.</p>
                    @if($employee->estado_laboral === 'activo')
                        @can('module', ['usuarios', 'w'])
                            <a class="button secondary" href="{{ route('usuarios.create', ['empleado' => $employee->id]) }}">Habilitar acceso</a>
                        @endcan
                    @endif
                @endif
            </section>
            <section class="security-section">
                <h2>Historial reciente</h2>
                <dl class="profile-facts">
                    @forelse($history as $event)
                        <div><dt>{{ $event->fecha }} · {{ $event->usuario ?? 'Sistema' }}</dt><dd>{{ $operations[$event->operacion] }}</dd></div>
                    @empty
                        <div><dd>Todavía no hay movimientos registrados.</dd></div>
                    @endforelse
                </dl>
            </section>
        </div>

        @if($employee->estado_laboral === 'activo' && Gate::allows('module', ['empleados', 'd']) && (!$account || $account->status === 0 || Gate::allows('module', ['usuarios', 'd'])) && (!$account || (int) $account->getKey() !== (int) auth()->id()))
            <section class="security-section employee-action" aria-labelledby="titulo-baja">
                <h2 id="titulo-baja">Registrar baja</h2>
                <p class="security-help">Al confirmar, se desactiva la cuenta asociada y se cierran sus sesiones.</p>
                <form method="POST" action="{{ route('empleados.close', $employee) }}" data-confirm-title="¿Registrar esta baja?" data-confirm-message="Se cerrará el acceso de la persona al sistema y se conservará su historial." data-confirm-button="Registrar baja">
                    @csrf
                    <div class="form-grid">
                        <label>Fecha de baja<input name="fecha_baja" type="date" max="{{ today()->toDateString() }}" value="{{ old('fecha_baja', today()->toDateString()) }}" required></label>
                        <label>Motivo<input name="motivo_baja" maxlength="255" value="{{ old('motivo_baja') }}" required></label>
                    </div>
                    <button class="button secondary employee-action" type="submit">Registrar baja</button>
                </form>
            </section>
        @elseif($employee->estado_laboral === 'baja')
            @can('module', ['empleados', 'u'])
                <section class="security-section employee-action">
                    <h2>Reingreso</h2>
                    <p class="security-help">Registra el reingreso y revisa el acceso por separado en Usuarios.</p>
                    <form method="POST" action="{{ route('empleados.reopen', $employee) }}" data-confirm-title="¿Registrar el reingreso?" data-confirm-message="La ficha volverá a estar activa. Revisa luego la cuenta interna." data-confirm-button="Registrar reingreso">
                        @csrf
                        <button class="button secondary" type="submit">Registrar reingreso</button>
                    </form>
                </section>
            @endcan
        @endif
    </div>
@endsection
