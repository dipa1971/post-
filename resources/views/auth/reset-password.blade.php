@extends('guest')
@section('title', __('Choose a new password'))

@section('content')
<h1>{{ __('Choose a new password') }}</h1>

<form method="POST" action="/reset-password">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="field">
        <label for="email">{{ __('Email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
    </div>
    <div class="field">
        <label for="password">{{ __('New password') }}</label>
        <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>
        <div class="hint">{{ __('At least 8 characters.') }}</div>
    </div>
    <div class="field">
        <label for="password_confirmation">{{ __('Confirm new password') }}</label>
        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
    </div>
    <button class="btn btn-block">{{ __('Change password') }}</button>
</form>
@endsection
