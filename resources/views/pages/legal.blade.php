<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — NewsFlow</title>
    <style>
        @font-face {
            font-family: 'Noto Sans Bengali';
            src: url('{{ asset('fonts/noto-sans-bengali.ttf') }}') format('truetype');
            font-weight: 100 900;
            font-style: normal;
            font-display: swap;
        }
        body { font-family: 'Noto Sans Bengali', 'Nirmala UI', system-ui, sans-serif; max-width: 820px; margin: 36px auto; padding: 0 20px 60px; line-height: 1.85; color: #1b2430; }
        h1 { font-size: 30px; } h2 { font-size: 20px; margin-top: 30px; }
        a { color: #1d4ed8; } .top { display: flex; justify-content: space-between; font-size: 15px; }
        hr { margin-top: 40px; border: 0; border-top: 1px solid #d8dee6; }
    </style>
</head>
<body>
<div class="top"><a href="/">NewsFlow</a><span><a href="/lang/bn">বাংলা</a> · <a href="/lang/en">English</a></span></div>
<h1>{{ $title }}</h1>
@foreach($sections as [$heading, $body])
    <h2>{{ $heading }}</h2>
    @foreach((array) $body as $p)<p>{{ $p }}</p>@endforeach
@endforeach
<hr>
<p><a href="/privacy">{{ __('Privacy Policy') }}</a> · <a href="/terms">{{ __('Terms of Use') }}</a></p>
</body>
</html>
