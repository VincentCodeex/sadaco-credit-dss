<x-layouts.portal title="Member Dashboard" subtitle="e-Passbook summary, loan limit, active schedules, facility bookings, and Livelihood Reward status">
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Share Capital" :value="'PHP '.number_format((float) ($profile?->share_capital_balance ?? 0), 2)" accent="emerald" icon="book" />
        <x-stat-card label="Capital Build-Up (CBU)" :value="'PHP '.number_format((float) ($profile?->cbu_balance ?? 0), 2)" accent="sky" icon="banknotes" />
        <x-stat-card label="Savings Balance" :value="'PHP '.number_format((float) ($profile?->savings_balance ?? 0), 2)" accent="emerald" icon="chart" />
        <x-stat-card label="Current Loan Limit" :value="'PHP '.number_format((float) ($profile?->current_loan_limit ?? 0), 2)" :subtext="'Loan Cycle: '.($profile?->current_loan_cycle ?? 0)" accent="amber" icon="award" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Recent Loan Applications</h2>
                <a href="{{ route('member.loans') }}" class="text-xs font-semibold text-emerald-700 hover:underline">View All Loans</a>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="py-2 pr-4">Application No.</th>
                            <th class="py-2 pr-4">Product</th>
                            <th class="py-2 pr-4">Requested</th>
                            <th class="py-2 pr-4">Approved</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentLoans as $app)
                            <tr>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ $app->application_no }}</td>
                                <td class="py-2.5 pr-4">{{ $app->loanProduct?->name }}</td>
                                <td class="py-2.5 pr-4">PHP {{ number_format((float) $app->requested_amount, 2) }}</td>
                                <td class="py-2.5 pr-4">{{ $app->approved_amount ? 'PHP '.number_format((float) $app->approved_amount, 2) : '-' }}</td>
                                <td class="py-2.5"><x-status-badge :status="$app->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-500">You have not submitted any loan applications yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-base font-bold text-slate-900">Livelihood Reward Eligibility</h2>
                @if ($latestReward)
                    <div class="mt-3 space-y-2 text-sm">
                        <p class="text-slate-600">Period: <strong>{{ $latestReward->run?->period_label }}</strong></p>
                        <div class="flex items-center gap-2">
                            <span class="text-slate-600">Status:</span>
                            <x-status-badge :status="$latestReward->review_status" />
                        </div>
                    </div>
                @else
                    <p class="mt-3 text-sm text-slate-500">No livelihood reward evaluation has been posted for your account yet.</p>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-base font-bold text-slate-900">Recent Facility Bookings</h2>
                <div class="mt-3 space-y-2.5 text-sm">
                    @forelse ($recentBookings as $booking)
                        <div class="flex items-center justify-between rounded-xl border border-slate-100 p-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $booking->facility?->name }}</p>
                                <p class="text-xs text-slate-500">{{ $booking->scheduled_date?->format('M d, Y') }}</p>
                            </div>
                            <x-status-badge :status="$booking->status" />
                        </div>
                    @empty
                        <p class="text-slate-500">No facility bookings yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.portal>
