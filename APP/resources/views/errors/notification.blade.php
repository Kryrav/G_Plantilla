@extends('layouts.guest')
@section('title', $errorTitle.' · NaraServices')
@section('content')
<section class="auth-shell"><div class="auth-card">
    <span class="eyebrow">{{ $errorCode }}</span><h1>{{ $errorTitle }}</h1><p>{{ $errorMessage }}</p>
    <span hidden data-app-notification data-mode="modal" data-type="{{ $errorType }}" data-message="{{ $errorMessage }}"></span>
    <a class="button" href="{{ route('home') }}">Volver al inicio</a>
</div></section>
@endsection
