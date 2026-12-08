@php
    $marca = $institucion?->nombre ?: 'NaraServices';
    $tema = $apariencia['tema'];
    $estilo = config('sitio_web.temas')[$tema];
    $formato = $apariencia['formato'];
    $mostrarIdentidad = ($vistaPrevia ?? false) || ($apariencia['publicada'] ?? false);
@endphp
@extends('layouts.sitio-web')

@section('content')
    @if($formato === 'institucional')
        @include('sitio-web.formatos.institucional')
    @else
        @include('sitio-web.formatos.catalogo')
    @endif
@endsection
