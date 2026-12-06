<x-layouts.portal title="Non-Member Dashboard" subtitle="Book Pre- & Post-Harvest facilities and track your SADACO membership application">
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Account Status" :value="$user->account_status->label()" accent="emerald" />
        <x-stat-card label="Available Facilities" :value="$facilities->where('status', 'available')->count()" subtext="Tiller, Bao-bao, Thresher, Rice Mill, Sun-Drying Floor" accent="sky" />
        <x-stat-card label="Membership Application" :value="$latestMembershipApp ? ucwords(str_replace('_', ' ', $latestMembershipApp->status->value)) : 'Not Applied Yet'" accent="amber" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Pre- &amp; Post-Harvest Facility Rates</h2>
                <a href="{{ route('non-member.facilities') }}" class="text-xs font-semibold text-emerald-700 hover:underline">View Bookings</a>
            </div>
            <div class="mt-4 divide-y divide-slate-100 text-sm">
                @foreach ($facilities as $facility)
                    <div class="flex items-center justify-between py-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $facility->name }}</p>
                            <p class="text-xs text-slate-500">per {{ $facility->unit_type }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-emerald-700">PHP {{ number_format((float) $facility->non_member_rate, 2) }}</p>
                            <x-status-badge :status="$facility->status" />
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Recent Facility Bookings</h2>
                <a href="{{ route('non-member.membership') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Apply for Membership</a>
            </div>
            <div class="mt-4 space-y-3 text-sm">
                @forelse ($bookings as $booking)
                    <div class="flex items-center justify-between rounded-xl border border-slate-200 p-3.5">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $booking->facility?->name }}</p>
                            <p class="text-xs text-slate-500">{{ $booking->scheduled_date?->format('M d, Y') }} &middot; PHP {{ number_format((float) $booking->computed_fee, 2) }}</p>
                        </div>
                        <x-status-badge :status="$booking->status" />
                    </div>
                @empty
                    <p class="text-slate-500">You have not booked any facility yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.portal>
