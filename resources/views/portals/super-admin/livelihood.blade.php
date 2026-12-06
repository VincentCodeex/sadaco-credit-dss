<x-layouts.portal title="Livelihood Reward Configuration & Oversight" subtitle="Configure SADACO eligibility rules and run candidate identification for Admin review">
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <strong>Advisory Rule:</strong> The Livelihood Reward Algorithm only identifies potentially qualified Members based on SADACO's criteria. Final selection and approval stay with authorized SADACO personnel.
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-2">
            <h2 class="text-base font-bold text-slate-900">Configurable Eligibility Criteria</h2>
            @foreach ($criteriaList as $criteria)
                @php $r = $criteria->criteria_json ?? []; @endphp
                <form method="POST" action="{{ route('super-admin.livelihood.criteria.update', $criteria) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 text-xs">
                        <label>
                            <span class="font-semibold text-slate-600">Min Membership Months</span>
                            <input type="number" name="min_membership_months" value="{{ $r['min_membership_months'] ?? 12 }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>
                            <span class="font-semibold text-slate-600">Min CBU Balance (PHP)</span>
                            <input type="number" step="0.01" name="min_cbu_balance" value="{{ $r['min_cbu_balance'] ?? 5000 }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>
                            <span class="font-semibold text-slate-600">Min Share Capital (PHP)</span>
                            <input type="number" step="0.01" name="min_share_capital" value="{{ $r['min_share_capital'] ?? 2000 }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>
                            <span class="font-semibold text-slate-600">Min Completed Loans</span>
                            <input type="number" name="min_completed_loans" value="{{ $r['min_completed_loans'] ?? 1 }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>
                            <span class="font-semibold text-slate-600">Max Overdue Installments</span>
                            <input type="number" name="max_overdue_installments" value="{{ $r['max_overdue_installments'] ?? 0 }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                    </div>
                    <div class="flex flex-wrap gap-5 text-xs font-semibold text-slate-700">
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" name="require_active_status" value="1" @checked($r['require_active_status'] ?? true) class="rounded border-slate-300 text-emerald-700">
                            Require Active Member Status
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" name="require_paid_annual_pledge" value="1" @checked($r['require_paid_annual_pledge'] ?? false) class="rounded border-slate-300 text-emerald-700">
                            Require Fully Paid Annual Share Pledge
                        </label>
                    </div>
                    <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                        Save Eligibility Criteria
                    </button>
                </form>
            @endforeach
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Run Eligibility Evaluation</h2>
            <p class="mt-1 text-xs text-slate-500">Evaluates all SADACO Members against active rules and sends candidates to Admin for review.</p>
            <form method="POST" action="{{ route('super-admin.livelihood.run') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600">Evaluation Period Label</label>
                    <input type="text" name="period_label" value="{{ now()->year.'-Q'.now()->quarter }}" required
                           class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="w-full rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-bold text-emerald-950 hover:bg-amber-400">
                    Run Livelihood Algorithm
                </button>
            </form>
        </div>
    </div>

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-900">Evaluation Run History</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">Period</th>
                        <th class="px-4 py-2.5">Evaluated</th>
                        <th class="px-4 py-2.5">Identified Qualified</th>
                        <th class="px-4 py-2.5">Run By</th>
                        <th class="px-4 py-2.5">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($runs as $run)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $run->period_label }}</td>
                            <td class="px-4 py-3">{{ $run->total_evaluated }}</td>
                            <td class="px-4 py-3 font-semibold text-emerald-700">{{ $run->total_qualified }}</td>
                            <td class="px-4 py-3">{{ $run->runner?->name ?? 'System' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $run->run_at?->format('M d, Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No livelihood reward evaluation runs executed yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.portal>
