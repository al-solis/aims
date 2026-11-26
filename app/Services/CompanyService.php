<?php

namespace App\Services;

use App\Models\CompanyInformation;

class CompanyService
{
    public function getInformation(): array
    {
        $company = CompanyInformation::query()->first();

        return [
            'name' => $company?->registered_name
                ?: $company?->trade_name
                ?: config('company.name'),

            'address' => $company?->address_line . ' ' . $company->barangay . ' ' . $company->city . ' ' . $company->province . ' ' . $company->postal_code
                ?: config('company.address'),

            'contact' => $company?->contact
                ?: config('company.contact'),

            'email' => $company?->email
                ?: config('company.email'),

            'logo' => $company?->logo_path
                ?: config('company.logo'),

        ];
    }
}