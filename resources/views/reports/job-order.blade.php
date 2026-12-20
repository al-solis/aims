<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>{{ $jo->maintenance_code }}</title>
    <style>
        @page {
            margin: 30px 40px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #000;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .ref {
            text-align: right;
            font-size: 9px;
            font-style: italic;
            margin-bottom: 4px;
        }

        .title {
            background: #1f5a96;
            color: #fff;
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            padding: 6px 0;
        }

        .void {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #b91c1c;
            text-align: center;
            font-weight: bold;
            padding: 5px;
            margin-top: 8px;
        }

        .field td {
            width: 50%;
            padding: 20px 10px 0;
            vertical-align: bottom;
        }

        .field .value {
            border-bottom: 1px solid #000;
            min-height: 14px;
            padding: 0 2px 2px;
            text-align: center;
            font-size: 11px;
        }

        .field .label {
            text-align: center;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            padding-top: 2px;
        }

        .bar {
            background: #1f5a96;
            color: #fff;
            text-align: center;
            font-weight: bold;
            padding: 2px;
            border: 1px solid #1f5a96;
        }

        .box {
            border: 1px solid #000;
            padding: 4px 6px;
        }

        .section {
            margin-top: 14px;
        }

        .cats td {
            width: 33%;
            text-align: center;
            padding: 3px;
            font-size: 11px;
        }

        .items th {
            background: #1f5a96;
            color: #fff;
            border: 1px solid #000;
            padding: 3px;
            font-size: 10px;
        }

        .items td {
            border: 1px solid #000;
            padding: 3px 5px;
            height: 14px;
            vertical-align: top;
        }

        .center {
            text-align: center;
        }

        .remarks td {
            width: 50%;
            padding: 1px 0;
            font-size: 11px;
            vertical-align: top;
        }

        .instr-title {
            margin-top: 16px;
            font-weight: bold;
            font-size: 11px;
        }

        .instr-title span {
            font-weight: normal;
            font-style: italic;
            font-size: 10px;
        }

        .lines {
            margin-top: 4px;
        }

        .lines .line {
            border-bottom: 2px solid #000;
            min-height: 17px;
            padding: 1px 2px 0;
            line-height: 1.45;
        }

        .sign {
            margin-top: 22px;
        }

        .sign th {
            background: #1f5a96;
            color: #fff;
            border: 1px solid #000;
            padding: 3px;
            font-size: 11px;
        }

        .sign td {
            border: 1px solid #000;
            padding: 0;
        }

        .sign .name {
            height: 44px;
            text-align: center;
            vertical-align: bottom;
            padding-bottom: 3px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .sign .role {
            text-align: center;
            padding: 2px;
            font-size: 10px;
            border-top: 2px solid #000;
        }

        .foot {
            margin-top: 14px;
            font-size: 8px;
            color: #666;
        }
    </style>
</head>

<body>
    @include('reports._header')
    @php
        $box = fn($on) => $on ? '&#9746;' : '&#9744;';
        $remarkKeys = $jo->adminRemarkKeys();
        $category = $jo->repairCategory();
        $blank = max(0, 4 - $jo->items->count());
        $remarks = \App\Models\Maintenance::ADMIN_REMARKS;
        $left = ['inspection', 'repair', 'replacement'];
        $right = ['preventive', 'testing', 'other'];
    @endphp

    <div class="ref">{{ $sequence?->prefix }}</div>
    <div class="title">JOB ORDER FORM</div>

    @if ((int) $jo->status === 4)
        <div class="void">VOIDED</div>
    @endif

    <table class="field">
        <tr>
            <td>
                <div class="value">{{ ($jo->date_requested ?? $jo->created_at)?->format('F d, Y') }}</div>
                <div class="label">Date requested</div>
            </td>
            <td>
                <div class="value"><strong>{{ $jo->maintenance_code }}</strong></div>
                <div class="label">Job order no.</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="value">{{ $jo->requestingUnitLabel() }}&nbsp;</div>
                <div class="label">Requesting unit</div>
            </td>
            <td>
                <div class="value">{{ $jo->date_received_admin?->format('F d, Y') }}&nbsp;</div>
                <div class="label">Date received by admin</div>
            </td>
        </tr>
    </table>

    <div class="section">
        <div class="bar">REPAIR CATEGORY</div>
        <div class="box">
            <table class="cats">
                <tr>
                    <td>{!! $box($category === 'urgent') !!} Urgent</td>
                    <td>{!! $box($category === 'high') !!} High</td>
                    <td>{!! $box($category === 'normal') !!} Normal</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="section">
        <table class="items">
            <thead>
                <tr>
                    <th style="width: 34px;">NO.</th>
                    <th style="width: 22%;">ITEM</th>
                    <th style="width: 28%;">DESCRIPTION</th>
                    <th>NATURE OF PROBLEM / DEFECT</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($jo->items as $i => $item)
                    <tr>
                        <td class="center">{{ $i + 1 }}</td>
                        <td>{{ $item->asset?->name }}</td>
                        <td>
                            {{ $item->asset?->asset_code }}
                            @if ($item->asset?->serial)
                                <br><span style="font-size: 9px;">S/N {{ $item->asset->serial }}</span>
                            @endif
                            @if ($item->asset?->description)
                                <br><span style="font-size: 9px;">{{ $item->asset->description }}</span>
                            @endif
                        </td>
                        <td>{{ $item->problem }}</td>
                    </tr>
                @endforeach
                @for ($b = 0; $b < $blank; $b++)
                    <tr>
                        <td class="center">{{ $jo->items->count() + $b + 1 }}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>

    <div class="section">
        <div class="bar">ADMIN REMARKS</div>
        <div class="box">
            <table class="remarks">
                <tr>
                    <td>
                        @foreach ($left as $k)
                            {!! $box(in_array($k, $remarkKeys)) !!} {{ $remarks[$k] }}<br>
                        @endforeach
                    </td>
                    <td>
                        @foreach ($right as $k)
                            @if ($k === 'other')
                                {!! $box(in_array('other', $remarkKeys)) !!} Other:
                                <span
                                    style="border-bottom: 1px solid #000; display: inline-block; min-width: 110px;">{{ $jo->other_remarks }}&nbsp;</span>
                            @else
                                {!! $box(in_array($k, $remarkKeys)) !!} {{ $remarks[$k] }}<br>
                            @endif
                        @endforeach
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="instr-title">JOB ORDER INSTRUCTIONS <span>(To be filled-out by I.T. Associate or Admin Staff):</span>
    </div>
    <div class="lines">
        <div class="line">{{ $jo->description }}</div>
        <div class="line">&nbsp;</div>
        <div class="line">&nbsp;</div>
    </div>

    <table class="sign">
        <thead>
            <tr>
                <th style="width: 33.3%;">PREPARED BY:</th>
                <th style="width: 33.3%;">CHECKED BY:</th>
                <th>NOTED BY:</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="name">{{ $jo->creator ? $jo->creator->fname . ' ' . $jo->creator->lname : '' }}</td>
                <td class="name">{{ $signatories->checked_by_name }}</td>
                <td class="name">{{ $signatories->noted_by_name }}</td>
            </tr>
            <tr>
                <td class="role">Requesting Department</td>
                <td class="role">{{ $signatories->checked_by_title }}</td>
                <td class="role">{{ $signatories->noted_by_title }}</td>
            </tr>
        </tbody>
    </table>

    <div class="foot">{{ $jo->maintenance_code }} · Printed {{ now()->format('M d, Y h:i A') }}</div>
</body>

</html>
