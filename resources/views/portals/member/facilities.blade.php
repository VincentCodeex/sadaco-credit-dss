<x-layouts.portal title="Pre- & Post-Harvest Facilities" subtitle="Book Tiller, Bao-bao, Thresher, Rice Mill, or Traditional Sun-Drying Floor at Member rates">
    <x-facility-availability-grid :facilities="$facilities" />

    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-900">{{ __('Book a Facility') }}</h2>
        <form method="POST" action="{{ route('member.facilities.bookings.store') }}" class="mt-4 grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-5 text-sm">
            @csrf
            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Select Facility / Equipment') }}</span>
                <select name="facility_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800">
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}">
                            {{ $facility->name }} — PHP {{ number_format((float) $facility->member_rate, 2) }} / {{ $facility->unit_type }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Preferred Schedule Date') }}</span>
                <input type="date" name="scheduled_date" min="{{ now()->toDateString() }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800">
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Farm / Operating Location') }}</span>
                <input type="text" name="operating_location" required placeholder="e.g., Purok 5, San Agustin" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800">
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Estimated Quantity (Trips / Sacks / Hectares)') }}</span>
                <input type="number" step="0.1" min="0.1" name="estimated_quantity" value="1" required placeholder="1" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800">
            </label>

            <div>
                <button type="submit" class="w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-800">
                    {{ __('Submit Booking') }}
                </button>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-slate-900">{{ __('My Facility Bookings') }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">{{ __('Booking No.') }}</th>
                        <th class="px-5 py-3">{{ __('Facility') }}</th>
                        <th class="px-5 py-3">{{ __('Schedule') }}</th>
                        <th class="px-5 py-3">{{ __('Location') }}</th>
                        <th class="px-5 py-3">{{ __('Fee / Payment') }}</th>
                        <th class="px-5 py-3">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($bookings as $booking)
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs">{{ $booking->booking_no }}</td>
                            <td class="px-5 py-3 font-medium">{{ $booking->facility?->name }}</td>
                            <td class="px-5 py-3 text-xs">{{ $booking->scheduled_date?->format('M d, Y') }}</td>
                            <td class="px-5 py-3 text-xs">{{ $booking->operating_location }}</td>
                            <td class="px-5 py-3 text-xs">PHP {{ number_format((float) $booking->computed_fee, 2) }} (<x-status-badge :status="$booking->payment_status" />)</td>
                            <td class="px-5 py-3"><x-status-badge :status="$booking->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">{{ __('No facility bookings recorded yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.portal>
