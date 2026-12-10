<x-layouts.portal title="Membership & PMES" subtitle="Review applicant documents, schedule PMES seminars, verify office payments, and approve new Regular Members">
    {{-- Create PMES Seminar Schedule (Clear Visible Labels Above Every Input) --}}
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-900">Schedule a New PMES Seminar</h2>
        <p class="mt-0.5 text-xs text-slate-500">Create a Pre-Membership Education Seminar batch so you can assign applicants to it below.</p>

        <form method="POST" action="{{ route('admin.pmes.store') }}" class="mt-4 grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            @csrf
            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-slate-700">Seminar Title</span>
                <input type="text" name="title" required placeholder="e.g., PMES Batch 1" class="enigma-input py-2 text-xs">
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-slate-700">Date &amp; Time</span>
                <input type="datetime-local" name="scheduled_at" required class="enigma-input py-2 text-xs">
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-slate-700">Venue / Location</span>
                <input type="text" name="venue" required placeholder="e.g., SADACO Hall, Purok 5" class="enigma-input py-2 text-xs">
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-slate-700">Facilitator (Optional)</span>
                <input type="text" name="facilitator" placeholder="Speaker / Officer name" class="enigma-input py-2 text-xs">
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-slate-700">Maximum Seats</span>
                <input type="number" name="max_slots" value="30" min="1" required class="enigma-input py-2 text-xs">
            </label>

            <div>
                <button type="submit" class="enigma-btn-primary w-full py-2.5 text-xs">Create PMES Schedule</button>
            </div>
        </form>
    </div>

    {{-- Applicant Approval Cards Organized into Clear Numbered Steps --}}
    <div class="space-y-5">
        @forelse ($applications as $app)
            @php
                $attendedPmes = $app->pmesAttendances->contains(fn ($att) => $att->attendance_status === 'present');
                $paymentVerified = $app->payment_verified_at !== null;
            @endphp
            <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
                {{-- Applicant Header --}}
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold text-slate-900">{{ $app->user?->name }}</h3>
                            <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-600">{{ $app->application_no }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600">
                            <strong>Address:</strong> {{ $app->address }}, {{ $app->barangay }} &middot;
                            <strong>Occupation:</strong> {{ $app->occupation }} &middot;
                            <strong>Farm:</strong> {{ ucfirst((string) $app->land_tenure) }} ({{ $app->farm_size_ha }} ha) &middot;
                            <strong>Monthly Income:</strong> &#8369;{{ number_format((float) $app->monthly_income, 2) }}
                        </p>
                    </div>
                    <x-status-badge :status="$app->status" />
                </div>

                {{-- Step 1: View & Inspect Uploaded Documents --}}
                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#064e3b]">
                            Step 1: Inspect Uploaded Documents ({{ $app->documents->count() }} attached)
                        </p>
                    </div>

                    <div class="mt-3 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                        @forelse ($app->documents as $doc)
                            <div class="flex flex-col justify-between rounded-lg border border-slate-200 bg-white p-3 text-xs">
                                <div>
                                    <p class="font-bold text-slate-900">{{ ucwords(str_replace('_', ' ', $doc->document_type)) }}</p>
                                    <p class="mt-0.5 truncate text-[11px] text-slate-500">{{ $doc->original_name }}</p>
                                    <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $doc->verification_status === 'verified' ? 'bg-emerald-100 text-[#064e3b]' : 'bg-amber-100 text-amber-900' }}">
                                        {{ ucfirst($doc->verification_status) }}
                                    </span>
                                </div>
                                <a href="{{ route('files.membership-document', $doc) }}" target="_blank"
                                   class="mt-2.5 inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#064e3b] bg-emerald-50/70 px-3 py-1.5 text-xs font-semibold text-[#064e3b] hover:bg-emerald-100">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    View Document
                                </a>
                            </div>
                        @empty
                            <p class="text-xs text-amber-800 sm:col-span-2 lg:col-span-4">No supporting documents have been uploaded by this applicant yet.</p>
                        @endforelse
                    </div>

                    @if ($app->status !== \App\Enums\MembershipApplicationStatus::Approved)
                        <form method="POST" action="{{ route('admin.membership.incomplete', $app) }}" class="mt-3.5 flex flex-wrap items-end gap-2.5 border-t border-slate-200/80 pt-3">
                            @csrf
                            <label class="block min-w-[220px] flex-1">
                                <span class="mb-1 block text-xs font-semibold text-slate-700">If documents are missing or blurry, tell the applicant what to re-upload:</span>
                                <input type="text" name="missing_requirements_notes" required placeholder="e.g., Please upload a clearer Barangay Clearance and 2x2 photo"
                                       class="enigma-input py-2 text-xs">
                            </label>
                            <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700">
                                Notify Applicant of Missing Items
                            </button>
                        </form>
                    @endif
                </div>

                @if ($app->status !== \App\Enums\MembershipApplicationStatus::Approved)
                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        {{-- Step 2: PMES Scheduling & Attendance --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-wider text-[#064e3b]">Step 2: PMES Seminar &amp; Attendance</p>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $attendedPmes ? 'bg-emerald-100 text-[#064e3b]' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $attendedPmes ? 'Completed' : 'Pending' }}
                                </span>
                            </div>

                            <form method="POST" action="{{ route('admin.membership.assign-pmes', $app) }}" class="mt-3 flex flex-wrap items-end gap-2">
                                @csrf
                                <label class="block min-w-[180px] flex-1">
                                    <span class="mb-1 block text-xs font-semibold text-slate-700">Assign to PMES Batch</span>
                                    <select name="pmes_schedule_id" required class="enigma-input py-2 text-xs">
                                        <option value="">Select a PMES Schedule...</option>
                                        @foreach ($pmesSchedules as $sched)
                                            <option value="{{ $sched->id }}">{{ $sched->title }} ({{ $sched->scheduled_at?->format('M d, Y') }})</option>
                                        @endforeach
                                    </select>
                                </label>
                                <button type="submit" class="rounded-lg bg-sky-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-sky-800">
                                    Assign PMES
                                </button>
                            </form>

                            @foreach ($app->pmesAttendances as $attendance)
                                <form method="POST" action="{{ route('admin.pmes.attendance', $attendance) }}" class="mt-3 flex flex-wrap items-end gap-2 rounded-lg border border-slate-200 bg-white p-3 text-xs">
                                    @csrf
                                    <div class="min-w-[140px] flex-1">
                                        <span class="block text-[11px] font-semibold text-slate-500">Assigned Seminar</span>
                                        <p class="font-bold text-slate-900">{{ $attendance->schedule?->title }}</p>
                                    </div>
                                    <label class="block">
                                        <span class="mb-1 block text-[11px] font-semibold text-slate-700">Attendance Status</span>
                                        <select name="attendance_status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                            <option value="present" @selected($attendance->attendance_status === 'present')>Present (Completed)</option>
                                            <option value="absent" @selected($attendance->attendance_status === 'absent')>Absent</option>
                                        </select>
                                    </label>
                                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 font-semibold text-white hover:bg-slate-800">
                                        Save Attendance
                                    </button>
                                </form>
                            @endforeach
                        </div>

                        {{-- Step 3: Verify Office Payments (Clearly Labeled Membership Fee, Share Capital & OR Number) --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-wider text-[#064e3b]">Step 3: Verify Office Payments</p>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $paymentVerified ? 'bg-emerald-100 text-[#064e3b]' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $paymentVerified ? 'Verified' : 'Pending' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Enter the cash amounts received at the SADACO cashier and the Official Receipt number.</p>

                            <form method="POST" action="{{ route('admin.membership.verify-payment', $app) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                                @csrf
                                <label class="block">
                                    <span class="mb-1 block text-xs font-semibold text-slate-700">Membership Fee (&#8369;)</span>
                                    <input type="number" step="0.01" name="membership_fee_paid" value="{{ (float) $app->membership_fee_paid ?: 200 }}" required class="enigma-input py-2 text-xs">
                                </label>

                                <label class="block">
                                    <span class="mb-1 block text-xs font-semibold text-slate-700">Initial Share Capital (&#8369;)</span>
                                    <input type="number" step="0.01" name="initial_share_capital_paid" value="{{ (float) $app->initial_share_capital_paid ?: 1000 }}" required class="enigma-input py-2 text-xs">
                                </label>

                                <label class="block">
                                    <span class="mb-1 block text-xs font-semibold text-slate-700">Official Receipt (OR No.)</span>
                                    <input type="text" name="or_number" value="{{ $app->or_number }}" required placeholder="e.g., OR-2026-001" class="enigma-input py-2 text-xs">
                                </label>

                                <div class="sm:col-span-3">
                                    <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                                        Save &amp; Verify Office Payment
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Step 4: Final Approval --}}
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4">
                        <div class="text-xs text-emerald-950">
                            <p class="font-bold uppercase tracking-wider text-[#064e3b]">Step 4: Final Approval</p>
                            <p class="mt-0.5">
                                Checklist:
                                <strong>PMES {{ $attendedPmes ? 'Completed' : 'Not yet recorded' }}</strong> &middot;
                                <strong>Office Payment {{ $paymentVerified ? 'Verified (OR# '.$app->or_number.')' : 'Not yet verified' }}</strong>
                            </p>
                        </div>
                        <form method="POST" action="{{ route('admin.membership.approve', $app) }}">
                            @csrf
                            <button type="submit" class="enigma-btn-primary px-5 py-2.5 text-xs">
                                Approve &amp; Upgrade Account to Member
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                No membership applications submitted yet.
            </div>
        @endforelse
    </div>
</x-layouts.portal>
