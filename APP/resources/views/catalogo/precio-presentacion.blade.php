@switch($presentacion->modo)
    @case('independiente')
        Bs {{ number_format((float) $presentacion->precio, 2) }}
        @break
    @case('volumen')
        {{ number_format((float) $presentacion->descuento_pct, 2) }}% de descuento desde
        {{ number_format((float) $presentacion->umbral, 3) }} presentaciones
        @break
    @default
        Según precio base
@endswitch
