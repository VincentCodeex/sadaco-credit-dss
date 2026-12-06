<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ strtoupper($letter->letter_level) }} Demand Letter — {{ $letter->reference_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 36px; font-size: 12px; line-height: 1.65; }
        .header { border-bottom: 2px solid #065f46; padding-bottom: 12px; margin-bottom: 20px; }
        .header-table { width: 100%; }
        .logo { width: 62px; height: 62px; border-radius: 50%; }
        .coop { font-size: 15px; font-weight: bold; color: #065f46; }
        .notice-title { font-size: 16px; font-weight: bold; color: #991b1b; text-transform: uppercase; margin: 18px 0 12px 0; text-align: center; }
        .box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 12px 16px; margin: 16px 0; }
        .sig { margin-top: 44px; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 72px;">
                    @if (file_exists($logoPath))
                        <img src="{{ $logoPath }}" alt="SADACO Logo" class="logo">
                    @endif
                </td>
                <td>
                    <div class="coop">{{ config('sadaco.cooperative.name') }}</div>
                    <div>{{ config('sadaco.cooperative.address') }}</div>
                    <div style="font-size: 10px; color: #475569;">Ref No.: {{ $letter->reference_no }} &middot; Date: {{ $letter->generated_at?->format('F d, Y') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="notice-title">{{ strtoupper($letter->letter_level) }} DEMAND LETTER — OVERDUE LOAN NOTICE</div>

    <p>
        <strong>To:</strong> {{ $letter->loan?->user?->name }}<br>
        <strong>Member Code:</strong> {{ $letter->loan?->user?->memberProfile?->member_code ?? 'N/A' }}<br>
        <strong>Address:</strong> {{ $letter->loan?->user?->memberProfile?->address ?? 'Digos City, Davao del Sur' }}
    </p>

    <p>Dear Valued Member,</p>

    <p>
        Our cooperative records indicate that your loan account listed below has past-due obligations with
        <strong>{{ config('sadaco.cooperative.name') }}</strong>. This serves as your formal
        <strong>{{ strtoupper($letter->letter_level) }} NOTICE OF DEMAND</strong>.
    </p>

    <div class="box">
        <strong>Loan Number:</strong> {{ $letter->loan?->loan_no }}<br>
        <strong>Loan Product:</strong> {{ $letter->loan?->loanProduct?->name }}<br>
        <strong>Outstanding Balance:</strong> PHP {{ number_format((float) $letter->loan?->outstanding_balance, 2) }}<br>
        <strong>Total Overdue Amount (including penalties):</strong> <strong>PHP {{ number_format((float) $letter->overdue_amount, 2) }}</strong>
    </div>

    @if ($letter->remarks)
        <p><strong>Additional Remarks:</strong> {{ $letter->remarks }}</p>
    @endif

    <p>
        Please settle your overdue balance at the SADACO office within seven (7) working days from receipt of this notice,
        or coordinate immediately with our Credit &amp; Collection Officer to avoid additional late penalties or further cooperative action
        in accordance with SADACO lending policies.
    </p>

    <p>If payment has already been made prior to receiving this letter, please disregard this notice and present your Official Receipt (OR) for updating.</p>

    <div class="sig">
        Sincerely,<br><br><br>
        <strong>{{ $letter->generator?->name ?? 'SADACO Operations Admin' }}</strong><br>
        Authorized Representative<br>
        {{ config('sadaco.cooperative.name') }}
    </div>
</body>
</html>
