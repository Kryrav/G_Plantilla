@extends('layouts.panel')

@section('title', $tituloArea)

@section('content')
<div class="mn-module" data-module="catalogo-operativo" data-commercial-theme="{{ $commercialTheme }}">
    @include('catalogo.productos-panel')
</div>
@endsection
