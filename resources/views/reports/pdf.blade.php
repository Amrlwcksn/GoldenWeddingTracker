<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} — {{ config('gwt.brand.name') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1c1917; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { font-size: 12px; margin: 18px 0 6px; }
        p { margin: 2px 0; }
        .muted { color: #78716c; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #e7e5e4; padding: 5px 6px; text-align: left; vertical-align: top; word-break: break-word; }
        th { background: #f5f5f4; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) td { background: #fafaf9; }
        .header { border-bottom: 2px solid #b8860b; padding-bottom: 10px; margin-bottom: 12px; }
        .footer { margin-top: 16px; border-top: 1px solid #e7e5e4; padding-top: 6px; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $title }}</h1>
        <p class="muted">{{ config('gwt.brand.organizer') }} · {{ config('gwt.brand.name') }}</p>
        <p class="muted">Dicetak {{ $generatedAt }} · {{ config('gwt.brand.currency') }}</p>
    </div>

    @if (count($filterSummary) > 0)
        <h2>Filter</h2>
        <p>{{ implode(' · ', $filterSummary) }}</p>
    @endif

    <h2>Data laporan ({{ count($rows) }} baris)</h2>
    @if (count($rows) === 0)
        <p class="muted">Tidak ada data yang cocok dengan filter.</p>
    @else
        <table>
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell !== '' ? $cell : '—' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Dokumen ini dihasilkan otomatis dari data yang tersedia pada saat cetak dan bersifat informatif.
    </div>
</body>
</html>
