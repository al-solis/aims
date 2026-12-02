<!DOCTYPE html>
<html>
@php
    use Carbon\Carbon;
@endphp

<head>
    <meta charset="utf-8">
    <title>Supplies Receiving Form</title>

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
    <div class="title-bar">SUPPLIES RECEIVING FORM</div>
    {{-- <div class="sub-title">Receiving No: {{ $receiving->transaction_number }} @if ($receiving->status == 2)
            <span style="color: red; font-weight: bold;">(Voided)</span>
        @endif
    </div> --}}
    {{-- <div class="sub-title">Date: {{ Carbon::parse($receiving->received_date)->format('F j, Y') }}</div> --}}

    {{-- TRANSFER INFO --}}
    <div class="section">
        <div class="section-title">Receiving Information</div>
        <table>
            <tr>
                <td width="25%"><strong>Description:</strong></td>
                <td width="75%">
                    {{ $receiving->description ?? '' }}
                </td>

                <td width="25%"><strong>Reference:</strong></td>
                <td width="75%">
                    {{ $receiving->reference ?? '' }}
                </td>
            </tr>
            <tr>
                <td><strong>Supplier:</strong></td>
                <td>{{ $receiving->supplier_id ? $receiving->supplier->name : '' }}</td>

                <td><strong>Received By:</strong></td>
                <td>{{ $receiving->received_by ? $receiving->receiver->last_name . ', ' . $receiving->receiver->first_name . ' ' . $receiving->receiver->middle_name : '' }}
                </td>
            </tr>
            <tr>
                <td><strong>Additional Information:</strong></td>
                <td colspan="3">{{ $receiving->remarks ?? '' }}</td>
            </tr>
        </table>
    </div>

    {{-- TRANSFER DETAILS --}}
    <div class="section">
        <div class="section-title">Receipt Details</div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Description</th>
                    <th>Qty</th>
                    <th>UOM</th>
                    <th class="text-right">Purchase Cost</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @php $grandTotal = 0; @endphp

                @foreach ($receiving->details as $detail)
                    @php
                        $grandTotal += $detail->total_price;
                    @endphp

                    <tr>
                        <td>{{ $detail->product->code ?? '' }}</td>
                        <td>{{ $detail->product->name ?? '' }}</td>
                        <td class="text-right">{{ number_format($detail->quantity, 2) }}</td>
                        <td>{{ $detail->uom->name ?? 'N/A' }}</td>
                        <td class="text-right">{{ number_format($detail->unit_price, 2) }}</td>
                        <td class="text-right">{{ number_format($detail->total_price, 2) }}</td>
                    </tr>
                @endforeach

                @if ($receiving->details->isEmpty())
                    <tr>
                        <td colspan="6" style="text-align: center; font-size: 11px; color: #555">No receipt
                            details found.</td>
                    </tr>
                @endif
                <tr>
                    <td colspan="5" class="text-right"><strong>Grand Total</strong></td>
                    <td class="text-right"><strong>{{ number_format($grandTotal, 2) }}</strong></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="footer">

        {{-- RECEIVED BY --}}
        <div class="signature">
            <div class="signature-label" style="text-align:left;">
                Received by:
            </div>
            <br>
            <br>
            <br>
            <div class="signature-area">
                {{-- LINE --}}
                <div class="signature-line"></div>

                {{-- NAME --}}
                <div class="signature-name">
                    <strong>
                        @if ($receiving->received_by)
                            {{ strtoupper(
                                $receiving->receiver->first_name .
                                    ' ' .
                                    substr($receiving->receiver->middle_name ?? '', 0, 1) .
                                    '. ' .
                                    $receiving->receiver->last_name,
                            ) }}
                        @endif
                    </strong>
                </div>
            </div>

            <div class="signature-position">
                {{ $receiving->receiver?->position ?? '' }}
            </div>

            <br>
            <div style="text-align:left">
                Date: {{ Carbon::parse($receiving->received_date)->format('F j, Y') }}
            </div>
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
