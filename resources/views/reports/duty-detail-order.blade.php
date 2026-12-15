<!DOCTYPE html>
<html>
@php
    use Carbon\Carbon;

    /*
    |--------------------------------------------------------------------------
    | MANUAL PAGINATION (DomPDF cannot continue a rowspan across pages)
    |--------------------------------------------------------------------------
    | Rows are packed into "pages". Each page is rendered as its own table with
    | its own header, and the location / employee rowspans are computed per page,
    | so a merged cell never crosses a page break.
    |
    | Tune these two numbers to match your paper size / font size:
    |   $firstPageCapacity  = table rows that fit on page 1 (it also holds the
    |                         header text and paragraphs 1-4)
    |   $otherPageCapacity  = table rows that fit on each following page
    | One firearm row = 1 unit. An employee is never split across pages.
    */
    $firstPageCapacity = 14;
    $otherPageCapacity = 18;

    $pages = [];
    $current = [];
    $used = 0;
    $capacity = $firstPageCapacity;

    foreach ($employees as $location => $empGroup) {
        foreach ($empGroup as $empId => $empRows) {
            $size = max($empRows->count(), 1);

            if ($used > 0 && $used + $size > $capacity) {
                $pages[] = $current;
                $current = [];
                $used = 0;
                $capacity = $otherPageCapacity;
            }

            $current[] = [
                'location' => (string) $location,
                'rows' => $empRows,
                'size' => $size,
            ];
            $used += $size;
        }
    }

    if (!empty($current)) {
        $pages[] = $current;
    }
@endphp

