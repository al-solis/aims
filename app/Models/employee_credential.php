<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class employee_credential extends Model
{
    protected $table = 'employee_credentials';

    protected $fillable = [
        'employee_id', 'credential_type', 'name', 'reference_no', 'issuing_body',
        'issue_date', 'expiry_date',
        'training_date', 'period_from', 'period_to', 'training_amount', 'for_deduction',
        'file_path', 'file_name',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'issue_date'      => 'date:Y-m-d',
        'expiry_date'     => 'date:Y-m-d',
        'training_date'   => 'date:Y-m-d',
        'period_from'     => 'date:Y-m-d',
        'period_to'       => 'date:Y-m-d',
        'training_amount' => 'decimal:2',
        'for_deduction'   => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(employee::class, 'employee_id');
    }

    public function atd()
    {
        return $this->hasOne(atd_masterlist::class, 'employee_credential_id');
    }
}
