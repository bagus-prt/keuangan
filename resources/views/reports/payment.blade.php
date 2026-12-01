<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 16mm 16mm 18mm; }
        body { color: #111827; font: 9pt "DejaVu Sans", sans-serif; }
        .logo { text-align: right; }
        .logo img { width: 42mm; height: auto; }
        h1 { margin: 14pt 0 4pt; text-align: center; font-size: 14pt; }
        .period { margin: 0 0 16pt; text-align: center; font-size: 10pt; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { padding: 6pt 4pt; border-bottom: .5pt solid #d8dee7; text-align: left; vertical-align: top; overflow-wrap: break-word; }
        th { background: #f1f5f9; }
        .number { width: 22pt; text-align: center; }
        .amount { text-align: right; white-space: nowrap; }
        .total td { border-top: 1pt solid #aab4c3; font-weight: bold; }
    </style>
</head>
<body>
    @php
        $numeric = ['count', 'submitted', 'approved', 'transferred'];
        $format = static function (string $key, mixed $value) use ($numeric): string {
            if (! in_array($key, $numeric, true)) {
                return (string) ($value ?? '—');
            }

            $number = (float) $value;

            return ($key === 'count' ? '' : 'Rp ').number_format($number, floor($number) === $number ? 0 : 2, ',', '.');
        };
    @endphp
    <div class="logo"><img src="data:image/jpeg;base64,{{ $logo }}" alt="Bintang Maraga Lintas Media"></div>
    <h1>{{ mb_strtoupper($title) }}</h1>
    <p class="period">Periode {{ $periodLabel }}</p>
    <table>
        <thead>
            <tr>
                <th class="number">No.</th>
                @foreach ($columns as $key => $label)
                    <th @class(['amount' => in_array($key, $numeric, true)])>{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="number">{{ $loop->iteration }}</td>
                    @foreach ($columns as $key => $label)
                        <td @class(['amount' => in_array($key, $numeric, true)])>{{ $format($key, $row[$key] ?? null) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 1 }}">Tidak ada data untuk periode dan filter ini.</td></tr>
            @endforelse
            @if ($totals)
                <tr class="total">
                    <td></td>
                    @foreach ($columns as $key => $label)
                        <td @class(['amount' => in_array($key, $numeric, true)])>
                            {{ array_key_exists($key, $totals) ? $format($key, $totals[$key]) : ($loop->first ? 'Total' : '') }}
                        </td>
                    @endforeach
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
