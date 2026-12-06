<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Loan Disclosure Statement — {{ $loan->loan_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 28px; font-size: 11px; line-height: 1.5; }
        .header { border-bottom: 2px solid #064e3b; padding-bottom: 10px; margin-bottom: 16px; }
        .header table { width: 100%; }
        .logo { width: 58px; height: 58px; border-radius: 50%; }
        .coop { font-size: 14px; font-weight: bold; color: #064e3b; }
        .title { font-size: 15px; font-weight: bold; text-align: center; text-transform: uppercase; letter-spacing: 0.5px; margin: 12px 0; color: #1e293b; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .grid td, .grid th { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        .grid th { background: #f1f5f9; font-weight: bold; color: #334155; }
        .right { text-align: right !important; }
        .highlight { background: #ecfdf5; font-weight: bold; color: #064e3b; }
        .sig { width: 100%; margin-top: 30px; }
        .sig td { width: 50%; text-align: center; padding-top: 26px; }
        .line { border-top: 1px solid #334155; width: 210px; margin: 0 auto 5px auto; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td style="width: 68px;">
                    @if (file_exists($logoPath))
                        <img src="{{ $logoPath }}" alt="SADACO Logo" class="logo">
                    @endif
                </td>
                <td>
                    <div class="coop">{{ config('sadaco.cooperative.name') }}</div>
                    <div>{{ config('sadaco.cooperative.address') }}</div>
                    <div style="font-size: 10px; color: #475569;">Generated: {{ now()->format('F d, Y h:i A') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="title">LOAN DISCLOSURE STATEMENT &amp; DISBURSEMENT VOUCHER</div>

    <table class="grid">
        <tr>
            <th>Loan Number</th>
            <td><strong>{{ $loan->loan_no }}</strong></td>
            <th>Loan Program</th>
            <td>{{ $loan->loanProduct?->name }}</td>
        </tr>
        <tr>
            <th>Borrower Name</th>
            <td>{{ $loan->user?->name }}</td>
            <th>Member Code</th>
            <td>{{ $loan->user?->memberProfile?->member_code ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Principal Amount</th>
            <td class="right">PHP {{ number_format((float) $loan->principal_amount, 2) }}</td>
            <th>Interest Rate / Term</th>
            <td>{{ number_format((float) $loan->interest_rate, 2) }}% / mo ({{ $loan->term_months }} months)</td>
        </tr>
        <tr>
            <th>Total Interest</th>
            <td class="right">PHP {{ number_format((float) $loan->total_interest, 2) }}</td>
            <th>Total Deductions</th>
            <td class="right">PHP {{ number_format((float) $loan->total_deductions, 2) }}</td>
        </tr>
        <tr class="highlight">
            <th>Net Proceeds Released</th>
            <td class="right">PHP {{ number_format((float) $loan->net_proceeds, 2) }}</td>
            <th>Total Payable</th>
            <td class="right">PHP {{ number_format((float) $loan->total_payable, 2) }}</td>
        </tr>
    </table>

    @if ($loan->deductions->isNotEmpty())
        <p style="font-weight: bold; margin-bottom: 6px;">Itemized Deductions</p>
        <table class="grid">
            <thead>
                <tr>
                    <th>Deduction</th>
                    <th class="right">Rate Applied</th>
                    <th class="right">Amount (PHP)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($loan->deductions as $deduction)
                    <tr>
                        <td>{{ $deduction->label }}</td>
                        <td class="right">{{ number_format((float) $deduction->rate_applied, 2) }}%</td>
                        <td class="right">{{ number_format((float) $deduction->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($loan->repaymentSchedules->isNotEmpty())
        <p style="font-weight: bold; margin-bottom: 6px;">Monthly Repayment Schedule</p>
        <table class="grid">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Due Date</th>
                    <th class="right">Principal</th>
                    <th class="right">Interest</th>
                    <th class="right">Total Due</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($loan->repaymentSchedules as $sched)
                    <tr>
                        <td>{{ $sched->installment_no }}</td>
                        <td>{{ $sched->due_date?->format('M d, Y') }}</td>
                        <td class="right">{{ number_format((float) $sched->principal_due, 2) }}</td>
                        <td class="right">{{ number_format((float) $sched->interest_due, 2) }}</td>
                        <td class="right"><strong>{{ number_format((float) $sched->total_due, 2) }}</strong></td>
                        <td>{{ ucfirst($sched->status) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="sig">
        <tr>
            <td>
                <div class="line"></div>
                <strong>{{ $loan->user?->name }}</strong><br>
                Borrower Signature &amp; Date Received
            </td>
            <td>
                <div class="line"></div>
                <strong>{{ $loan->disburser?->name ?? 'Authorized SADACO Officer' }}</strong><br>
                Verified &amp; Released By
            </td>
        </tr>
    </table>
</body>
</html>
