@php
    $docDefinitions = [
        'valid_government_id' => [
            'title' => __('Valid Government ID'),
            'helper' => 'National ID (PhilSys), Voter’s ID, Senior Citizen ID, or Driver’s License',
        ],
        'barangay_clearance' => [
            'title' => __('Barangay Clearance'),
            'helper' => 'Clearance issued by your Barangay Hall in Davao del Sur',
        ],
        'id_photo_2x2' => [
            'title' => __('2x2 ID Photo'),
            'helper' => 'Clear, recent 2×2 photo with plain background',
        ],
        'signed_subscription_agreement' => [
            'title' => __('Signed Subscription Agreement'),
            'helper' => 'Signed SADACO Share Capital Subscription Agreement form',
        ],
    ];

    $docChecklist = count($requiredDocuments) > 0
        ? $requiredDocuments
        : array_keys($docDefinitions);

    $activeApp = $applications->first(
        fn ($a) => ! in_array($a->status, [
            \App\Enums\MembershipApplicationStatus::Rejected,
            \App\Enums\MembershipApplicationStatus::AppealDenied,
        ], true)
    );

    // Determine exact progress tracker step (1..4)
    $currentStep = 1;
    $nextActionMessage = 'Fill out your personal and farm details below, attach your 4 required documents, and press Submit Membership Application.';

    if ($activeApp) {
        $uploadedTypes = $activeApp->documents->pluck('document_type')->unique()->all();
        $missingCount = count(array_diff($docChecklist, $uploadedTypes));
        $statusVal = $activeApp->status->value;

        if ($statusVal === 'approved') {
            $currentStep = 5;
            $nextActionMessage = 'Congratulations! Your SADACO Regular Membership is approved.';
        } elseif ($statusVal === 'payment_verified' || $statusVal === 'pmes_completed') {
            $currentStep = 4;
            $nextActionMessage = $statusVal === 'payment_verified'
                ? 'Your office payment has been verified! SADACO staff will finalize your upgrade to Member shortly.'
                : 'You finished your PMES seminar! Please visit the SADACO office (Purok 5, San Agustin) to pay your Membership Fee and Initial Share Capital.';
        } elseif ($statusVal === 'pmes_scheduled') {
            $currentStep = 3;
            $nextActionMessage = 'You are scheduled for a PMES seminar. Check the Upcoming PMES Schedules box below for your date and venue.';
        } elseif ($missingCount > 0 || $statusVal === 'incomplete') {
            $currentStep = 2;
            $nextActionMessage = 'Please upload the remaining required documents in the boxes below so SADACO staff can schedule your PMES seminar.';
        } else {
            $currentStep = 3;
            $nextActionMessage = 'All required documents are uploaded! Please wait for SADACO staff to review them and assign your PMES seminar schedule.';
        }
    }

    $steps = [
        1 => ['label' => 'Step 1', 'title' => 'Fill Out Details', 'desc' => 'Personal & farm info'],
        2 => ['label' => 'Step 2', 'title' => 'Upload Documents', 'desc' => '4 required papers'],
        3 => ['label' => 'Step 3', 'title' => 'Attend PMES', 'desc' => 'Cooperative seminar'],
        4 => ['label' => 'Step 4', 'title' => 'Pay at Office', 'desc' => 'Fee & share capital'],
    ];
@endphp

