@extends('layout')
@use('App\Support\Bangla')
@section('title', __('My Sites'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('My Sites') }}</h1>
        <p class="sub">{{ __('News sites you have added') }}</p>
    </div>
    <div class="actions">
        <a class="btn" href="/sites/create">{{ __('+ New site') }}</a>
    </div>
</div>

@if($sites->isEmpty())
    <div class="panel">
        <div class="empty">
            <h3>{{ __('No sites yet') }}</h3>
            <p>{{ __('Adding your first site takes just three details.') }}</p>
            <a class="btn" href="/sites/create">{{ __('Add site') }}</a>
        </div>
    </div>
@else
    @foreach($sites as $site)
        @php $fb = $site->facebookConnection(); @endphp
        <a class="site-row" href="/sites/{{ $site->id }}">
            <div class="site-main">
                <strong>{{ $site->name }}</strong>
                <small>{{ $site->url }}</small>
            </div>
            <div class="site-chips">
                @if($fb && $fb->status === 'active')
                    <span class="chip ok">{{ __('Facebook connected') }}</span>
                @elseif($fb)
                    <span class="chip warn">{{ __('Reconnect Facebook') }}</span>
                @else
                    <span class="chip">{{ __('Facebook not connected') }}</span>
                @endif

                @if($site->telegramReady())
                    <span class="chip ok">{{ __('Telegram connected') }}</span>
                @endif

                <span class="chip {{ $site->isUsable() ? 'info' : 'warn' }}">
                    {{ $site->isUsable() ? __('Active') : __('Suspended or expired') }}
                </span>
            </div>
            <div class="site-meta">
                {{ __('Trial') }}: {{ Bangla::daysLeft($site->trialDaysLeft()) }}<br>
                {{ __('Last checked') }}: {{ Bangla::dateTime($site->last_checked_at) }}
            </div>
        </a>
    @endforeach
@endif
@endsection
