<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\employee;
use App\Models\User;

class LeaveForm extends Model
{
    protected $fillable = [
        'control_number',
        'employee_id',
        'location_id',
        'leave_type',
        'start_date',
        'end_date',
        'reason',
        'status',
        'requested_by',
        'recommended_by',
        'approved_by',
        'created_by',
        'updated_by',
    ];

    public function employee()
    {
        return $this->belongsTo(employee::class, 'employee_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function requester()
    {
        return $this->belongsTo(employee::class, 'requested_by');
    }

    public function recommender()
    {
        return $this->belongsTo(employee::class, 'recommended_by');
    }

    public function approver()
    {
        return $this->belongsTo(employee::class, 'approved_by');
    }

    public function location()
    {
        return $this->belongsTo(location::class, 'location_id');
    }

    /* ---- Status helpers (Pending, Approved, Rejected, Void) ---- */

    public function isVoid(): bool
    {
        return $this->status === 'Void';
    }

    public function isEditable(): bool
    {
        return $this->status === 'Pending';
    }

    public function statusLabel(): string
    {
        return $this->status ?: 'Pending';
    }

    public function markVoid(?int $userId): void
    {
        $this->update(['status' => 'Void', 'updated_by' => $userId]);
    }

    /** Inclusive number of calendar days. */
    public function totalDays(): int
    {
        return \Carbon\Carbon::parse($this->start_date)
            ->diffInDays(\Carbon\Carbon::parse($this->end_date)) + 1;
    }
}