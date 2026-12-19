<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class memorandum_receipt extends Model
{
    protected $table = 'memorandum_receipts';

    protected $fillable = [
        'mr_number',
        'employee_id',
        'issued_date',
        'remarks',
        'status',
        'created_by',
        'voided_by',
        'voided_at',
        'void_reason',
    ];

    protected $casts = [
        'issued_date' => 'date',
        'voided_at' => 'datetime',
    ];

    public const ACTIVE = 1;
    public const VOID = 2;

    public function isVoid(): bool
    {
        return (int) $this->status === self::VOID;
    }

    public function employee()
    {
        return $this->belongsTo(employee::class, 'employee_id');
    }

    public function items()
    {
        return $this->hasMany(memorandum_receipt_item::class, 'memorandum_receipt_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getCreatorPositionAttribute(): ?string
    {
        return $this->creator?->employee?->position?->name;
    }

    public function voider()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
