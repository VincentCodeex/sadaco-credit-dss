<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Share Certificate {{ $certificate->certificate_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 28px; }
        .frame { border: 6px double #065f46; padding: 30px 42px; text-align: center; }
        .header-logo { width: 76px; height: 76px; border-radius: 50%; margin-bottom: 8px; }
        .coop { font-size: 16px; font-weight: bold; color: #065f46; text-transform: uppercase; letter-spacing: 1px; }
        .addr { font-size: 11px; color: #475569; margin-bottom: 18px; }
        .title { font-size: 28px; font-weight: bold; color: #1e293b; letter-spacing: 2px; margin: 12px 0; }
        .cert-no { font-size: 12px; color: #b45309; font-weight: bold; margin-bottom: 18px; }
        .body-text { font-size: 13px; line-height: 1.8; margin: 16px auto; max-width: 620px; }
        .member-name { font-size: 22px; font-weight: bold; color: #065f46; text-decoration: underline; margin: 10px 0; }
        .summary { margin: 20px auto; width: 75%; border-collapse: collapse; font-size: 12px; }
        .summary td { border: 1px solid #cbd5e1; padding: 8px 12px; }
        .sig-table { width: 100%; margin-top: 38px; font-size: 12px; }
        .sig-table td { width: 50%; text-align: center; padding-top: 24px; }
        .line { border-top: 1px solid #334155; width: 220px; margin: 0 auto 6px auto; }
    </style>
</head>
<body>
    <div class="frame">
        @if (file_exists($logoPath))
            <img src="{{ $logoPath }}" alt="SADACO Logo" class="header-logo">
        @endif
        <div class="coop">{{ config('sadaco.cooperative.name') }}</div>
        <div class="addr">{{ config('sadaco.cooperative.address') }}</div>

        <div class="title">CERTIFICATE OF SHARE CAPITAL</div>
        <div class="cert-no">Certificate No.: {{ $certificate->certificate_number }}</div>

        <div class="body-text">
            This certifies that
            <div class="member-name">{{ $certificate->user?->name }}</div>
            (Member Code: <strong>{{ $certificate->user?->memberProfile?->member_code ?? 'N/A' }}</strong>)
            has fully paid their Annual Share Capital Pledge for the year
            <strong>{{ $certificate->annualSharePledge?->pledge_year }}</strong>
            and is the registered owner of the following paid-up shares of
            <strong>{{ config('sadaco.cooperative.name') }}</strong>:
        </div>

        <table class="summary">
            <tr>
                <td><strong>Number of Shares</strong></td>
                <td>{{ number_format($certificate->shares_count) }} Shares</td>
                <td><strong>Par Value</strong></td>
                <td>PHP {{ number_format((float) $certificate->par_value, 2) }}</td>
            </tr>
            <tr>
                <td><strong>Total Paid-Up Value</strong></td>
                <td><strong>PHP {{ number_format((float) $certificate->total_amount, 2) }}</strong></td>
                <td><strong>Date Issued</strong></td>
                <td>{{ $certificate->issued_at?->format('F d, Y') }}</td>
            </tr>
        </table>

        <table class="sig-table">
            <tr>
                <td>
                    <div class="line"></div>
                    <strong>{{ $certificate->issuer?->name ?? 'Authorized SADACO Officer' }}</strong><br>
                    Issued / Verified By
                </td>
                <td>
                    <div class="line"></div>
                    <strong>Chairperson / Board of Directors</strong><br>
                    San Agustin DAVSUR Agriculture Cooperative
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
