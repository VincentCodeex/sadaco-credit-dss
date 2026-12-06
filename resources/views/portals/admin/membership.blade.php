<x-layouts.portal title="Membership Applications & PMES" subtitle="Check requirements, schedule PMES & record attendance, verify fees/share capital, and upgrade to Member">
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <h2 class="text-sm font-bold text-slate-900">Create PMES Schedule</h2>
        <form method="POST" action="{{ route('admin.pmes.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            @csrf
            <input type="text" name="title" required placeholder="PMES Title (e.g. Batch 1)" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
            <input type="datetime-local" name="scheduled_at" required class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
            <input type="text" name="venue" required placeholder="Venue (e.g. SADACO Hall)" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
            <input type="text" name="facilitator" placeholder="Facilitator" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
            <input type="number" name="max_slots" value="30" min="1" required class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
            <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Schedule PMES</button>
        </form>
    </div>

    <div class="space-y-4">
        @forelse ($applications as $app)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <p class="font-bold text-slate-900">{{ $app->user?->name }} <span class="font-mono text-xs text-slate-500">({{ $app->application_no }})</span></p>
                        <p class="text-xs text-slate-500">{{ $app->barangay }}, {{ $app->address }} &middot; {{ $app->occupation }} &middot; Land: {{ $app->land_tenure }} ({{ $app->farm_size_ha }} ha)</p>
                    </div>
                    <x-status-badge :status="$app->status" />
                </div>

                {{-- Documents --}}
                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                    <span class="font-semibold text-slate-600">Documents:</span>
                    @forelse ($app->documents as $doc)
                        <a href="{{ route('files.membership-document', $doc) }}"
                           class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 font-medium text-emerald-800 hover:bg-emerald-50">
                            {{ ucwords(str_replace('_', ' ', $doc->document_type)) }} ({{ $doc->verification_status }})
                        </a>
                    @empty
                        <span class="text-slate-400">No documents uploaded</span>
                    @endforelse
                </div>

                @if ($app->status !== \App\Enums\MembershipApplicationStatus::Approved)
                    <div class="mt-4 grid gap-3 lg:grid-cols-2">
                        {{-- Flag Missing Items --}}
                        <form method="POST" action="{{ route('admin.membership.incomplete', $app) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="missing_requirements_notes" required placeholder="Notify missing requirements..."
                                   class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                            <button type="submit" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">Notify Missing</button>
                        </form>

                        {{-- Assign PMES --}}
                        <form method="POST" action="{{ route('admin.membership.assign-pmes', $app) }}" class="flex gap-2">
                            @csrf
                            <select name="pmes_schedule_id" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                <option value="">Select PMES Schedule...</option>
                                @foreach ($pmesSchedules as $sched)
                                    <option value="{{ $sched->id }}">{{ $sched->title }} ({{ $sched->scheduled_at?->format('M d, Y') }})</option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded-lg bg-sky-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-800">Assign PMES</button>
                        </form>

                        {{-- Record PMES Attendance --}}
                        @foreach ($app->pmesAttendances as $attendance)
                            <form method="POST" action="{{ route('admin.pmes.attendance', $attendance) }}" class="flex flex-wrap items-center gap-2 rounded-lg bg-slate-50 p-2 text-xs">
                                @csrf
                                <span class="font-semibold">{{ $attendance->schedule?->title }}:</span>
                                <x-status-badge :status="$attendance->attendance_status" />
                                <select name="attendance_status" class="rounded border border-slate-300 px-2 py-1">
                                    <option value="present" @selected($attendance->attendance_status === 'present')>Present</option>
                                    <option value="absent" @selected($attendance->attendance_status === 'absent')>Absent</option>
                                </select>
                                <button type="submit" class="rounded bg-slate-900 px-2.5 py-1 font-semibold text-white">Save Attendance</button>
                            </form>
                        @endforeach

                        {{-- Verify Payment --}}
                        <form method="POST" action="{{ route('admin.membership.verify-payment', $app) }}" class="flex flex-wrap gap-2">
                            @csrf
                            <input type="number" step="0.01" name="membership_fee_paid" value="{{ (float) $app->membership_fee_paid ?: 200 }}" required placeholder="Membership Fee" class="w-28 rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                            <input type="number" step="0.01" name="initial_share_capital_paid" value="{{ (float) $app->initial_share_capital_paid ?: 1000 }}" required placeholder="Initial Share" class="w-28 rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                            <input type="text" name="or_number" value="{{ $app->or_number }}" required placeholder="OR Number" class="w-28 rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                            <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-900">Verify Payment</button>
                        </form>
                    </div>

                    <div class="mt-4 border-t border-slate-100 pt-3 text-right">
                        <form method="POST" action="{{ route('admin.membership.approve', $app) }}" class="inline">
                            @csrf
                            <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800">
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
