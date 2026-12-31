<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'NewsFlow')</title>
    <!-- <link rel="preconnect" href="https://fonts.googleapis.com"> -->
    <!-- <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;700&display=swap" rel="stylesheet"> -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
@php
    $id = $navSite?->id;
    $b = $navSite ? '/sites/' . $id : null;
    $menu = [];
    if ($navSite) {
        $menu[] = ['Dashboard', $b, ['sites/' . $id]];
        if ($navSite->has_cards) {
            $menu[] = ['News & Cards', $b . '/cards', ['sites/' . $id . '/cards']];
            $menu[] = ['Connections', $b . '/connections', ['sites/' . $id . '/connections', 'sites/' . $id . '/facebook/*']];
            $menu[] = ['Design', $b . '/design', ['sites/' . $id . '/design', 'sites/' . $id . '/designs/*']];
            $menu[] = ['Daily Posts', $b . '/daily', ['sites/' . $id . '/daily', 'sites/' . $id . '/daily/*']];
        }

        $menu[] = ['Activity Log', $b . '/log', ['sites/' . $id . '/log']];
        $menu[] = ['Settings', $b . '/settings', ['sites/' . $id . '/settings']];
    }
@endphp

<header class="topbar">
    <div class="topbar-in">
        <a href="/dashboard" class="logo">
            <span class="logo-mark"><i></i><i></i><i></i><i></i></span>NewsFlow
        </a>

        @if($navSite)
            <details class="switch">
                <summary><span>{{ $navSite->name }}</span></summary>
                <div class="switch-pop">
                    @foreach($navSites as $s)
                        <a href="/sites/{{ $s->id }}" class="{{ $s->id === $navSite->id ? 'cur' : '' }}">{{ $s->name }}</a>
                    @endforeach
                    <hr>
                    <a href="/dashboard?all=1">{{ __('View all sites') }}</a>
                    <a href="/sites/create">{{ __('+ Add new site') }}</a>
                </div>
            </details>

            <nav class="menu">
                @foreach($menu as $item)
                    <a href="{{ $item[1] }}" class="{{ request()->is(...$item[2]) ? 'active' : '' }}">
                        {{ __($item[0]) }}
                        @if($item[0] === 'News & Cards' && $navFailed > 0)
                            <span class="nbadge">{{ \App\Support\Bangla::num($navFailed) }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        @else
            <nav class="menu">
                <a href="/sites/create" class="active">{{ __('Add your first site') }}</a>
            </nav>
        @endif

        <div class="right">
            @include('partials.lang-switch')
            @if(auth()->user()->isAdmin())
                <a class="oplink" href="/admin">{{ __('Admin') }}</a>
            @endif
            <details class="who">
                <summary>
                    <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span>{{ auth()->user()->name }}</span>
                </summary>
                <div class="who-pop">
                    <small>{{ auth()->user()->email }}</small>
                    <a href="/account">{{ __('My account') }}</a>
                    <form method="POST" action="/logout">
                        @csrf
                        <button class="btn btn-outline btn-sm btn-block">{{ __('Log out') }}</button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>

<main class="content">
    @if(session('ok'))
        <div class="alert alert-ok" role="status">
            <x-icon name="check-circle" class="alert-ico" />
            <div class="alert-body">{{ session('ok') }}</div>
            <button type="button" class="alert-x" aria-label="{{ __('Dismiss') }}"><x-icon name="x" size="16" /></button>
        </div>
    @endif
    @if(session('warn'))
        <div class="alert alert-warn" role="alert">
            <x-icon name="alert-triangle" class="alert-ico" />
            <div class="alert-body">{{ session('warn') }}</div>
            <button type="button" class="alert-x" aria-label="{{ __('Dismiss') }}"><x-icon name="x" size="16" /></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-bad" role="alert">
            <x-icon name="alert-circle" class="alert-ico" />
            <div class="alert-body">
                @foreach($errors->all() as $e)
                    <div>{{ $e }}</div>
                @endforeach
            </div>
        </div>
    @endif

        @if(!empty($navSite) && $navSite->status === 'active')
        @if(!$navSite->isUsable())
            <div class="alert alert-bad" role="alert">
                <x-icon name="alert-circle" class="alert-ico" />
                <div class="alert-body">{{ __('Your trial or licence has expired. Card creation is paused and your data is kept. Contact us to renew.') }}</div>
            </div>
        @elseif($navSite->trialDaysLeft() <= 3)
            <div class="alert alert-warn" role="alert">
                <x-icon name="alert-triangle" class="alert-ico" />
                <div class="alert-body">{{ __('Access ends soon: :left. Contact us to renew.', ['left' => \App\Support\Bangla::daysLeft($navSite->trialDaysLeft())]) }}</div>
            </div>
        @endif
    @endif

    @yield('content')
</main>
<script>
document.addEventListener('click', function (e) {
    document.querySelectorAll('details.lang[open], details.who[open], details.switch[open]').forEach(function (d) {
        if (!d.contains(e.target)) d.removeAttribute('open');
    });

    // বার্তার বার বন্ধ করার বোতাম
    var x = e.target.closest('.alert-x');
    if (x) x.closest('.alert').remove();
});
</script>
</body>
</html>
