@extends('layout')
@use('App\Support\Bangla')
@section('title', __('Settings'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Settings') }}</h1>
        <p class="sub">{{ __('Main site details and connector keys.') }}</p>
    </div>
</div>

<form class="panel" method="POST" action="/sites/{{ $site->id }}/settings">
    @csrf
    @method('PUT')

    <div class="panel-head"><h2>{{ __('Site details') }}</h2></div>

    <div class="form-row">
        <div class="field">
            <label for="name">{{ __('Site name') }}</label>
            <input id="name" name="name" value="{{ old('name', $site->name) }}" required>
            <div class="hint">{{ __('This name is printed on cards when there is no logo.') }}</div>
        </div>
        <div class="field">
            <label for="district">{{ __('District') }}</label>
            <select id="district" name="district">
                <option value="">{{ __('Select district') }}</option>
                @foreach(\App\Support\Districts::LIST as $key => $d)
                    <option value="{{ $key }}" @selected(old('district', \App\Support\Districts::find($site->district)['key'] ?? '') === $key)>{{ $d[0] }}</option>
                @endforeach
            </select>
            <div class="hint">{{ __('Needed for weather and prayer times.') }}</div>
        </div>
    </div>

    <div class="field">
        <label for="url">{{ __('Website URL') }}</label>
        <input id="url" name="url" value="{{ old('url', $site->url) }}" required>
    </div>

    <div class="field">
        <label for="feed_url">{{ __('News feed URL (RSS)') }}</label>
        <input id="feed_url" name="feed_url" value="{{ old('feed_url', $site->feed_url) }}" placeholder="https://example.com/feed">
        <div class="hint">{{ __('New articles are looked for in this feed every 5 minutes. Leave empty if you use the connector.') }}</div>
    </div>

        <div class="field">
        <label for="allowed_categories">{{ __('Post only these categories') }}</label>
        <textarea id="allowed_categories" name="allowed_categories" rows="3" placeholder="{{ __('One category per line') }}">{{ old('allowed_categories', $site->allowed_categories) }}</textarea>
        <div class="hint">{{ __('Cards are made only for articles in these categories. Leave empty to post all articles. Write the name exactly as it appears on your site.') }}</div>
        @if ($seenCategories->isNotEmpty())
            <div class="hint" style="margin-top:10px">{{ __('Categories seen in your recent articles (click to add):') }}</div>
            <div class="presets" style="margin-top:6px">
                @foreach ($seenCategories as $cat)
                    <button type="button" class="preset" data-cat="{{ $cat }}">{{ $cat }}</button>
                @endforeach
            </div>
        @endif
    </div>
    <div class="form-actions">
        <button class="btn">{{ __('Save changes') }}</button>
    </div>
</form>

<div class="panel">
    <div class="panel-head">
        <h2>{{ __('Connector details') }}</h2>
        <small>{{ __('Needed when installing the connector on a customer site') }}</small>
    </div>

    <ol class="steps-mini">
        <li>{{ __('Press the “Generate new key” button.') }}</li>
        <li>{{ __('Copy the three values below.') }}</li>
        <li>{{ __('Paste them into the fields on the connector page of the customer site.') }}</li>
    </ol>

    @if (session('new_secret'))
        <div class="alert-warn">
            <strong>{{ __('A new secret key has been generated.') }}</strong>
            {{ __('It is shown only this once, so copy it now. The old key will stop working.') }}
        </div>
    @endif

    <div class="copy-row">
        <label>{{ __('Platform URL') }}</label>
        <div class="copy-box">
            <input type="text" readonly id="cp-url" value="{{ rtrim(config('app.url'), '/') }}">
            <button type="button" class="btn btn-outline btn-sm" data-copy="cp-url">{{ __('Copy') }}</button>
        </div>
        <div class="hint">{{ __('If the URL looks wrong, set APP_URL in the .env file and run php artisan config:clear.') }}</div>
    </div>

    <div class="copy-row">
        <label>{{ __('Site ID') }}</label>
        <div class="copy-box">
            <input type="text" readonly id="cp-id" value="{{ $site->site_key }}">
            <button type="button" class="btn btn-outline btn-sm" data-copy="cp-id">{{ __('Copy') }}</button>
        </div>
    </div>

    <div class="copy-row">
        <label>{{ __('Secret key') }}</label>
        @if (session('new_secret'))
            <div class="copy-box">
                <input type="text" readonly id="cp-secret" class="hot" value="{{ session('new_secret') }}">
                <button type="button" class="btn btn-sm" data-copy="cp-secret">{{ __('Copy') }}</button>
            </div>
        @else
            <div class="copy-box">
                <input type="text" readonly value="{{ $site->maskedSecret() }}">
            </div>
            <div class="hint">{{ __('For security, the full key is not shown again. If needed, generate a new key with the button below.') }}</div>
        @endif
    </div>

    <p class="hint">{{ __('Trial') }}: {{ Bangla::daysLeft($site->trialDaysLeft()) }}</p>

    <form method="POST" action="/sites/{{ $site->id }}/regenerate-secret" style="margin-top:16px"
          onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Generating a new key will stop the old one from working. Are you sure?')) }})">
        @csrf
        <button class="btn btn-outline btn-sm">{{ __('Generate new key') }}</button>
    </form>
</div>

<div class="panel danger-zone">
    <div class="panel-head"><h2>{{ __('Delete this site') }}</h2></div>
    <p class="muted">{{ __('Deleting a site permanently removes all its articles, cards and post records. This cannot be undone.') }}</p>
    <form method="POST" action="/sites/{{ $site->id }}"
          onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Are you sure you want to delete this site? All data will be lost.')) }})">
        @csrf
        @method('DELETE')
        <button class="btn btn-danger">{{ __('Delete site') }}</button>
    </form>
</div>
<script>
document.querySelectorAll('[data-cat]').forEach(function (b) {
    b.addEventListener('click', function () {
        var box = document.getElementById('allowed_categories');
        var lines = box.value.split(/[\r\n,]+/).map(function (s) { return s.trim(); }).filter(Boolean);
        if (lines.indexOf(b.dataset.cat) === -1) { lines.push(b.dataset.cat); }
        box.value = lines.join('\n');
    });
});
</script>
<script>
var copiedText = {{ \Illuminate\Support\Js::from(__('Copied ✓')) }};
document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
        var el = document.getElementById(b.dataset.copy);
        el.select();
        var done = function () {
            var t = b.textContent;
            b.textContent = copiedText;
            setTimeout(function () { b.textContent = t; }, 1500);
        };
        if (navigator.clipboard) {
            navigator.clipboard.writeText(el.value).then(done);
        } else {
            document.execCommand('copy');
            done();
        }
    });
});
</script>
@endsection
