@extends('layout')
@section('title', __('Connections'))

@section('content')
@php $fb = $site->facebookConnection(); @endphp

<div class="page-head">
    <div>
        <h1>{{ __('Connections') }}</h1>
        <p class="sub">{{ __('Choose where cards will be posted.') }}</p>
    </div>
</div>

<form method="POST" action="/sites/{{ $site->id }}/connections">
    @csrf
    @method('PUT')

    <section class="panel" id="facebook">
        <div class="panel-head">
            <h2>{{ __('Facebook Page') }}</h2>
            @if($fb && $fb->status === 'active')
                <span class="chip ok">{{ __('Connected: :name', ['name' => $fb->name]) }}</span>
            @elseif($fb)
                <span class="chip warn">{{ __('Connection expired') }}</span>
            @else
                <span class="chip">{{ __('Not connected') }}</span>
            @endif
        </div>

        @if($fb && $fb->status === 'active')
            <p class="muted">{{ __('Cards will be posted to this Page, and the article link will go in the first comment.') }}</p>
            <div class="actions">
                <a class="btn btn-outline btn-sm" href="/sites/{{ $site->id }}/facebook/connect">{{ __('Choose a different Page') }}</a>
                <button type="submit" form="fb-disconnect" class="btn btn-danger btn-sm"
                        onclick="return confirm({{ \Illuminate\Support\Js::from(__('Disconnect from Facebook?')) }})">{{ __('Disconnect') }}</button>
            </div>
        @else
            @if($fb)
                <div class="alert alert-warn">{{ __('Facebook permission has expired or was revoked. Please connect again.') }}</div>
            @endif
            <p class="muted">{{ __('You do not need your Facebook password. Facebook itself will ask which Page you want to allow.') }}</p>
            <a class="btn" href="/sites/{{ $site->id }}/facebook/connect">{{ __('Connect with Facebook') }}</a>
        @endif

        <label class="check">
            <input type="checkbox" name="post_facebook" value="1" @checked(old('post_facebook', $site->post_facebook))>
            {{ __('Post to Facebook') }}
        </label>
    </section>

    <section class="panel" id="telegram">
        <div class="panel-head">
            <h2>{{ __('Telegram Channel') }} <small>{{ __('(optional)') }}</small></h2>
            @if($site->telegramReady())
                <span class="chip ok">{{ __('Details provided') }}</span>
            @else
                <span class="chip">{{ __('Not connected') }}</span>
            @endif
        </div>

        <div class="form-row">
            <div class="field">
                <label for="telegram_token">{{ __('Bot token') }}</label>
                <input id="telegram_token" type="password" name="telegram_token" autocomplete="off"
                       placeholder="{{ filled($site->telegram_token) ? __('••••••••• Saved. Type a new one to change it') : '123456789:AA...' }}">
                <div class="hint">{{ __('The code you get from @BotFather on Telegram.') }}</div>
            </div>
            <div class="field">
                <label for="telegram_chat">{{ __('Channel name') }}</label>
                <input id="telegram_chat" name="telegram_chat" value="{{ old('telegram_chat', $site->telegram_chat) }}" placeholder="@mychannel">
                <div class="hint">{{ __('The bot must be an admin of the channel.') }}</div>
            </div>
        </div>

        <label class="check" style="margin-top:0">
            <input type="checkbox" name="post_telegram" value="1" @checked(old('post_telegram', $site->post_telegram))>
            {{ __('Post to Telegram') }}
        </label>
    </section>

    <div class="savebar">
        <button class="btn">{{ __('Save changes') }}</button>
    </div>
</form>

{{-- ফর্মের ভেতরে ফর্ম বসানো যায় না, তাই বাইরে আলাদা --}}
<form id="fb-disconnect" method="POST" action="/sites/{{ $site->id }}/facebook/disconnect">@csrf</form>
@endsection
