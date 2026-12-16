@extends('layouts.auth')

@section('title', ($authMode === 'register' ? 'Daftar Extras' : 'Masuk').' | '.config('brand.name'))

@section('content')
<section class="auth-mode-content" data-auth-mode-content="login" @if ($authMode !== 'login') hidden @endif>
    @include('partials.login-form')
</section>
<section class="auth-mode-content" data-auth-mode-content="register" @if ($authMode !== 'register') hidden @endif>
    @include('partials.register-form')
</section>
@endsection
