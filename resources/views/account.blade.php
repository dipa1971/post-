@extends('layout')
@section('title', __('My account'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('My account') }}</h1>
        <p class="sub">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h2>{{ __('Delete my account') }}</h2></div>
    <p>{{ __('This deletes your sites, connected accounts, cards, article records and logs.') }}</p>
    <p>{{ __('Your data is kept for :days more days. If you sign in again during this time, the deletion is cancelled. After that it is deleted permanently and cannot be undone.', ['days' => \App\Support\AccountPurger::GRACE_DAYS]) }}</p>
    <p>{{ __('While deletion is pending, your sites stop creating and posting cards. Any remaining trial or licence days are lost if the account is deleted.') }}</p>

    <form method="POST" action="/account" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Request deletion of your account?')) }})">
        @csrf
        @method('DELETE')
        <div class="field">
            <label for="password">{{ __('Confirm with your password') }}</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>
        </div>
        <button class="btn btn-danger">{{ __('Delete my account') }}</button>
    </form>
</div>

<p><a href="/privacy">{{ __('Privacy Policy') }}</a> · <a href="/terms">{{ __('Terms of Use') }}</a></p>
@endsection
