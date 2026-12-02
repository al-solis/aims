<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Employee Clearance Report</title>

    <style>
        @page {
            margin-top: 0.1in;
            margin-right: 0.5in;
            margin-bottom: 0.2in;
            margin-left: 0.5in;
        }

        body {
            /* font-family: DejaVu Sans, sans-serif;  */
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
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
            width: 45%;
            display: inline-block;
            text-align: center;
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
    <div class="title-bar">EMPLOYEE CLEARANCE FORM</div>
    <table class="control-section" style="border: 0;">
        <tr style="border: 0;">
            <td style="width: 50%; border: 0;">
                Request No.: <span class="control-val">{{ $clearance->request_number }} @if ($clearance->status == '4')
                        <span style="color: red; font-weight: bold;">(Cancelled)</span>
                    @endif
                </span>
            </td>
            <td style="width: 50%; text-align: right; border: 0;">
                DATE: <span class="control-val">{{ $clearance->created_at->format('F d, Y') }}</span>
            </td>
        </tr>
    </table>

    {{-- EMPLOYEE INFO --}}
    <div class="section">
        <div class="section-title">Employee Information</div>
        <table>
            <tr>
                <td width="25%"><strong>Name:</strong></td>
                <td width="75%">
                    {{ $clearance->employee->last_name }},
                    {{ $clearance->employee->first_name }}
                    {{ $clearance->employee->middle_name }}
                </td>
            </tr>
            <tr>
                <td><strong>Department:</strong></td>
                <td>{{ $clearance->employee->location->description ?? 'N/A' }}</td>
            </tr>
        </table>
    </div>

    {{-- CLEARANCE DETAILS --}}
    <div class="section">
        <div class="section-title">Accountability Details</div>

        <table>
            <thead>
                <tr>
                    <th>Asset</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Purchase Price</th>
                    <th class="text-right">Actual Price</th>
                    <th class="text-right">Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @php $grandTotal = 0; @endphp

                @foreach ($clearance->clearance_details as $detail)
                    @php
                        $grandTotal += $detail->total;

                        $statusText = match ($detail->status) {
                            '1' => 'Returned',
                            '2' => 'Damaged',
                            '3' => 'Lost',
                            default => 'Pending',
                        };

                        $statusClass = match ($detail->status) {
                            '1' => 'status-returned',
                            '2' => 'status-damaged',
                            '3' => 'status-lost',
                            default => 'status-pending',
                        };
                    @endphp

                    <tr>
                        <td>{{ $detail->asset->name ?? 'N/A' }}</td>
                        <td class="text-right">{{ number_format($detail->quantity, 2) }}</td>
                        <td class="text-right">{{ number_format($detail->purchase_cost, 2) }}</td>
                        <td class="text-right">{{ number_format($detail->actual_cost, 2) }}</td>
                        <td class="text-right">{{ number_format($detail->total, 2) }}</td>
                        <td class="{{ $statusClass }}">{{ $statusText }}</td>
                    </tr>
                @endforeach

                @if ($clearance->clearance_details->isEmpty())
                    <tr>
                        <td colspan="6" style="text-align: center; font-size: 11px; color: #555">No asset
                            details found.</td>
                    </tr>
                @endif
                <tr>
                    <td colspan="4" class="text-right"><strong>Grand Total</strong></td>
                    <td class="text-right"><strong>{{ number_format($grandTotal, 2) }}</strong></td>
                    <td></td>
                </tr>
            </tbody>
        </table>


    </div>
    <p style="text-align: center; font-size: 11px; color:#555">This clearance certificate is valid only when properly
        signed
        and dated.</p>

    {{-- SIGNATURES --}}
    <div class="footer">
        <div class="signature">
            ___________________________<br>
            Employee Signature
        </div>
        <div class="signature" style="float:right;">
            ___________________________<br>
            Authorized Officer
        </div>
    </div>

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
