@props([
    'label',
    'value',
    'subtext' => null,
    'accent' => 'emerald',
    'icon' => 'chart',
])

@php
    $iconColor = match ($accent) {
        'amber' => 'text-amber-600',
        'rose' => 'text-red-700',
        'sky' => 'text-cyan-700',
        'slate' => 'text-slate-600',
        default => 'text-[#064e3b]',
    };
    $pillBg = match ($accent) {
        'amber' => 'bg-amber-500',
        'rose' => 'bg-red-700',
        'sky' => 'bg-cyan-700',
        'slate' => 'bg-slate-600',
        default => 'bg-teal-600',
    };
@endphp

<div class="enigma-report-box pb-3">
    <div class="enigma-report-box__card p-5">
        <div class="flex items-center justify-between">
            <x-nav-icon :name="$icon" class="h-7 w-7 {{ $iconColor }}" />
            <span class="inline-flex items-center rounded-full {{ $pillBg }} px-2 py-0.5 text-[11px] font-medium text-white">
                Live
            </span>
        </div>
        <div class="mt-5 text-2xl font-medium leading-8 text-slate-800">{{ $value }}</div>
        <div class="mt-1 text-sm text-slate-500">{{ $label }}</div>
        @if ($subtext)
            <div class="mt-1 text-xs text-slate-400">{{ $subtext }}</div>
        @endif
    </div>
</div>
