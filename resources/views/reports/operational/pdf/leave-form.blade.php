<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Leave Form {{ $record->control_number }}</title>
    @include('reports._style')

    <style>
        .doc-title {
            text-align: center;
            font-weight: bold;
            font-size: 13px;
            text-transform: uppercase;
            margin: 6px 0 10px 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-top: 5px;
            margin-bottom: 6px;
        }

        .meta-table td {
            padding: 3px 4px;
            vertical-align: bottom;
        }

        .underline-fill {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 180px;
            padding: 0 4px;
        }

        .leave-type-table {
            width: 75%;
            margin: 14px auto 14px auto;
            border-collapse: collapse;
            font-size: 11px;
        }

        .leave-type-table td {
            padding: 3px 6px;
            vertical-align: middle;
        }

        .chk-box {
            display: inline-block;
            width: 46px;
            height: 15px;
            line-height: 15px;
            border: 1px solid #000;
            text-align: center;
            font-weight: bold;
            font-size: 10px;
        }

        .reason-block {
            font-size: 11px;
            margin: 12px 0 18px 0;
        }

        .reason-lines {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }

        .reason-lines td {
            border-bottom: 1px solid #000;
            height: 22px;
            padding: 2px 4px;
            font-size: 11px;
        }

        .leave-grid {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-top: 10px;
        }

        .leave-grid th,
        .leave-grid td {
            border: 1px solid #000;
            padding: 6px 8px;
            text-align: center;
            vertical-align: middle;
        }

        .leave-grid th {
            text-decoration: underline;
            font-weight: bold;
        }

        .leave-grid td.name-cell {
            text-align: left;
            font-weight: bold;
        }

        .sig-grid {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-top: 38px;
        }

        .sig-grid td {
            width: 33.33%;
            vertical-align: top;
            padding-right: 12px;
        }

        .sig-space {
            height: 34px;
        }

        .sig-role {
            margin-top: 4px;
        }
    </style>
</head>

