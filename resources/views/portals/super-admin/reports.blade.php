<x-layouts.portal title="Executive Reports & Analytics" subtitle="Live cooperative financial, lending, savings, and facility summary with printable PDF & CSV exports">
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <x-stat-card label="Registered Member Profiles" :value="$summary['members']" accent="emerald" icon="users" />
        <x-stat-card label="Total Share Capital" :value="'PHP '.number_format($summary['total_share_capital'], 2)" accent="emerald" icon="book" />
        <x-stat-card label="Total Capital Build-Up (CBU)" :value="'PHP '.number_format($summary['total_cbu'], 2)" accent="sky" icon="banknotes" />
        <x-stat-card label="Total Member Savings" :value="'PHP '.number_format($summary['total_savings'], 2)" accent="emerald" icon="chart" />
        <x-stat-card label="Active/Overdue Loans" :value="$summary['active_loans_count']" :subtext="'Outstanding: PHP '.number_format($summary['outstanding_portfolio'], 2)" accent="amber" icon="shield" />
        <x-stat-card label="Total Facility Bookings" :value="$summary['facility_bookings']" accent="slate" icon="tractor" />
    </div>

    @php
        $reportTypes = [
            ['code' => 'membership', 'title' => 'Membership Directory Report'],
            ['code' => 'loans', 'title' => 'Loan Portfolio Report'],
            ['code' => 'savings', 'title' => 'Share Capital, CBU & Savings Report'],
            ['code' => 'repayments', 'title' => 'Repayment Collection Report'],
            ['code' => 'facilities', 'title' => 'Pre- & Post-Harvest Facility Usage Report'],
            ['code' => 'financial', 'title' => 'Consolidated Financial Summary'],
        ];
    @endphp

    <div class="enigma-box mt-6 p-6">
        <h2 class="text-base font-medium text-slate-800">Executive PDF &amp; CSV Report Downloads</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($reportTypes as $rep)
                <div class="flex items-center justify-between gap-2 rounded-md border border-slate-200 bg-slate-50/50 p-3.5 text-xs">
                    <span class="font-medium text-slate-800">{{ $rep['title'] }}</span>
                    <div class="flex shrink-0 gap-1.5">
                        <a href="{{ route('super-admin.reports.export', ['type' => $rep['code'], 'format' => 'pdf']) }}" class="enigma-btn-primary px-2.5 py-1 text-[11px]">PDF</a>
                        <a href="{{ route('super-admin.reports.export', ['type' => $rep['code'], 'format' => 'csv']) }}" class="enigma-btn-outline px-2.5 py-1 text-[11px]">CSV</a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.portal>
