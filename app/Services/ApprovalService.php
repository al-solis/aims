<?php

namespace App\Services;

use App\Models\approval_step;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ApprovalService
{
    public function submit(Model $doc, string $module): void
    {
        $this->locked($doc, function (Model $doc) use ($module) {
            abort_unless($doc->isApprovalDraft(), 422, 'Only pending requests can be submitted.');

            $step = $this->nextStep($module, 0);
            abort_unless($step, 422, 'No approval steps are set up. Contact your administrator.');

            $this->moveTo($doc, $step, ['status' => $doc->approvalStatusValue('submitted')] + $this->stamp($doc, 'submitted_at'));
        });
    }

    /** Returns true when this was the final approval. */
    public function approve(Model $doc, string $module, ?string $remarks = null): bool
    {
        return $this->locked($doc, function (Model $doc) use ($module, $remarks) {
            $this->record($doc, true, $remarks);

            if ($next = $this->nextStep($module, $doc->approval_level)) {
                $this->moveTo($doc, $next);
                return false;
            }

            $this->close($doc, 1);
            return true;
        });
    }

    public function reject(Model $doc, ?string $remarks = null): void
    {
        $this->locked($doc, function (Model $doc) use ($remarks) {
            $this->record($doc, false, $remarks);
            $this->close($doc, 2);
        });
    }

    // Lock the row so two approvers cannot act on the same step.
    private function locked(Model $doc, callable $callback)
    {
        return DB::transaction(fn() => $callback($doc->newQuery()->lockForUpdate()->findOrFail($doc->getKey())));
    }

    private function nextStep(string $module, $after): ?approval_step
    {
        return approval_step::where('module', $module)
            ->where('order', '>', (int) $after)
            ->orderBy('order')
            ->first();
    }

    private function record(Model $doc, bool $approved, ?string $remarks): void
    {
        abort_unless($doc->canBeApprovedBy(Auth::user()), 403, 'You are not the current approver of this request.');

        $doc->approvalHistory()->create([
            'approver_id' => Auth::id(),
            'location_id' => Auth::user()->employee?->location_id,
            'approved' => $approved ? 1 : 0,
            'remarks' => $remarks,
        ]);
    }

    private function moveTo(Model $doc, approval_step $step, array $extra = []): void
    {
        $doc->forceFill($extra + [
            'approval_level' => $step->order,
            'current_approver_type' => $step->approver_type,
            'current_approver' => $step->approver_id,
        ])->save();
    }

    private function close(Model $doc, int $result): void
    {
        $doc->forceFill([
            'status' => $doc->approvalStatusValue($result === 1 ? 'approved' : 'rejected'),
            'approval_status' => $result, // 1 approved, 2 rejected
            'approval_level' => 0,
            'current_approver' => 0,
            'current_approver_type' => null,
        ] + ($result === 1 ? $this->stamp($doc, 'approved_at') : []))->save();
    }

    // Set a timestamp column only on models that have it.
    private function stamp(Model $doc, string $column): array
    {
        return in_array($column, $doc->getFillable(), true) ? [$column => now()] : [];
    }
}