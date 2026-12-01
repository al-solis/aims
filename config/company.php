<?php

// env() returns null once config is cached (php artisan config:cache),
// so PDF views read from this config file instead of calling env() directly.
use App\Models\CompanyInformation;

$company = null;

try {
    $company = CompanyInformation::query()->first();
} catch (\Throwable $e) {
    $company = null;
}

return [
    'name' => $company?->registered_name
        ?: $company?->trade_name
        ?: env('APP_COMPANY_NAME', 'Company Name'),

    'address' => $company?->address_line . ' ' . $company?->barangay . ' ' . $company?->city . ' ' . $company?->province . ' ' . $company?->postal_code
        ?: env('APP_COMPANY_ADDRESS', ''),

    'contact' => $company?->contact
        ?: env('APP_COMPANY_CONTACT', ''),

    'email' => $company?->email ?: env('APP_COMPANY_EMAIL'),

    'logo' => $company?->logo_path
        ?: 'images/logo.png',

];