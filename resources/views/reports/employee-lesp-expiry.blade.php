<!DOCTYPE html>
<html>
@php
    use Carbon\Carbon;
@endphp

<head>
    <meta charset="utf-8">
    <title>License to Exercise Security Profession Expiry Report</title>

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
            font-size: 9px;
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

        .page-number {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 8px;
            color: #666;
            padding: 5px 0;
            border-top: 1px solid #ddd;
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
    @php
        $sortLabels = [
            'last_name' => 'Last Name',
            'hire_date' => 'Date Hired',
        ];
    @endphp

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
        <br>
    </div> --}}

    @include('reports._header')

    <div class="title-bar">LICENSE TO EXERCISE SECURITY PROFESSION
        EXPIRY REPORT</div>
    <div class="sub-title">Generated on: {{ now()->format('F d, Y') }}</div>
    <div class="sub-title">Location: {{ $pLocationName }}</div>
    <div class="sub-title">Date Range:
        {{ $pDateRange == 'custom' ? $pFromDate . ' to ' . $pToDate : $pDateRange }}</div>

    {{-- DETAILS --}}
    <div class="section">
        {{-- <div class="section-title">Report Details</div> --}}
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>ID</th>
                    <th>First Name</th>
                    <th>Middle Name</th>
                    <th>Last Name</th>
                    <th>LESP ID</th>
                    <th>Badge Number</th>
                    <th>Expiry Date</th>
                </tr>
            </thead>
            <tbody>

                @foreach ($employees as $employee)
                    @php
                        $statuses = [
                            0 => 'Inactive',
                            1 => 'Active',
                            2 => 'On Leave',
                            3 => 'Resigned',
                            4 => 'Retired',
                            5 => 'Terminated',
                        ];
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $employee->employee_code }}</td>
                        <td>{{ $employee->first_name }}</td>
                        <td>{{ $employee->middle_name }}</td>
                        <td>{{ $employee->last_name }}</td>
                        <td>{{ $employee->employeeIds->first()->id_number ?? '' }}</td>
                        <td>{{ $employee->employeeIds->first()->badge ?? '' }}</td>
                        <td>{{ $employee->employeeIds->first()->expiry_date ? Carbon::parse($employee->employeeIds->first()->expiry_date)->format('m/d/Y') : '' }}
                        </td>
                    </tr>
                @endforeach

                @if ($employees->isEmpty())
                    <tr>
                        <td colspan="8" style="text-align: center; font-size: 11px; color: #555">No LESP expiry
                            records found.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
        <p style="text-align: center; font-size: 8px; color:#555"><i>***Nothing Follows***</i></p>

        {{-- <div class="page-number">
            Page {PAGE_NUM} of {PAGE_COUNT} | Generated on {{ now()->format('F d, Y') }}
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
