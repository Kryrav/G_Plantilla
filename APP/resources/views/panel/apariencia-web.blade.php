@extends('layouts.panel')
@section('title', 'Apariencia del sitio web')

@section('content')
    @vite('resources/js/apariencia-web.js')
    @php
        $tituloPortada = old('titulo_portada', $publicada['titulo_portada']);
        $descripcionPortada = old('descripcion_portada', $publicada['descripcion_portada']);
        $imagenPortada = old('imagen_portada', $publicada['imagen_portada']);
        $versionEditor = old('version', $publicada['version']);
        $seleccionPublicada = array_intersect_key($publicada, config('sitio_web.predeterminado'));
    @endphp
    <div class="web-editor" data-web-editor data-web-published="{{ json_encode($seleccionPublicada) }}">
        <header class="page-heading">
            <div>
                <h1>Apariencia del sitio web</h1>
                <p>Los cambios llegan al sitio al publicar.</p>
            </div>
            <a class="button secondary" href="{{ route('home') }}" target="_blank" rel="noopener">Ver sitio publicado ↗</a>
        </header>

        <div class="web-editor-grid">
            <form class="web-editor-card" method="POST" action="{{ route('sitio-web.publish') }}" data-web-settings>
                @csrf
                @method('PUT')
                <input type="hidden" name="version" value="{{ is_numeric($versionEditor) ? $versionEditor : $publicada['version'] }}">
                <fieldset class="web-editor-themes">
                    <legend>Paleta</legend>
                    @foreach($temas as $codigo => $tema)
                        <label class="web-editor-theme">
                            <input type="radio" name="tema" value="{{ $codigo }}" @checked(old('tema', $publicada['tema']) === $codigo)>
                            <span>{{ $tema['nombre'] }}</span>
                            <span class="web-editor-swatches" aria-hidden="true">
                                @foreach($tema['colores'] as $color)
                                    <span style="background-color: {{ $color }}"></span>
                                @endforeach
                            </span>
                        </label>
                    @endforeach
                </fieldset>

                <div class="web-editor-format">
                    <label for="web-editor-formato">Formato</label>
                    <select id="web-editor-formato" name="formato">
                        @foreach($formatos as $codigo => $formato)
                            <option value="{{ $codigo }}" data-publicable="{{ $formato['publicable'] ? 'true' : 'false' }}" @selected(old('formato', $publicada['formato']) === $codigo)>
                                {{ $formato['nombre'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="web-editor-institutional" data-web-options>
                    <details class="web-editor-section" @if($errors->hasAny(['titulo_portada', 'descripcion_portada', 'imagen_portada'])) open @endif>
                        <summary>Contenido de portada</summary>
                        <div class="web-editor-fields">
                            <label for="web-editor-title">Título</label>
                            <input id="web-editor-title" type="text" name="titulo_portada" maxlength="120" value="{{ is_string($tituloPortada) ? $tituloPortada : '' }}" placeholder="Eslogan institucional">

                            <label for="web-editor-description">Descripción</label>
                            <textarea id="web-editor-description" name="descripcion_portada" rows="3" maxlength="500" placeholder="Descripción institucional">{{ is_string($descripcionPortada) ? $descripcionPortada : '' }}</textarea>
                            <p class="web-editor-help">Los campos vacíos toman el contenido de la ficha institucional.</p>

                            <label for="web-editor-image">Imagen de portada</label>
                            <select id="web-editor-image" name="imagen_portada">
                                <option value="" @selected(!$imagenPortada)>Según la paleta</option>
                                @foreach($temas as $codigo => $tema)
                                    <option value="{{ $codigo }}" @selected($imagenPortada === $codigo)>{{ $tema['nombre'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </details>
                    <details class="web-editor-section">
                        <summary>Secciones visibles</summary>
                        <div class="web-editor-fields web-editor-options">
                            <input type="hidden" name="mostrar_mision_vision" value="0">
                            <label><input type="checkbox" name="mostrar_mision_vision" value="1" @checked(old('mostrar_mision_vision', $publicada['mostrar_mision_vision']))> Mostrar Misión y Visión</label>
                            <input type="hidden" name="mostrar_muestra_publica" value="0">
                            <label><input type="checkbox" name="mostrar_muestra_publica" value="1" @checked(old('mostrar_muestra_publica', $publicada['mostrar_muestra_publica']))> Mostrar contenido de referencia</label>
                            <input type="hidden" name="mostrar_contacto" value="0">
                            <label><input type="checkbox" name="mostrar_contacto" value="1" @checked(old('mostrar_contacto', $publicada['mostrar_contacto']))> Mostrar contacto institucional</label>
                        </div>
                    </details>
                </div>

                <div class="web-editor-actions">
                    @can('module', ['sitio-web', 'u'])
                        <button class="button" type="submit" data-web-publish>Publicar</button>
                    @endcan
                    <a class="text-link" href="{{ route('sitio-web.index') }}" data-web-discard hidden>Descartar cambios</a>
                </div>
                <p class="web-editor-note" data-web-note hidden>Este formato está disponible en la vista previa.</p>
                @error('version')<a href="{{ route('sitio-web.index') }}" class="text-link">Recargar selección publicada</a>@enderror
            </form>

            <section class="web-editor-card web-editor-preview" aria-labelledby="titulo-vista-previa">
                <div class="web-editor-preview-bar">
                    <div>
                        <h2 id="titulo-vista-previa">Vista previa</h2>
                        <p>{{ $publicada['publicada'] ? 'Publicado' : 'Predeterminado' }} · {{ $temas[$publicada['tema']]['nombre'] }} · {{ $formatos[$publicada['formato']]['nombre'] }}</p>
                        <span class="web-editor-draft" role="status" data-web-draft></span>
                    </div>
                    <div class="web-editor-devices" role="group" aria-label="Tamaño de vista previa">
                        <button type="button" data-web-device="desktop" aria-pressed="true">Escritorio</button>
                        <button type="button" data-web-device="mobile" aria-pressed="false">Móvil</button>
                    </div>
                </div>
                <div class="web-editor-viewport" data-web-viewport>
                    <iframe title="Vista previa del sitio web" name="vista-previa-sitio" sandbox="allow-same-origin allow-forms"
                        src="{{ route('sitio-web.preview', ['tema' => $publicada['tema'], 'formato' => $publicada['formato'], 'mostrar_muestra_publica' => (int) $publicada['mostrar_muestra_publica'], 'mostrar_contacto' => (int) $publicada['mostrar_contacto']], false) }}"></iframe>
                </div>
            </section>
        </div>
        <form method="POST" action="{{ route('sitio-web.preview') }}" target="vista-previa-sitio" data-web-preview-form hidden>
            @csrf
        </form>
    </div>
@endsection
