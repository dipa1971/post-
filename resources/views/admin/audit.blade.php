@extends('layout')
@use('App\Support\Bangla')
@section('title', __('Audit log'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Audit log') }}</h1>
        <p class="sub">{{ __('Every action taken by an operator.') }}</p>
    </div>
    <div class="actions"><a class="btn btn-outline" href="/admin">{{ __('Back') }}</a></div>
</div>

<div class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('Time') }}</th><th>{{ __('Operator') }}</th><th>{{ __('Action') }}</th>
                    <th>{{ __('Site') }}</th><th>{{ __('Details') }}</th><th>IP</th>
                </tr>
            </thead>
            <tbody>
            @forelse($logs as $l)
                <tr>
                    <td>{{ Bangla::dateTime($l->created_at) }}</td>
                    <td>{{ $l->user?->name ?? '—' }}</td>
                    <td>{{ $l->label() }}</td>
                    <td>{{ $l->site_id ? '#' . $l->site_id : '—' }}</td>
                    <td>{{ $l->detail }}</td>
                    <td>{{ $l->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="6">{{ __('Nothing yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection
