<x-layouts.portal title="Admin Operations Dashboard" subtitle="Membership approvals, PMES, lending evaluation, repayments, and facility dispatching">
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card label="Pending Non-Member Approvals" :value="$stats['pending_registrations']" subtext="Registrations waiting for activation" accent="amber" icon="user-check" />
        <x-stat-card label="Active Membership Applications" :value="$stats['pending_memberships']" subtext="Requirements, PMES & verification" accent="sky" icon="clipboard" />
        <x-stat-card label="Loan Review Queue" :value="$stats['pending_loans']" subtext="Pending verification, DSS & decision" accent="emerald" icon="banknotes" />
        <x-stat-card label="Overdue Loan Accounts" :value="$stats['overdue_loans']" subtext="Eligible for late penalty / demand letters" accent="rose" icon="shield" />
        <x-stat-card label="Pending Facility Bookings" :value="$stats['pending_bookings']" subtext="Awaiting schedule approval & dispatch" accent="amber" icon="tractor" />
        <x-stat-card label="Open Maintenance Reports" :value="$stats['open_maintenance']" subtext="Reported by Machine Operators" accent="rose" icon="wrench" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Recent Loan Applications</h2>
                <a href="{{ route('admin.loans') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Manage Loans</a>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="py-2 pr-4">App No.</th>
                            <th class="py-2 pr-4">Member</th>
                            <th class="py-2 pr-4">Product</th>
                            <th class="py-2 pr-4">Amount</th>
                            <th class="py-2 pr-4">Risk</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentLoanApplications as $app)
                            <tr>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ $app->application_no }}</td>
                                <td class="py-2.5 pr-4 font-medium">{{ $app->user?->name }}</td>
                                <td class="py-2.5 pr-4 text-xs">{{ $app->loanProduct?->name }}</td>
                                <td class="py-2.5 pr-4">PHP {{ number_format((float) $app->requested_amount, 2) }}</td>
                                <td class="py-2.5 pr-4">
                                    @if ($app->latestRiskAssessment)
                                        <x-status-badge :status="$app->latestRiskAssessment->risk_level" />
                                    @else
                                        <span class="text-xs text-slate-400">Pending DSS</span>
                                    @endif
                                </td>
                                <td class="py-2.5"><x-status-badge :status="$app->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-500">No loan applications submitted yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Upcoming PMES Schedules</h2>
                <a href="{{ route('admin.membership') }}" class="text-xs font-semibold text-emerald-700 hover:underline">View All</a>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($upcomingPmes as $pmes)
                    <div class="rounded-xl border border-slate-200 p-3.5 text-sm">
                        <p class="font-semibold text-slate-900">{{ $pmes->title }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $pmes->scheduled_at?->format('M d, Y h:i A') }} &middot; {{ $pmes->venue }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No upcoming PMES seminars scheduled.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.portal>
