<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Relieved Order {{ $record->control_number }}</title>
    @include('reports._style')
</head>

<body>
    @php
        use App\Models\CompanyInformation;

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

        $company = CompanyInformation::current();
    @endphp

    @include('reports._header')

    <div class="info-bar">Reference No.: {{ $sequence->prefix ?? '' }}</div>

    <div class="title-bar">RELIEVED ORDER</div>

    <table class="control-section no-border-table">
        <tr>
            <td style="width: 50%;">
                R.O. No.: <span class="control-val">{{ $record->control_number }}</span>
            </td>
            <td style="width: 50%; text-align: right;">
                DATE: <span class="control-val">{{ $record->created_at->format('j-M-y') }}</span>
            </td>
        </tr>
    </table>

    {{-- NOTE: placeholder wording - replace with your company's official relieved-order instructions --}}
    <div class="instructions">
        <ol>
            <li>Subject security guard should report to {{ $company->trade_name ?? '' }} HEADQUARTERS for orientation
                prior fro re-assignment to the
                client.</li>
            <li>Relieved security guard(s) should report immediately to his new assignment without fail.</li>
            <li>Security guards who fail to comply to instruction No. 1 & 2 shall be penalized for Absence Without Leave
                (AWOL)</li>
            <li>Security guards who came from a Leave of Absence should report to the
                {{ $company->trade_name ?? 'Main' }} office and acquire assignment
                orders before assuming his post.</li>
        </ol>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>SURNAME, FIRST NAME, M.I.</th>
                <th>RELIEVED FROM</th>
                <th>REASSIGNED / REPORT TO</th>
                <th>EFFECTIVE DATE</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="name-col">
                    {{ $record->employee->last_name }}, {{ $record->employee->first_name }}
                    {{ $record->employee->middle_name ? substr($record->employee->middle_name, 0, 1) . '.' : '' }}
                </td>
                <td>{{ $record->fromLocation->name ?? ($company->trade_name ? $company->trade_name . ' Headquarters' : 'Headquarters') }}
                </td>
                <td>{{ $record->toLocation->name ?? ($company->trade_name ? $company->trade_name . ' Headquarters' : 'Headquarters') }}
                </td>
                <td style="font-weight: bold;">
                    {{ \Carbon\Carbon::parse($record->effectivity_date)->format('F d, Y') }}</td>
            </tr>
        </tbody>
    </table>

    @if ($record->remarks)
        <div class="remarks"><strong>Remarks:</strong> {{ $record->remarks }}</div>
    @endif

    <div class="nothing-follows">NOTHING FOLLOWS</div>

    <br>
    <table class="signature-section no-border-table">
        <tr>
            <td style="width: 50%;">Received by:</td>
            <td style="width: 50%;">Prepared by:</td>
        </tr>
        <tr class="sig-row">
            <td>
                <div class="sig-line"></div>
                <div class="sig-name">{{ $sigName($record->receiver) }}</div>
                <div class="sig-title">{{ $record->receiver->position ?? 'Guard' }}</div>
            </td>
            <td>
                <div class="sig-line"></div>
                <div class="sig-name">{{ $sigName($record->preparer, config('company.manning_officer')) }}</div>
                <div class="sig-title">{{ $record->preparer->position ?? 'Manning Officer' }}</div>
            </td>
        </tr>
        <tr>
            <td></td>
            <td style="padding-top: 20px;">Approved by:</td>
        </tr>
        <tr class="sig-row">
            <td></td>
            <td>
                <div class="sig-line"></div>
                <div class="sig-name">{{ $sigName($record->approver, config('company.operations_manager')) }}</div>
                <div class="sig-title">{{ $record->approver->position ?? 'Operations Manager' }}</div>
            </td>
        </tr>
    </table>
</body>

</html>
