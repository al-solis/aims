<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class approval_step extends Model
{
    protected $table = 'approval_steps';

    protected $fillable = ['module', 'order', 'approver_type', 'approver_id', 'created_by'];

    public const TYPES = [
        'user' => 'Specific user',
        'role' => 'Role',
        'location' => 'Location',
        'department' => 'Department',
    ];

    // Documents currently waiting on this module's approval steps.
    // While any exist, the steps are locked.
    public static function inFlight(string $module): int
    {
        return match ($module) {
            'budget' => budget_header::where('status', 1)->count(),
            'clearance' => clearance_header::where('status', 1)->count(),
            'leave' => LeaveForm::where('status', 'Submitted')->count(),
            default => 0,
        };
    }

    public static function approverName(?string $type, $id): string
    {
        $model = match ($type) {
            'user' => User::find($id),
            'role' => role::find($id),
            'location' => location::find($id),
            'department' => department::find($id),
            default => null,
        };

        if (!$model) {
            return '—';
        }

        return $type === 'user' ? "{$model->lname}, {$model->fname}" : $model->name;
    }

    public static function matches(?string $type, $id, User $user): bool
    {
        $value = match ($type) {
            'user' => $user->id,
            'role' => $user->role_id,
            'location' => $user->employee?->location_id,
            'department' => $user->employee?->department_id,
            default => null,
        };

        return $value !== null && (int) $value === (int) $id;
    }
}