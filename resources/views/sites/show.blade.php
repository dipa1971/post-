@extends('layout')
@use('App\Support\Bangla')
@section('title', $site->name)

@section('content')
@php
    $steps = $site->checklist();
    $pending = collect($steps)->contains(fn ($s) => !$s['done'] && empty($s['optional']));
    $fb = $site->facebookConnection();
    $design = $site->designLabel();
    $base = '/sites/' . $site->id;

    $fbState = !$fb ? [__('Not connected'), '']
        : ($fb->status !== 'active' ? [__('Reconnect'), 'warn']
        : ($site->post_facebook ? [__('On'), 'ok'] : [__('Off'), 'warn']));

    $tgState = !$site->telegramReady() ? [__('Not connected'), '']
        : ($site->post_telegram ? [__('On'), 'ok'] : [__('Off'), 'warn']);
@endphp

<div class="page-head">
    <div>
        <h1>{{ $site->name }}</h1>
        <p class="sub">{{ $site->url }}</p>
    </div>
    <div class="actions">
        <span class="chip {{ $site->isUsable() ? 'info' : 'warn' }}">
            {{ $site->isUsable() ? ($site->hasLicence() ? __('Licence') : __('Trial')) . ': ' . Bangla::daysLeft($site->trialDaysLeft()) : __('Suspended or expired') }}
        </span>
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

@if($pending)
<div class="panel">
    <div class="panel-head"><h2>{{ __('Getting started') }}</h2></div>
    <ol class="steps">
        @foreach($steps as $i => $s)
            <li class="step {{ $s['done'] ? 'done' : '' }}">
                <span class="mark">{{ $s['done'] ? '✓' : Bangla::num($i + 1) }}</span>
                <span class="t">{{ $s['title'] }}</span>
                @if(!$s['done'])
                    @if(!empty($s['test']))
                        <form class="inline" method="POST" action="{{ $base }}/test-latest">
                            @csrf
                            <button class="btn btn-sm">{{ __('Send card') }}</button>
                        </form>
                    @else
                        <a class="btn btn-outline btn-sm" href="{{ $s['href'] }}">{{ $s['action'] }}</a>
                    @endif
                @endif
            </li>
        @endforeach
    </ol>
</div>
@endif

<div class="stats">
    <div class="stat">
        <b>{{ Bangla::num($stats['cards_today']) }}</b><span>{{ __('Cards today') }}</span>
    </div>
    <div class="stat">
        <b>{{ Bangla::num($stats['cards_total']) }}</b><span>{{ __('Total cards') }}</span>
    </div>
    <div class="stat green">
        <b>{{ Bangla::num($stats['fb_sent'] + $stats['tg_sent']) }}</b><span>{{ __('Posts sent') }}</span>
    </div>
    <div class="stat {{ $stats['failed'] > 0 ? 'red' : '' }}">
        <b>{{ Bangla::num($stats['failed']) }}</b><span>{{ __('Failed posts') }}</span>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>{{ __('Automation status') }}</h2>
        <small>{{ __('What the system is doing for you') }}</small>
    </div>

    <div class="feat">
        <div class="ft">
            <strong>{{ __('Article detection') }}</strong>
            <small>{{ __('The feed is checked every 5 minutes. Last check: :time', ['time' => Bangla::dateTime($site->last_checked_at)]) }}</small>
            @if($site->last_error)<small style="color:var(--red)">{{ __('Error') }}: {{ $site->last_error }}</small>@endif
        </div>
        <span class="chip {{ !$site->feed_url ? 'warn' : ($site->last_error ? 'bad' : 'ok') }}">
            {{ !$site->feed_url ? __('No feed') : ($site->last_error ? __('Error') : __('On')) }}
        </span>
        <a class="btn btn-outline btn-sm" href="{{ $base }}/settings">{{ __('Feed') }}</a>
    </div>

    <div class="feat">
        <div class="ft">
            <strong>{{ __('Card creation') }}</strong>
            <small>{{ __('Design: :design. Cards created so far: :count', ['design' => $design, 'count' => Bangla::num($stats['cards_total'])]) }}</small>
        </div>
        <span class="chip ok">{{ __('On') }}</span>
        <a class="btn btn-outline btn-sm" href="{{ $base }}/design">{{ __('Design') }}</a>
    </div>

    <div class="feat">
        <div class="ft">
            <strong>{{ __('Posting to Facebook Page') }}</strong>
            <small>
                @if($fb && $fb->status === 'active')
                    {{ __('Page: :page. Posts sent: :count, with the link in the first comment.', ['page' => $fb->name, 'count' => Bangla::num($stats['fb_sent'])]) }}
                @else
                    {{ __('No page connected yet') }}
                @endif
            </small>
        </div>
        <span class="chip {{ $fbState[1] }}">{{ $fbState[0] }}</span>
        <a class="btn btn-outline btn-sm" href="{{ $base }}/connections">{{ $fb ? __('Manage') : __('Connect') }}</a>
    </div>

    <div class="feat">
        <div class="ft">
            <strong>{{ __('Posting to Telegram channel') }}</strong>
            <small>
                @if($site->telegramReady())
                    {{ __('Channel: :channel. Posts sent: :count.', ['channel' => $site->telegram_chat, 'count' => Bangla::num($stats['tg_sent'])]) }}
                @else
                    {{ __('No channel connected yet (optional)') }}
                @endif
            </small>
        </div>
        <span class="chip {{ $tgState[1] }}">{{ $tgState[0] }}</span>
        <a class="btn btn-outline btn-sm" href="{{ $base }}/connections">{{ $site->telegramReady() ? __('Manage') : __('Connect') }}</a>
    </div>

    <div class="feat">
        <div class="ft">
            <strong>{{ __('Duplicate protection') }}</strong>
            <small>{{ __('The same article is never sent twice to the same place, and all existing articles are skipped on the first run.') }}</small>
        </div>
        <span class="chip ok">{{ __('On') }}</span>
    </div>

    <div class="feat">
        <div class="ft">
            <strong>{{ __('Retry on failure') }}</strong>
            <small>
                {{ __('On temporary failures, it automatically retries after 1, 5 and 15 minutes.') }}
                @if($stats['retrying'] > 0) {{ __('(:count waiting)', ['count' => Bangla::num($stats['retrying'])]) }} @endif
            </small>
        </div>
        <span class="chip ok">{{ __('On') }}</span>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>{{ __('Latest cards') }}</h2>
        <a class="more" href="{{ $base }}/cards">{{ __('View all →') }}</a>
    </div>
    @if($articles->isEmpty())
        <div class="empty">
            <h3>{{ __('No cards yet') }}</h3>
            <p>{{ __('Set up the feed, then press Send latest article to create your first card.') }}</p>
        </div>
    @else
        <div class="cards">
            @foreach($articles as $a)
                @include('sites.partials.thumb', ['a' => $a])
            @endforeach
        </div>
    @endif
</div>

<div class="panel">
    <div class="panel-head">
        <h2>{{ __('Recent activity') }}</h2>
        <a class="more" href="{{ $base }}/log">{{ __('View full log →') }}</a>
    </div>
    @if($logs->isEmpty())
        <p class="muted">{{ __('Nothing has happened yet.') }}</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <tbody>
                @foreach($logs as $log)
                    <tr>
                        <td class="w-time">{{ Bangla::dateTime($log->created_at) }}</td>
                        <td><span class="chip {{ $log->levelClass() }}">{{ $log->levelLabel() }}</span> {{ $log->displayMessage() }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
