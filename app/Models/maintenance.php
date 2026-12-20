<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\asset;

class Maintenance extends Model
{
    protected $table = 'maintenances';

    // Ticked by the admin on the Job Order form.
    public const ADMIN_REMARKS = [
        'inspection' => 'Inspection/Diagnosis',
        'repair' => 'Repair',
        'replacement' => 'Replacement of Parts',
        'preventive' => 'Preventive Maintenance',
        'testing' => 'Testing/Calibration',
        'other' => 'Other',
    ];

    protected $fillable = [
        'maintenance_code',
        'asset_id',
        'type',
        'description',
        'scheduled_date',
        'priority',
        'technician',
        'cost',
        'notes',
        'status',
        'requesting_unit_type',
        'requesting_unit_id',
        'date_received_admin',
        'date_requested',
        'admin_remarks',
        'other_remarks',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'date_requested' => 'date',
        'date_received_admin' => 'date',
    ];

    // The first asset on the job order (kept for older reports).
    public function asset()
    {
        return $this->belongsTo(asset::class, 'asset_id');
    }

    public function items()
    {
        return $this->hasMany(maintenance_item::class, 'maintenance_id');
    }

    // The requesting unit is a location, a department or an employee.
    public function requestingUnitLabel(): ?string
    {
        if (!$this->requesting_unit_id) {
            return null;
        }

        return match ($this->requesting_unit_type ?? 'location') {
            'department' => department::find($this->requesting_unit_id)?->name,
            'employee' => ($e = employee::find($this->requesting_unit_id))
                ? trim($e->last_name . ', ' . $e->first_name)
                : null,
            default => location::find($this->requesting_unit_id)?->name,
        };
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function adminRemarkKeys(): array
    {
        return array_values(array_filter(explode(',', (string) $this->admin_remarks)));
    }

    // The form has three repair categories; the four priorities map onto them.
    public function repairCategory(): string
    {
        return match ((int) $this->priority) {
            4 => 'urgent',
            3 => 'high',
            default => 'normal',
        };
    }
}