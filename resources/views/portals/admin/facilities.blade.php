<x-layouts.portal title="Facilities & Machine Operators" subtitle="Approve bookings, record manual service fee payments, dispatch Machine Operators, and resolve maintenance issues">
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Configured Facilities" :value="$facilities->count()" accent="emerald" icon="tractor" />
        <x-stat-card label="Assigned Job Orders" :value="$jobOrdersCount" accent="sky" icon="clipboard" />
        <x-stat-card label="Open Maintenance Issues" :value="$openMaintenance->count()" accent="rose" icon="wrench" />
    </div>

    <x-facility-availability-grid :facilities="$facilities" />

    <div class="space-y-4">
        @forelse ($bookings as $booking)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <p class="font-bold text-slate-900">{{ $booking->facility?->name }} <span class="font-mono text-xs text-slate-500">({{ $booking->booking_no }})</span></p>
                        <p class="text-xs text-slate-600">Client: <strong>{{ $booking->user?->name }}</strong> ({{ ucwords(str_replace('_', ' ', $booking->booker_type)) }}) &middot; {{ $booking->scheduled_date?->format('M d, Y') }} &middot; {{ $booking->operating_location }}</p>
                        <p class="text-xs text-slate-600">Fee: <strong>PHP {{ number_format((float) $booking->computed_fee, 2) }}</strong> (<x-status-badge :status="$booking->payment_status" />) &middot; Operator: <strong>{{ $booking->jobOrder?->operator?->name ?? 'Unassigned' }}</strong></p>
                    </div>
                    <x-status-badge :status="$booking->status" />
                </div>

                <div class="mt-3 flex flex-wrap gap-3 text-xs">
                    @if ($booking->status === \App\Enums\FacilityBookingStatus::Pending)
                        <form method="POST" action="{{ route('admin.facilities.bookings.decide', $booking) }}" class="flex gap-2">
                            @csrf
                            <input type="hidden" name="decision" value="approved">
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-semibold text-white">Approve Booking</button>
                        </form>
                        <form method="POST" action="{{ route('admin.facilities.bookings.decide', $booking) }}" class="flex gap-2">
                            @csrf
                            <input type="hidden" name="decision" value="rejected">
                            <button type="submit" class="rounded-lg bg-rose-700 px-3 py-1.5 font-semibold text-white">Reject</button>
                        </form>
                    @endif

                    @if ($booking->payment_status !== 'paid')
                        <form method="POST" action="{{ route('admin.facilities.bookings.payments', $booking) }}" class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 p-2">
                            @csrf
                            <input type="number" step="0.01" name="amount" value="{{ $booking->computed_fee }}" required class="w-24 rounded border border-slate-300 bg-white px-2 py-1">
                            <input type="text" name="or_number" required placeholder="OR Number" class="w-24 rounded border border-slate-300 bg-white px-2 py-1">
                            <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required class="rounded border border-slate-300 bg-white px-2 py-1">
                            <button type="submit" class="rounded bg-slate-900 px-2.5 py-1 font-semibold text-white">Record Payment</button>
                        </form>
                    @endif

                    @if (in_array($booking->status, [\App\Enums\FacilityBookingStatus::Approved, \App\Enums\FacilityBookingStatus::Assigned], true))
                        <form method="POST" action="{{ route('admin.facilities.bookings.assign', $booking) }}" class="flex flex-wrap items-center gap-2 rounded-xl bg-sky-50 p-2">
                            @csrf
                            <select name="operator_id" required class="rounded border border-sky-200 bg-white px-2 py-1">
                                <option value="">Assign Machine Operator...</option>
                                @foreach ($operators as $op)
                                    <option value="{{ $op->id }}" @selected($booking->jobOrder?->operator_id === $op->id)>{{ $op->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded bg-sky-700 px-2.5 py-1 font-semibold text-white">Assign Job Order</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No facility bookings recorded yet.</div>
        @endforelse
    </div>

    @if ($openMaintenance->isNotEmpty())
        <div class="mt-8 rounded-2xl border border-rose-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-bold text-rose-900">Open Machinery Maintenance Reports</h2>
            <div class="mt-3 space-y-3 text-xs">
                @foreach ($openMaintenance as $report)
                    <form method="POST" action="{{ route('admin.maintenance.resolve', $report) }}" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-rose-100 bg-rose-50/40 p-3">
                        @csrf
                        <div>
                            <p class="font-bold text-slate-900">{{ $report->facility?->name }} <x-status-badge :status="$report->severity" /></p>
                            <p class="text-slate-600">{{ $report->description }} — reported by {{ $report->operator?->name }}</p>
                        </div>
                        <div class="flex gap-2">
                            <input type="text" name="resolution_notes" required placeholder="Resolution notes..." class="w-48 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-semibold text-white">Mark Resolved</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    @endif
</x-layouts.portal>
