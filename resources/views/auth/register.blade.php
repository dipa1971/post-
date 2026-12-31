@extends('guest')
@section('title', __('Create account'))
@section('inline_errors', '1')

@section('content')
<h1>{{ __('Create your account') }}</h1>
<p class="auth-sub">{{ __('It only takes a minute.') }}</p>

<form method="POST" action="/register" id="register-form" novalidate>
    @csrf

    <div class="field @error('name') has-error @enderror">
        <label for="name">{{ __('Full name') }}</label>
        <input id="name" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name" required autofocus>
        @error('name')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="field @error('email') has-error @enderror">
        <label for="email">{{ __('Email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="150" autocomplete="email" required>
        @error('email')
            <div class="field-error">{{ $message }}</div>
        @else
            <div class="hint">{{ __("We'll send a verification link to this address.") }}</div>
        @enderror
    </div>

    <div class="field @error('password') has-error @enderror">
        <label for="password">{{ __('Password') }}</label>
        <div class="pw">
            <input id="password" type="password" name="password" maxlength="72" autocomplete="new-password" required>
            <button type="button" class="pw-toggle" data-show="{{ __('Show password') }}" data-hide="{{ __('Hide password') }}" aria-label="{{ __('Show password') }}">
                <span class="i-show"><x-icon name="eye" /></span><span class="i-hide"><x-icon name="eye-off" /></span>
            </button>
        </div>
        @error('password')<div class="field-error">{{ $message }}</div>@enderror
        <ul class="rules" id="pw-rules" aria-label="{{ __('Password must have:') }}">
            <li data-rule="len">{{ __('8 or more characters') }}</li>
            <li data-rule="letter">{{ __('At least one letter') }}</li>
            <li data-rule="num">{{ __('At least one number') }}</li>
        </ul>
    </div>

    <div class="field">
        <label for="password_confirmation">{{ __('Confirm password') }}</label>
        <div class="pw">
            <input id="password_confirmation" type="password" name="password_confirmation" maxlength="72" autocomplete="new-password" required>
            <button type="button" class="pw-toggle" data-show="{{ __('Show password') }}" data-hide="{{ __('Hide password') }}" aria-label="{{ __('Show password') }}">
                <span class="i-show"><x-icon name="eye" /></span><span class="i-hide"><x-icon name="eye-off" /></span>
            </button>
        </div>
        <div class="match" id="pw-match" hidden aria-live="polite"></div>
    </div>

    <p class="hint">{{ __('By creating an account you accept our Terms of Use and Privacy Policy.') }}</p>

    <button class="btn btn-block" id="register-btn" data-busy="{{ __('Creating account…') }}">{{ __('Create account') }}</button>
</form>

<p class="auth-foot">{{ __('Already have an account?') }} <a href="/login">{{ __('Sign in') }}</a></p>
@endsection

@push('scripts')
<script>
(function () {
    var pw = document.getElementById('password');
    var cf = document.getElementById('password_confirmation');
    var match = document.getElementById('pw-match');
    var rules = document.querySelectorAll('#pw-rules li');
    var msgOk = @json(__('Passwords match'));
    var msgNo = @json(__('Passwords do not match'));

    // সার্ভারের নিয়মের সাথে মেলানো: ৮+ অক্ষর, অন্তত একটি অক্ষর (বাংলাও চলে), অন্তত একটি সংখ্যা
    var tests = {
        len: function (v) { return v.length >= 8; },
        letter: function (v) { return /\p{L}/u.test(v); },
        num: function (v) { return /\p{N}/u.test(v); }
    };

    function update() {
        rules.forEach(function (li) {
            li.classList.toggle('ok', tests[li.dataset.rule](pw.value));
        });

        if (cf.value === '') {
            match.hidden = true;
            return;
        }
        var same = pw.value === cf.value;
        match.hidden = false;
        match.textContent = same ? msgOk : msgNo;
        match.className = 'match ' + (same ? 'ok' : 'bad');
    }

    pw.addEventListener('input', update);
    cf.addEventListener('input', update);
    update();

    // দুবার চাপলে যেন দুটো ইমেইল না যায়
    document.getElementById('register-form').addEventListener('submit', function () {
        var b = document.getElementById('register-btn');
        b.disabled = true;
        b.textContent = b.dataset.busy;
    });
})();
</script>
@endpush
