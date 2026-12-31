@php $cur = app()->getLocale(); @endphp
<details class="lang">
    <summary aria-label="{{ __('Language') }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/></svg>
        <span>{{ $cur === 'bn' ? 'বাংলা' : 'English' }}</span>
    </summary>
    <div class="lang-pop">
        <a href="/lang/en" lang="en" class="{{ $cur === 'en' ? 'cur' : '' }}">English</a>
        <a href="/lang/bn" lang="bn" class="{{ $cur === 'bn' ? 'cur' : '' }}">বাংলা</a>
    </div>
</details>
