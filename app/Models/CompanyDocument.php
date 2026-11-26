<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class CompanyDocument extends Model
{
    protected $fillable = [
        'company_information_id',
        'document_type',
        'document_name',
        'document_number',
        'issuing_agency',
        'date_issued',
        'expiry_date',
        'file_path',
        'original_filename',
        'mime_type',
        'notify_expiry',
        'notification_days',
        'remarks',
        'is_active',
    ];

    protected $casts = [
        'date_issued' => 'date',
        'expiry_date' => 'date',
        'notify_expiry' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(
            CompanyInformation::class,
            'company_information_id'
        );
    }

    public function getExpiryStatusAttribute()
    {
        if (!$this->expiry_date) {
            return 'No Expiry Date';
        }

        if (
            $this->expiry_date->isPast() &&
            !$this->expiry_date->isToday()
        ) {
            return 'Expired';
        }

        if ($this->expiry_date->isToday()) {
            return 'Expires Today';
        }

        if ($this->expiry_date->lte(now()->addDays(30))) {
            return 'Expiring Soon';
        }

        return 'Valid';
    }
}
