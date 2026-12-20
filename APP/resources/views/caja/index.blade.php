@extends('layouts.panel')

@section('title', 'Caja')

@section('content')
@php
    $importe = static fn ($monto) => 'Bs '.number_format((float) $monto, 2, ',', '.');
    $tipos = ['venta' => 'Venta', 'abono' => 'Abono', 'ingreso' => 'Ingreso', 'retiro' => 'Retiro', 'devolucion' => 'Devolución'];
@endphp
<div class="mn-module" data-commercial-theme="{{ $commercialTheme }}">
    <header class="product-module-header">
        <div class="product-module-title">
            <h1>Caja</h1>
            @if($sucursal)<p>{{ $sucursal->nombre }} · {{ auth()->user()->usuario }}</p>@endif
        </div>
        @can('module', ['operacion-comercial'])
            <div class="product-module-actions">
                <a class="button secondary" href="{{ route('operacion-comercial.index') }}#pos">Punto de venta</a>
            </div>
        @endcan
    </header>

    @if(!$sucursal)
        <p class="notice">Selecciona una sucursal asignada para consultar tu caja.</p>
    @endif

    @if($errors->any())
        <div class="notice error" role="alert">
            <ul>@foreach($errors->all() as $mensaje)<li>{{ $mensaje }}</li>@endforeach</ul>
        </div>
    @endif

    @if($sesion)
        <section class="op-card" aria-labelledby="caja-sesion">
            <div class="op-card-head">
                <div>
                    <h2 id="caja-sesion">Sesión #{{ $sesion->id_sesion }}</h2>
                    <p>{{ $sesion->terminal?->nombre ?? 'Terminal sin asignar' }} · Apertura {{ $sesion->fecha_apertura }}</p>
                </div>
                <span @class(['pill-status', 'off' => !$abierta])><span class="dot"></span>{{ $abierta ? 'Abierta' : 'Cerrada' }}</span>
            </div>
            <div class="op-card-body">
                <div class="op-stat-row">
                    <div class="op-stat"><span>Fondo de apertura</span><strong>{{ $importe($sesion->monto_inicial) }}</strong></div>
                    @unless($abierta)
                        <div class="op-stat"><span>Efectivo esperado</span><strong>{{ $importe($sesion->efectivo_esperado) }}</strong></div>
                        <div class="op-stat"><span>Efectivo declarado</span><strong>{{ $importe($sesion->monto_final_declarado) }}</strong></div>
                        <div class="op-stat"><span>Diferencia</span><strong>{{ $importe($sesion->diferencia) }}</strong></div>
                    @endunless
                </div>
            </div>
        </section>
    @elseif($sucursal && !$puedeAbrir)
        <p class="notice">Todavía no tienes una sesión de caja en esta sucursal.</p>
    @endif

    @if($puedeAbrir)
        <section class="op-card" aria-labelledby="caja-apertura">
            <div class="op-card-head"><h2 id="caja-apertura">Abrir caja</h2></div>
            <div class="op-card-body">
                @if($turnos->isEmpty())
                    <p class="notice">Necesitas un turno vigente asignado en esta sucursal.</p>
                @elseif($terminales->isEmpty())
                    <p class="notice">La sucursal necesita una terminal activa para abrir caja.</p>
                @else
                    <form action="{{ route('caja.abrir') }}" method="POST">
                        @csrf
                        <div class="form-grid">
                            <label>Turno
                                <select name="id_turno_asignacion" required>
                                    <option value="">Selecciona un turno</option>
                                    @foreach($turnos as $turno)
                                        <option value="{{ $turno->id_asignacion }}" @selected(old('id_turno_asignacion') == $turno->id_asignacion)>
                                            {{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }}–{{ substr($turno->hora_fin, 0, 5) }})
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Terminal
                                <select name="id_terminal" required>
                                    <option value="">Selecciona una terminal</option>
                                    @foreach($terminales as $terminal)
                                        <option value="{{ $terminal->id }}" @selected(old('id_terminal') == $terminal->id)>{{ $terminal->nombre }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Monto inicial (Bs)
                                <input name="monto_inicial" type="number" step="0.01" min="0" max="9999999999.99" value="{{ old('monto_inicial', '0.00') }}" required>
                            </label>
                        </div>
                        <div class="form-actions"><button class="button" type="submit">Abrir caja</button></div>
                    </form>
                @endif
            </div>
        </section>
    @endif

    @if($puedeMover)
        <section class="op-card">
            <div class="op-card-head">
                <div><h2>Ingresos y egresos de efectivo</h2><p>Saldo esperado actual {{ $importe($esperadoActual) }}</p></div>
            </div>
            <div class="op-card-body">
                <form action="{{ route('caja.movimientos.guardar', $sesion) }}" method="POST">
                    @csrf
                    <input type="hidden" name="clave" value="{{ old('clave', \Illuminate\Support\Str::uuid()->toString()) }}">
                    <div class="form-grid">
                        <label>Tipo<select name="tipo">
                            <option value="ingreso">Ingreso</option>
                            <option value="retiro" @selected(old('tipo') === 'retiro')>Egreso</option>
                        </select></label>
                        <label>Importe (Bs)<input name="monto" type="number" min="0.01" max="9999999999.99" step="0.01" value="{{ old('monto') }}" required></label>
                        <label>Concepto<input name="motivo" maxlength="255" value="{{ old('clave') ? old('motivo') : '' }}" required></label>
                    </div>
                    <button class="button" type="submit">Registrar movimiento</button>
                </form>
            </div>
        </section>
    @endif

    @if($puedeCerrar)
        <section class="op-card" aria-labelledby="caja-cierre">
            <div class="op-card-head"><h2 id="caja-cierre">Cerrar caja</h2></div>
            <div class="op-card-body">
                <form action="{{ route('caja.cerrar', $sesion->id_sesion) }}" method="POST">
                    @csrf
                    <div class="form-grid">
                        <label>Efectivo contado (Bs)
                            <input name="monto_final_declarado" type="number" step="0.01" min="0" max="9999999999.99" value="{{ old('monto_final_declarado') }}" required>
                        </label>
                        <label>Motivo de la diferencia
                            <input name="motivo" maxlength="255" value="{{ old('motivo') }}">
                            <small>Complétalo si el efectivo contado difiere del esperado.</small>
                        </label>
                    </div>
                    <div class="form-actions"><button class="button" type="submit">Cerrar caja</button></div>
                </form>
            </div>
        </section>
    @endif

    @if($movimientos)
        <section class="op-card" aria-labelledby="caja-movimientos">
            <div class="op-card-head"><h2 id="caja-movimientos">Movimientos de la sesión</h2></div>
            <div class="op-table-wrap" role="region" aria-label="Tabla de movimientos de caja" tabindex="0">
                <table class="op-table">
                    <thead><tr><th scope="col">Fecha y hora</th><th scope="col">Tipo</th><th scope="col">Referencia</th><th scope="col" class="num">Monto</th></tr></thead>
                    <tbody>
                        @forelse($movimientos as $movimiento)
                            <tr>
                                <td>{{ $movimiento->fecha }}</td>
                                <td>{{ $tipos[$movimiento->tipo] }}</td>
                                <td>{{ $movimiento->motivo ?? $movimiento->origen }}</td>
                                <td class="num">{{ $importe($movimiento->monto) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">La sesión todavía no tiene movimientos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($movimientos->hasPages())<div class="op-card-body">{{ $movimientos->links() }}</div>@endif
        </section>
    @endif
    @if($historial)
        <section class="op-card">
            <div class="op-card-head"><h2>Historial de cierres</h2></div>
            <div class="op-table-wrap">
                <table class="op-table">
                    <thead><tr><th>Sesión</th><th>Fecha</th><th>Esperado</th><th>Contado</th><th>Diferencia</th><th>Motivo</th></tr></thead>
                    <tbody>
                        @forelse($historial as $cierre)
                            <tr><td>{{ $cierre->getKey() }}</td><td>{{ $cierre->fecha_cierre }}</td><td>{{ $importe($cierre->efectivo_esperado) }}</td>
                                <td>{{ $importe($cierre->monto_final_declarado) }}</td><td>{{ $importe($cierre->diferencia) }}</td><td>{{ $cierre->motivo_diferencia ?? '—' }}</td></tr>
                        @empty
                            <tr><td colspan="6">Aún no hay cierres de caja en esta consulta.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $historial->links() }}
        </section>
    @endif
</div>
@endsection
