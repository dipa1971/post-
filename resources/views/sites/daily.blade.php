@extends('layout')
@use('App\Support\Bangla')
@use('App\Support\Districts')
@section('title', __('Daily Posts'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Daily Posts') }}</h1>
        <p class="sub">{{ __('Cards that are posted every day at a set time, even when your website is offline.') }}</p>
    </div>
</div>

@if($errors->any())
    <div class="panel"><div class="chip bad">{{ $errors->first() }}</div></div>
@endif

<form class="panel" method="POST" action="/sites/{{ $site->id }}/daily">
    @csrf
    @method('PUT')

    <div class="field">
        <label for="district">{{ __('District') }}</label>
        <select id="district" name="district">
            <option value="">{{ __('Select district') }}</option>
            @foreach(Districts::LIST as $key => $d)
                <option value="{{ $key }}" @selected(old('district', Districts::find($site->district)['key'] ?? '') === $key)>{{ $d[0] }}</option>
            @endforeach
        </select>
        <div class="hint">{{ __('Needed for weather and prayer times.') }}</div>
    </div>

    @foreach($jobs as $job)
        <div class="feat">
            <div class="ft">
                <strong>{{ $job->label() }}</strong>
                <small>{{ __('Last run') }}: {{ Bangla::dateTime($job->last_run_at) }}</small>
                @if($job->last_message)<small>{{ $job->last_message }}</small>@endif
            </div>
            <span class="chip {{ $job->statusClass() }}">{{ $job->statusLabel() }}</span>
            <label class="check" style="margin-top:0">
                <input type="checkbox" name="jobs[{{ $job->type }}][enabled]" value="1" @checked(old('jobs.' . $job->type . '.enabled', $job->enabled))>
                {{ __('On') }}
            </label>
            <input type="time" name="jobs[{{ $job->type }}][time]" value="{{ old('jobs.' . $job->type . '.time', $job->run_time) }}" required style="width:130px">
            <button type="submit" form="run-{{ $job->type }}" class="btn btn-outline btn-sm">{{ __('Send test now') }}</button>
        </div>
    @endforeach

    <button class="btn" style="margin-top:16px">{{ __('Save') }}</button>
</form>

@foreach($jobs as $job)
    <form id="run-{{ $job->type }}" method="POST" action="/sites/{{ $site->id }}/daily/{{ $job->type }}/run">@csrf</form>
@endforeach
@endsection
