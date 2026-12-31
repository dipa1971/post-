<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'NewsFlow')</title>
    <!-- <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;700&display=swap" rel="stylesheet"> -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="guest-lang">@include('partials.lang-switch')</div>

<div class="auth">
    {{-- বাম পাশ: পরিচয় (ছোট স্ক্রিনে লুকিয়ে থাকে) --}}
    <aside class="auth-side">
        <a href="/" class="auth-brand"><span class="logo-mark"><i></i><i></i><i></i><i></i></span>NewsFlow</a>

        <div class="auth-pitch">
            <h2>{{ __('Your news, posted automatically.') }}</h2>
            <p>{{ __('NewsFlow turns every new article into a branded card and publishes it to Facebook and Telegram.') }}</p>
            <ul class="auth-points">
                <li><x-icon name="check" size="18" />{{ __('Correct Bangla typography on every card') }}</li>
                <li><x-icon name="check" size="18" />{{ __('No duplicate posts, with a full activity log') }}</li>
                <li><x-icon name="check" size="18" />{{ __('7-day free trial for every new site') }}</li>
            </ul>
        </div>

        <div class="auth-legal">&copy; {{ date('Y') }} NewsFlow · <a href="/privacy">{{ __('Privacy Policy') }}</a> · <a href="/terms">{{ __('Terms of Use') }}</a></div>
    </aside>

    {{-- ডান পাশ: ফর্ম --}}
    <main class="auth-main">
        <div class="auth-box">
            <a href="/" class="auth-brand auth-brand-sm"><span class="logo-mark"><i></i><i></i><i></i><i></i></span>NewsFlow</a>

            @if(session('ok'))
                <div class="alert alert-ok" role="status">
                    <x-icon name="check-circle" class="alert-ico" />
                    <div class="alert-body">{{ session('ok') }}</div>
                </div>
            @endif
            @if(session('warn'))
                <div class="alert alert-warn" role="alert">
                    <x-icon name="alert-triangle" class="alert-ico" />
                    <div class="alert-body">{{ session('warn') }}</div>
                </div>
            @endif
            {{-- যে পাতা নিজে ঘরের নিচে এরর দেখায় (inline_errors), সেখানে ওপরে আবার দেখাই না --}}
            @if($errors->any() && !$__env->hasSection('inline_errors'))
                <div class="alert alert-bad" role="alert">
                    <x-icon name="alert-circle" class="alert-ico" />
                    <div class="alert-body">
                        @foreach($errors->all() as $e)
                            <div>{{ $e }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>

<script>
document.addEventListener('click', function (e) {
    document.querySelectorAll('details.lang[open]').forEach(function (d) {
        if (!d.contains(e.target)) d.removeAttribute('open');
    });

    // পাসওয়ার্ড দেখানো/লুকানোর বোতাম
    var t = e.target.closest('.pw-toggle');
    if (t) {
        var input = t.parentNode.querySelector('input');
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        t.classList.toggle('on', show);
        t.setAttribute('aria-label', show ? t.dataset.hide : t.dataset.show);
    }
});
</script>
@stack('scripts')
</body>
</html>
