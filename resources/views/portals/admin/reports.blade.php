<x-layouts.portal title="Cooperative Reports Center" subtitle="Generate and export Membership, Loan, Savings, Repayment, Facility Usage, and Financial reports (PDF & CSV)">
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Verified Members" :value="$metrics['members_count']" accent="emerald" icon="users" />
        <x-stat-card label="Share Capital Total" :value="'PHP '.number_format($metrics['total_share_capital'], 2)" accent="emerald" icon="book" />
        <x-stat-card label="CBU Total" :value="'PHP '.number_format($metrics['total_cbu'], 2)" accent="sky" icon="banknotes" />
        <x-stat-card label="Savings Total" :value="'PHP '.number_format($metrics['total_savings'], 2)" accent="emerald" icon="chart" />
        <x-stat-card label="Disbursed Loans" :value="$metrics['loans_disbursed_count']" accent="sky" icon="clipboard" />
        <x-stat-card label="Principal Disbursed" :value="'PHP '.number_format($metrics['total_principal_disbursed'], 2)" accent="emerald" icon="banknotes" />
        <x-stat-card label="Outstanding Balance" :value="'PHP '.number_format($metrics['total_outstanding'], 2)" accent="amber" icon="shield" />
        <x-stat-card label="Facility Bookings" :value="$metrics['facility_bookings_count']" accent="slate" icon="tractor" />
    </div>

    @php
        $reportTypes = [
            ['code' => 'membership', 'title' => 'Membership Directory Report', 'desc' => 'Verified SADACO members, member codes, barangay, land tenure, farm size, and loan cycle.'],
            ['code' => 'loans', 'title' => 'Loan Portfolio Report', 'desc' => 'Approved, active, overdue, and paid loans with principal, deductions, net proceeds, and balances.'],
            ['code' => 'savings', 'title' => 'Share Capital, CBU & Savings Report', 'desc' => 'Consolidated member equity and deposit standing across all active passbooks.'],
            ['code' => 'repayments', 'title' => 'Repayment Collection Report', 'desc' => 'Itemized manual repayments with OR numbers, principal, interest, and penalty allocations.'],
            ['code' => 'facilities', 'title' => 'Pre- & Post-Harvest Facility Usage Report', 'desc' => 'Bookings across all 5 facilities with fees, payment status, and assigned Machine Operators.'],
            ['code' => 'financial', 'title' => 'Consolidated Financial Summary', 'desc' => 'Cooperative-wide balance totals for equity, loan portfolio, repayments, and facility revenue.'],
        ];
    @endphp

    <div class="enigma-box mt-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-medium text-slate-800">Exportable Cooperative Reports (PDF &amp; CSV)</h2>
                <p class="text-xs text-slate-500">Optional date filter applies to period-based reports (Membership, Loans, Repayments, Facility Usage).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <label class="flex items-center gap-1.5 text-slate-600">
                    <span>From:</span>
                    <input type="date" id="report-from" class="rounded-md border border-slate-300 px-2.5 py-1.5">
                </label>
                <label class="flex items-center gap-1.5 text-slate-600">
                    <span>To:</span>
                    <input type="date" id="report-to" class="rounded-md border border-slate-300 px-2.5 py-1.5">
                </label>
            </div>
        </div>

        <div class="mt-4 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($reportTypes as $rep)
                <div class="flex flex-col justify-between rounded-md border border-slate-200 bg-slate-50/50 p-4">
                    <div>
                        <p class="text-sm font-medium text-slate-800">{{ $rep['title'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $rep['desc'] }}</p>
                    </div>
                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('admin.reports.export', ['type' => $rep['code'], 'format' => 'pdf']) }}"
                           data-report-link
                           class="enigma-btn-primary flex-1 py-1.5 text-xs">
                            Export PDF
                        </a>
                        <a href="{{ route('admin.reports.export', ['type' => $rep['code'], 'format' => 'csv']) }}"
                           data-report-link
                           class="enigma-btn-outline flex-1 py-1.5 text-xs">
                            Export CSV
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <script>
        (function () {
            const fromEl = document.getElementById('report-from');
            const toEl = document.getElementById('report-to');
            const links = document.querySelectorAll('[data-report-link]');
            function updateLinks() {
                links.forEach((a) => {
                    const url = new URL(a.href, window.location.origin);
                    if (fromEl.value) url.searchParams.set('from', fromEl.value); else url.searchParams.delete('from');
                    if (toEl.value) url.searchParams.set('to', toEl.value); else url.searchParams.delete('to');
                    a.href = url.toString();
                });
            }
            fromEl.addEventListener('change', updateLinks);
            toEl.addEventListener('change', updateLinks);
        })();
    </script>
</x-layouts.portal>
