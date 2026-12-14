<x-layouts.portal title="Members & e-Passbooks" subtitle="Search verified members, post manual e-Passbook deposits/withdrawals, and issue Share Certificates">
    <form method="GET" action="{{ route('admin.members') }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <label class="min-w-60 flex-1">
            <span class="mb-1 block text-xs font-semibold text-slate-700">Find a Member</span>
            <input type="text" name="q" value="{{ $search }}" placeholder="Type member name or Member ID (e.g., SADACO-2026-0001)..."
                   class="enigma-input py-2 text-sm">
        </label>
        <button type="submit" class="enigma-btn-primary px-5 py-2.5 text-sm">Search</button>
    </form>

    <div class="space-y-5">
        @forelse ($members as $profile)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">{{ $profile->user?->name }}</h2>
                            <span class="rounded-md bg-emerald-50 px-2 py-0.5 font-mono text-xs font-semibold text-[#064e3b]">{{ $profile->member_code }}</span>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-600 tabular-nums">
                            <span>Share Capital: <strong class="text-slate-900">&#8369;{{ number_format((float) $profile->share_capital_balance, 2) }}</strong></span>
                            <span>CBU: <strong class="text-slate-900">&#8369;{{ number_format((float) $profile->cbu_balance, 2) }}</strong></span>
                            <span>Savings: <strong class="text-slate-900">&#8369;{{ number_format((float) $profile->savings_balance, 2) }}</strong></span>
                            <span>Loan Cycle: <strong class="text-slate-900">{{ $profile->current_loan_cycle }}</strong></span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    {{-- Passbook Transaction Form --}}
                    <form method="POST" action="{{ route('admin.members.passbook.store', $profile->user) }}" class="rounded-xl border border-slate-200/80 bg-white/75 p-4 text-xs">
                        @csrf
                        <p class="text-xs font-bold uppercase tracking-wider text-[#064e3b]">Record Manual e-Passbook Transaction</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">Enter the cash deposit or withdrawal from the cashier receipt.</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1 block font-semibold text-slate-700">Account Ledger</span>
                                <select name="account_type" class="enigma-input py-2 text-xs">
                                    <option value="share_capital">Share Capital</option>
                                    <option value="cbu">Capital Build-Up (CBU)</option>
                                    <option value="savings">Savings Deposit</option>
                                </select>
                            </label>
                            <label class="block">
                                <span class="mb-1 block font-semibold text-slate-700">Transaction Type</span>
                                <select name="transaction_type" class="enigma-input py-2 text-xs">
                                    <option value="deposit">Cash Deposit</option>
                                    <option value="withdrawal">Cash Withdrawal</option>
                                    <option value="pledge_payment">Share Pledge Payment</option>
                                    <option value="dividend">Dividend / Patronage Credit</option>
                                </select>
                            </label>
                            <label class="block">
                                <span class="mb-1 block font-semibold text-slate-700">Amount (&#8369;)</span>
                                <input type="number" step="0.01" min="0.01" name="amount" required placeholder="e.g., 500.00" class="enigma-input py-2 text-xs">
                            </label>
                            <label class="block">
                                <span class="mb-1 block font-semibold text-slate-700">Official Receipt (OR / Ref No.)</span>
                                <input type="text" name="reference_no" required placeholder="e.g., OR-2026-0102" class="enigma-input py-2 text-xs">
                            </label>
                        </div>
                        <button type="submit" class="enigma-btn-primary mt-3.5 py-2 text-xs">Post e-Passbook Entry</button>
                    </form>

                    {{-- Annual Share Pledge & Share Certificate --}}
                    <div class="rounded-xl border border-slate-200/80 bg-white/75 p-4 text-xs">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#064e3b]">Annual Share Pledge &amp; Certificate</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">Record yearly share pledge payments. Share Certificates unlock once 100% paid.</p>

                        <form method="POST" action="{{ route('admin.members.pledges.store', $profile->user) }}" class="mt-3 grid items-end gap-2.5 sm:grid-cols-4">
                            @csrf
                            <label class="block">
                                <span class="mb-1 block font-semibold text-slate-700">Year</span>
                                <input type="number" name="pledge_year" value="{{ now()->year }}" required class="enigma-input py-2 text-xs">
                            </label>
                            <label class="block">
                                <span class="mb-1 block font-semibold text-slate-700">Pledged (&#8369;)</span>
                                <input type="number" step="0.01" name="pledged_amount" value="2000" required class="enigma-input py-2 text-xs">
                            </label>
                            <label class="block">
                                <span class="mb-1 block font-semibold text-slate-700">Paid (&#8369;)</span>
                                <input type="number" step="0.01" name="paid_amount" value="2000" class="enigma-input py-2 text-xs">
                            </label>
                            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 font-semibold text-white hover:bg-slate-800">Save Pledge</button>
                        </form>

                        @foreach ($profile->user?->annualSharePledges ?? [] as $pledge)
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2.5">
                                <span class="tabular-nums"><strong>{{ $pledge->pledge_year }}:</strong> &#8369;{{ number_format((float) $pledge->paid_amount, 2) }} / &#8369;{{ number_format((float) $pledge->pledged_amount, 2) }} <x-status-badge :status="$pledge->status" /></span>
                                @if ($pledge->shareCertificate)
                                    <a href="{{ route('files.share-certificate', $pledge->shareCertificate) }}" class="font-semibold text-[#064e3b] hover:underline">
                                        Download {{ $pledge->shareCertificate->certificate_number }} PDF
                                    </a>
                                @elseif ($pledge->status === 'fully_paid')
                                    <form method="POST" action="{{ route('admin.pledges.certificate', $pledge) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-amber-400 px-3 py-1.5 font-bold text-emerald-950 hover:bg-amber-300">Generate Share Certificate</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No verified Member records found.</div>
        @endforelse
    </div>
</x-layouts.portal>
