<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>{{ $mr->mr_number }}</title>
    <style>
        @page {
            margin: 36px 40px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111;
        }

        h1 {
            font-size: 18px;
            text-align: center;
            margin: 0 0 2px;
            letter-spacing: 1px;
        }

        .company {
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 14px;
        }

        .void {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #b91c1c;
            text-align: center;
            font-weight: bold;
            padding: 6px;
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta td {
            padding: 3px 0;
            vertical-align: top;
        }

        .meta .label {
            width: 95px;
            color: #555;
        }

        .items {
            margin-top: 14px;
        }

        .items th {
            background: #f1f5f9;
            border: 1px solid #94a3b8;
            padding: 5px;
            text-align: left;
            font-size: 10px;
        }

        .items td {
            border: 1px solid #94a3b8;
            padding: 5px;
            vertical-align: top;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .note {
            margin: 14px 0 4px;
            line-height: 1.5;
            text-align: justify;
        }

        .sign {
            margin-top: 38px;
        }

        .sign td {
            width: 33%;
            text-align: center;
            vertical-align: bottom;
            padding: 0 12px;
        }

        .line {
            border-top: 1px solid #111;
            margin-top: 34px;
            padding-top: 3px;
            font-weight: bold;
        }

        .role {
            font-size: 9px;
            color: #555;
        }

        .foot {
            margin-top: 26px;
            font-size: 9px;
            color: #666;
        }
    </style>
    @include('reports._style')
</head>

<body>
    @php
        use App\Models\CompanyInformation;

        $company = CompanyInformation::current();
    @endphp

    @include('reports._header')

    <div class="info-bar">{{ $sequence->prefix }}</div>

    <div class="title-bar">MEMORANDUM RECEIPT</div>

    @if ($mr->isVoid())
        <div class="void">VOID — {{ $mr->voided_at?->format('M d, Y') }}@if ($mr->void_reason)
                · {{ $mr->void_reason }}
            @endif
        </div>
    @endif

    <table class="meta no-border-table" style="margin-top: 12px;">
        <tr>
            <td class="label" style="width: 80px;">OFFICE/ DETACHMENT</td>
            <td>{{ $employee->location?->name ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label" style="width: 80px;">LOCATION/ ADDRESS</td>
            <td>{{ $employee->location?->address ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label" style="width: 80px;">EMPLOYEE</td>
            <td><strong>{{ trim($employee->first_name . ' ' . $employee->middle_name . ' ' . $employee->last_name) }}</strong>
            </td>
        </tr>
        <tr>
            <td class="label" style="width: 80px;">MR No.</td>
            <td><strong>{{ $mr->mr_number }}</strong></td>
        </tr>
        {{-- <tr>
            <td class="label">MR No.</td>
            <td><strong>{{ $mr->mr_number }}</strong></td>
            <td class="label">Date issued</td>
            <td>{{ $mr->issued_date?->format('F d, Y') }}</td>
        </tr>
        <tr>
            <td class="label">Issued to</td>
            <td><strong>{{ trim($employee->first_name . ' ' . $employee->middle_name . ' ' . $employee->last_name) }}</strong>
            </td>
            <td class="label">Employee code</td>
            <td>{{ $employee->employee_code }}</td>
        </tr>
        <tr>
            <td class="label">Position</td>
            <td>{{ $positionName ?: '—' }}</td>
            <td class="label">Location</td>
            <td>{{ $employee->location?->name ?: '—' }}</td>
        </tr> --}}
    </table>

    <p class="instructions" style="text-align: justify">
        I acknowledge to have received from {{ $company->registered_name }} the property/properties listed below,
        in good working condition and for official company use. I accept responsibility for the proper care,
        safekeeping, and authorized use of the property issued to me.
    </p>

    <table class="items">
        <thead>
            <tr>
                <th style="text-align: center; width: 24px;">NO</th>
                <th style="text-align: center;">ASSET NO.</th>
                <th style="text-align: center;">PROPERTY DESCRIPTION</th>
                {{-- <th>Serial no.</th> --}}
                <th style="text-align: center; width: 80px;">COST</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($mr->items as $i => $item)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td>{{ $item->asset_code }}</td>
                    <td>
                        <strong>{{ $item->name }}</strong>
                        @if ($item->category_name)
                            <br><span class="role">{{ $item->category_name }}</span>
                        @endif
                        @if ($item->description)
                            <br>{{ $item->description }}
                        @endif
                    </td>
                    {{-- <td>{{ $item->serial ?: '—' }}</td> --}}
                    <td class="right">{{ $item->cost !== null ? number_format($item->cost, 2) : '—' }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="3" class="right"><strong>Total ({{ $mr->items->count() }}
                        {{ \Illuminate\Support\Str::plural('item', $mr->items->count()) }})</strong></td>
                <td class="right"><strong>{{ number_format($mr->items->sum('cost'), 2) }}</strong></td>
            </tr>
        </tbody>
    </table>

    @if ($mr->remarks)
        <p class="note"><strong>Remarks:</strong> {{ $mr->remarks }}</p>
    @endif

    <br>
    <div class="title-bar">EMPLOYEE ACCOUNTABILITY AND AUTHORITY TO DEDUCT</div>

    <p class="instructions" style="text-align: justify">
        I accept full responsibility for the proper use, care, custody, and safekeeping of the property/properties
        issued to me. I shall immediately report any loss, damage, or unauthorized use and return the property upon
        request, transfer, reassignment, or separation from the Company, in accordance with {{ $company->trade_name }}
        policies.
    </p>

    <p class="instructions" style="text-align: justify">
        In the event that the issued property is lost, unreturned, missing, damaged, or mismanaged due to my proven
        negligence or fault, I hereby authorize {{ $company->registered_name }} to deduct the fair and reasonable
        depreciated value or actual repair/replacement cost of the equipment directly from my salary, allowances,
        bonuses, or final separation pay.
    </p>

    <table class="sign no-border-table">
        <tr>
            <td>
                <div style="text-align: left;">Issued by:</div>
                <br>
                <div class="line">{{ $mr->creator ? $mr->creator->fname . ' ' . $mr->creator->lname : '' }}</div>
                <div>{{ $mr->creator_position ?? '—' }} </div>
            </td>
            <td>
                <div style="text-align: left;">Received by:</div>
                <br>
                <div class="line">{{ trim($employee->first_name . ' ' . $employee->last_name) }}</div>
                <div>{{ $employee->employeePosition?->name ?? '—' }}</div>
            </td>
            <td>
                <div style="text-align: left;">Date Received:</div>
                <br>
                <div class="line">&nbsp;</div>
                <br>
            </td>
        </tr>
        <tr>
            <td>
                <div style="text-align: left;">Noted by:</div>
                <br>
                <div class="line"></div>
            </td>
        </tr>
    </table>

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
