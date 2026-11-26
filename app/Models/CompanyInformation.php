<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyInformation extends Model
{
    protected $table = 'company_information';

    protected $fillable = [
        'singleton_key',
        'registered_name',
        'trade_name',
        'business_type',
        'tin',
        'registration_number',
        'registration_type',
        'vat_classification',
        'atc_code',
        'address_line',
        'barangay',
        'city',
        'province',
        'postal_code',
        'country',
        'telephone',
        'mobile',
        'email',
        'website',
        'authorized_representative',
        'representative_position',
        'logo_path',
        'is_active',
    ];

    public function documents()
    {
        return $this->hasMany(
            CompanyDocument::class,
            'company_information_id'
        );
    }

    public static function current()
    {
        return static::firstOrCreate(
            ['singleton_key' => true],
            ['registered_name' => '']
        );
    }
}