<x-layouts.portal title="Apply for SADACO Membership" subtitle="Follow the 4 easy steps below to become an official SADACO cooperative member">
    {{-- Visual 4-Step Progress Tracker --}}
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-bold text-slate-900">Your Membership Progress</h2>
            @if ($activeApp)
                <div class="flex items-center gap-2">
                    <span class="font-mono text-xs font-semibold text-slate-500">{{ $activeApp->application_no }}</span>
                    <x-status-badge :status="$activeApp->status" />
                </div>
            @endif
        </div>

        <ol class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($steps as $num => $step)
                @php
                    $isDone = $currentStep > $num;
                    $isCurrent = $currentStep === $num;
                    $boxClass = $isDone
                        ? 'border-emerald-300 bg-emerald-50/70'
                        : ($isCurrent ? 'border-[#064e3b] bg-white ring-2 ring-[#064e3b]/15' : 'border-slate-200 bg-slate-50/60');
                    $circleClass = $isDone
                        ? 'bg-[#064e3b] text-white'
                        : ($isCurrent ? 'bg-amber-400 text-emerald-950' : 'bg-slate-200 text-slate-600');
                @endphp
                <li class="flex items-start gap-3 rounded-xl border p-4 {{ $boxClass }}">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold {{ $circleClass }}">
                        @if ($isDone)
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                        @else
                            {{ $num }}
                        @endif
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider {{ $isCurrent ? 'text-[#064e3b]' : 'text-slate-500' }}">
                            {{ $step['label'] }} @if ($isCurrent) &middot; Current @elseif ($isDone) &middot; Done @endif
                        </p>
                        <p class="mt-0.5 text-sm font-bold text-slate-900">{{ $step['title'] }}</p>
                        <p class="text-xs text-slate-600">{{ $step['desc'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        {{-- Friendly Plain-Language Next-Step Guide --}}
        <div class="mt-4 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3.5 text-sm text-emerald-950">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#064e3b]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
            </svg>
            <div>
                <p class="font-bold text-[#064e3b]">What to do next:</p>
                <p class="mt-0.5 text-sm leading-relaxed">{{ $nextActionMessage }}</p>
            </div>
        </div>
    </div>

    {{-- Only show New Application Form when user does NOT already have an active application --}}
    @if (! $activeApp)
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-lg font-bold text-slate-900">{{ __('Submit Membership Application') }}</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Office Fees (paid manually at the SADACO Office during Step 4):
                    <strong class="text-slate-900">Membership Fee: &#8369;{{ number_format($membershipFee, 2) }}</strong> &middot;
                    <strong class="text-slate-900">Initial Share Capital: &#8369;{{ number_format($initialShareCapital, 2) }}</strong>
                </p>
            </div>

            <form method="POST" action="{{ route('non-member.membership.store') }}" enctype="multipart/form-data" class="mt-5 space-y-6">
                @csrf

                {{-- Part 1: Personal & Farm Details --}}
                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wider text-[#064e3b]">Part 1: Fill Out Your Personal &amp; Farm Details</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Please enter accurate information matching your Valid Government ID.</p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 text-sm">
                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Birth Date') }}</span>
                            <input type="date" name="birth_date" value="{{ old('birth_date') }}" required class="enigma-input">
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Gender') }}</span>
                            <select name="gender" required class="enigma-input">
                                <option value="Male" @selected(old('gender') === 'Male')>Male</option>
                                <option value="Female" @selected(old('gender') === 'Female')>Female</option>
                                <option value="Other" @selected(old('gender') === 'Other')>Other</option>
                            </select>
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Civil Status') }}</span>
                            <select name="civil_status" required class="enigma-input">
                                <option value="Single" @selected(old('civil_status') === 'Single')>Single</option>
                                <option value="Married" @selected(old('civil_status') === 'Married')>Married</option>
                                <option value="Widowed" @selected(old('civil_status') === 'Widowed')>Widowed</option>
                            </select>
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Address') }} (Purok / Street)</span>
                            <input type="text" name="address" value="{{ old('address') }}" required placeholder="e.g., Purok 5" class="enigma-input">
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Barangay') }} &amp; City</span>
                            <input type="text" name="barangay" value="{{ old('barangay') }}" required placeholder="e.g., San Agustin, Digos City" class="enigma-input">
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Occupation') }}</span>
                            <input type="text" name="occupation" value="{{ old('occupation') }}" required placeholder="e.g., Rice Farmer" class="enigma-input">
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Land Tenure') }}</span>
                            <select name="land_tenure" required class="enigma-input">
                                <option value="owned" @selected(old('land_tenure') === 'owned')>Land Owner (Owned)</option>
                                <option value="tenant" @selected(old('land_tenure') === 'tenant')>Tenant</option>
                                <option value="leased" @selected(old('land_tenure') === 'leased')>Leased</option>
                                <option value="shared" @selected(old('land_tenure') === 'shared')>Farm Maintainer / Shared</option>
                            </select>
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Farm Size (Hectares)') }}</span>
                            <input type="number" step="0.01" min="0" name="farm_size_ha" value="{{ old('farm_size_ha', '1.00') }}" required class="enigma-input">
                        </label>

                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Monthly Income (PHP)') }}</span>
                            <input type="number" step="0.01" min="0" name="monthly_income" value="{{ old('monthly_income') }}" required placeholder="e.g., 15000" class="enigma-input">
                        </label>
                    </div>
                </div>

                {{-- Part 2: Individual Clearly Labeled Upload Boxes for Each Required Document --}}
                <div class="border-t border-slate-100 pt-5">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-[#064e3b]">Part 2: {{ __('Required Supporting Documents') }}</h3>
                    <p class="mt-0.5 text-sm text-slate-600">
                        Upload a clear photo or PDF copy in each box below. If you do not have a document ready today, you can still submit now and upload it later.
                    </p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach ($docChecklist as $docKey)
                            @php
                                $keyStr = (string) $docKey;
                                $info = $docDefinitions[$keyStr] ?? [
                                    'title' => ucwords(str_replace('_', ' ', $keyStr)),
                                    'helper' => 'Upload a clear PDF, JPG, or PNG copy',
                                ];
                                $inputId = 'initial-doc-'.$keyStr;
                                $nameId = 'initial-doc-name-'.$keyStr;
                            @endphp
                            <div class="flex flex-col justify-between rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                <div>
                                    <p class="text-sm font-bold text-slate-900">{{ $loop->iteration }}. {{ $info['title'] }}</p>
                                    <p class="mt-0.5 text-xs text-slate-600">{{ $info['helper'] }}</p>
                                </div>

                                <div class="mt-3.5 flex flex-wrap items-center gap-3">
                                    <label for="{{ $inputId }}"
                                           class="inline-flex cursor-pointer items-center gap-2 rounded-lg border-2 border-[#064e3b] bg-white px-4 py-2 text-xs font-bold text-[#064e3b] shadow-2xs transition hover:bg-emerald-50">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                                        </svg>
                                        <span>{{ __('Attach File') }}</span>
                                    </label>
                                    <input id="{{ $inputId }}"
                                           type="file"
                                           name="document_files[{{ $keyStr }}]"
                                           accept=".pdf,.jpg,.jpeg,.png"
                                           class="sr-only"
                                           data-file-target="{{ $nameId }}"
                                           data-empty-label="{{ __('No file selected yet') }}">
                                    <span id="{{ $nameId }}" class="min-w-0 flex-1 truncate text-xs text-slate-500">{{ __('No file selected yet') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="enigma-btn-primary px-6 py-3 text-base">
                        {{ __('Submit Membership Application') }}
                    </button>
                </div>
            </form>
        </div>
    @else
        {{-- Active Application Document Checklist & Individual Upload Boxes --}}
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ __('My Applications & Document Upload') }}</h2>
                    <p class="mt-0.5 text-sm text-slate-600">
                        Your application <strong class="font-mono text-slate-900">{{ $activeApp->application_no }}</strong> is already submitted. Duplicate applications are disabled to keep your record clean.
                    </p>
                </div>
                <x-status-badge :status="$activeApp->status" />
            </div>

            @if ($activeApp->missing_requirements_notes)
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
                    <p class="font-bold">Message from SADACO Staff (Missing Items):</p>
                    <p class="mt-1">{{ $activeApp->missing_requirements_notes }}</p>
                </div>
            @endif

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                @php
                    $docsByType = $activeApp->documents->groupBy('document_type');
                @endphp
                @foreach ($docChecklist as $docKey)
                    @php
                        $keyStr = (string) $docKey;
                        $info = $docDefinitions[$keyStr] ?? [
                            'title' => ucwords(str_replace('_', ' ', $keyStr)),
                            'helper' => 'Clear PDF, JPG, or PNG copy',
                        ];
                        $uploadedDoc = $docsByType->get($keyStr)?->last();
                        $fileInputId = 'upload-existing-'.$activeApp->id.'-'.$keyStr;
                        $fileNameId = 'upload-existing-name-'.$activeApp->id.'-'.$keyStr;
                    @endphp
                    <div class="rounded-xl border p-4 {{ $uploadedDoc ? 'border-emerald-200 bg-emerald-50/40' : 'border-amber-200 bg-amber-50/40' }}">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ $loop->iteration }}. {{ $info['title'] }}</p>
                                <p class="mt-0.5 text-xs text-slate-600">{{ $info['helper'] }}</p>
                            </div>
                            @if ($uploadedDoc)
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-[#064e3b]">
                                    {{ $uploadedDoc->verification_status === 'verified' ? 'Verified' : 'Uploaded' }}
                                </span>
                            @else
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-900">
                                    Not Uploaded Yet
                                </span>
                            @endif
                        </div>

                        @if ($uploadedDoc)
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-3 py-2 text-xs border border-emerald-100">
                                <span class="truncate font-medium text-slate-700">{{ $uploadedDoc->original_name }}</span>
                                <a href="{{ route('files.membership-document', $uploadedDoc) }}" target="_blank"
                                   class="shrink-0 font-semibold text-[#064e3b] hover:underline">
                                    View File
                                </a>
                            </div>
                        @endif

                        @if ($activeApp->status !== \App\Enums\MembershipApplicationStatus::Approved)
                            <form method="POST" action="{{ route('non-member.membership.documents.store', $activeApp) }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                                @csrf
                                <input type="hidden" name="document_type" value="{{ $keyStr }}">
                                <div class="flex flex-wrap items-center gap-2">
                                    <label for="{{ $fileInputId }}"
                                           class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[#064e3b] bg-white px-3 py-2 text-xs font-semibold text-[#064e3b] hover:bg-emerald-50">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                                        </svg>
                                        <span>{{ $uploadedDoc ? 'Replace File' : __('Attach File') }}</span>
                                    </label>
                                    <input id="{{ $fileInputId }}"
                                           type="file"
                                           name="document"
                                           required
                                           accept=".pdf,.jpg,.jpeg,.png"
                                           class="sr-only"
                                           data-file-target="{{ $fileNameId }}"
                                           data-empty-label="{{ __('No file selected yet') }}">
                                    <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                                        {{ __('Upload Document') }}
                                    </button>
                                </div>
                                <p id="{{ $fileNameId }}" class="truncate text-xs text-slate-500">{{ __('No file selected yet') }}</p>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Upcoming PMES Schedules --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-900">{{ __('Upcoming PMES Schedules') }}</h2>
        <p class="mt-0.5 text-xs text-slate-500">Pre-Membership Education Seminar dates hosted at SADACO</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 text-sm">
            @forelse ($upcomingPmes as $pmes)
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <p class="font-bold text-slate-900">{{ $pmes->title }}</p>
                    <p class="mt-1 text-xs font-medium text-[#064e3b]">{{ $pmes->scheduled_at?->format('M d, Y · h:i A') }}</p>
                    <p class="mt-0.5 text-xs text-slate-600">Venue: {{ $pmes->venue }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500 sm:col-span-2 lg:col-span-3">{{ __('No upcoming PMES seminars scheduled yet.') }}</p>
            @endforelse
        </div>
    </div>
</x-layouts.portal>
