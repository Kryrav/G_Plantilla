<nav class="sidebar-navigation" aria-label="Menú principal" tabindex="-1" data-sidebar-navigation>
    <div class="nav-search" data-nav-search hidden>
        <label for="modulo-busqueda" class="sr-only">Buscar módulos</label>
        <input id="modulo-busqueda" type="search" placeholder="Buscar módulos" autocomplete="off" spellcheck="false" aria-controls="modulos-menu">
        <p class="nav-search-feedback" role="status" data-nav-feedback></p>
    </div>

    <div id="modulos-menu">
        <a href="{{ route('perfil.edit') }}" @class(['nav-item', 'active' => request()->routeIs('perfil.*')])
            @if(request()->routeIs('perfil.*')) aria-current="page" @endif data-nav-option="perfil">
            <span class="nav-dot" aria-hidden="true"></span>Mi perfil
        </a>
        @foreach($navigation as $group)
            @php
                $estaActivo = fn ($item) => isset($moduloNavegacion)
                    ? $moduloNavegacion === $item['codigo']
                    : request()->routeIs(str_replace('.index', '.*', $item['ruta']));
                $activeGroup = collect($group['items'])->contains($estaActivo);
            @endphp
            <details class="nav-group" data-nav-group @if($activeGroup) open @endif>
                <summary @class(['nav-group-heading', 'nav-group-active' => $activeGroup]) data-nav-group-title>
                    {{ $group['titulo'] }}
                </summary>
                @foreach($group['items'] as $item)
                    @php
                        $active = $estaActivo($item);
                        $icono = match ($item['codigo']) {
                            'catalogo-productos' => 'package',
                            'catalogo-categorias' => 'tags',
                            'catalogo-presentaciones' => 'package-open',
                            'catalogo-unidades' => 'ruler',
                            'caja' => 'wallet',
                            'punto-venta' => 'scan-line',
                            'ventas' => 'receipt',
                            'pedidos' => 'clipboard-list',
                            'clientes' => 'users',
                            'devoluciones' => 'undo-2',
                            default => null,
                        };
                    @endphp
                    <a href="{{ route($item['ruta']) }}" @class(['nav-item', 'active' => $active])
                        @if($active) aria-current="{{ request()->routeIs($item['ruta']) ? 'page' : 'location' }}" @endif
                        data-nav-option="{{ $item['codigo'] }}">
                        @if($icono)
                            <i data-lucide="{{ $icono }}" aria-hidden="true"></i>
                        @else
                            <span class="nav-dot" aria-hidden="true"></span>
                        @endif
                        {{ $item['titulo'] }}
                        @if($active)<span class="nav-arrow" aria-hidden="true">›</span>@endif
                    </a>
                @endforeach
            </details>
        @endforeach
    </div>
</nav>
