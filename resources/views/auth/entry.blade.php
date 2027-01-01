@extends('layouts.auth')

@section('title', ($authMode === 'register' ? 'Daftar Extras' : 'Masuk').' | '.config('brand.name'))

@section('content')
@if (! empty($castingContext))
    <div class="alert-success flash-banner" role="status" aria-live="polite" data-casting-context>
        <i class="ti ti-briefcase" aria-hidden="true"></i>
        <span class="flash-msg">Kamu akan melanjutkan ke casting <strong>{{ $castingContext['nama'] }}</strong>@if ($castingContext['deadline']) (pendaftaran sampai {{ $castingContext['deadline'] }})@endif setelah masuk atau daftar.</span>
    </div>
@endif
<section class="auth-mode-content" data-auth-mode-content="login" @if ($authMode !== 'login') hidden @endif>
    @include('partials.login-form')
</section>
<section class="auth-mode-content" data-auth-mode-content="register" @if ($authMode !== 'register') hidden @endif>
    @include('partials.register-form')
</section>
@endsection
