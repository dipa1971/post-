@extends('layout')
@use('App\Support\Bangla')
@section('title', __('News & Cards'))

@section('content')
@php
    $base = '/sites/' . $site->id;
    $tabs = [
        'all' => [__('All'), $counts->except('baseline')->sum()],
        'carded' => [__('Cards created'), $counts['carded'] ?? 0],
        'failed' => [__('Failed'), $counts['failed'] ?? 0],
        'skipped' => [__('Skipped'), $counts['skipped'] ?? 0],
        'baseline' => [__('Old articles'), $counts['baseline'] ?? 0],
    ];
@endphp

<div class="page-head">
    <div>
        <h1>{{ __('News & Cards') }}</h1>
        <p class="sub">{{ __('Articles read from the feed, generated cards and posting status') }}</p>
    </div>
    <div class="actions">
        <form class="inline" method="POST" action="{{ $base }}/check-now">
            @csrf
            <button class="btn btn-outline">{{ __('Check feed now') }}</button>
        </form>
        <form class="inline" method="POST" action="{{ $base }}/test-latest">
            @csrf
            <button class="btn">{{ __('Send latest article') }}</button>
        </form>
    </div>
</div>

<div class="filters">
    @foreach($tabs as $key => $tab)
        <a href="{{ $base }}/cards?status={{ $key }}" class="{{ $status === $key ? 'on' : '' }}">
            {{ $tab[0] }} ({{ Bangla::num($tab[1]) }})
        </a>
    @endforeach
</div>

<div class="panel">
    @if($articles->isEmpty())
        <div class="empty">
            <h3>{{ __('Nothing here') }}</h3>
            <p>{{ __('Add your feed URL and press Check feed now, or try another filter.') }}</p>
        </div>
    @else
        <div class="cards">
            @foreach($articles as $a)
                @include('sites.partials.thumb', ['a' => $a])
            @endforeach
        </div>

        <div class="pager">
            @if($articles->previousPageUrl())
                <a class="btn btn-outline btn-sm" href="{{ $articles->previousPageUrl() }}">{{ __('← Previous') }}</a>
            @else
                <span></span>
            @endif
            @if($articles->hasMorePages())
                <a class="btn btn-outline btn-sm" href="{{ $articles->nextPageUrl() }}">{{ __('Next →') }}</a>
            @endif
        </div>
    @endif
</div>
@endsection