<head>
    <meta charset="utf-8">
    <title>Duty Detail Order</title>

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
            font-size: 10px;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 10px;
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

        tr {
            page-break-inside: avoid;
        }

        /* every table after the first starts on a new page */
        table.ddo-table.page-break {
            page-break-before: always;
        }

        .shift-cell {
            white-space: nowrap;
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
            vertical-align: top;
        }

        .signature-line {
            position: relative;
            width: 280px;
            height: 55px;
            margin: 0 auto;
        }

        .signature-image {
            position: absolute;
            width: 80px;
            height: auto;
            left: 50%;
            transform: translateX(-50%);
            bottom: -5px;
            z-index: 2;
        }

        .line {
            position: absolute;
            width: 280px;
            left: 0;
            bottom: 5px;
            border-bottom: 1px solid #000;
            z-index: 1;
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

        .no-space p {
            margin: 0;
            padding: 0;
            text-align: justify;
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

    <div class="info-bar">{{ $formSeries }}</div>

    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <strong>
                DUTY DETAIL ORDER NO.
                <u>{{ $ddoFormatted }}</u>
            </strong>
        </div>

        <div style="text-align: right">
            Date:
            <strong>
                <u>{{ Carbon::now()->format('j F Y') }}</u>
            </strong>
        </div>
    </div>

    <div class="no-space">
        <p>1. Reference</p>
        <ol type="a" style="margin: 0 0 0 25px; padding: 0;">
            <li>DOLE Department Order No. 150-16</li>
            <li>Republic Act 10591, as amended, "Comprehensive Firearms and Ammunitions
                Regulations
                Act"; and</li>
            <li>Rule 39 Section 154-156 of Republic Act No. 11917, "Strengthening the Private
                Security Industry Services
                Act".</li>
        </ol>
        <p>2. Purpose of Detail: <strong><u>Post Security Service Duties.</u></strong></p>
        <p>3. Duration/ Inclusive Dates of Detail: From
            <strong><u>{{ Carbon::parse($pFromDate)->format('F j, Y') }} </u></strong> to
            <strong><u>{{ Carbon::parse($pToDate)->format('F j, Y') }}</u></strong>
        </p>
        <p>4. The following security personnel is/are hereby assigned to render post security service duties in place/s
            indicated and are hereby issued agency/company/government owned firearms (FAs):</p>
    </div>

    {{-- DETAILS --}}
    <div>
        @forelse ($pages as $pageIndex => $pageUnits)
            <table class="ddo-table {{ $pageIndex > 0 ? 'page-break' : '' }}" border="1" cellspacing="0"
                cellpadding="5" style="width:100%; border-collapse:collapse; text-align:center;">
                <thead>
                    <tr>
                        <th rowspan="2">NAME OF GUARDS</th>
                        <th rowspan="2">DESIGNATION</th>
                        <th rowspan="2">SPECIFIC POST/ STATION</th>
                        <th rowspan="2" style="text-align: center; width: 150px">TIME OF SHIFT</th>
                        <th colspan="4" style="text-align: center">FIREARMS INFORMATION</th>
                    </tr>
                    <tr>
                        <th style="text-align: center">Kind</th>
                        <th style="text-align: center">Make/Cal</th>
                        <th style="text-align: center">Serial No</th>
                        <th style="text-align: center">License Validity</th>
                    </tr>
                </thead>

                <tbody>
                    {{-- group the employees of THIS page by location (order is preserved) --}}
                    @foreach (collect($pageUnits)->groupBy('location') as $location => $units)
                        @php
                            $locationRowspan = $units->sum('size');
                            $locationFirst = true;
                        @endphp

                        @foreach ($units as $unit)
                            @php
                                $empRows = $unit['rows'];
                                $empRowspan = $unit['size'];
                            @endphp

                            @foreach ($empRows as $row)
                                <tr>

                                    {{-- EMPLOYEE (only once per employee) --}}
                                    @if ($loop->first)
                                        <td rowspan="{{ $empRowspan }}">
                                            @if ($row->last_name != null)
                                                {{ $row->last_name }},
                                                {{ $row->first_name }}
                                                {{ $row->middle_name }}
                                            @endif
                                        </td>

                                        <td rowspan="{{ $empRowspan }}">
                                            {{ $row->position ?? '' }}
                                        </td>
                                    @endif

                                    {{-- LOCATION (only once per location, per page) --}}
                                    @if ($locationFirst)
                                        <td rowspan="{{ $locationRowspan }}" style="text-align: center;">
                                            {{ $row->location_name }}<br>
                                            {{ $row->location_address }}
                                        </td>
                                        @php $locationFirst = false; @endphp
                                    @endif

                                    {{-- TIME OF SHIFT --}}
                                    @if ($loop->first)
                                        <td rowspan="{{ $empRowspan }}" class="shift-cell">
                                            0700H-1900H <br>
                                            1900H-0700H
                                        </td>
                                    @endif

                                    {{-- FIREARM --}}
                                    <td>{{ $row->subcategory ?? '' }}</td>
                                    <td>{{ $row->caliber ?? '' }}</td>
                                    <td>{{ $row->serial ?? '' }}</td>
                                    <td>{{ Carbon::parse($row->expiration_date ?? '')->format('m/d/Y') }}</td>

                                </tr>
                            @endforeach
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        @empty
            <table class="ddo-table" border="1" cellspacing="0" cellpadding="5"
                style="width:100%; border-collapse:collapse; text-align:center;">
                <thead>
                    <tr>
                        <th>NAME OF GUARDS</th>
                        <th>DESIGNATION</th>
                        <th>SPECIFIC POST/ STATION</th>
                        <th>TIME OF SHIFT</th>
                        <th>FIREARMS INFORMATION</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="5" style="text-align:center;">No data found</td>
                    </tr>
                </tbody>
            </table>
        @endforelse

        <p>5. Specific Instructions:</p>
        <ol type="a">
            <li>Shall be issued by the Private Security Agency (PSA), Company Guard Force (CGF), and
                Government Security Force (GSF) Managers and/or the Security Officers to their posted
                security personnel while carrying/bearing of firearms.</li>
            <li>Shall serve as authority to bear the issued firearms while in the actual performance of
                guard duties in respective specific guard posts/establishment/compound of the
                principal/client, and prescribed uniform.</li>
            <li>Shall serves as authority to bear and transport firearms outside of the respective guard posts
                and official registered residence of the firearms for routine rotation, repair, new posting,
                recall of firearms, and escorting large amount of cash or valuables outside its specified
                post within 24 hours only. If is beyond 24 hours, a permit to transport is required to be
                issued by FEO.</li>
            <li>Shall be valid for (30) days, renewable until termination of the security contract with the
                principal/client;</li>
            <li>The issued firearms shall be licensed and a copy of this DDO shall be in the actual possession
                of the posted security personnel. Electronic copy of this DDO may be presented in lieu of the
                original during any inspections. Provided that the original copy is presented when required by
                an authorized PNP personnel; and
            </li>
            <li>Remarks:</li>
        </ol>
        <p style="margin-left: 25px;"><strong>"THIS IS NOT AN AUTHORITY TO BEAR FIREARM OUTSIDE THE PREMISES OF THE
                SPECIFIED POST/ESTABLISHMENT OF THE PRINCIPAL NOR SHALL THE FIREARM DESCRIBED HEREIN LEAVE
                THE POSTS/STATIONS OF THE PRINCIPAL."</strong></p>

        <p>6. For strict compliance.</p>
    </div>

    {{-- SIGNATURES --}}
    {{-- <div class="footer">
        <div class="signature">
            <div class="signature-line">
                <img src="{{ public_path('images/DDO1.png') }}" class="signature-image">
                <div class="line"></div>
            </div>
            <strong>{{ env('DDO_SIG1') }}</strong><br>
            {{ env('DDO_SIG1_POSITION') }}
        </div>

        <div class="signature" style="float:right;">
            <div class="signature-line">
                <img src="{{ public_path('images/DDO2.png') }}" class="signature-image">
                <div class="line"></div>
            </div>
            <strong>{{ env('DDO_SIG2') }}</strong><br>
            {{ env('DDO_SIG2_POSITION') }}
        </div>
    </div> --}}
    @php
        $signatureDataUri = function ($emp) {
            $code = trim($emp->employee_code ?? '');

            if ($code === '') {
                return null;
            }

            $path = public_path("images/{$code}.png");

            if (!is_file($path)) {
                return null;
            }

            $mime = mime_content_type($path) ?: 'image/png';

            return "data:{$mime};base64," . base64_encode(file_get_contents($path));
        };

        $sig1Img = $signatureDataUri($sig1);
        $sig2Img = $signatureDataUri($sig2);
    @endphp

    @php
        // Build a display name + position from an Employee model (or null)
        $sigBlock = function ($emp, $label) {
            if (!$emp) {
                return [
                    'name' => '_________________________',
                    'position' => $label,
                ];
            }

            $name = trim(
                preg_replace(
                    '/\s+/',
                    ' ',
                    sprintf('%s, %s %s', $emp->last_name, $emp->first_name, $emp->middle_name ?? ''),
                ),
            );

            return [
                'name' => $name,
                'position' => optional($emp->position)->description ?: $emp->position ?? $label,
            ];
        };

        $s1 = $sigBlock($sig1, 'Authorized Bonded Firearms Custodian/ Licensee');
        $s2 = $sigBlock($sig2, 'Operations Manager');
    @endphp

    <table width="100%" style="margin-top:40px; border:0;" class="no-border-table">
        <tr>
            {{-- ── Signature 1 (always on the left) ─────────────────────── --}}
            <td width="50%" align="center" style="border:0; vertical-align:bottom; padding:0;">
                <div style="position: relative; height: 95px; width:100%;">

                    {{-- Printed name + position (drawn first, sits at bottom) --}}
                    <div style="position:absolute; left:0; right:0; bottom:0; text-align:center;">
                        <div style="font-weight:bold; text-decoration:underline;">{{ $s1['name'] }}</div>
                        <div>{{ $s1['position'] }}</div>
                    </div>

                    {{-- Signature image overlapping the name (drawn last) --}}
                    @if ($sig1Img)
                        <img src="{{ $sig1Img }}" alt=""
                            style="position:absolute;
                                left:50%; margin-left:-90px;
                                bottom:18px;
                                width:180px; height:60px;">
                    @endif
                </div>
            </td>

            {{-- ── Signature 2 (right half) — rendered empty if not selected --}}
            <td width="50%" align="center" style="border:0; vertical-align:bottom; padding:0;">
                @if ($sig2)
                    <div style="position: relative; height: 95px; width:100%;">

                        <div style="position:absolute; left:0; right:0; bottom:0; text-align:center;">
                            <div style="font-weight:bold; text-decoration:underline;">{{ $s2['name'] }}</div>
                            <div>{{ $s2['position'] }}</div>
                        </div>

                        @if ($sig2Img)
                            <img src="{{ $sig2Img }}" alt=""
                                style="position:absolute;
                                    left:50%; margin-left:-90px;
                                    bottom:18px;
                                    width:180px; height:60px;">
                        @endif
                    </div>
                @endif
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
