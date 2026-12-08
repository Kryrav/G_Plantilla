<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Credencial de {{ $employee->datos->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="credential-print">
    <main class="credential-sheet">
        <header class="credential-toolbar">
            <div>
                <a class="security-back text-link" href="{{ route('empleados.show', $employee) }}">← Volver a la ficha</a>
                <h1>Credencial del personal</h1>
                <p>Imprime al 100 % de escala y desactiva los encabezados y pies del navegador.</p>
            </div>
            <button class="button" type="button" data-print-credential hidden>Imprimir credencial</button>
            <noscript><p>Usa la opción Imprimir del navegador.</p></noscript>
            <p class="field-error" data-print-error role="status"></p>
        </header>

        <article class="employee-credential" aria-label="Credencial de {{ $employee->datos->name }}">
            <header class="credential-brand">
                <x-institution-logo :institution="$institution" class="credential-logo" />
                <div>
                    <strong>{{ $institution->nombre }}</strong>
                    <span>Credencial del personal</span>
                </div>
            </header>
            <div class="credential-body">
                @include('empleados.photo', ['class' => 'credential-photo'])
                <div class="credential-identity">
                    @php($nameLength = mb_strlen($employee->datos->name))
                    <h2 @class(['credential-name-long' => $nameLength > 42, 'credential-name-extra-long' => $nameLength > 95])>{{ $employee->datos->name }}</h2>
                    <p class="credential-role">{{ $employee->cargo }}</p>
                    <dl>
                        <div><dt>Código</dt><dd>{{ $employee->codigo_empleado }}</dd></div>
                        @if($employee->sucursalLaboral)
                            <div><dt>Sucursal</dt><dd>{{ $employee->sucursalLaboral->nombre }}</dd></div>
                        @endif
                    </dl>
                </div>
            </div>
        </article>
    </main>
</body>
</html>
