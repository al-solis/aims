<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class leave_approval extends Model
{
    protected $table = 'leave_approvals';

    protected $fillable = ['leave_form_id', 'location_id', 'approver_id', 'approved', 'remarks'];

    public function leaveForm()
    {
        return $this->belongsTo(LeaveForm::class, 'leave_form_id');
    }

    public function location()
    {
        return $this->belongsTo(location::class, 'location_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
