@extends('layout')
@section('title', __('Choose a Page'))

@section('content')
<nav class="crumbs">
    <a href="/sites/{{ $site->id }}/connections">{{ __('Connections') }}</a><span>/</span>
    <b>{{ __('Choose a Page') }}</b>
</nav>
<div class="page-head">
    <div>
        <h1>{{ __('Which Page should the cards go to?') }}</h1>
        <p class="sub">{{ __('These are the Pages you manage. Choose one.') }}</p>
    </div>
</div>

<form class="panel" method="POST" action="/sites/{{ $site->id }}/facebook/choose" style="max-width:640px">
    @csrf
    <div class="radios">
        @foreach($pages as $p)
            <label class="radio">
                <input type="radio" name="page_id" value="{{ $p['id'] }}" required>
                <span><strong>{{ $p['name'] }}</strong><small>{{ __('Page ID: :id', ['id' => $p['id']]) }}</small></span>
            </label>
        @endforeach
    </div>
    <div class="form-actions">
        <button class="btn">{{ __('Use this Page') }}</button>
        <a class="btn btn-outline" href="/sites/{{ $site->id }}/connections">{{ __('Cancel') }}</a>
    </div>
</form>
@endsection
