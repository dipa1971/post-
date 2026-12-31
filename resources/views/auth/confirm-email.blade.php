@extends('guest')
@section('title', __('Verify your email'))

@section('content')
<h1>{{ __('Verify your email') }}</h1>
<p class="auth-sub">{{ __('Enter the password for :email to finish verification.', ['email' => $email]) }}</p>

@error('password')
    <p role="alert" style="color:#b42318">{{ $message }}</p>
@enderror

<form method="POST" action="{{ $action }}">
    @csrf
    <div class="field">
        <label for="password">{{ __('Password') }}</label>
        <input id="password" type="password" name="password" autocomplete="current-password" required autofocus>
    </div>
    <button class="btn btn-block">{{ __('Verify email address') }}</button>
</form>

<p class="auth-foot">{{ __('Did not set this password?') }} <a href="/forgot-password">{{ __('Set a new one') }}</a></p>
@endsection
