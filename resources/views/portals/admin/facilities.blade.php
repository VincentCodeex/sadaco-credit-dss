<x-layouts.portal title="Facilities & Machine Operators" subtitle="Approve facility bookings, record service fee payments, dispatch operators, and resolve maintenance issues">
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Configured Facilities" :value="$facilities->count()" accent="emerald" icon="tractor" />
        <x-stat-card label="Assigned Job Orders" :value="$jobOrdersCount" accent="sky" icon="clipboard" />
        <x-stat-card label="Open Maintenance Issues" :value="$openMaintenance->count()" accent="rose" icon="wrench" />
    </div>

    <x-facility-availability-grid :facilities="$facilities" />

    <div class="space-y-4">
        @forelse ($bookings as $booking)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3.5">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">{{ $booking->facility?->name }}</h2>
                            <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-600">{{ $booking->booking_no }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600">
                            <strong>Client:</strong> {{ $booking->user?->name }} ({{ ucwords(str_replace('_', ' ', $booking->booker_type)) }}) &middot;
                            <strong>Date:</strong> {{ $booking->scheduled_date?->format('M d, Y') }} &middot;
                            <strong>Location:</strong> {{ $booking->operating_location }}
                        </p>
                        <p class="mt-1 text-xs text-slate-600 tabular-nums">
                            <strong>Service Fee:</strong> &#8369;{{ number_format((float) $booking->computed_fee, 2) }} (<x-status-badge :status="$booking->payment_status" />) &middot;
                            <strong>Assigned Operator:</strong> {{ $booking->jobOrder?->operator?->name ?? 'Not assigned yet' }}
                        </p>
                    </div>
                    <x-status-badge :status="$booking->status" />
                </div>

                <div class="mt-4 grid gap-3 lg:grid-cols-2 text-xs">
                    @if ($booking->status === \App\Enums\FacilityBookingStatus::Pending)
                        <div class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200/80 bg-white/75 p-3.5 lg:col-span-2">
                            <span class="mr-auto font-bold uppercase tracking-wider text-[#064e3b]">Step 1: Approve or Reject Booking</span>
                            <form method="POST" action="{{ route('admin.facilities.bookings.decide', $booking) }}">
                                @csrf
                                <input type="hidden" name="decision" value="approved">
                                <button type="submit" class="rounded-lg bg-[#064e3b] px-4 py-2 font-semibold text-white hover:bg-[#065f46]">Approve Booking</button>
                            </form>
                            <form method="POST" action="{{ route('admin.facilities.bookings.decide', $booking) }}">
                                @csrf
                                <input type="hidden" name="decision" value="rejected">
                                <button type="submit" class="rounded-lg bg-rose-700 px-4 py-2 font-semibold text-white hover:bg-rose-800">Reject Booking</button>
                            </form>
                        </div>
                    @endif

                    @if ($booking->payment_status !== 'paid')
                        <form method="POST" action="{{ route('admin.facilities.bookings.payments', $booking) }}" class="rounded-xl border border-slate-200/80 bg-white/75 p-3.5">
                            @csrf
                            <p class="font-bold uppercase tracking-wider text-[#064e3b]">Record Manual Fee Payment</p>
                            <div class="mt-2.5 grid items-end gap-2.5 sm:grid-cols-3">
                                <label class="block">
                                    <span class="mb-1 block font-semibold text-slate-700">Amount Paid (&#8369;)</span>
                                    <input type="number" step="0.01" name="amount" value="{{ $booking->computed_fee }}" required class="enigma-input py-1.5 text-xs">
                                </label>
                                <label class="block">
                                    <span class="mb-1 block font-semibold text-slate-700">Official Receipt (OR No.)</span>
                                    <input type="text" name="or_number" required placeholder="e.g., OR-2026-045" class="enigma-input py-1.5 text-xs">
                                </label>
                                <label class="block">
                                    <span class="mb-1 block font-semibold text-slate-700">Payment Date</span>
                                    <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required class="enigma-input py-1.5 text-xs">
                                </label>
                            </div>
                            <button type="submit" class="mt-3 rounded-lg bg-slate-900 px-3.5 py-2 font-semibold text-white hover:bg-slate-800">Save Payment Receipt</button>
                        </form>
                    @endif

                    @if (in_array($booking->status, [\App\Enums\FacilityBookingStatus::Approved, \App\Enums\FacilityBookingStatus::Assigned], true))
                        <form method="POST" action="{{ route('admin.facilities.bookings.assign', $booking) }}" class="rounded-xl border border-sky-200/80 bg-sky-50/50 p-3.5">
                            @csrf
                            <p class="font-bold uppercase tracking-wider text-sky-900">Dispatch Machine Operator</p>
                            <div class="mt-2.5 flex flex-wrap items-end gap-2.5">
                                <label class="min-w-[180px] flex-1">
                                    <span class="mb-1 block font-semibold text-slate-700">Select Operator</span>
                                    <select name="operator_id" required class="enigma-input py-1.5 text-xs">
                                        <option value="">Choose a Machine Operator...</option>
                                        @foreach ($operators as $op)
                                            <option value="{{ $op->id }}" @selected($booking->jobOrder?->operator_id === $op->id)>{{ $op->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <button type="submit" class="rounded-lg bg-sky-700 px-4 py-2 font-semibold text-white hover:bg-sky-800">Assign Job Order</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No facility bookings recorded yet.</div>
        @endforelse
    </div>

    @if ($openMaintenance->isNotEmpty())
        <div class="mt-8 rounded-2xl border border-rose-200 bg-white p-5 sm:p-6 shadow-xs">
            <h2 class="text-base font-bold text-rose-900">Open Machinery Maintenance Reports</h2>
            <div class="mt-3 space-y-3 text-xs">
                @foreach ($openMaintenance as $report)
                    <form method="POST" action="{{ route('admin.maintenance.resolve', $report) }}" class="flex flex-wrap items-end justify-between gap-3 rounded-xl border border-rose-100 bg-rose-50/50 p-4">
                        @csrf
                        <div class="min-w-[200px] flex-1">
                            <p class="font-bold text-slate-900">{{ $report->facility?->name }} <x-status-badge :status="$report->severity" /></p>
                            <p class="mt-0.5 text-slate-600">{{ $report->description }} &mdash; reported by {{ $report->operator?->name }}</p>
                        </div>
                        <div class="flex flex-wrap items-end gap-2">
                            <label class="block">
                                <span class="mb-1 block font-semibold text-slate-700">Repair / Resolution Notes</span>
                                <input type="text" name="resolution_notes" required placeholder="What was repaired?" class="enigma-input w-56 py-1.5 text-xs">
                            </label>
                            <button type="submit" class="rounded-lg bg-[#064e3b] px-4 py-2 font-semibold text-white hover:bg-[#065f46]">Mark Resolved</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    @endif
</x-layouts.portal>
