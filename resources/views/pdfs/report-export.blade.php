<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $reportTitle }} — SADACO</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 22px; font-size: 10px; }
        .header { border-bottom: 2px solid #064e3b; padding-bottom: 8px; margin-bottom: 14px; }
        .header table { width: 100%; }
        .logo { width: 50px; height: 50px; border-radius: 50%; }
        .coop { font-size: 13px; font-weight: bold; color: #064e3b; }
        .title { font-size: 14px; font-weight: bold; margin: 8px 0 4px 0; color: #1e293b; }
        .meta { font-size: 9px; color: #475569; margin-bottom: 12px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        table.data th { background: #f1f5f9; font-weight: bold; color: #334155; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td style="width: 60px;">
                    @if (file_exists($logoPath))
                        <img src="{{ $logoPath }}" alt="SADACO Logo" class="logo">
                    @endif
                </td>
                <td>
                    <div class="coop">{{ config('sadaco.cooperative.name') }}</div>
                    <div style="font-size: 9px; color: #475569;">{{ config('sadaco.cooperative.address') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="title">{{ $reportTitle }}</div>
    <div class="meta">
        Generated: {{ now()->format('F d, Y h:i A') }}
        @if ($from || $to)
            &middot; Filter Period: {{ $from ?: 'Beginning' }} to {{ $to ?: 'Present' }}
        @endif
        &middot; Rows: {{ count($rows) }}
    </div>

    <table class="data">
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" style="text-align: center; color: #64748b; padding: 14px;">
                        No records found for this report period.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
