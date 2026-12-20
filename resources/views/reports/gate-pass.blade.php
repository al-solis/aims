<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>{{ $pass->gatepass_number }}</title>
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
            letter-spacing: 0.5px;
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
            padding: 18px 8px 0;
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

        .to {
            margin-top: 12px;
        }

        .to .guard {
            display: inline-block;
            border-bottom: 1px solid #000;
            padding: 0 22px;
            font-weight: bold;
            margin-left: 6px;
        }

        .statement {
            margin: 2px 0 6px 28px;
            line-height: 1.35;
            text-align: justify;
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

        .purpose {
            margin-top: 10px;
            font-weight: bold;
        }

        .purpose span {
            font-weight: normal;
            font-style: italic;
        }

        .purpose-text {
            border-bottom: 1px solid #000;
            min-height: 15px;
            padding: 2px 2px 1px;
            font-weight: normal;
            line-height: 1.5;
        }

        .valid {
            margin-top: 14px;
        }

        .valid th {
            background: #1f5a96;
            color: #fff;
            border: 1px solid #000;
            padding: 2px;
            font-size: 10px;
        }

        .valid td {
            border: 1px solid #000;
            padding: 2px 5px;
            font-size: 10px;
        }

        .valid .side {
            font-weight: bold;
            text-align: center;
            width: 32%;
        }

        .valid .lbl {
            font-weight: bold;
            text-align: right;
            width: 12%;
        }

        .sign {
            margin-top: 20px;
        }

        .sign td {
            vertical-align: top;
            padding: 0 6px;
        }

        .sig-label {
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }

        .gp-sig-name {
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            margin-top: 26px;
        }

        .gp-sig-line {
            border-top: 1px solid #000;
            border-bottom: none;
            text-align: center;
            padding-top: 2px;
            font-size: 10px;
        }

        .check {
            background: #d9d9d9;
            border: 2px solid #555;
            text-align: center;
            padding: 8px 6px 6px;
            margin-top: 14px;
        }

        .check .who {
            border-top: 1px solid #000;
            margin-top: 22px;
            padding-top: 2px;
            font-weight: bold;
        }

        .foot {
            margin-top: 14px;
            font-size: 8px;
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

    <div class="info-bar">{{ $sequence?->prefix }}</div>
    <div class="title-bar">PROPERTY GATE PASS</div>

    @if ($pass->isVoid())
        <div class="void">VOID — {{ $pass->voided_at?->format('M d, Y') }}@if ($pass->void_reason)
                · {{ $pass->void_reason }}
            @endif
        </div>
    @endif

    <table class="field no-border-table">
        <tr>
            <td>
                <div class="value">{{ $pass->date_requested?->format('F d, Y') }}</div>
                <div class="label">Date requested</div>
            </td>
            <td>
                <div class="value"><strong>{{ $pass->gatepass_number }}</strong></div>
                <div class="label">Gate pass no.</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="value">{{ $pass->location?->name }}</div>
                <div class="label">Requesting unit</div>
            </td>
            <td>
                <div class="value">&nbsp;</div>
                <div class="label">Date received by admin</div>
            </td>
        </tr>
    </table>

    <div class="to"><strong>TO:</strong> <span class="guard">Guard-on-Duty</span></div>
    <div class="statement">
        This serves as authorization for the bearer to bring out the supplies, materials, and/or equipment
        listed below from the {{ config('gatepass.origin') }} to the indicated destination:
        <strong>{{ $pass->destination }}</strong>.
    </div>

    @php $blank = max(0, 5 - $pass->items->count()); @endphp
    <table class="items">
        <thead>
            <tr>
                <th style="width: 34px;">NO.</th>
                <th style="width: 60px;">QTY</th>
                <th style="width: 28%;">ITEM CLASSIFICATION</th>
                <th>ITEM DESCRIPTION</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($pass->items as $i => $item)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td class="center">
                        {{ rtrim(rtrim(number_format($item->qty, 2, '.', ''), '0'), '.') }}{{ $item->unit ? ' ' . $item->unit : '' }}
                    </td>
                    <td>{{ $item->classification ?: ($item->item_type === 'asset' ? 'Asset' : 'Supply') }}</td>
                    <td>
                        {{ $item->description }}
                        <br><span style="color: #444; font-size: 9px;">{{ $item->item_code }}@if ($item->serial)
                                · S/N {{ $item->serial }}
                            @endif
                        </span>
                    </td>
                </tr>
            @endforeach
            {{-- @for ($b = 0; $b < $blank; $b++)
                <tr>
                    <td>&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            @endfor --}}
        </tbody>
    </table>

    <div class="purpose">PURPOSE <span>(To be filled-out by Requesting Unit)</span>:</div>
    <div class="purpose-text">{{ $pass->purpose }}</div>

    <table class="valid">
        <thead>
            <tr>
                <th colspan="3">GATE PASS VALIDITY</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="side" rowspan="2">Period covered</td>
                <td class="lbl">From</td>
                <td>{{ $pass->valid_from?->format('F d, Y') }}</td>
            </tr>
            <tr>
                <td class="lbl">To</td>
                <td>{{ $pass->valid_to?->format('F d, Y') }}</td>
            </tr>
            <tr>
                <td class="side" rowspan="2">Time</td>
                <td class="lbl">In</td>
                <td>{{ $pass->time_in ? \Carbon\Carbon::parse($pass->time_in)->format('h:i A') : '' }}&nbsp;</td>
            </tr>
            <tr>
                <td class="lbl">Out</td>
                <td>{{ $pass->time_out ? \Carbon\Carbon::parse($pass->time_out)->format('h:i A') : '' }}&nbsp;</td>
            </tr>
        </tbody>
    </table>

    <table class="sign no-border-table">
        <tr>
            <td style="width: 38%">
                <div class="sig-label">Requested by (Bearer):</div>
                <br>
                <div class="gp-sig-name">{{ $bearer ? trim($bearer->first_name . ' ' . $bearer->last_name) : '' }}
                </div>
                <div class="gp-sig-line">{{ $positionName ?: 'Name/Position of the Bearer' }}</div>

                <div class="sig-label" style="margin-top: 22px;">Noted by:</div>
                <br>
                <div class="gp-sig-name">{{ $signatories->noted_by_name }}</div>
                <div class="gp-sig-line">{{ $signatories->noted_by_title }}</div>
            </td>
            <td style="width: 24%;">
                <div class="check">
                    <div class="sig-label">Checked by:</div>
                    <div class="who">GUARD-ON-DUTY</div>
                </div>
            </td>
            <td style="width: 38%;">
                <div class="sig-label">Endorsed by:</div>
                <br>
                <div class="gp-sig-name">{{ $signatories->endorsed_by_name }}</div>
                <div class="gp-sig-line">{{ $signatories->endorsed_by_title }}</div>

                <div class="sig-label" style="margin-top: 22px;">Approved by:</div>
                <br>
                <div class="gp-sig-name">{{ $signatories->approved_by_name }}</div>
                <div class="gp-sig-line">{{ $signatories->approved_by_title }}</div>
            </td>
        </tr>
    </table>

    {{-- <div class="foot">{{ $pass->gatepass_number }} · Prepared by
        {{ $pass->creator ? $pass->creator->fname . ' ' . $pass->creator->lname : '' }} · Printed
        {{ now()->format('M d, Y h:i A') }}</div> --}}
</body>

</html>
