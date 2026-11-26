<table>
    <tr>
        <td style="width: 12%; vertical-align: middle;">
            @if (!empty($company['logo']))
                @php
                    $logoPath = storage_path('app/public/' . $company['logo']);
                    $logoUrl = public_path('storage/' . $company['logo']);
                @endphp

                @if (file_exists($logoPath))
                    <img src="{{ $logoUrl }}" style="width: 80px;">
                @endif
            @endif
        </td>

        <td style="width: 88%; text-align: center; vertical-align: middle;">
            <div class="header-company">
                {{ $company['name'] }}
            </div>

            <div class="header-sub">
                {{ $company['address'] }}
            </div>

            <div class="header-sub">
                {{ $company['contact'] }}
            </div>

            <div class="header-sub">
                {{ $company['email'] ?? '' }}
            </div>
        </td>
    </tr>
</table>
