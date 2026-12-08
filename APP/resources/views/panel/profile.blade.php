@extends('layouts.panel')
@section('title', 'Mi perfil y seguridad')
@section('content')
    <div class="my-profile">
        <header class="my-profile-header">
            <div class="my-profile-cover" aria-hidden="true"></div>
            <div class="my-profile-identity">
                <div class="my-profile-avatar">
                    @if($photoUrl ?? null)
                        <img width="120" height="120" src="{{ $photoUrl }}" alt="Foto de {{ $record->name }}">
                    @else
                        <span aria-hidden="true">{{ mb_strtoupper(mb_substr($record->datos->nombre, 0, 1).mb_substr($record->datos->apellido, 0, 1)) }}</span>
                    @endif
                </div>
                <div>
                    <h1>{{ $record->name }}</h1>
                    <p>{{ '@'.$record->usuario }} @if(($employee ?? null)?->cargo) · {{ $employee->cargo }} @endif</p>
                    <span class="my-profile-role">{{ $record->rol->nombrerol }}</span>
                </div>
            </div>
            @unless($record->must_change_password)
                <nav class="my-profile-links" aria-label="Secciones de mi perfil">
                    <a href="#informacion">Información</a>
                    <a href="#actividad">Mi actividad</a>
                    <a href="#seguridad">Seguridad</a>
                </nav>
            @endunless
        </header>

        @unless($record->must_change_password)
            <div class="my-profile-columns">
                <div id="informacion" class="my-profile-information" aria-label="Información de mi perfil" tabindex="-1">
                    <section class="my-profile-card" aria-labelledby="datos-personales-titulo">
                        <h2 id="datos-personales-titulo">Datos personales</h2>
                        <dl class="my-profile-facts">
                            <div>
                                <dt>Documento</dt><dd>{{ $record->datos->numero_documento ? $record->datos->tipo_documento.' '.$record->datos->numero_documento : 'Sin registrar' }}</dd>
                            </div>
                            <div><dt>Correo de contacto</dt><dd>{{ $record->datos->correo_contacto ?: 'Sin registrar' }}</dd></div>
                            <div><dt>Celular</dt><dd>{{ $record->datos->celular ?: 'Sin registrar' }}</dd></div>
                        </dl>
                    </section>

                    @if($employee)
                        <section class="my-profile-card" aria-labelledby="ficha-laboral-titulo">
                            <h2 id="ficha-laboral-titulo">Ficha laboral</h2>
                            <dl class="my-profile-facts">
                                <div><dt>Código de empleado</dt><dd>{{ $employee->codigo_empleado ?: 'Por confirmar' }}</dd></div>
                                <div><dt>Cargo</dt><dd>{{ $employee->cargo ?: 'Por confirmar' }}</dd></div>
                                <div><dt>Sucursal laboral</dt><dd>{{ $employee->sucursalLaboral?->nombre ?? 'Por asignar' }}</dd></div>
                                <div><dt>Fecha de ingreso</dt><dd>{{ $employee->fecha_ingreso?->format('d/m/Y') ?? 'Por confirmar' }}</dd></div>
                            </dl>
                        </section>
                    @endif

                    <section class="my-profile-card" aria-labelledby="acceso-propio-titulo">
                        <h2 id="acceso-propio-titulo">Acceso al sistema</h2>
                        <dl class="my-profile-facts">
                            <div><dt>Correo de acceso</dt><dd>{{ $record->email }}</dd></div>
                            <div><dt>Sucursal activa</dt><dd>{{ $branch?->nombre ?? 'Sin sucursal activa' }}</dd></div>
                            <div>
                                <dt>Sucursales autorizadas</dt>
                                <dd>
                                    @forelse($branches as $assigned)
                                        <span class="my-profile-assignment">{{ $assigned->nombre }}</span>
                                    @empty
                                        Sin asignaciones
                                    @endforelse
                                </dd>
                            </div>
                            <div>
                                <dt>Terminales autorizadas</dt>
                                <dd>
                                    @forelse($terminals as $terminal)
                                        <span class="my-profile-assignment">{{ $terminal->nombre }} · {{ $terminal->sucursal }}</span>
                                    @empty
                                        Sin asignaciones
                                    @endforelse
                                </dd>
                            </div>
                        </dl>
                    </section>
                </div>

                <section id="actividad" class="my-profile-card my-profile-activity" aria-labelledby="actividad-propia-titulo" tabindex="-1">
                    <header>
                        <h2 id="actividad-propia-titulo">Mi actividad</h2>
                        <p>Acciones recientes registradas con tu cuenta.</p>
                    </header>
                    @if($activity->isEmpty())
                        <p class="my-profile-empty">Todavía no hay actividad en esta página.</p>
                    @else
                        <ol class="my-profile-timeline">
                            @foreach($activity as $event)
                                <li>
                                    <span class="my-profile-event-dot" aria-hidden="true"></span>
                                    <div>
                                        <strong>{{ $event['label'] }}</strong>
                                        <time datetime="{{ $event['date']->toIso8601String() }}">{{ $event['date']->format('d/m/Y · H:i') }}</time>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    @if($activity->hasPages())
                        <nav class="my-profile-activity-pages" aria-label="Páginas de mi actividad">
                            @if($activity->previousPageUrl())
                                <a class="button secondary" href="{{ $activity->previousPageUrl() }}" rel="prev">Más reciente</a>
                            @endif
                            @if($activity->nextPageUrl())
                                <a class="button secondary" href="{{ $activity->nextPageUrl() }}" rel="next">Más antigua</a>
                            @endif
                        </nav>
                    @endif
                </section>
            </div>
        @endunless

        @include('panel.profile-security')
    </div>
@endsection
