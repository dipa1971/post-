@extends('layout')
@use('App\Support\Bangla')
@section('title', __('Admin Console'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Admin Console') }}</h1>
        <p class="sub">{{ __('All customers and sites in one place') }}</p>
    </div>
    <div class="actions">
        <a class="btn btn-outline" href="/admin/queue">{{ __('Queue & failed jobs') }}</a>
        <a class="btn btn-outline" href="/admin/audit">{{ __('Audit log') }}</a>
    </div>
</div>

<div class="stats">
    <div class="stat">
        <b>{{ Bangla::num($users->count()) }}</b><span>{{ __('Total customers') }}</span>
    </div>
    <div class="stat">
        <b>{{ Bangla::num($sites->count()) }}</b><span>{{ __('Total sites') }}</span>
    </div>
    <div class="stat green">
        <b>{{ Bangla::num($sites->where('status', 'active')->count()) }}</b><span>{{ __('Active sites') }}</span>
    </div>
    <div class="stat yellow">
        <b>{{ Bangla::num($sites->filter(fn ($s) => $s->isUsable() && $s->trialDaysLeft() <= 2)->count()) }}</b>
        <span>{{ __('Trials ending soon (within 2 days)') }}</span>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h2>{{ __('All sites') }}</h2></div>
    @if($sites->isEmpty())
        <div class="empty"><h3>{{ __('No sites yet') }}</h3></div>
    @else
        <style>
            @media (min-width: 900px) {
                .sites-fit { width: 100%; min-width: 0 !important; table-layout: fixed; font-size: 13px; }
                .sites-fit th, .sites-fit td { padding: 10px 6px !important; white-space: normal !important; overflow-wrap: anywhere; }
                .sites-fit th:nth-child(1) { width: 21%; }
                .sites-fit th:nth-child(2) { width: 11%; }
                .sites-fit th:nth-child(3) { width: 12%; }
                .sites-fit th:nth-child(4) { width: 18%; }
                .sites-fit th:nth-child(5) { width: 14%; }
                .sites-fit th:nth-child(6) { width: 13%; }
                .sites-fit th:nth-child(7) { width: 11%; }
                .sites-fit .chip { white-space: normal !important; font-size: 12px; padding: 3px 7px; }
                .sites-fit .op-actions { display: flex; flex-direction: column; align-items: stretch; gap: 6px; }
                .sites-fit .op-actions > .btn,
                .sites-fit .op-actions form .btn { width: 100%; padding-left: 4px; padding-right: 4px; }
                .sites-fit .op-modal { font-size: 14px; }
            }
        </style>
        <div class="table-wrap">
            <table class="table sites-fit">
                <thead>
                    <tr>
                        <th>{{ __('Site') }}</th>
                        <th>{{ __('Owner') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Valid until') }}</th>
                        <th>{{ __('Package') }}</th>
                        <th>{{ __('Last feed check') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($sites as $s)
                    @php
                        $active = $s->status === 'active';
                        $confirmMsg = $active
                            ? __('Suspend this site? Card creation and posting will stop.')
                            : __('Reactivate this site?');
                    @endphp
                    <tr>
                        <td><strong>{{ $s->name }}</strong><br><small>{{ $s->url }}</small></td>
                        <td>{{ $s->user?->name ?? 'Owner unavailable' }}</td>
                        <td>
                            <span class="chip {{ $active ? 'ok' : 'warn' }}">
                                {{ $active ? __('Active') : __('Suspended') }}
                            </span>
                        </td>
                        <td>
                            <span class="chip {{ $s->hasLicence() ? 'ok' : ($s->trialDaysLeft() <= 2 ? 'warn' : '') }}">
                                {{ $s->hasLicence() ? __('Licence') : __('Trial') }}: {{ Bangla::daysLeft($s->trialDaysLeft()) }}
                            </span>
                            <br><small>{{ Bangla::dateTime($s->validUntil()) }}</small>
                        </td>
                        <td>
                            <form class="inline" method="POST" action="/admin/sites/{{ $s->id }}/modules">
                                @csrf
                                <input type="hidden" name="module" value="cards">
                                <button class="chip {{ $s->has_cards ? 'ok' : '' }}" style="cursor:pointer;border:0" title="{{ __('Click to switch on/off') }}">
                                    {{ __('Social Cards') }}: {{ $s->has_cards ? __('On') : __('Off') }}
                                </button>
                            </form>
                        </td>
                        <td>{{ Bangla::dateTime($s->last_checked_at) }}</td>
                       <td class="op-cell">
                            <div class="op-actions">
                                <button type="button" class="btn btn-outline btn-sm"
                                        onclick="this.nextElementSibling.showModal()">{{ __('Licence') }}</button>

                                <dialog class="op-modal" onclick="if (event.target === this) this.close()">
                                    <h3>{{ __('Licence') }}</h3>
                                    <p class="sub">{{ $s->name }} · {{ $s->url }}</p>

                                    <form method="POST" action="/admin/sites/{{ $s->id }}/licence">
                                        @csrf
                                        <label>{{ __('Days to add') }}</label>
                                        <input type="number" name="days" min="1" max="3650" value="30" required>

                                        <label>{{ __('Payment note (bKash/Nagad trx ID)') }}</label>
                                        <input type="text" name="payment_note" maxlength="300">

                                        <div class="row">
                                            <button type="button" class="btn btn-outline btn-sm" onclick="this.closest('dialog').close()">{{ __('Cancel') }}</button>
                                            <button class="btn btn-sm">{{ __('Issue / extend') }}</button>
                                        </div>
                                    </form>
                                </dialog>

                                <form class="inline" method="POST" action="/admin/sites/{{ $s->id }}/toggle"
                                    onsubmit="return confirm({{ \Illuminate\Support\Js::from($confirmMsg) }})">
                                    @csrf
                                    @if($active)
                                        <button class="btn btn-danger btn-sm">{{ __('Suspend') }}</button>
                                    @else
                                        <button class="btn btn-outline btn-sm">{{ __('Activate') }}</button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="panel">
    <div class="panel-head">
        <h2>{{ __('Customers') }}</h2>
        @if($unverified > 0)
            <small>{{ __(':n unverified sign-ups are hidden (deleted automatically after 3 days).', ['n' => Bangla::num($unverified)]) }}</small>
        @endif
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Role') }}</th>
                    <th>{{ __('Sites') }}</th>
                    <th>{{ __('Joined') }}</th>
                </tr>
            </thead>
            <tbody>
            @foreach($users as $u)
                <tr>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>
                        <span class="chip {{ $u->role === 'admin' ? 'info' : '' }}">
                            {{ $u->role === 'admin' ? __('Admin') : __('Customer') }}
                        </span>
                    </td>
                    <td>{{ Bangla::num($u->sites_count) }}</td>
                    <td>{{ Bangla::dateTime($u->created_at) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
