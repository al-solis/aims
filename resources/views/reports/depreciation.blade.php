@php
    $s = $schedule['summary'];
    $money = fn($v) => number_format($v, 2);
@endphp
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Depreciation Schedule - {{ $asset->asset_code }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #111;
        }

        h1 {
            font-size: 15px;
            margin: 0 0 2px;
        }

        .sub {
            color: #555;
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .info td {
            padding: 2px 6px 2px 0;
            vertical-align: top;
        }

        .info .k {
            color: #555;
            width: 18%;
        }

        .grid th,
        .grid td {
            border: 1px solid #999;
            padding: 3px 5px;
        }

        .grid th {
            background: #eee;
            text-align: center;
        }

        .r {
            text-align: right;
        }

        .c {
            text-align: center;
        }

        .note {
            margin-top: 8px;
            color: #555;
            font-size: 8px;
        }

        tr {
            page-break-inside: avoid;
        }

        thead {
            display: table-header-group;
        }
    </style>
    @include('reports._style')
</head>

<body>
    @include('reports._header')
    <h1>Depreciation Schedule</h1>
    <div class="sub">{{ $asset->asset_code }} &mdash; {{ $asset->name }}</div>

    @if (!$schedule['ready'])
        <p>No schedule available. Missing: {{ implode(', ', $schedule['missing']) }}.</p>
    @else
        <table class="info no-border-table">
            <tr>
                <td class="k">Category</td>
                <td>{{ $asset->category->name ?? '-' }}</td>
                <td class="k">Acquisition Cost</td>
                <td>{{ $money($s['cost']) }}</td>
            </tr>
            <tr>
                <td class="k">Supplier</td>
                <td>{{ $asset->supplier->name ?? '-' }}</td>
                <td class="k">Salvage Value</td>
                <td>{{ $money($s['salvage']) }}</td>
            </tr>
            <tr>
                <td class="k">ETR No.</td>
                <td>{{ $asset->etr_no ?: '-' }}</td>
                <td class="k">Depreciable Amount</td>
                <td>{{ $money($s['depreciable']) }}</td>
            </tr>
            <tr>
                <td class="k">Placed in Service</td>
                <td>{{ $s['placed_in_service']->format('M d, Y') }}</td>
                <td class="k">Monthly Depreciation</td>
                <td>{{ $money($s['monthly']) }}</td>
            </tr>
            <tr>
                <td class="k">Depreciation Period</td>
                <td>{{ $s['start']->format('M Y') }} to {{ $s['end']->format('M Y') }} ({{ $s['months'] }} months)
                </td>
                <td class="k">As of {{ $s['as_of']->format('M d, Y') }}</td>
                <td>Accum. {{ $money($s['accumulated_to_date']) }} / NBV {{ $money($s['book_value_to_date']) }}</td>
            </tr>
        </table>

        <br>
        <table class="grid">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Period</th>
                    <th>Beginning Book Value</th>
                    <th>Depreciation Expense</th>
                    <th>Accumulated Depreciation</th>
                    <th>Ending Book Value</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($schedule['rows'] as $row)
                    <tr>
                        <td class="c">{{ $row['no'] }}</td>
                        <td class="c">{{ $row['period_end']->format('M Y') }}</td>
                        <td class="r">{{ $money($row['beginning']) }}</td>
                        <td class="r">{{ $money($row['expense']) }}</td>
                        <td class="r">{{ $money($row['accumulated']) }}</td>
                        <td class="r">{{ $money($row['ending']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="note">
            Straight-line method, monthly, full-month convention. The last month absorbs rounding so the book value ends
            at the salvage value.
        </div>
    @endif

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont('Helvetica', 'normal');
            $size = 8;
            $y    = $pdf->get_height() - 30;

            // Left: date and time generated
            $generated = "Generated: " . \Carbon\Carbon::now()->format('F j, Y g:i A');
            $pdf->page_text(36, $y, $generated, $font, $size, [0.2, 0.2, 0.2]);

            // Right: page number
            $text = "Page {PAGE_NUM} of {PAGE_COUNT}";
            $x    = $pdf->get_width() - 80;
            $pdf->page_text($x, $y, $text, $font, $size, [0.2, 0.2, 0.2]);
        }
    </script>
</body>

</html>
