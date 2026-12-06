<x-layouts.portal title="Profile & Notifications" subtitle="Manage personal profile information and review SADACO in-app notifications">
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Personal &amp; Farm Profile</h2>
            <form method="POST" action="{{ route('member.profile.update') }}" class="mt-4 space-y-3 text-xs">
                @csrf
                @method('PATCH')
                <div class="grid gap-3 sm:grid-cols-2">
                    <label>
                        <span class="font-semibold text-slate-600">Mobile Phone</span>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                    <label>
                        <span class="font-semibold text-slate-600">Barangay</span>
                        <input type="text" name="barangay" value="{{ old('barangay', $profile?->barangay) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                    <label class="sm:col-span-2">
                        <span class="font-semibold text-slate-600">Address</span>
                        <input type="text" name="address" value="{{ old('address', $profile?->address) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                    <label>
                        <span class="font-semibold text-slate-600">Occupation</span>
                        <input type="text" name="occupation" value="{{ old('occupation', $profile?->occupation) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                    <label>
                        <span class="font-semibold text-slate-600">Land Tenure</span>
                        <select name="land_tenure" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                            @foreach (['owned' => 'Owned', 'tenant' => 'Tenant', 'leased' => 'Leased', 'shared' => 'Shared'] as $val => $lbl)
                                <option value="{{ $val }}" @selected(($profile?->land_tenure ?? '') === $val)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span class="font-semibold text-slate-600">Farm Size (ha)</span>
                        <input type="number" step="0.01" name="farm_size_ha" value="{{ old('farm_size_ha', $profile?->farm_size_ha ?? 0) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                    <label>
                        <span class="font-semibold text-slate-600">Monthly Income (PHP)</span>
                        <input type="number" step="0.01" name="monthly_income" value="{{ old('monthly_income', $profile?->monthly_income ?? 0) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                </div>
                <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 font-semibold text-white hover:bg-emerald-800">Save Profile</button>
            </form>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Notifications</h2>
                <form method="POST" action="{{ route('member.notifications.read') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-emerald-700 hover:underline">Mark All Read</button>
                </form>
            </div>
            <div class="mt-4 space-y-3 text-sm">
                @forelse ($notifications as $notification)
                    <div class="rounded-xl border {{ $notification->read_at ? 'border-slate-200 bg-white' : 'border-emerald-200 bg-emerald-50/40' }} p-3.5">
                        <p class="font-semibold text-slate-900">{{ $notification->data['title'] ?? 'Cooperative Update' }}</p>
                        <p class="mt-0.5 text-xs text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $notification->created_at?->diffForHumans() }}</p>
                    </div>
                @empty
                    <p class="text-slate-500">No notifications yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.portal>
