<?php

namespace App\Models\Concerns;

use App\Models\approval_step;
use App\Models\User;

// The model needs: status, approval_level, current_approver,
// current_approver_type, approval_status and an approvalHistory() relation.
// Models that use other status values override approvalStatusValue() and isApprovalDraft().
trait HasApproval
{
    // key: submitted | approved | rejected
    public function approvalStatusValue(string $key): int|string
    {
        return match ($key) {
            'submitted' => 1,
            default => 2,
        };
    }

    public function isApprovalDraft(): bool
    {
        return (int) $this->status === 0;
    }

    public function canBeApprovedBy(User $user): bool
    {
        return (string) $this->status === (string) $this->approvalStatusValue('submitted')
            && approval_step::matches($this->current_approver_type, $this->current_approver, $user);
    }

    public function getCurrentApproverNameAttribute(): string
    {
        return approval_step::approverName($this->current_approver_type, $this->current_approver);
    }
}