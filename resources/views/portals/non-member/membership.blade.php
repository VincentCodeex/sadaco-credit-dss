<x-layouts.portal title="Apply for SADACO Membership" subtitle="Submit your membership application, upload required documents, and track PMES schedules">
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-900">Submit Membership Application</h2>
        <p class="mt-1 text-xs text-slate-500">Membership Fee: PHP {{ number_format($membershipFee, 2) }} &middot; Initial Share Capital: PHP {{ number_format($initialShareCapital, 2) }} (paid manually at the SADACO office).</p>

        <form method="POST" action="{{ route('non-member.membership.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 text-xs">
            @csrf
            <label><span class="font-semibold text-slate-600">Birth Date</span><input type="date" name="birth_date" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label><span class="font-semibold text-slate-600">Gender</span><select name="gender" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option></select></label>
            <label><span class="font-semibold text-slate-600">Civil Status</span><select name="civil_status" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="Single">Single</option><option value="Married">Married</option><option value="Widowed">Widowed</option></select></label>
            <label><span class="font-semibold text-slate-600">Address</span><input type="text" name="address" required placeholder="Purok / Street" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label><span class="font-semibold text-slate-600">Barangay</span><input type="text" name="barangay" required placeholder="San Agustin, Digos City" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label><span class="font-semibold text-slate-600">Occupation</span><input type="text" name="occupation" required placeholder="Rice Farmer" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label><span class="font-semibold text-slate-600">Land Tenure</span><select name="land_tenure" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="owned">Owned</option><option value="tenant">Tenant</option><option value="leased">Leased</option><option value="shared">Shared</option></select></label>
            <label><span class="font-semibold text-slate-600">Farm Size (Hectares)</span><input type="number" step="0.01" min="0" name="farm_size_ha" value="1.00" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label><span class="font-semibold text-slate-600">Monthly Income (PHP)</span><input type="number" step="0.01" min="0" name="monthly_income" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <div class="sm:col-span-2 lg:col-span-3">
                <span class="font-semibold text-slate-600">Supporting Documents (PDF/JPG/PNG)</span>
                <input type="hidden" name="document_types[]" value="valid_government_id">
                <input type="file" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full text-xs text-slate-600">
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">Submit Membership Application</button>
            </div>
        </form>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">My Applications &amp; Document Upload</h2>
            <div class="mt-4 space-y-3 text-sm">
                @forelse ($applications as $app)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs font-bold">{{ $app->application_no }}</span>
                            <x-status-badge :status="$app->status" />
                        </div>
                        @if ($app->missing_requirements_notes)
                            <p class="mt-2 rounded-lg bg-rose-50 p-2 text-xs text-rose-800">Missing items: {{ $app->missing_requirements_notes }}</p>
                        @endif
                        <form method="POST" action="{{ route('non-member.membership.documents.store', $app) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                            @csrf
                            <select name="document_type" class="rounded border border-slate-300 px-2 py-1">
                                @foreach ($requiredDocuments as $doc)
                                    <option value="{{ $doc }}">{{ ucwords(str_replace('_', ' ', (string) $doc)) }}</option>
                                @endforeach
                            </select>
                            <input type="file" name="document" required accept=".pdf,.jpg,.jpeg,.png" class="text-xs">
                            <button type="submit" class="rounded bg-slate-900 px-3 py-1 font-semibold text-white">Upload Doc</button>
                        </form>
                    </div>
                @empty
                    <p class="text-slate-500">No membership application submitted yet.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Upcoming PMES Schedules</h2>
            <div class="mt-4 space-y-3 text-sm">
                @forelse ($upcomingPmes as $pmes)
                    <div class="rounded-xl border border-slate-200 p-3.5">
                        <p class="font-semibold text-slate-900">{{ $pmes->title }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $pmes->scheduled_at?->format('M d, Y h:i A') }} &middot; {{ $pmes->venue }}</p>
                    </div>
                @empty
                    <p class="text-slate-500">No upcoming PMES seminars scheduled yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.portal>
