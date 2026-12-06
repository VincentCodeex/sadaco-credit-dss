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
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
        <div>
            <h2 class="text-sm font-medium text-slate-800">14-Day Facility Availability Schedule</h2>
            <p class="text-xs text-slate-500">Live remaining daily capacity per facility ({{ $dates->first()->format('M d') }} &ndash; {{ $dates->last()->format('M d, Y') }})</p>
        </div>
        <div class="flex items-center gap-3 text-[11px]">
            <span class="inline-flex items-center gap-1 text-teal-700"><span class="h-2.5 w-2.5 rounded-xs bg-teal-600/20 ring-1 ring-teal-600/40"></span> Open</span>
            <span class="inline-flex items-center gap-1 text-amber-700"><span class="h-2.5 w-2.5 rounded-xs bg-amber-500/20 ring-1 ring-amber-500/40"></span> Limited</span>
            <span class="inline-flex items-center gap-1 text-red-700"><span class="h-2.5 w-2.5 rounded-xs bg-red-700/15 ring-1 ring-red-700/30"></span> Full / Maint.</span>
        </div>
    </div>

    <div class="mt-3 overflow-x-auto">
        <table class="min-w-full border-collapse text-center text-[11px]">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-slate-500">
                    <th class="px-3 py-2 text-left font-medium">Facility</th>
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
                            <span class="block text-[10px] font-normal text-slate-400">Cap: {{ $facility->daily_capacity }}/day</span>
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
                                <span class="inline-block w-full rounded-xs px-1.5 py-1 font-mono font-medium {{ $cellClass }}"
                                      title="{{ $isMaint ? ucfirst($facility->status) : "{$remaining} of {$cap} slot(s) open" }}">
                                    {{ $isMaint ? 'N/A' : "{$remaining}/{$cap}" }}
                                </span>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
