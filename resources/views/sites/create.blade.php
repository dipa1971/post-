@extends('layout')
@section('title', __('New site'))

@section('content')

<nav class="crumbs">
    <a href="/dashboard">{{ __('My Sites') }}</a><span>/</span>
    <b>{{ __('New site') }}</b>
</nav>
<div class="page-head">
    <div>
        <h1>{{ __('Add a new site') }}</h1>
        <p class="sub">{{ __('Start with just three details. You can adjust everything else later in Settings.') }}</p>
    </div>
</div>

<form class="panel" method="POST" action="/sites" style="max-width:640px">
    @csrf

    <div class="field">
        <label for="name">{{ __('Site name') }}</label>
        <input id="name" name="name" value="{{ old('name') }}" required autofocus>
        <div class="hint">{{ __('This name is printed on the cards.') }}</div>
    </div>

    <div class="field">
        <label for="url">{{ __('Website URL') }}</label>
        <input id="url" name="url" value="{{ old('url') }}" placeholder="https://example.com" required>
    </div>

    <div class="field">
        <label for="feed_url">{{ __('News feed URL (RSS)') }}</label>
        <input id="feed_url" name="feed_url" value="{{ old('feed_url') }}" placeholder="https://example.com/feed">
        <div class="hint">{{ __('Usually your site address followed by /feed. You can add this later.') }}</div>
    </div>

    <div class="form-actions">
        <button class="btn">{{ __('Add site') }}</button>
        <a class="btn btn-outline" href="/dashboard">{{ __('Cancel') }}</a>
    </div>
</form>
@endsection
