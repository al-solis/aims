<?php

namespace App\Http\Controllers;

use App\Models\approval_step;
use App\Models\department;
use App\Models\location;
use App\Models\role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApprovalSetupController extends Controller
{
    private const CODE = 'SET-21';

    private function authorizeSetup(string $action): void
    {
        abort_unless(Auth::user()->hasAccess(self::CODE, $action), 403, 'You do not have permission in Approval Setup.');
    }

    // Steps cannot change while documents are still going through them.
    private function lockedResponse(string $module)
    {
        $count = approval_step::inFlight($module);

        return $count > 0
            ? back()->withErrors(['locked' => "{$count} document(s) are waiting for approval. The steps can be changed once they are approved, rejected or voided."])
            : null;
    }

    public function index(Request $request)
    {
        $this->authorizeSetup('read');

        $modules = config('approval.modules');
        $module = array_key_exists($request->query('module'), $modules) ? $request->query('module') : array_key_first($modules);
        $steps = approval_step::where('module', $module)->orderBy('order')->get();

        $stepCounts = approval_step::selectRaw('module, count(*) as total')->groupBy('module')->pluck('total', 'module');
        $inFlight = approval_step::inFlight($module);

        $options = [
            'user' => User::where(fn($q) => $q->where('is_active', 1)->orWhereNull('is_active'))->orderBy('lname')->get()
                ->mapWithKeys(fn($u) => [$u->id => "{$u->lname}, {$u->fname}"]),
            'role' => role::where(fn($q) => $q->where('is_active', 1)->orWhereNull('is_active'))->orderBy('name')->pluck('name', 'id'),
            'location' => location::where(fn($q) => $q->where('status', 1)->orWhereNull('status'))->orderBy('name')->pluck('name', 'id'),
            'department' => department::where(fn($q) => $q->where('is_active', 1)->orWhereNull('is_active'))->orderBy('name')->pluck('name', 'id'),
        ];

        return view('setup.approval.index', compact('modules', 'module', 'steps', 'stepCounts', 'inFlight', 'options'));
    }

    public function store(Request $request)
    {
        $this->authorizeSetup('create');
        $module = $request->validate(['module' => ['required', Rule::in(array_keys(config('approval.modules')))]])['module'];

        if ($locked = $this->lockedResponse($module)) {
            return $locked;
        }

        approval_step::create($this->approver($request) + [
            'module' => $module,
            'order' => (int) approval_step::where('module', $module)->max('order') + 1,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Approval step added.');
    }

    public function update(Request $request, approval_step $step)
    {
        $this->authorizeSetup('update');

        if ($locked = $this->lockedResponse($step->module)) {
            return $locked;
        }

        $step->update($this->approver($request));

        return back()->with('success', 'Approval step updated.');
    }

    public function move(Request $request, approval_step $step)
    {
        $this->authorizeSetup('update');

        if ($locked = $this->lockedResponse($step->module)) {
            return $locked;
        }

        $up = $request->validate(['direction' => 'required|in:up,down'])['direction'] === 'up';

        DB::transaction(function () use ($step, $up) {
            $other = approval_step::where('module', $step->module)
                ->where('order', $up ? '<' : '>', $step->order)
                ->orderBy('order', $up ? 'desc' : 'asc')
                ->first();

            if ($other) {
                [$a, $b] = [$step->order, $other->order];
                $step->update(['order' => $b]);
                $other->update(['order' => $a]);
            }
        });

        return back();
    }

    public function destroy(approval_step $step)
    {
        $this->authorizeSetup('delete');

        if ($locked = $this->lockedResponse($step->module)) {
            return $locked;
        }

        DB::transaction(function () use ($step) {
            $step->delete();
            approval_step::where('module', $step->module)->orderBy('order')->get()
                ->each(fn($row, $i) => $row->update(['order' => $i + 1]));
        });

        return back()->with('success', 'Approval step removed.');
    }

    private function approver(Request $request): array
    {
        $data = $request->validate([
            'approver_type' => ['required', Rule::in(array_keys(approval_step::TYPES))],
            'approver_id' => 'required|integer',
        ]);

        $table = ['user' => 'users', 'role' => 'roles', 'location' => 'locations', 'department' => 'departments'][$data['approver_type']];
        validator($data, ['approver_id' => "exists:$table,id"], ['exists' => 'Please choose an approver.'])->validate();

        return ['approver_type' => $data['approver_type'], 'approver_id' => (int) $data['approver_id']];
    }
}