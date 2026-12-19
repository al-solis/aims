<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class gate_pass extends Model
{
    protected $table = 'gate_passes';

    protected $fillable = [
        'gatepass_number',
        'date_requested',
        'location_id',
        'requested_by',
        'destination',
        'purpose',
        'valid_from',
        'valid_to',
        'time_out',
        'time_in',
        'status',
        'created_by',
        'voided_by',
        'voided_at',
        'void_reason',
    ];

    protected $casts = [
        'date_requested' => 'date',
        'valid_from' => 'date',
        'valid_to' => 'date',
        'voided_at' => 'datetime',
    ];

    public const ACTIVE = 1;
    public const VOID = 2;

    public function isVoid(): bool
    {
        return (int) $this->status === self::VOID;
    }

    public function location()
    {
        return $this->belongsTo(location::class, 'location_id');
    }

    public function bearer()
    {
        return $this->belongsTo(employee::class, 'requested_by');
    }

    public function items()
    {
        return $this->hasMany(gate_pass_item::class, 'gate_pass_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
