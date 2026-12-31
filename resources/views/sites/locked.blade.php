@extends('layout')
@section('title', __('This system is not enabled'))

@section('content')
<div class="panel">
    <div class="empty">
        <h3>{{ __(':module is not included in your plan', ['module' => $module === 'ai' ? __('AI News') : __('Social Card Automation')]) }}</h3>
        <p>{{ __('To enable this system, please contact us.') }}</p>
        <a class="btn btn-outline" href="/sites/{{ $site->id }}">{{ __('Back to overview') }}</a>
    </div>
</div>
@endsection
