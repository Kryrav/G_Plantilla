@extends('layouts.panel')

@section('title', $documento->folio ?? 'Detalle de recepción')

@section('content')
@php($esCompra = $tipo === 'compras')
@php($folio = $documento->folio ?? 'Entrada '.$id)
<div class="mn-module" data-module="abastecimiento-operativo" data-commercial-theme="{{ $commercialTheme }}">
    <div class="page-heading">
        <div>
            <a class="ab-back" href="{{ route($moduloNavegacion.'.index') }}">← {{ $esCompra ? 'Compras' : 'Recepciones' }}</a>
            <h1>{{ $folio }}</h1>
            <p>{{ $esCompra ? 'Compra a proveedor' : 'Recepción de inventario' }} · {{ $sucursal->nombre }}</p>
        </div>
        @if($puedeRecibir)
            <a class="button" href="{{ route('abastecimiento.create', ['tipo' => 'recepciones', 'compra' => $id]) }}">Registrar recepción</a>
        @endif
    </div>

    @include('abastecimiento._errores')

    <section class="card form-card ab-docs">
        <div class="ab-summary-title">
            <h2>Datos del documento</h2>
            <span @class(['ab-status', 'ab-status--'.$documento->estado])>{{ $estados[$documento->estado] }}</span>
        </div>
        <dl class="ab-summary">
            <div><dt>Proveedor</dt><dd>{{ $documento->proveedor }}</dd></div>
            <div><dt>Referencia del proveedor</dt><dd>{{ $documento->numero_documento ?: '—' }}</dd></div>
            <div><dt>Fecha</dt><dd>{{ $esCompra ? $documento->fecha_compra : $documento->fecha_entrada }}</dd></div>
            @if($puedeVerCostos)<div><dt>Total (Bs)</dt><dd>{{ number_format($documento->total_compra, 2, ',', '.') }}</dd></div>@endif
            @if($documento->responsable)<div><dt>Registrado por</dt><dd>{{ $documento->responsable }}</dd></div>@endif
            @if(!$esCompra)
                <div><dt>Origen</dt><dd>
                    @if($compra)
                        <a href="{{ route('abastecimiento.show', ['compras', $compra->id_compra]) }}">{{ $compra->folio }}</a>
                    @else
                        {{ $documento->id_compra ? 'Compra vinculada' : 'Recepción directa' }}
                    @endif
                </dd></div>
            @endif
            @if($documento->observaciones)<div><dt>Observaciones</dt><dd class="ab-preserve">{{ $documento->observaciones }}</dd></div>@endif
            @if($documento->anulado_en)<div><dt>Anulada el {{ $documento->anulado_en }}</dt><dd class="ab-preserve">{{ $documento->motivo_anulacion }}</dd></div>@endif
        </dl>
    </section>

    <section class="card form-card ab-docs">
        <h2>{{ $esCompra ? 'Detalle y cantidades pendientes' : 'Lotes recibidos' }}</h2>
        <div class="table-scroll">
            <table>
                <thead><tr>
                    <th>Producto y presentación</th><th>Cantidad</th>
                    @if($esCompra)<th>Recibida</th><th>Pendiente</th>
                    @else<th>Unidades base</th><th>Lote</th><th>Vencimiento</th>@endif
                    @if($puedeVerCostos)<th>Costo por presentación (Bs)</th><th>Subtotal (Bs)</th>@endif
                </tr></thead>
                <tbody>
                    @forelse($lineas as $linea)
                        <tr>
                            <td><strong>{{ $esCompra ? $linea->producto_nombre : $linea->producto }}</strong><small>{{ $esCompra ? $linea->presentacion_nombre : $linea->presentacion }} · {{ $linea->unidades_por_paquete }} {{ $linea->unidad_base }}</small></td>
                            <td>{{ number_format($linea->cantidad_paquetes, 3, ',', '.') }}</td>
                            @if($esCompra)
                                <td>{{ number_format($linea->recibido, 3, ',', '.') }}</td>
                                <td>{{ $documento->estado === 'anulada' ? '—' : number_format((string) $linea->pendiente, 3, ',', '.') }}</td>
                            @else
                                <td>{{ number_format($linea->total_unidades_base, 3, ',', '.') }} {{ $linea->unidad_base }}</td>
                                <td>{{ $linea->lote ?? '—' }}</td>
                                <td>{{ $linea->fecha_vencimiento ?? '—' }}</td>
                            @endif
                            @if($puedeVerCostos)
                                <td>{{ number_format($linea->costo_por_paquete, 2, ',', '.') }}</td>
                                <td>{{ number_format($linea->subtotal, 2, ',', '.') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ ($esCompra ? 4 : 5) + ($puedeVerCostos ? 2 : 0) }}">El documento no tiene renglones.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($recepciones)
        <section class="card form-card ab-docs">
            <h2>Historial de recepciones</h2>
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Recepción</th><th>Fecha</th><th>Estado</th><th>Total (Bs)</th></tr></thead>
                    <tbody>
                    @forelse($recepciones as $recepcion)
                        <tr>
                            <td><a href="{{ route('abastecimiento.show', ['recepciones', $recepcion->id_entrada]) }}">{{ $recepcion->folio }}</a></td>
                            <td>{{ $recepcion->fecha_entrada }}</td>
                            <td>{{ $estados[$recepcion->estado] }}</td>
                            <td>{{ number_format($recepcion->total_compra, 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No hay recepciones visibles para esta compra.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($recepciones->hasPages())<div class="ab-pagination">{{ $recepciones->links() }}</div>@endif
        </section>
    @endif

    @if($puedeAnular)
        <details class="card form-card ab-docs ab-annul" @if($errors->has('motivo') || $errors->has('gestion')) open @endif>
            <summary>Anular {{ $esCompra ? 'compra' : 'recepción' }}</summary>
            <p>{{ $esCompra ? 'Las recepciones aplicadas deben anularse primero.' : 'La anulación genera una salida compensatoria. Los lotes con movimientos posteriores o reservas activas requieren revisión.' }}</p>
            <form method="POST" action="{{ route('abastecimiento.anular', [$tipo, $id]) }}"
                  data-confirm-title="¿Anular {{ $folio }}?" data-confirm-message="El documento y la anulación quedarán en el historial." data-confirm-button="Anular documento">
                @csrf
                @method('PATCH')
                <input type="hidden" name="sucursal" value="{{ $sucursal->id }}">
                <label>Motivo de anulación<textarea name="motivo" required minlength="3" maxlength="250">{{ old('motivo') }}</textarea></label>
                <button class="button secondary" type="submit">Anular documento</button>
            </form>
        </details>
    @endif
</div>
@endsection
