<!DOCTYPE html>
<html>
@php
    use Carbon\Carbon;
    use Illuminate\Support\Str;
@endphp

<head>
    <meta charset="utf-8">
    <title>Supplies Transmittal</title>

    <style>
        @page {
            margin-top: 0.1in;
            margin-right: 0.5in;
            margin-bottom: 0.2in;
            margin-left: 0.5in;
        }

        body {
            /* font-family: DejaVu Sans, sans-serif; */
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
        }

        .title {
            font-size: 18px;
            font-weight: bold;
            margin-top: 5px;
        }

        .sub-title {
            font-size: 12px;
            color: #555;
        }

        .section {
            margin-top: 20px;
        }

        .section-title {
            font-weight: bold;
            margin-bottom: 8px;
            border-bottom: 1px solid #000;
            padding-bottom: 3px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table th,
        table td {
            border: 1px solid #ccc;
            padding: 6px;
            text-align: left;
        }

        table th {
            background-color: #f2f2f2;
        }

        .text-right {
            text-align: right;
        }

        .footer {
            margin-top: 40px;
        }

        .signature {
            margin-top: 50px;
            width: 30%;
            display: inline-block;
            text-align: center;
        }

        .page-number {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: left;
            font-size: 8px;
            color: #666;
            padding: 5px 0;
            border-top: 1px solid #ddd;
        }


        .status-returned {
            color: green;
            font-weight: bold;
        }

        .status-damaged {
            color: orange;
            font-weight: bold;
        }

        .status-lost {
            color: red;
            font-weight: bold;
        }

        .status-pending {
            color: gray;
            font-weight: bold;
        }
    </style>
    @include('reports._style')
</head>

<body>

    {{-- HEADER --}}
    {{-- <div class="header">
        <table width="100%" style="border:0;">
            <tr>
                <td width="7%" style="border:0;">
                    <img src="{{ public_path('images/logo.png') }}" style="width:80px;">
                </td>
                <td width="93%" style="border:0; text-align:center;">
                    <div class="title">{{ env('APP_COMPANY_NAME') }}</div>
                    <div class="sub-title">{{ env('APP_COMPANY_ADDRESS') }}</div>
                    <div class="sub-title">{{ env('APP_COMPANY_CONTACT') }}</div>
                </td>
            </tr>
        </table>
    </div> --}}
    @include('reports._header')
    <br>
    <div class="title-bar">TRANSMITTAL NO.
        {{ Str::substr($issuances->issuance_number, -12) }} @if ($issuances->status == 0)
            <span style="color: red; font-weight: bold;">(Voided)</span>
        @endif
    </div>

    {{-- TRANSFER INFO --}}
    <div class="section">
        {{-- <div class="section-title">Issuance Information</div> --}}
        <table>
            <tr>
                <td width="25%"><strong>Date:</strong></td>
                <td colspan="3">
                    {{ Carbon::parse($issuances->issuance_date)->format('F j, Y') }}
                </td>
            </tr>
            <tr>
                <td width="25%"><strong>Transmitted To:</strong></td>
                <td colspan="3">
                    {{ $issuances->issuedTo->last_name ?? '' }}, {{ $issuances->issuedTo->first_name ?? '' }}
                    {{ $issuances->issuedTo->middle_name ?? '' }}
                </td>
            </tr>
            <tr>
                <td width="25%"><strong>Location:</strong></td>
                <td colspan="3">
                    {{ $issuances->Location->name ?? '' }}
                </td>
            </tr>
            <tr>
                <td width="25%"><strong>Purpose:</strong></td>
                <td colspan="3">{{ $issuances->purpose ?? '' }}</td>
            </tr>
            <tr>
                <td width="25%"><strong>Additional Information:</strong></td>
                <td colspan="3">{{ $issuances->remarks ?? '' }}</td>
            </tr>
        </table>
    </div>

    {{-- TRANSFER DETAILS --}}
    <div class="section">
        <div class="section-title">Particulars</div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Description</th>
                    <th>UOM</th>
                    <th>Qty</th>
                </tr>
            </thead>
            <tbody>
                @php $grandTotal = 0; @endphp

                @foreach ($issuances->details as $detail)
                    @php
                        $grandTotal += $detail->total_cost;
                    @endphp

                    <tr>
                        <td>{{ $detail->supply->code ?? '' }}</td>
                        <td>{{ $detail->supply->name ?? '' }}</td>
                        <td>{{ $detail->uom->name ?? 'N/A' }}</td>
                        <td class="text-right">{{ number_format($detail->quantity, 2) }}</td>
                    </tr>
                @endforeach

                @if ($issuances->details->isEmpty())
                    <tr>
                        <td colspan="6" style="text-align: center; font-size: 11px; color: #555">No issuance
                            details found.</td>
                    </tr>
                @endif
                {{-- <tr>
                    <td colspan="5" class="text-right"><strong>Grand Total</strong></td>
                    <td class="text-right"><strong>{{ number_format($grandTotal, 2) }}</strong></td>
                </tr> --}}
            </tbody>
        </table>
    </div>

    {{-- <p style="text-align: center; font-size: 11px; color:#555">This clearance certificate is valid only when properly
        signed
        and dated.</p> --}}
    {{-- SIGNATURES --}}
    <div class="footer">
        <div class="signature">
            Prepared By:<br><br>
            <br>
            {{-- <strong><u>{{ env('ARE_PREPARED_BY') }}</u></strong><br> --}}
            {{-- {{ env('ARE_PREPARED_BY_POSITION') }} --}}
            @if ($preparedBy)
                <strong><u>{{ $preparedBy->first_name ?? '' }} {{ ucfirst($preparedBy->middle_name) ?? '' }}.
                        {{ $preparedBy->last_name ?? '' }}</u></strong><br>
                {{ $preparedBy->position ?? '' }}
            @else
                <strong><u>{{ env('ARE_PREPARED_BY') }}</u></strong><br>
                {{ env('ARE_PREPARED_BY_POSITION') }}
            @endif

        </div>

        <div class="signature">
            Transmitted By:<br><br>
            <br>
            ___________________________<br>
            Signature Over Printed Name
        </div>

        <div class="signature" style="right;">
            Received By:<br><br>
            <br>
            ___________________________<br>
            Signature Over Printed Name
            <br>
        </div>
    </div>

    {{-- <div class="page-number">
        Generated on {{ now()->format('F d, Y') }}
    </div> --}}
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
