@props(['factors' => [], 'limit' => 12])

@php
    $topFactors = collect($factors)->take($limit);
    $maxVal = max(0.01, (float) ($topFactors->max(fn ($f) => (float) ($f['mean_abs_shap'] ?? $f['importance'] ?? 0)) ?? 0.01));
@endphp

<div class="space-y-2.5">
    @forelse ($topFactors as $factor)
        @php
            $score = (float) ($factor['mean_abs_shap'] ?? $factor['importance'] ?? 0);
            $pct = min(100, round(($score / $maxVal) * 100, 1));
        @endphp
        <div class="grid grid-cols-12 items-center gap-3 text-xs">
            <div class="col-span-4 truncate font-semibold text-slate-800">
                {{ $factor['label'] ?? $factor['feature'] }}
            </div>
            <div class="col-span-6 h-3.5 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-emerald-700" style="width: {{ $pct }}%"></div>
            </div>
            <div class="col-span-2 text-right font-mono font-semibold text-slate-700">
                {{ number_format($score, 4) }}
            </div>
        </div>
    @empty
        <p class="text-sm text-slate-500">No global SHAP feature rankings available yet. Train a model run to populate this chart.</p>
    @endforelse
</div>
