@extends('layout')
@use('App\Support\Bangla')
@section('title', __('Design & Captions'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Design & Captions') }}</h1>
        <p class="sub">{{ __('How cards will look and what text goes with each post.') }}</p>
    </div>
</div>

<form method="POST" action="/sites/{{ $site->id }}/design" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <section class="panel">
        <div class="sec-head">
            <span class="num">{{ Bangla::num(1) }}</span>
            <div>
                <h2>{{ __('Card appearance') }}</h2>
                <p class="sub">{{ __('Pick a ready-made design, or build your own.') }}</p>
            </div>
        </div>

        <div class="choices">
            @foreach(\App\Services\CardRenderer::DESIGNS as $key => $label)
                <label class="choice">
                    <input type="radio" name="design" value="{{ $key }}" @checked(old('design', $site->design ?: 'design1') === $key)>
                    <span class="choice-body">
                        @if(!empty($previews[$key]))
                            <img src="{{ $previews[$key] }}" alt="">
                        @else
                            <span class="ph">{{ __('No preview') }}</span>
                        @endif
                        <span class="nm">{{ \App\Services\CardRenderer::designName($key) }}</span>
                    </span>
                </label>
            @endforeach

            @foreach($site->customDesigns as $c)
                <div class="choice-wrap">
                    <label class="choice">
                        <input type="radio" name="design" value="custom_{{ $c->id }}" @checked(old('design', $site->design) === 'custom_' . $c->id)>
                        <span class="choice-body">
                            @if($c->thumbUrl())
                                <img src="{{ $c->thumbUrl() }}" alt="">
                            @else
                                <span class="ph">{{ __('No preview') }}</span>
                            @endif
                            <span class="nm">{{ $c->name }} <small>{{ __('(custom)') }}</small></span>
                        </span>
                    </label>
                    <div class="choice-tools">
                        <a href="/sites/{{ $site->id }}/designs/{{ $c->id }}/edit">{{ __('Edit') }}</a>
                    </div>
                </div>
            @endforeach

            <a class="choice-new" href="/sites/{{ $site->id }}/designs/create">
                <span>+</span>
                {{ __('Create your own design') }}
            </a>
        </div>
    </section>

    <section class="panel">
        <div class="sec-head">
            <span class="num">{{ Bangla::num(2) }}</span>
            <div>
                <h2>{{ __('Logo and round icon') }}</h2>
                <p class="sub">{{ __('Round-logo designs use the icon. If there is no icon, the logo is used; if neither, the first letter of the site name.') }}</p>
            </div>
        </div>

        <div class="form-row">
            <div class="field">
                <label for="logo">{{ __('Logo (wide or tall)') }}</label>
                <input id="logo" type="file" name="logo" accept="image/png,image/jpeg">
                <div class="hint">{{ __('PNG or JPG, up to 2 MB. Placed at the bottom or corner of the card.') }}</div>
                @if($site->logo_path)
                    <img src="{{ asset('storage/'.$site->logo_path) }}" alt="" style="max-height:48px;margin-top:10px">
                @endif
            </div>
            <div class="field">
                <label for="icon">{{ __('Round icon (square, ideally 512×512)') }}</label>
                <input id="icon" type="file" name="icon" accept="image/png,image/jpeg">
                <div class="hint">{{ __('It is placed large inside the round box.') }}</div>
                @if($site->icon_path)
                    <img src="{{ asset('storage/'.$site->icon_path) }}" alt="" style="max-height:48px;margin-top:10px">
                @endif
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="sec-head">
            <span class="num">{{ Bangla::num(3) }}</span>
            <div>
                <h2>{{ __('What information appears on the card') }}</h2>
                <p class="sub">{{ __('Works with round-logo designs and your own designs.') }}</p>
            </div>
        </div>

        <label class="check" style="margin-top:0">
            <input type="checkbox" name="card_show_category" value="1" @checked(old('card_show_category', $site->card_show_category ?? true))>
            {{ __('Show article category (nothing is shown if the article has no category)') }}
        </label>
        <label class="check">
            <input type="checkbox" name="card_show_url" value="1" @checked(old('card_show_url', $site->card_show_url ?? true))>
            {{ __('Show website address (:domain)', ['domain' => $site->domain() ?: __('No address')]) }}
        </label>

        <div class="field" style="margin:20px 0 0">
            <label for="card_photo_tag">{{ __('Photo corner text (optional)') }}</label>
            <input id="card_photo_tag" name="card_photo_tag" maxlength="40" value="{{ old('card_photo_tag', $site->card_photo_tag) }}" placeholder="{{ __('e.g. Collected') }}">
            <div class="hint">{{ __('Leave empty to show nothing. This text is the same on every card, so use something true for every photo.') }}</div>
        </div>
    </section>

    <section class="panel">
        <div class="sec-head">
            <span class="num">{{ Bangla::num(4) }}</span>
            <div><h2>{{ __('Captions and hashtags') }}</h2></div>
        </div>

        <div class="radios">
            <label class="radio">
                <input type="radio" name="caption_mode" value="title_hashtags" @checked(old('caption_mode', $site->caption_mode ?: 'title_hashtags') === 'title_hashtags')>
                <span><strong>{{ __('Title and hashtags') }}</strong><small>{{ __('The simplest option. Recommended.') }}</small></span>
            </label>
            <label class="radio">
                <input type="radio" name="caption_mode" value="custom" @checked(old('caption_mode', $site->caption_mode) === 'custom')>
                <span><strong>{{ __('Custom text') }}</strong><small>{{ __('The caption is built from the template below.') }}</small></span>
            </label>
            <label class="radio">
                <input type="radio" name="caption_mode" value="none" @checked(old('caption_mode', $site->caption_mode) === 'none')>
                <span><strong>{{ __('No caption') }}</strong><small>{{ __('Only the card is posted.') }}</small></span>
            </label>
        </div>

        <div class="field">
            <label for="caption_template">{{ __('Custom text template') }}</label>
            <textarea id="caption_template" name="caption_template" placeholder="{title}&#10;&#10;{hashtag}">{{ old('caption_template', $site->caption_template) }}</textarea>
            <div class="hint">{{ __('Works only when “Custom text” is selected. You can use: {title} {hashtag} {category} {excerpt} {site}') }}</div>
        </div>

        <div class="field" style="margin-bottom:0">
            <label for="hashtags">{{ __('Hashtags') }}</label>
            <input id="hashtags" name="hashtags" value="{{ old('hashtags', $site->hashtags) }}" placeholder="{{ __('#News #Sylhet') }}">
            <div class="hint">{{ __('Separate with spaces or commas.') }}</div>
        </div>
    </section>

    <div class="savebar">
        <button class="btn">{{ __('Save changes') }}</button>
    </div>
</form>
@endsection
