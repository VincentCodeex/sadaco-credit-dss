@props([
    'label',
    'value',
    'subtext' => null,
    'accent' => 'emerald',
    'icon' => 'chart',
])

@php
    $iconWrap = match ($accent) {
        'amber' => 'bg-amber-50 text-amber-700',
        'rose' => 'bg-rose-50 text-rose-700',
        'sky' => 'bg-sky-50 text-sky-700',
        'slate' => 'bg-slate-100 text-slate-600',
        default => 'bg-emerald-50 text-[#064e3b]',
    };
@endphp

<div class="enigma-report-box">
    <div class="enigma-report-box__card p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500">{{ __($label) }}</p>
                <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ $value }}</p>
                @if ($subtext)
                    <p class="mt-1 text-xs text-slate-400">{{ $subtext }}</p>
                @endif
            </div>
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $iconWrap }}">
                <x-nav-icon :name="$icon" class="h-5 w-5" />
            </div>
        </div>
    </div>
</div>
