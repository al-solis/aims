{{-- resources/views/reports/_header.blade.php --}}
@php
    use App\Models\CompanyInformation;
    use Carbon\Carbon;

    $company = CompanyInformation::current();

    $logoFile = $company?->logo_path;
    $logoFsPath = $logoFile ? storage_path('app/public/' . trim($logoFile)) : null;
    // dd($logoFile, $logoFsPath);
    // Address is stored across several columns
    $addressParts = array_filter([
        $company?->address_line,
        $company?->barangay,
        $company?->city,
        $company?->province,
        $company?->country,
    ]);
    $fullAddress = implode(', ', $addressParts);

    $contactParts = array_filter([$company?->telephone, $company?->mobile]);
    $fullContact = implode(' / ', $contactParts);
@endphp

<table width="100%" cellspacing="0" cellpadding="0"
    style="border:0; margin:0; padding:0; border-collapse:collapse; margin-top: 0;">
    <tr>
        <td style="width: 12%; vertical-align: middle; border: 0;">
            @if ($logoFsPath && file_exists($logoFsPath))
                @php
                    // Get file extension to set the correct mime type
                    $ext = strtolower(pathinfo($logoFsPath, PATHINFO_EXTENSION));

                    // Fallback mime types
                    $mime = match ($ext) {
                        'png' => 'image/png',
                        'jpg', 'jpeg' => 'image/jpeg',
                        'gif' => 'image/gif',
                        'svg' => 'image/svg+xml',
                        default => 'image/png',
                    };

                    // Read the file and encode it
                    $imageData = base64_encode(file_get_contents($logoFsPath));
                    $src = 'data:' . $mime . ';base64,' . $imageData;
                @endphp
                <img src="{{ $src }}" style="width: 80px;">
            @endif
        </td>

        <td style="width: 88%; text-align: center; vertical-align: middle; border: 0;">
            <div class="header-company">
                {{ $company?->registered_name ?? config('app.name') }}
            </div>

            @if ($fullAddress)
                <div class="header-sub">{{ $fullAddress }}</div>
            @endif

            @if ($fullContact)
                <div class="header-sub">{{ $fullContact }}</div>
            @endif

            @if ($company?->email)
                <div class="header-sub">{{ $company->email }}</div>
            @endif
        </td>
    </tr>
</table>
