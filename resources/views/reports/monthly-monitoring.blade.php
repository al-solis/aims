<!DOCTYPE html>
<html>
@php
    use Carbon\Carbon;
    $date = fn($v) => $v ? Carbon::parse($v)->format('m/d/Y') : '';
    $cell = 'border:1px solid #000;';
    $head = 'border:1px solid #000; background-color:#00b0f0; color:#ffffff; font-weight:bold; text-align:center;';
@endphp

<head>
    <meta charset="utf-8">
    <title>Monthly Monitoring Report</title>
    @unless ($isExcel)
        @include('reports._style')

        {{-- Loaded after _style so the wide 23-column table still fits the page --}}
        <style>
            @page {
                margin: 0.3in;
            }

            body {
                font-size: 8px;
            }

            table {
                margin-top: 8px;
            }

            table th,
            table td {
                padding: 2px 3px;
                word-wrap: break-word;
            }

            tr {
                page-break-inside: avoid;
            }

            .page-break {
                page-break-before: always;
            }

            .plain td {
                border: 0;
                padding: 1px 3px;
            }
        </style>
    @endunless
</head>

<body>
    @forelse ($detachments as $d)
        <div @if (!$loop->first) class="page-break" @endif>
            @if ($isExcel)
                @php $company = \App\Models\CompanyInformation::current(); @endphp
                <table>
                    <tr>
                        <td colspan="8" style="font-size:16px; font-weight:bold;">
                            {{ $company?->registered_name ?? config('app.name') }}</td>
                    </tr>
                    <tr>
                        <td colspan="8">
                            {{ collect([$company?->address_line, $company?->barangay, $company?->city, $company?->province, $company?->country])->filter()->implode(', ') }}
                        </td>
                    </tr>
                    <tr>
                        <td colspan="8">
                            {{ collect([$company?->telephone, $company?->mobile])->filter()->implode(' / ') }}</td>
                    </tr>
                    <tr>
                        <td colspan="8">{{ $company?->email }}</td>
                    </tr>
                </table>
            @else
                @include('reports._header')
            @endif

            <table class="plain">
                <tr>
                    <td colspan="2" style="width:1%; white-space:nowrap;"><b>SUBJECT</b></td>
                    <td style="width:1%;">:</td>
                    <td colspan="6">MONTHLY MONITORING REPORT</td>
                </tr>
                <tr>
                    <td colspan="2" style="width:1%; white-space:nowrap;"><b>DETACHMENT</b></td>
                    <td style="width:1%;">:</td>
                    <td colspan="6">{{ $d['name'] }}</td>
                </tr>
                <tr>
                    <td colspan="2" style="width:1%; white-space:nowrap;"><b>PERIOD COVERED</b></td>
                    <td style="width:1%;">:</td>
                    <td colspan="6">{{ strtoupper($periodStart->format('F d, Y')) }} -
                        {{ strtoupper($periodEnd->format('F d, Y')) }}</td>
                </tr>
                <tr>
                    <td colspan="2" style="width:1%; white-space:nowrap;"><b>DATE</b></td>
                    <td style="width:1%;">:</td>
                    <td colspan="6">{{ now()->format('d-M-y') }}</td>
                </tr>
            </table>

            <table>
                <thead>
                    <tr>
                        @foreach (['No.', 'Last Name', 'First Name', 'M. Name', 'Co ID'] as $h)
                            <th rowspan="2" style="{{ $head }}">{{ $h }}</th>
                        @endforeach
                        <th colspan="2" style="{{ $head }}">Security License</th>
                        <th style="{{ $head }}">RLM</th>
                        @foreach (['Contact', 'DOB', 'Age', 'Date Hired', 'SSS Number', 'Pag-IBIG Number', 'TIN Number', 'PhilHealth Number', 'MED', 'NP', 'PNP', 'DT', 'Brgy', 'Email Address', 'Permanent Address'] as $h)
                            <th rowspan="2" style="{{ $head }}">{{ $h }}</th>
                        @endforeach
                    </tr>
                    <tr>
                        <th style="{{ $head }}">Number</th>
                        <th style="{{ $head }}">Exp. Date</th>
                        <th style="{{ $head }}">Exp. Date</th>
                    </tr>
                </thead>
                <tbody>
                    @php $no = 0; @endphp
                    @forelse ($d['sections'] as $title => $people)
                        <tr>
                            <td colspan="23" style="{{ $head }} text-align:left;">{{ $title }}</td>
                        </tr>
                        @foreach ($people as $e)
                            @php $m = $e->monitoring; @endphp
                            <tr>
                                <td style="{{ $cell }}">{{ ++$no }}</td>
                                <td style="{{ $cell }}">{{ $e->last_name }}</td>
                                <td style="{{ $cell }}">{{ $e->first_name }}</td>
                                <td style="{{ $cell }}">{{ $e->middle_name ?: 'N/A' }}</td>
                                <td style="{{ $cell }}" data-type="s">{{ $e->employee_code }}</td>
                                <td style="{{ $cell }}" data-type="s">{{ $m['lesp_no'] }}</td>
                                <td style="{{ $cell }}">{{ $date($m['lesp_expiry']) }}</td>
                                <td style="{{ $cell }}">{{ $date($m['rlm_expiry']) }}</td>
                                <td style="{{ $cell }}" data-type="s">{{ $e->mobile }}</td>
                                <td style="{{ $cell }}">{{ $date($e->date_of_birth) }}</td>
                                <td style="{{ $cell }}">
                                    {{ $e->date_of_birth ? (int) Carbon::parse($e->date_of_birth)->diffInYears($periodEnd, true) : '' }}
                                </td>
                                <td style="{{ $cell }}">{{ $date($e->hire_date) }}</td>
                                <td style="{{ $cell }}" data-type="s">{{ $m['sss'] }}</td>
                                <td style="{{ $cell }}" data-type="s">{{ $m['pagibig'] }}</td>
                                <td style="{{ $cell }}" data-type="s">{{ $m['tin'] }}</td>
                                <td style="{{ $cell }}" data-type="s">{{ $m['philhealth'] }}</td>
                                @foreach (['med', 'np', 'pnp', 'dt', 'brgy'] as $key)
                                    <td style="{{ $cell }}">{{ $m[$key] }}</td>
                                @endforeach
                                <td style="{{ $cell }}">{{ $e->email }}</td>
                                <td style="{{ $cell }}">
                                    {{ collect([$e->address, $e->city, $e->state])->filter()->implode(' ') }}</td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="23" style="{{ $cell }}">No active employees</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <table>
                <thead>
                    <tr>
                        <th colspan="7" style="{{ $head }}">FIREARMS</th>
                    </tr>
                    <tr>
                        @foreach (['No', 'Items/Description', 'Serial Number', 'Qty', 'License Number', 'Ammos', 'License Expiry Date'] as $h)
                            <th style="{{ $head }}">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($d['firearms'] as $f)
                        <tr>
                            <td style="{{ $cell }}">{{ $loop->iteration }}</td>
                            <td style="{{ $cell }}">{{ $f['name'] }}</td>
                            <td style="{{ $cell }}" data-type="s">{{ $f['serial'] }}</td>
                            <td style="{{ $cell }}">1</td>
                            <td style="{{ $cell }}" data-type="s">{{ $f['license_no'] }}</td>
                            <td style="{{ $cell }}">{{ $f['ammo'] }}</td>
                            <td style="{{ $cell }}">{{ $date($f['expiry']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="{{ $cell }}">No firearms</td>
                        </tr>
                    @endforelse
                    @if ($d['otherAmmo'])
                        <tr>
                            <td colspan="7" style="{{ $cell }}">Other ammunition: {{ $d['otherAmmo'] }}
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>

            <table>
                <thead>
                    <tr>
                        <th colspan="6" style="{{ $head }}">EQUIPMENTS</th>
                    </tr>
                    <tr>
                        @foreach (['No.', 'Items/Description', 'Type/Model', 'Serial Number', 'Qty', 'Remarks'] as $h)
                            <th style="{{ $head }}">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($d['equipment'] as $a)
                        <tr>
                            <td style="{{ $cell }}">{{ $loop->iteration }}</td>
                            <td style="{{ $cell }}">{{ $a->name }}</td>
                            <td style="{{ $cell }}">{{ trim($a->manufacturer . ' ' . $a->model) }}</td>
                            <td style="{{ $cell }}" data-type="s">{{ $a->serial ?: $a->asset_code }}</td>
                            <td style="{{ $cell }}">1</td>
                            <td style="{{ $cell }}">
                                {{ in_array($a->condition, [1, 2, 3]) ? 'Serviceable' : 'Defective' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="{{ $cell }}">No equipment</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @php
                // First signatory = Prepared By (detachment commander if none picked), second = Noted By
                $prepared = $sig1 ?? $d['preparedBy'];
                $noted = $sig2;
                $fullName = fn($p) => $p ? trim($p->first_name . ' ' . $p->last_name) : '';
            @endphp
            <table class="plain">
                <tr>
                    <td colspan="3"><b>PREPARED BY:</b></td>
                    <td colspan="3"><b>NOTED BY:</b></td>
                </tr>
                <br>
                <br>
                <tr>
                    <td colspan="3">Name: {{ $fullName($prepared) }}</td>
                    <td colspan="3">Name: {{ $fullName($noted) }}</td>
                </tr>
                <tr>
                    <td colspan="3">Position: {{ $prepared?->employeePosition?->name }}</td>
                    <td colspan="3">Position: {{ $noted?->employeePosition?->name }}</td>
                </tr>
            </table>
        </div>
    @empty
        <p>No records found.</p>
    @endforelse
</body>

</html>
