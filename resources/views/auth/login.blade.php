@extends('guest')
@section('title', __('Sign in'))

@section('content')
<h1>{{ __('Welcome back') }}</h1>
<p class="auth-sub">{{ __('Sign in to manage your sites.') }}</p>

<form method="POST" action="/login">
    @csrf

    <div class="field">
        <label for="email">{{ __('Email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
    </div>

    <div class="field">
        <label for="password">{{ __('Password') }}</label>
        <div class="pw">
            <input id="password" type="password" name="password" autocomplete="current-password" required>
            <button type="button" class="pw-toggle" data-show="{{ __('Show password') }}" data-hide="{{ __('Hide password') }}" aria-label="{{ __('Show password') }}">
                <span class="i-show"><x-icon name="eye" /></span><span class="i-hide"><x-icon name="eye-off" /></span>
            </button>
        </div>
    </div>

    <p style="text-align:right;margin:-6px 0 10px"><a href="/forgot-password">{{ __('Forgot password?') }}</a></p>

    <div class="field">
        <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}</label>
    </div>

    <button class="btn btn-block">{{ __('Sign in') }}</button>
</form>

<p class="auth-foot">{{ __('New to NewsFlow?') }} <a href="/register">{{ __('Create an account') }}</a></p>
@endsection
