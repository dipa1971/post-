@extends('layout')
@section('title', $design->exists ? __('Edit design') : __('New design'))

@section('content')
@php
    $cfg = $design->exists ? $design->cfg() : \App\Models\CustomDesign::defaults();
    $base = '/sites/' . $site->id;
    $activate = $design->exists ? ($site->design === 'custom_' . $design->id) : true;
@endphp

<div class="page-head">
    <div>
        <h1>{{ $design->exists ? __('Edit design') : __('Create your own design') }}</h1>
        <p class="sub">{{ __('The card preview is on the right and updates instantly as you change things.') }}</p>
    </div>
    <div class="actions">
        <a class="btn btn-outline" href="{{ $base }}/design">{{ __('← Design') }}</a>
    </div>
</div>

<div class="studio">
    <form id="studio" method="POST" action="{{ $design->exists ? $base . '/designs/' . $design->id : $base . '/designs' }}">
        @csrf
        @if($design->exists)
            @method('PUT')
        @endif

        <section class="panel">

            <h3 class="group-title first">{{ __('1. Name and layout') }}</h3>

            <div class="field">
                <label for="name">{{ __('Design name') }}</label>
                <input id="name" name="name" value="{{ old('name', $design->name) }}" placeholder="{{ __('e.g. Our blue card') }}" maxlength="60" required>
            </div>

            <div class="field">
                <label>{{ __('Card layout') }}</label>
                <div class="radios">
                    <label class="radio">
                        <input type="radio" name="layout" value="bottom" @checked($cfg['layout'] === 'bottom')>
                        <span><strong>{{ __('Photo on top, text below') }}</strong><small>{{ __('Classic style') }}</small></span>
                    </label>
                    <label class="radio">
                        <input type="radio" name="layout" value="circle" @checked($cfg['layout'] === 'circle')>
                        <span><strong>{{ __('Round logo in the middle') }}</strong><small>{{ __('The logo or icon sits in a round box between the photo and the text') }}</small></span>
                    </label>
                    <label class="radio">
                        <input type="radio" name="layout" value="overlay" @checked($cfg['layout'] === 'overlay')>
                        <span><strong>{{ __('Text over the full photo') }}</strong><small>{{ __('The photo looks bigger') }}</small></span>
                    </label>
                    <label class="radio">
                        <input type="radio" name="layout" value="top" @checked($cfg['layout'] === 'top')>
                        <span><strong>{{ __('Text on top, photo below') }}</strong><small>{{ __('The headline is noticed first') }}</small></span>
                    </label>
                </div>
            </div>

            <div class="field" id="row-overlay">
                <label for="overlay">{{ __('Shadow strength') }}: <b id="ov-val">{{ $cfg['overlay'] }}</b>%</label>
                <input id="overlay" type="range" name="overlay" min="40" max="95" value="{{ $cfg['overlay'] }}">
                <div class="hint">{{ __('A shadow of this color falls on the lower part so the text over the photo is easy to read.') }}</div>
            </div>

            <h3 class="group-title">{{ __('2. Colors') }}</h3>

            <div class="field">
                <label>{{ __('Pick colors in one click') }}</label>
                <div class="presets">
                    @foreach(\App\Models\CustomDesign::PRESETS as $label => $p)
                        <button type="button" class="preset" data-preset="{{ json_encode($p) }}">
                            <span class="sw" style="background:{{ $p['panel_color'] }}"></span>{{ \App\Models\CustomDesign::presetName($label) }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="colors">
                <div class="field">
                    <label for="panel_color">{{ __('Background color') }}</label>
                    <input id="panel_color" type="color" name="panel_color" value="{{ $cfg['panel_color'] }}">
                </div>
                <div class="field">
                    <label for="text_color">{{ __('Headline color') }}</label>
                    <input id="text_color" type="color" name="text_color" value="{{ $cfg['text_color'] }}">
                </div>
                <div class="field">
                    <label for="accent_color">{{ __('Accent or line color') }}</label>
                    <input id="accent_color" type="color" name="accent_color" value="{{ $cfg['accent_color'] }}">
                </div>
                <div class="field">
                    <label for="meta_color">{{ __('Name, date and URL color') }}</label>
                    <input id="meta_color" type="color" name="meta_color" value="{{ $cfg['meta_color'] }}">
                </div>
            </div>

            <label class="check"><input type="checkbox" name="two_tone" value="1" @checked($cfg['two_tone'])> {{ __('Show the part of the headline up to the first comma in a different color') }}</label>
            <div class="subfield" id="row-lead">
                <div class="field">
                    <label for="lead_color">{{ __('Color of that first part') }}</label>
                    <input id="lead_color" type="color" name="lead_color" value="{{ $cfg['lead_color'] }}">
                </div>
            </div>

            <h3 class="group-title">{{ __('3. Text') }}</h3>

            <div class="field">
                <label for="font">{{ __('Font') }}</label>
                <select id="font" name="font">
                    @foreach($fonts as $key => $label)
                        <option value="{{ $key }}" @selected($cfg['font'] === $key)>{{ __($label) }}</option>
                    @endforeach
                </select>
                @php $missing = \App\Services\CardRenderer::missingFonts(); @endphp
                @if($missing)
                    <div class="hint">{{ __('These fonts are missing from the public/fonts/ folder, so they are not listed: :fonts', ['fonts' => implode(' · ', $missing)]) }}</div>
                @endif
            </div>

            <div class="field">
                <label for="font_size">{{ __('Maximum headline size') }}: <b id="fs-val">{{ $cfg['font_size'] }}</b></label>
                <input id="font_size" type="range" name="font_size" min="44" max="80" value="{{ $cfg['font_size'] }}">
                <div class="hint">{{ __('Long headlines shrink automatically to fit.') }}</div>
            </div>

            <div class="field">
                <label>{{ __('Text alignment') }}</label>
                <div class="radios" style="grid-template-columns:repeat(3,1fr)">
                    <label class="radio"><input type="radio" name="align" value="left" @checked($cfg['align'] === 'left')><span><strong>{{ __('Left') }}</strong></span></label>
                    <label class="radio"><input type="radio" name="align" value="center" @checked($cfg['align'] === 'center')><span><strong>{{ __('Center') }}</strong></span></label>
                    <label class="radio"><input type="radio" name="align" value="right" @checked($cfg['align'] === 'right')><span><strong>{{ __('Right') }}</strong></span></label>
                </div>
            </div>

            <h3 class="group-title">{{ __('4. What to show') }}</h3>

            <label class="check"><input type="checkbox" name="accent_bar" value="1" @checked($cfg['accent_bar'])> {{ __('Show the colored bar') }}</label>
            <label class="check"><input type="checkbox" name="show_brand" value="1" @checked($cfg['show_brand'])> {{ __('Show the logo or site name') }}</label>
            <label class="check"><input type="checkbox" name="show_date" value="1" @checked($cfg['show_date'])> {{ __('Show the date') }}</label>
            <label class="check" style="margin-top:22px"><input type="checkbox" name="activate" value="1" @checked($activate)> {{ __('Activate this design right after saving') }}</label>
        </section>

        <div class="savebar">
            @if($design->exists)
                <button type="submit" form="del" class="btn btn-danger"
                        onclick="return confirm({{ \Illuminate\Support\Js::from(__('Delete this design?')) }})">{{ __('Delete') }}</button>
            @endif
            <a class="btn btn-outline" href="{{ $base }}/design">{{ __('Cancel') }}</a>
            <button class="btn">{{ __('Save changes') }}</button>
        </div>
    </form>

    <aside class="preview-box">
        <div class="frame" id="frame-box">
            <iframe id="pv" data-src="{{ $base }}/designs/preview" title="{{ __('Card preview') }}"></iframe>
        </div>
        <p class="hint">{{ __('This shows sample text and a sample photo. Category, address and photo corner text come from the settings on the Design page.') }}</p>
    </aside>
</div>

@if($design->exists)
    <form id="del" method="POST" action="{{ $base }}/designs/{{ $design->id }}">
        @csrf
        @method('DELETE')
    </form>
@endif

<script>
(function () {
    var form = document.getElementById('studio');
    var frame = document.getElementById('pv');
    var box = document.getElementById('frame-box');
    var base = frame.getAttribute('data-src');
    var rowOverlay = document.getElementById('row-overlay');
    var rowLead = document.getElementById('row-lead');
    var timer = null;

    // গঠন বা টিক বদলালে যে ঘরগুলো কাজে লাগে না, সেগুলো লুকানো
    function sync() {
        var layout = form.querySelector('input[name="layout"]:checked');
        rowOverlay.style.display = (layout && layout.value === 'overlay') ? '' : 'none';
        rowLead.style.display = form.elements['two_tone'].checked ? '' : 'none';
        document.getElementById('fs-val').textContent = form.elements['font_size'].value;
        document.getElementById('ov-val').textContent = form.elements['overlay'].value;
    }

    function update() {
        var fd = new FormData(form);
        var p = new URLSearchParams();
        ['layout', 'panel_color', 'text_color', 'lead_color', 'accent_color', 'meta_color', 'font', 'font_size', 'overlay', 'align']
            .forEach(function (k) { p.set(k, fd.get(k) || ''); });
        ['accent_bar', 'show_brand', 'show_date', 'two_tone']
            .forEach(function (k) { if (fd.get(k)) { p.set(k, '1'); } });
        box.classList.add('loading');
        frame.src = base + '?' + p.toString();
    }

    function schedule(ms) {
        clearTimeout(timer);
        timer = setTimeout(update, ms);
    }

    frame.addEventListener('load', function () { box.classList.remove('loading'); });

    form.addEventListener('input', function () { sync(); schedule(200); });
    form.addEventListener('change', function () { sync(); schedule(0); });

    document.querySelectorAll('.preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var p = JSON.parse(btn.dataset.preset);
            Object.keys(p).forEach(function (k) { form.elements[k].value = p[k]; });
            sync();
            update();
        });
    });

    sync();
    update();
})();
</script>
@endsection
