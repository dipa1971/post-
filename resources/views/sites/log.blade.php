@extends('layout')
@use('App\Support\Bangla')
@section('title', __('Activity Log'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Activity Log') }}</h1>
        <p class="sub">{{ __('Everything the system has done, in time order') }}</p>
    </div>
</div>

<div class="panel">
    @if($logs->isEmpty())
        <div class="empty"><h3>{{ __('Nothing has happened yet') }}</h3></div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th class="w-time">{{ __('Time') }}</th><th>{{ __('Message') }}</th></tr></thead>
                <tbody>
                @foreach($logs as $log)
                    <tr>
                        <td>{{ Bangla::dateTime($log->created_at) }}</td>
                        <td><span class="chip {{ $log->levelClass() }}">{{ $log->levelLabel() }}</span> {{ $log->displayMessage() }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="pager">
            @if($logs->previousPageUrl())
                <a class="btn btn-outline btn-sm" href="{{ $logs->previousPageUrl() }}">{{ __('← Newer') }}</a>
            @else
                <span></span>
            @endif
            @if($logs->hasMorePages())
                <a class="btn btn-outline btn-sm" href="{{ $logs->nextPageUrl() }}">{{ __('Older →') }}</a>
            @endif
        </div>
    @endif
</div>
@endsection
