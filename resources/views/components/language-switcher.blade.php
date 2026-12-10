@props(['variant' => 'dark'])
@php
    $currentLocale = app()->getLocale();
    $languages = [
        'en' => ['label' => 'English', 'short' => 'EN'],
        'ceb' => ['label' => 'Bisaya', 'short' => 'BIS'],
        'fil' => ['label' => 'Filipino', 'short' => 'FIL'],
        'tl' => ['label' => 'Tagalog', 'short' => 'TL'],
    ];
    $activeLang = $languages[$currentLocale] ?? $languages['en'];
    $uid = 'lang-menu-'.uniqid();
    $btnClass = $variant === 'light'
        ? 'inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 shadow-2xs hover:bg-slate-50'
        : 'inline-flex items-center gap-1.5 rounded-md bg-white/10 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-white/20';
@endphp

<div class="relative inline-block text-left" data-lang-switcher>
    <button type="button"
            onclick="document.getElementById('{{ $uid }}').classList.toggle('hidden')"
            class="{{ $btnClass }}"
            aria-label="{{ __('Select Language') }}">
        <svg class="h-3.5 w-3.5 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5a17.92 17.92 0 0 1-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" />
        </svg>
        <span>{{ $activeLang['label'] }}</span>
        <svg class="h-3 w-3 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    <div id="{{ $uid }}" class="hidden absolute right-0 mt-2 w-40 rounded-md bg-white p-1.5 shadow-xl ring-1 ring-slate-200 z-50">
        <p class="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
            {{ __('Language') }}
        </p>
        @foreach ($languages as $code => $lang)
            <a href="{{ route('locale.set', ['locale' => $code]) }}"
               class="flex items-center justify-between rounded px-2.5 py-1.5 text-xs transition {{ $currentLocale === $code ? 'bg-emerald-50 font-semibold text-[#064e3b]' : 'text-slate-700 hover:bg-slate-50' }}">
                <span>{{ $lang['label'] }}</span>
                <span class="text-[10px] font-mono {{ $currentLocale === $code ? 'text-emerald-700' : 'text-slate-400' }}">{{ $lang['short'] }}</span>
            </a>
        @endforeach
    </div>
</div>
