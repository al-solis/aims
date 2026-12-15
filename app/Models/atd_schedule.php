<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class atd_schedule extends Model
{
    protected $table = 'atd_schedules';

    protected $fillable = [
        'atd_masterlist_id', 'installment_no', 'due_date', 'amount',
        'status', 'deducted_at', 'deducted_by', 'payroll_ref',
    ];

    protected $casts = [
        'due_date'    => 'date:Y-m-d',
        'amount'      => 'decimal:2',
        'deducted_at' => 'datetime',
    ];

    public function atd()
    {
        return $this->belongsTo(atd_masterlist::class, 'atd_masterlist_id');
    }
}
