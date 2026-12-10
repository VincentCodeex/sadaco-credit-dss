@props(['facilities' => [], 'days' => 14])

@php
    $start = now()->startOfDay();
    $dates = collect(range(0, $days - 1))->map(fn (int $offset) => $start->copy()->addDays($offset));
    $endDate = $dates->last()->toDateString();

    $bookingsByKey = \App\Models\FacilityBooking::query()
        ->whereDate('scheduled_date', '>=', $start->toDateString())
        ->whereDate('scheduled_date', '<=', $endDate)
        ->whereNotIn('status', [\App\Enums\FacilityBookingStatus::Rejected->value, \App\Enums\FacilityBookingStatus::Cancelled->value])
        ->get()
        ->groupBy(fn ($b): string => $b->facility_id.'|'.$b->scheduled_date->toDateString())
        ->map->count();
@endphp

<div class="enigma-box mb-6 p-5">
    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
        <div>
            <h2 class="text-sm font-medium text-slate-800">{{ __('14-Day Facility Availability Schedule') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Live remaining daily capacity per facility') }} ({{ $dates->first()->format('M d') }} &ndash; {{ $dates->last()->format('M d, Y') }})</p>
        </div>
        <div class="flex items-center gap-3 text-[11px]">
            <span class="inline-flex items-center gap-1 text-teal-700"><span class="h-2.5 w-2.5 rounded-xs bg-teal-600/20 ring-1 ring-teal-600/40"></span> {{ __('Open') }}</span>
            <span class="inline-flex items-center gap-1 text-amber-700"><span class="h-2.5 w-2.5 rounded-xs bg-amber-500/20 ring-1 ring-amber-500/40"></span> {{ __('Limited') }}</span>
            <span class="inline-flex items-center gap-1 text-red-700"><span class="h-2.5 w-2.5 rounded-xs bg-red-700/15 ring-1 ring-red-700/30"></span> {{ __('Full / Maint.') }}</span>
        </div>
    </div>

    <div class="mt-3 flex items-start gap-2 rounded-md border border-emerald-200/70 bg-emerald-50/60 px-3 py-2 text-[11px] text-emerald-950">
        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#064e3b]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
        </svg>
        <span>
            {{ __('Numbers show remaining available slots out of total daily capacity (e.g., 4/4 = 4 slots open out of 4; 1/1 = 1 slot open out of 1; 0/4 = Full).') }}
        </span>
    </div>

    <div class="mt-3 overflow-x-auto">
        <table class="min-w-full border-collapse text-center text-[11px]">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-slate-500">
                    <th class="px-3 py-2 text-left font-medium">{{ __('Facility') }}</th>
                    @foreach ($dates as $date)
                        <th class="px-2 py-2 font-medium whitespace-nowrap">
                            <div>{{ $date->format('D') }}</div>
                            <div class="text-[10px] text-slate-400">{{ $date->format('m/d') }}</div>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($facilities as $facility)
                    <tr>
                        <td class="px-3 py-2 text-left font-medium text-slate-800 whitespace-nowrap">
                            {{ $facility->name }}
                            <span class="block text-[10px] font-normal text-slate-400">{{ $facility->daily_capacity }} {{ __('slots/day') }}</span>
                        </td>
                        @foreach ($dates as $date)
                            @php
                                $booked = (int) ($bookingsByKey[$facility->id.'|'.$date->toDateString()] ?? 0);
                                $cap = max(1, (int) $facility->daily_capacity);
                                $remaining = max(0, $cap - $booked);
                                $isMaint = $facility->status !== 'available';
                                $cellClass = $isMaint || $remaining === 0
                                    ? 'bg-red-700/10 text-red-700'
                                    : ($booked > 0 ? 'bg-amber-500/15 text-amber-800' : 'bg-teal-600/10 text-teal-800');
                            @endphp
                            <td class="p-1">
                                <span class="inline-flex w-full flex-col items-center rounded-xs px-1.5 py-1 font-mono font-medium leading-tight {{ $cellClass }}"
                                      title="{{ $isMaint ? ucfirst($facility->status) : "{$remaining} of {$cap} slot(s) remaining" }}">
                                    <span>{{ $isMaint ? 'N/A' : "{$remaining}/{$cap}" }}</span>
                                    @unless ($isMaint)
                                        <span class="font-sans text-[9px] font-normal opacity-80">{{ __('left') }}</span>
                                    @endunless
                                </span>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
