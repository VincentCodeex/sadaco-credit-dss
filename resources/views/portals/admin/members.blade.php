<x-layouts.portal title="Members & e-Passbooks" subtitle="Record Share Capital, CBU, and Savings transactions, manage Annual Share Pledges, and issue Share Certificates">
    <form method="GET" action="{{ route('admin.members') }}" class="mb-5 flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search by member code or name..."
               class="min-w-60 flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-emerald-600 focus:outline-none">
        <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Search</button>
    </form>

    <div class="space-y-5">
        @forelse ($members as $profile)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <p class="font-bold text-slate-900">{{ $profile->user?->name }} <span class="font-mono text-xs text-emerald-700">({{ $profile->member_code }})</span></p>
                        <p class="text-xs text-slate-500">Share Capital: <strong>PHP {{ number_format((float) $profile->share_capital_balance, 2) }}</strong> &middot; CBU: <strong>PHP {{ number_format((float) $profile->cbu_balance, 2) }}</strong> &middot; Savings: <strong>PHP {{ number_format((float) $profile->savings_balance, 2) }}</strong> &middot; Cycle {{ $profile->current_loan_cycle }}</p>
                    </div>
                </div>

                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    {{-- Passbook Transaction Form --}}
                    <form method="POST" action="{{ route('admin.members.passbook.store', $profile->user) }}" class="rounded-xl bg-slate-50 p-3.5 text-xs">
                        @csrf
                        <p class="mb-2 font-bold text-slate-700">Record Manual e-Passbook Transaction</p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <select name="account_type" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                                <option value="share_capital">Share Capital</option>
                                <option value="cbu">Capital Build-Up (CBU)</option>
                                <option value="savings">Savings</option>
                            </select>
                            <select name="transaction_type" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                                <option value="deposit">Deposit</option>
                                <option value="withdrawal">Withdrawal</option>
                                <option value="pledge_payment">Pledge Payment</option>
                                <option value="dividend">Dividend</option>
                            </select>
                            <input type="number" step="0.01" min="0.01" name="amount" required placeholder="Amount (PHP)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                            <input type="text" name="reference_no" required placeholder="OR / Ref Number" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                        </div>
                        <button type="submit" class="mt-2.5 rounded-lg bg-emerald-700 px-3 py-1.5 font-semibold text-white hover:bg-emerald-800">Post Transaction</button>
                    </form>

                    {{-- Annual Share Pledge & Certificate --}}
                    <div class="rounded-xl bg-slate-50 p-3.5 text-xs">
                        <p class="mb-2 font-bold text-slate-700">Annual Share Pledge &amp; Share Certificate</p>
                        <form method="POST" action="{{ route('admin.members.pledges.store', $profile->user) }}" class="flex flex-wrap gap-2">
                            @csrf
                            <input type="number" name="pledge_year" value="{{ now()->year }}" required class="w-20 rounded-lg border border-slate-300 bg-white px-2 py-1.5">
                            <input type="number" step="0.01" name="pledged_amount" value="2000" required placeholder="Pledged" class="w-24 rounded-lg border border-slate-300 bg-white px-2 py-1.5">
                            <input type="number" step="0.01" name="paid_amount" value="2000" placeholder="Paid" class="w-24 rounded-lg border border-slate-300 bg-white px-2 py-1.5">
                            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 font-semibold text-white">Save Pledge</button>
                        </form>
                        @foreach ($profile->user?->annualSharePledges ?? [] as $pledge)
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                                <span>{{ $pledge->pledge_year }}: PHP {{ number_format((float) $pledge->paid_amount, 2) }} / {{ number_format((float) $pledge->pledged_amount, 2) }} <x-status-badge :status="$pledge->status" /></span>
                                @if ($pledge->shareCertificate)
                                    <a href="{{ route('files.share-certificate', $pledge->shareCertificate) }}" class="font-semibold text-emerald-700 hover:underline">
                                        Download {{ $pledge->shareCertificate->certificate_number }} PDF
                                    </a>
                                @elseif ($pledge->status === 'fully_paid')
                                    <form method="POST" action="{{ route('admin.pledges.certificate', $pledge) }}">
                                        @csrf
                                        <button type="submit" class="rounded bg-amber-500 px-2.5 py-1 font-bold text-emerald-950 hover:bg-amber-400">Generate Share Certificate</button>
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