<body>
    @php
        $sigName = fn($e, $fallback = '') => $e
            ? strtoupper(
                trim(
                    $e->first_name .
                        ' ' .
                        ($e->middle_name ? substr($e->middle_name, 0, 1) . '. ' : '') .
                        $e->last_name,
                ),
            )
            : $fallback;

        $leaveType = strtoupper(trim($record->leave_type ?? ''));
        $isEmergency = str_contains($leaveType, 'EMERGENCY');
        $isSick = str_contains($leaveType, 'SICK');
        $isVacation = str_contains($leaveType, 'VACATION');

        $postOfAssignment =
            $record->location->name ?? ($record->employee->location->name ?? ($record->employee->position ?? ''));

        $reasonText = trim($record->reason ?? '');
        $reasonLines = $reasonText !== '' ? preg_split('/\r\n|\r|\n/', wordwrap($reasonText, 95, "\n", true)) : [];
    @endphp

    @include('reports._header')

    <div class="info-bar">Reference No.: {{ $sequence->prefix ?? '' }}</div>

    <div class="title-bar">
        {{ $isSick ? 'SICK LEAVE FORM' : ($isEmergency ? 'EMERGENCY LEAVE FORM' : 'VACATION LEAVE FORM') }}</div>

    {{-- <table class="control-section">
        <tr>
            <td style="width: 50%;">
                Control No.: <span class="control-val">{{ $record->control_number }}</span>
            </td>
            <td style="width: 50%; text-align: right;">
                DATE FILED: <span class="control-val">{{ $record->created_at->format('j-M-y') }}</span>
            </td>
        </tr>
    </table> --}}

    <table class="meta-table no-border-table">
        <tr>
            <td style="width: 55%;">Control No.: <span class="control-val">{{ $record->control_number }}</span></td>
            {{-- <td style="width: 45%;">
                Reference No.: <span>{{ $sequence->prefix ?? 'POPU-FO-03-REV000' }}</span>
            </td> --}}
        </tr>
        <tr>
            <td>
                FOR: <span>{{ strtoupper($record->department_name ?? 'OPERATIONS DEPARTMENT') }}</span>
            </td>
            <td style="width: 35%;">
                DATE: <span class="underline-fill">{{ optional($record->created_at)->format('M d, Y') }}</span>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding-top: 6px;">
                Post of Assignment <span class="underline-fill" style="min-width: 240px;">{{ $postOfAssignment }}</span>
            </td>
        </tr>
    </table>

    <table class="leave-type-table no-border-table">
        <tr>
            <td style="width: 32%;">TYPE OF LEAVE</td>
            <td style="width: 42%;">EMERGENCY LEAVE:</td>
            <td style="width: 26%;"><span class="chk-box">{{ $isEmergency ? 'X' : '' }}</span></td>
        </tr>
        <tr>
            <td></td>
            <td>SICK LEAVE:</td>
            <td><span class="chk-box">{{ $isSick ? 'X' : '' }}</span></td>
        </tr>
        <tr>
            <td></td>
            <td>VACATION LEAVE:</td>
            <td><span class="chk-box">{{ $isVacation ? 'X' : '' }}</span></td>
        </tr>
    </table>

    <div class="reason-block">
        <div style="text-align: center;">
            I would like to apply for a leave of absence without pay covering the period stated above the reason:
        </div>

        <table class="reason-lines">
            @for ($i = 0; $i < max(3, count($reasonLines)); $i++)
                <tr>
                    <td>{{ $reasonLines[$i] ?? '' }}</td>
                </tr>
            @endfor
        </table>
    </div>

    {{-- <table class="form-fields" style="margin-top: 10px;">
        <tr>
            <td class="label">Employee Name</td>
            <td>
                <strong>
                    {{ strtoupper($record->employee->last_name) }}, {{ $record->employee->first_name }}
                    {{ $record->employee->middle_name ? substr($record->employee->middle_name, 0, 1) . '.' : '' }}
                </strong>
            </td>
        </tr>
        <tr>
            <td class="label">Type of Leave</td>
            <td>{{ $record->leave_type }}</td>
        </tr>
        <tr>
            <td class="label">Inclusive Dates</td>
            <td>
                {{ \Carbon\Carbon::parse($record->start_date)->format('F d, Y') }}
                to
                {{ \Carbon\Carbon::parse($record->end_date)->format('F d, Y') }}
            </td>
        </tr>
        <tr>
            <td class="label">Number of Days</td>
            <td>{{ $record->totalDays() }} {{ \Illuminate\Support\Str::plural('day', $record->totalDays()) }}</td>
        </tr>
        <tr>
            <td class="label">Reason</td>
            <td>{{ $record->reason ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Status</td>
            <td>{{ strtoupper($record->statusLabel()) }}</td>
        </tr>
    </table> --}}

    <table class="data-table">
        <thead>
            <tr>
                <th>SURNAME, FIRST NAME, M.I.</th>
                <th>NO. OF DAYS</th>
                <th>PERIOD COVERED</th>
                <th>EFFECTIVE DATE</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="name-col">
                    {{ $record->employee->last_name }}, {{ $record->employee->first_name }}
                    {{ $record->employee->middle_name ? substr($record->employee->middle_name, 0, 1) . '.' : '' }}
                </td>
                <td>{{ $record->totalDays() }} {{ \Illuminate\Support\Str::plural('day', $record->totalDays()) }}</td>
                <td>{{ \Carbon\Carbon::parse($record->start_date)->format('F d, Y') }}
                    to
                    {{ \Carbon\Carbon::parse($record->end_date)->format('F d, Y') }}
                </td>
                <td style="font-weight: bold;">
                    {{ \Carbon\Carbon::parse($record->created_at)->format('F d, Y') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="signature-section no-border-table" style="margin-top: 40px;">
        <tr class="sig-row">
            <td style="width: 33%;">
                Requested by:
                <div class="sig-line" style="width: 90%; margin-top: 20px;"></div>
                <div class="sig-name" style="width: 90%;">
                    {{ $sigName($record->requester, $sigName($record->employee)) }}</div>
                <div class="sig-title" style="width: 90%;">
                    {{ $record->requester->position ?? ($record->employee->position ?? 'Employee') }}</div>
            </td>
            <td style="width: 33%;">
                Recommended by:
                <div class="sig-line" style="width: 90%; margin-top: 20px;"></div>
                <div class="sig-name" style="width: 90%;">{{ $sigName($record->recommender) }}</div>
                <div class="sig-title" style="width: 90%;">{{ $record->recommender->position ?? '' }}</div>
            </td>
            <td style="width: 33%;">
                Approved by:
                <div class="sig-line" style="width: 90%; margin-top: 20px;"></div>
                <div class="sig-name" style="width: 90%;">
                    {{ $sigName($record->approver, config('company.operations_manager')) }}</div>
                <div class="sig-title" style="width: 90%;">{{ $record->approver->position ?? 'Operations Manager' }}
                </div>
            </td>
        </tr>
    </table>

</body>

</html>
