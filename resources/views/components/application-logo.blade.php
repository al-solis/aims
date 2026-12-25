@php
    use App\Models\CompanyInformation;

    $company = CompanyInformation::current();

    $logoFile = $company?->logo_path;

    $logoFsPath = $logoFile ? storage_path('app/public/' . ltrim($logoFile, '/')) : null;

    $src = null;

    if ($logoFsPath && file_exists($logoFsPath) && is_file($logoFsPath)) {
        $ext = strtolower(pathinfo($logoFsPath, PATHINFO_EXTENSION));

        $mime = match ($ext) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        $imageData = base64_encode(file_get_contents($logoFsPath));

        $src = 'data:' . $mime . ';base64,' . $imageData;
    }
@endphp

@if ($src)
    <img src="{{ $src }}" alt="Company Logo" class="w-20 h-20">
@else
    {{-- Fallback company logo --}}
    <img src="{{ asset('images/logo.png') }}" alt="Company Logo" class="w-20 h-20">
@endif
