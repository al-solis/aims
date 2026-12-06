<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\location;
use App\Models\employee;

class BacktoWork extends Model
{
    protected $table = 'back_to_works';

    protected $fillable = [
        'control_number',
        'employee_id',
        'from_location_id',
        'to_location_id',
        'old_position_id',
        'position_id',
        'effectivity_date',
        'remarks',
        'status',
        'push_update',
        'received_by',
        'prepared_by',
        'approved_by',
        'created_by',
        'updated_by',
    ];

    public function employee()
    {
        return $this->belongsTo(employee::class);
    }

    public function fromLocation()
    {
        return $this->belongsTo(location::class, 'from_location_id');
    }

    public function toLocation()
    {
        return $this->belongsTo(location::class, 'to_location_id');
    }

    public function creator()
    {
        return $this->belongsTo(employee::class, 'created_by');
    }

    public function preparer()
    {
        return $this->belongsTo(employee::class, 'prepared_by');
    }

    public function approver()
    {
        return $this->belongsTo(employee::class, 'approved_by');
    }

    public function receiver()
    {
        return $this->belongsTo(employee::class, 'received_by');
    }

    /* ---- Status helpers (1 = Active, 2 = Void) ---- */

    public function isVoid(): bool
    {
        return (int) $this->status === 2;
    }

    public function isEditable(): bool
    {
        return !$this->isVoid();
    }

    public function statusLabel(): string
    {
        return $this->isVoid() ? 'Void' : 'Active';
    }

    public function markVoid(?int $userId): void
    {
        $this->update(['status' => 2, 'updated_by' => $userId]);
    }
}