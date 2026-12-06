<x-layouts.portal title="Digital e-Passbook" subtitle="Share capital, Capital Build-Up (CBU), savings balances, and verified transaction ledger">
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Share Capital" :value="'PHP '.number_format((float) ($profile?->share_capital_balance ?? 0), 2)" accent="emerald" />
        <x-stat-card label="Capital Build-Up (CBU)" :value="'PHP '.number_format((float) ($profile?->cbu_balance ?? 0), 2)" accent="sky" />
        <x-stat-card label="Savings Balance" :value="'PHP '.number_format((float) ($profile?->savings_balance ?? 0), 2)" accent="emerald" />
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-slate-900">Transaction History</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Account</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Amount</th>
                        <th class="px-5 py-3">Balance After</th>
                        <th class="px-5 py-3">Ref / OR#</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transactions as $txn)
                        <tr>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $txn->transacted_at?->format('M d, Y H:i') }}</td>
                            <td class="px-5 py-3 uppercase text-xs font-semibold">{{ str_replace('_', ' ', $txn->account_type) }}</td>
                            <td class="px-5 py-3">{{ ucwords(str_replace('_', ' ', $txn->transaction_type)) }}</td>
                            <td class="px-5 py-3 font-semibold">PHP {{ number_format((float) $txn->amount, 2) }}</td>
                            <td class="px-5 py-3">PHP {{ number_format((float) $txn->balance_after, 2) }}</td>
                            <td class="px-5 py-3 font-mono text-xs">{{ $txn->reference_no ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No e-Passbook transactions recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transactions->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $transactions->links() }}</div>
        @endif
    </div>
</x-layouts.portal>
