@props(['factors' => [], 'baseValue' => 0, 'limit' => 8])

@php
    $topFactors = collect($factors)->take($limit);
    $maxAbs = max(0.01, (float) ($topFactors->max(fn ($f) => abs((float) ($f['shap_value'] ?? 0))) ?? 0.01));
@endphp

<div class="rounded-xl border border-slate-200 bg-white p-4">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
        <div>
            <p class="text-xs font-bold text-slate-900">Per-Borrower SHAP Factor Contributions</p>
            <p class="text-[11px] text-slate-500">
                <span class="font-semibold text-rose-700">Red (right)</span> pushes toward higher risk &middot;
                <span class="font-semibold text-emerald-700">Green (left)</span> pushes toward lower risk
            </p>
        </div>
        <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-600">
            Base log-odds: {{ number_format((float) $baseValue, 3) }}
        </span>
    </div>

    <div class="mt-3 space-y-2">
        @forelse ($topFactors as $factor)
            @php
                $val = (float) ($factor['shap_value'] ?? 0);
                $pct = min(100, round((abs($val) / $maxAbs) * 100, 1));
                $isRiskUp = $val > 0;
                $rawDisplay = is_numeric($factor['raw_value'] ?? null)
                    ? number_format((float) $factor['raw_value'], 2)
                    : (string) ($factor['raw_value'] ?? '-');
            @endphp
            <div class="grid grid-cols-12 items-center gap-2 text-[11px]">
                <div class="col-span-5 truncate" title="{{ $factor['label'] ?? $factor['feature'] }} = {{ $rawDisplay }}">
                    <span class="font-semibold text-slate-800">{{ $factor['label'] ?? $factor['feature'] }}</span>
                    <span class="text-slate-400">({{ $rawDisplay }})</span>
                </div>
                <div class="col-span-5 grid grid-cols-2 items-center gap-0.5">
                    <div class="flex justify-end bg-slate-100 h-3 rounded-l overflow-hidden">
                        @if (! $isRiskUp && abs($val) > 0.0001)
                            <div class="h-full bg-emerald-600 rounded-l" style="width: {{ $pct }}%"></div>
                        @endif
                    </div>
                    <div class="flex justify-start bg-slate-100 h-3 rounded-r overflow-hidden">
                        @if ($isRiskUp && abs($val) > 0.0001)
                            <div class="h-full bg-rose-600 rounded-r" style="width: {{ $pct }}%"></div>
                        @endif
                    </div>
                </div>
                <div class="col-span-2 text-right font-mono font-semibold {{ $isRiskUp ? 'text-rose-700' : 'text-emerald-700' }}">
                    {{ $val >= 0 ? '+' : '' }}{{ number_format($val, 3) }}
                </div>
            </div>
        @empty
            <p class="text-xs text-slate-500">No SHAP factor values available.</p>
        @endforelse
    </div>
</div>
