@extends('layout')
@use('App\Support\Bangla')
@section('title', __('Queue & failed jobs'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Queue & failed jobs') }}</h1>
        <p class="sub">{{ __('Background tasks such as card creation and posting are tracked here.') }}</p>
    </div>
    <div class="actions"><a class="btn btn-outline" href="/admin">{{ __('Back') }}</a></div>
</div>

@if($stuck)
    <div class="flash err" style="margin-bottom:16px">
        {{ __('Some tasks have been waiting for more than 15 minutes. The background processor may have stopped. Please contact the technical team.') }}
    </div>
@endif

<div class="stats">
    <div class="stat {{ $pending > 50 ? 'yellow' : '' }}"><b>{{ Bangla::num($pending) }}</b><span>{{ __('Jobs waiting') }}</span></div>
    <div class="stat {{ $failedCount > 0 ? 'red' : 'green' }}"><b>{{ Bangla::num($failedCount) }}</b><span>{{ __('Failed jobs') }}</span></div>
</div>

<div class="panel">
    <div class="panel-head"><h2>{{ __('Failed jobs') }}</h2></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Job') }}</th><th>{{ __('Error') }}</th><th></th></tr></thead>
            <tbody>
            @forelse($failed as $f)
                @php
                    $name = class_basename(json_decode($f->payload)->displayName ?? '?');
                    $err = \Illuminate\Support\Str::limit(\App\Support\Redact::secrets((string) strtok($f->exception, "\n")), 200);
                @endphp
                <tr>
                    <td>{{ Bangla::dateTime(\Illuminate\Support\Carbon::parse($f->failed_at)) }}</td>
                    <td>{{ $name }}</td>
                    <td><small>{{ $err }}</small></td>
                    <td class="right">
                        <form class="inline" method="POST" action="/admin/queue/{{ $f->uuid }}/retry">@csrf<button class="btn btn-outline btn-sm">{{ __('Retry') }}</button></form>
                        <form class="inline" method="POST" action="/admin/queue/{{ $f->uuid }}/forget" onsubmit="return confirm('{{ __('Delete this failed job?') }}')">@csrf<button class="btn btn-danger btn-sm">{{ __('Delete') }}</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">{{ __('No failed jobs.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
