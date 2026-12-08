@extends('layouts.sitio-web', ['tema' => 'institucional', 'marca' => 'NaraServices', 'respaldo' => true])
@section('title', 'Sitio no disponible temporalmente')

@section('content')
    <section class="site-container site-hero">
        <div class="site-hero-copy">
            <h1>El sitio no está disponible temporalmente</h1>
            <p>Vuelve a intentar en unos minutos.</p>
            <a class="site-action site-button" href="{{ route('home') }}">Reintentar</a>
        </div>
        <img class="site-hero-image" src="{{ asset('sitio-web/referencia/academia-portada.webp') }}" width="1200" height="800" alt="">
    </section>
@endsection
