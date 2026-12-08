<section id="inicio" data-profile-section aria-labelledby="accesos-rapidos-titulo" tabindex="-1">
    <header class="my-space-heading">
        <h2 id="accesos-rapidos-titulo">Accesos rápidos</h2>
    </header>

    @if($shortcuts === [])
        <p class="my-profile-empty">Tu cuenta aún no tiene módulos disponibles en el menú.</p>
    @else
        <div class="my-space-shortcuts">
            @foreach($shortcuts as $shortcut)
                <a class="my-space-shortcut" href="{{ route($shortcut['ruta']) }}">
                    <span class="my-space-shortcut-label">{{ $shortcut['titulo'] }}</span>
                    <span class="my-space-shortcut-arrow" aria-hidden="true">↗</span>
                    @if($shortcut['descripcion'])
                        <span class="my-space-shortcut-description">{{ $shortcut['descripcion'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    @endif

    <div class="my-space-overview">
        <section class="my-profile-card" aria-labelledby="actividad-reciente-titulo">
            <h3 id="actividad-reciente-titulo">Mi actividad reciente</h3>
            @if($recentActivity->isEmpty())
                <p class="my-profile-empty">Todavía no hay actividad registrada.</p>
            @else
                @include('panel.profile-timeline', ['events' => $recentActivity])
            @endif
            <a class="my-space-link" href="#actividad" data-profile-jump>Ver mi actividad <span aria-hidden="true">→</span></a>
        </section>

        @if($approvals !== null)
            <section class="my-profile-card my-space-context" aria-labelledby="contexto-propio-titulo">
                <h3 id="contexto-propio-titulo">Por revisar</h3>
                <dl class="my-profile-facts">
                    <div><dt>Autorizaciones pendientes</dt><dd>{{ $approvals }}</dd></div>
                    <div><dt>Sucursal activa</dt><dd>{{ $branch?->nombre ?? 'Sin sucursal activa' }}</dd></div>
                </dl>
                <a class="my-space-link" href="{{ route('autorizaciones.index') }}">Ver autorizaciones <span aria-hidden="true">→</span></a>
            </section>
        @else
            <section class="my-profile-card my-space-context" aria-labelledby="contexto-propio-titulo">
                <h3 id="contexto-propio-titulo">Mi sucursal</h3>
                <dl class="my-profile-facts">
                    <div><dt>Sucursal activa</dt><dd>{{ $branch?->nombre ?? 'Sin sucursal activa' }}</dd></div>
                    <div>
                        <dt>Terminales asignadas en esta sucursal</dt>
                        <dd>
                            @forelse($terminals->where('id_sucursal', $branch?->id) as $terminal)
                                <span class="my-profile-assignment">{{ $terminal->nombre }}</span>
                            @empty
                                Sin asignaciones
                            @endforelse
                        </dd>
                    </div>
                </dl>
            </section>
        @endif
    </div>
</section>
