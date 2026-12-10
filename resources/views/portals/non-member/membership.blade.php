@php
    $docLabelMap = [
        'valid_government_id' => __('Valid Government ID'),
        'barangay_clearance' => __('Barangay Clearance'),
        'id_photo_2x2' => __('2x2 ID Photo'),
        'signed_subscription_agreement' => __('Signed Subscription Agreement'),
    ];
    $docChecklist = count($requiredDocuments) > 0
        ? $requiredDocuments
        : array_keys($docLabelMap);
@endphp

<x-layouts.portal title="Apply for SADACO Membership" subtitle="Submit your membership application, upload required documents, and track PMES schedules">
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-900">{{ __('Submit Membership Application') }}</h2>
        <p class="mt-1 text-xs text-slate-500">
            Membership Fee: PHP {{ number_format($membershipFee, 2) }} &middot; Initial Share Capital: PHP {{ number_format($initialShareCapital, 2) }} (paid manually at the SADACO office).
        </p>

        <form method="POST" action="{{ route('non-member.membership.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 text-xs">
            @csrf
            <label><span class="font-semibold text-slate-600">{{ __('Birth Date') }}</span><input type="date" name="birth_date" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label><span class="font-semibold text-slate-600">{{ __('Gender') }}</span><select name="gender" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option></select></label>
            <label><span class="font-semibold text-slate-600">{{ __('Civil Status') }}</span><select name="civil_status" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="Single">Single</option><option value="Married">Married</option><option value="Widowed">Widowed</option></select></label>
            <label><span class="font-semibold text-slate-600">{{ __('Address') }}</span><input type="text" name="address" required placeholder="Purok / Street" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label><span class="font-semibold text-slate-600">{{ __('Barangay') }}</span><input type="text" name="barangay" required placeholder="San Agustin, Digos City" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label><span class="font-semibold text-slate-600">{{ __('Occupation') }}</span><input type="text" name="occupation" required placeholder="Rice Farmer" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label><span class="font-semibold text-slate-600">{{ __('Land Tenure') }}</span><select name="land_tenure" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"><option value="owned">Owned</option><option value="tenant">Tenant</option><option value="leased">Leased</option><option value="shared">Shared</option></select></label>
            <label><span class="font-semibold text-slate-600">{{ __('Farm Size (Hectares)') }}</span><input type="number" step="0.01" min="0" name="farm_size_ha" value="1.00" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label><span class="font-semibold text-slate-600">{{ __('Monthly Income (PHP)') }}</span><input type="number" step="0.01" min="0" name="monthly_income" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>

            {{-- Required Supporting Documents Checklist + Styled Upload Button --}}
            <div class="sm:col-span-2 lg:col-span-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                <span class="block text-xs font-semibold text-slate-800">{{ __('Required Supporting Documents') }}</span>
                <p class="mt-0.5 text-[11px] text-slate-500">
                    {{ __('Please attach clear copies (PDF, JPG, or PNG) of the following documents:') }}
                </p>

                <ul class="mt-2.5 flex flex-wrap gap-2">
                    @foreach ($docChecklist as $docKey)
                        @php
                            $docLabel = $docLabelMap[(string) $docKey] ?? ucwords(str_replace('_', ' ', (string) $docKey));
                        @endphp
                        <li class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-white px-2.5 py-1 text-[11px] font-medium text-emerald-900">
                            <svg class="h-3.5 w-3.5 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>{{ $docLabel }}</span>
                        </li>
                    @endforeach
                </ul>

                <input type="hidden" name="document_types[]" value="valid_government_id">
                <div class="mt-3.5 flex flex-wrap items-center gap-3">
                    <label for="membership-initial-docs"
                           class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-[#064e3b] bg-white px-4 py-2 text-xs font-semibold text-[#064e3b] shadow-2xs transition hover:bg-emerald-50">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                        </svg>
                        <span>{{ __('Attach Files') }}</span>
                    </label>
                    <input id="membership-initial-docs"
                           type="file"
                           name="documents[]"
                           multiple
                           accept=".pdf,.jpg,.jpeg,.png"
                           class="sr-only"
                           onchange="const out = document.getElementById('membership-initial-docs-name'); if (this.files.length === 0) { out.textContent = @json(__('No file selected yet')); } else { out.textContent = Array.from(this.files).map(f => f.name).join(', '); }">
                    <span id="membership-initial-docs-name" class="text-xs text-slate-500">{{ __('No file selected yet') }}</span>
                </div>
            </div>

            <div class="sm:col-span-2 lg:col-span-3 pt-1">
                <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                    {{ __('Submit Membership Application') }}
                </button>
            </div>
        </form>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">{{ __('My Applications & Document Upload') }}</h2>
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
                        <form method="POST" action="{{ route('non-member.membership.documents.store', $app) }}" enctype="multipart/form-data" class="mt-3 space-y-2.5 text-xs">
                            @csrf
                            <div class="flex flex-wrap items-end gap-2.5">
                                <label class="block flex-1 min-w-[170px]">
                                    <span class="mb-1 block text-[11px] font-semibold text-slate-600">{{ __('Document Type') }}</span>
                                    <select name="document_type" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                                        @foreach ($docChecklist as $doc)
                                            <option value="{{ $doc }}">{{ $docLabelMap[(string) $doc] ?? ucwords(str_replace('_', ' ', (string) $doc)) }}</option>
                                        @endforeach
                                    </select>
                                </label>

                                <div class="flex items-center gap-2">
                                    <label for="app-doc-file-{{ $app->id }}"
                                           class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[#064e3b] bg-white px-3 py-2 text-xs font-semibold text-[#064e3b] transition hover:bg-emerald-50">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                                        </svg>
                                        <span>{{ __('Attach File') }}</span>
                                    </label>
                                    <input id="app-doc-file-{{ $app->id }}"
                                           type="file"
                                           name="document"
                                           required
                                           accept=".pdf,.jpg,.jpeg,.png"
                                           class="sr-only"
                                           onchange="const label = document.getElementById('app-doc-name-{{ $app->id }}'); label.textContent = this.files[0] ? this.files[0].name : @json(__('No file selected yet'));">

                                    <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-2 font-semibold text-white hover:bg-slate-800">
                                        {{ __('Upload Document') }}
                                    </button>
                                </div>
                            </div>
                            <p id="app-doc-name-{{ $app->id }}" class="text-[11px] text-slate-500">{{ __('No file selected yet') }}</p>
                        </form>
                    </div>
                @empty
                    <p class="text-slate-500">{{ __('No membership application submitted yet.') }}</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">{{ __('Upcoming PMES Schedules') }}</h2>
            <div class="mt-4 space-y-3 text-sm">
                @forelse ($upcomingPmes as $pmes)
                    <div class="rounded-xl border border-slate-200 p-3.5">
                        <p class="font-semibold text-slate-900">{{ $pmes->title }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $pmes->scheduled_at?->format('M d, Y h:i A') }} &middot; {{ $pmes->venue }}</p>
                    </div>
                @empty
                    <p class="text-slate-500">{{ __('No upcoming PMES seminars scheduled yet.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.portal>
