@extends('guest')
@section('title', __('Forgot password'))

@section('content')
<h1>{{ __('Forgot your password?') }}</h1>
<p class="auth-sub">{{ __('Enter your email and we will send you a link to choose a new password.') }}</p>

<form method="POST" action="/forgot-password">
    @csrf
    <div class="field">
        <label for="email">{{ __('Email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
    </div>
    <button class="btn btn-block">{{ __('Send reset link') }}</button>
</form>

<p class="auth-foot"><a href="/login">{{ __('Back to sign in') }}</a></p>
@endsection
