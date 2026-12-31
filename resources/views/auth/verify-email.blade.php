@extends('guest')
@section('title', __('Verify your email'))

@section('content')
<h1>{{ __('Verify your email') }}</h1>
<p class="auth-sub">{{ __('We sent a verification link to :email. Click it to continue.', ['email' => $email]) }}</p>

<form method="POST" action="/email/verification-notification">
    @csrf
    <button class="btn btn-block">{{ __('Resend verification email') }}</button>
</form>

<p class="auth-foot"><a href="/login">{{ __('Sign in') }}</a></p>
@endsection
