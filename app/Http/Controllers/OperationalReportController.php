<?php

namespace App\Http\Controllers;

use App\Models\AssignmentOrder;
use App\Models\awol_order;
use App\Models\employee;
use App\Models\LeaveForm;
use App\Models\location;
use App\Models\NumberSequence;
use App\Models\RelievedOrder;
use App\Models\BacktoWork;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\EmployeeOrderSyncService;
use App\Models\position;
use App\Models\User;
use App\Models\approval_step;
use App\Services\ApprovalService;

class OperationalReportController extends Controller
{
    private const OPERATIONAL_CODE = 'REP-11';

    private function authorizeOperationalReport(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::OPERATIONAL_CODE, $action),
            403,
            'You do not have permission in Operational Report to perform this action.'
        );
    }

    /**
     * Per-document-type settings. Add a new document type here + its model, rules and PDF view.
     */
    private function config(string $type): array
    {
        $map = [
            'assignment-order' => [
                'model' => AssignmentOrder::class,
                'title' => 'Assignment Orders',
                'label' => 'Assignment Order',
                'file' => 'Assignment-Order',
                'code' => 'ASSIGNMENT_ORDER',
                'view' => 'assignment-order',
                'with' => ['employee', 'fromLocation', 'toLocation', 'creator', 'receiver', 'preparer', 'approver'],
            ],
            'relieved-order' => [
                'model' => RelievedOrder::class,
                'title' => 'Relieved Orders',
                'label' => 'Relieved Order',
                'file' => 'Relieved-Order',
                'code' => 'RELIEVED_ORDER',
                'view' => 'relieved-order',
                'with' => ['employee', 'fromLocation', 'toLocation', 'creator', 'receiver', 'preparer', 'approver'],
            ],
            'awol-order' => [
                'model' => awol_order::class,
                'title' => 'AWOL Orders',
                'label' => 'AWOL Order',
                'file' => 'AWOL-Order',
                'code' => 'AWOL_ORDER',
                'view' => 'awol-order',
                'with' => ['employee', 'fromLocation', 'toLocation', 'creator', 'receiver', 'preparer', 'approver'],
            ],
            'back-to-work' => [
                'model' => BacktoWork::class,
                'title' => 'Back to Work Orders',
                'label' => 'Back to Work Order',
                'file' => 'Back-to-Work',
                'code' => 'BACK_TO_WORK',
                'view' => 'back-to-work',
                'with' => ['employee', 'fromLocation', 'toLocation', 'creator', 'receiver', 'preparer', 'approver'],
            ],
            'leave-form' => [
                'model' => LeaveForm::class,
                'title' => 'Leave Forms',
                'label' => 'Leave Form',
                'file' => 'Leave-Form',
                'code' => 'LEAVE_FORM',
                'view' => 'leave-form',
                'with' => ['employee', 'creator', 'requester', 'recommender', 'approver', 'location', 'approvalHistory.approver', 'approvalHistory.location'],
            ],
        ];

        abort_unless(isset($map[$type]), 404);

        return $map[$type];
    }

    private function rules(string $type): array
    {
        if ($type === 'leave-form') {
            return [
                'employee_id' => 'required|exists:employees,id',
                'location_id' => 'required|exists:locations,id',
                'leave_type' => 'required|string|in:Vacation Leave,Sick Leave,Emergency Leave,Maternity Leave,Paternity Leave',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'reason' => 'nullable|string',
                'requested_by' => 'nullable|exists:employees,id',
                'recommended_by' => 'nullable|exists:employees,id',
                'approved_by' => 'nullable|exists:employees,id',
            ];
        }

        $rules = [
            'employee_id' => 'required|exists:employees,id',
            'from_location_id' => 'nullable|exists:locations,id',
            'effectivity_date' => 'required|date',
            'remarks' => 'nullable|string',
        ];

        if ($type === 'assignment-order' || $type === 'back-to-work') {
            $rules['to_location_id'] = 'required|exists:locations,id';
            $rules['position_id'] = 'nullable|exists:positions,id'; // New designation is optional
            $rules['received_by'] = 'nullable|exists:employees,id';
            $rules['prepared_by'] = 'nullable|exists:employees,id';
            $rules['approved_by'] = 'nullable|exists:employees,id';
        } else { // relieved-order: the new post is optional
            $rules['to_location_id'] = 'nullable|exists:locations,id';
            $rules['received_by'] = 'nullable|exists:employees,id';
            $rules['prepared_by'] = 'nullable|exists:employees,id';
            $rules['approved_by'] = 'nullable|exists:employees,id';
        }

        return $rules;
    }

    /**
     * Next control number, locked so two users can't get the same number.
     * Must be called inside a DB transaction.
     */
    private function nextControlNumber(string $code): string
    {
        $sequence = NumberSequence::whereRaw('LOWER(form_code) = LOWER(?)', [$code])
            ->lockForUpdate()
            ->first();

        if (!$sequence) {
            throw ValidationException::withMessages([
                'control_number' => "Number sequence '{$code}' is not set up. Please configure it in Number Series first.",
            ]);
        }

        return $sequence->generateNextNumber();
    }

    /**
     * Move the employee to the new location and optionally update their position.
     * Applies to AssignmentOrder and BackToWork, but only if this is the latest active record.
     */
    // private function syncEmployeeLocation($order): void
    // {
    //     $latestId = $order::where('employee_id', $order->employee_id)
    //         ->where('status', 1)
    //         ->orderByDesc('id')
    //         ->value('id');

    //     if ($latestId === $order->id && $order->effectivity_date <= now()->toDateString()) {
    //         $updateData = [];

    //         if ($order->to_location_id) {
    //             $updateData['location_id'] = $order->to_location_id;
    //         }

    //         // Update position if provided in the document
    //         if (!empty($order->position_id)) {
    //             $updateData['position_id'] = $order->position_id;
    //         }

    //         if (!empty($updateData)) {
    //             employee::whereKey($order->employee_id)->update($updateData);
    //         }

    //         $order->push_update = 0; // Mark as pushed to prevent re-syncing
    //         $order->save();
    //     }
    // }

    private function formData(?string $currentEmployeeId = null): array
    {
        $employees = employee::where('status', 1)
            ->when($currentEmployeeId, fn($q) => $q->orWhere('id', $currentEmployeeId))
            ->with('location')
            ->orderBy('last_name')
            ->get();

        return [
            'employees' => $employees,
            'locations' => location::where('status', 1)->orderBy('name')->get(),
            'positions' => position::where('is_active', 1)->orderBy('name')->get(),
        ];
    }

    private function pdf(string $type, $record)
    {
        $cfg = $this->config($type);
        $record->loadMissing($cfg['with']);
        $sequence = NumberSequence::whereRaw('LOWER(form_code) = LOWER(?)', [$cfg['code']])
            ->first();

        $file = $cfg['file'] . '-' . preg_replace('/[^\w\-]/', '-', $record->control_number) . '.pdf';
        // dd($file);
        return Pdf::loadView('reports.operational.pdf.' . $cfg['view'], compact('record', 'sequence'))
            ->setPaper('letter', 'portrait')
            ->stream($file);
    }

    /* --------------------------------------------------------------------- */

    public function index(Request $request, $type)
    {
        $this->authorizeOperationalReport('read');
        $canCreate = Auth::user()->hasAccess(self::OPERATIONAL_CODE, 'create');
        $canUpdate = Auth::user()->hasAccess(self::OPERATIONAL_CODE, 'update');
        $canDelete = Auth::user()->hasAccess(self::OPERATIONAL_CODE, 'delete');

        $cfg = $this->config($type);
        $title = $cfg['title'];
        $isLeave = $type === 'leave-form';
        $hasLocations = in_array($type, ['assignment-order', 'back-to-work', 'relieved-order']);

        $query = $cfg['model']::with($cfg['with']);

        // Search: control no., remarks/reason, or employee name
        if ($search = trim((string) $request->query('search'))) {
            $textColumn = $isLeave ? 'reason' : 'remarks';

            $query->where(function ($q) use ($search, $textColumn) {
                $q->where('control_number', 'like', "%{$search}%")
                    ->orWhere($textColumn, 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($e) use ($search) {
                        $e->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('employee_code', 'like', "%{$search}%");
                    });
            });
        }

        // Employee
        if ($request->filled('searchemp')) {
            $query->where('employee_id', $request->searchemp);
        }

        // From / To location (only for the document types that have them)
        if ($hasLocations) {
            if ($request->filled('searchfromloc')) {
                $query->where('from_location_id', $request->searchfromloc);
            }
            if ($request->filled('searchtoloc')) {
                $query->where('to_location_id', $request->searchtoloc);
            }
        }

        // Status: 1 = Active, 2 = Void
        if ($request->filled('status')) {
            if ($isLeave) {
                // Leave forms store a string status ('Pending', 'Approved', 'Void', ...)
                $request->status === '2'
                    ? $query->where('status', 'Void')
                    : $query->where('status', '!=', 'Void');
            } else {
                $query->where('status', (int) $request->status);
            }
        }

        $records = $query->orderByDesc('created_at')->get();

        $locations = location::where('status', 1)->orderBy('name')->get();
        $employees = employee::orderByRaw("CONCAT(last_name, ', ', first_name, ' ', COALESCE(middle_name, ''))")
            ->get();

        return view('reports.operational.index', compact(
            'records',
            'title',
            'type',
            'locations',
            'employees',
            'canCreate',
            'canUpdate',
            'canDelete'
        ));
    }

    // Leave forms cannot be filed until Approval Setup has at least one leave step.
    private function leaveApprovalMissing(string $type): bool
    {
        return $type === 'leave-form' && !approval_step::where('module', 'leave')->exists();
    }

    public function create($type)
    {
        $cfg = $this->config($type);
        $label = $cfg['label'];
        $record = null;
        $approvalMissing = $this->leaveApprovalMissing($type);

        return view('reports.operational.create', array_merge(
            $this->formData(),
            compact('type', 'label', 'record', 'approvalMissing')
        ));
    }

    public function store(Request $request, $type)
    {
        $this->authorizeOperationalReport('create');

        $cfg = $this->config($type);

        if ($this->leaveApprovalMissing($type)) {
            throw ValidationException::withMessages([
                'approval' => 'Leave approval is not set up yet. Ask your administrator to add the approvers in Approval Setup.',
            ]);
        }

        $data = $request->validate($this->rules($type));

        $record = DB::transaction(function () use ($type, $cfg, $data) {
            $data['control_number'] = $this->nextControlNumber($cfg['code']);
            $data['created_by'] = Auth::id();

            if ($type === 'leave-form') {
                $data['status'] = 'Pending';
            } else {
                // If no "From" was chosen, use the employee's current location BEFORE it changes.
                $employee = employee::findOrFail($data['employee_id']);
                $data['from_location_id'] = $data['from_location_id'] ?? $employee->location_id;
                $data['old_position_id'] = $employee->position_id ?? null;
                $data['status'] = 1;
                $data['push_update'] = 1;
            }

            $record = $cfg['model']::create($data);

            // Sync employee location and position for Assignment Orders and Back to Work
            // if ($type === 'assignment-order' || $type === 'back-to-work' || $type === 'relieved-order' || $type === 'awol-order') {
            //     $this->syncEmployeeLocation($record);
            // }

            // Synchronize operational orders only.
            $syncService = app(EmployeeOrderSyncService::class);

            if (
                in_array($type, [
                    'assignment-order',
                    'relieved-order',
                    'back-to-work',
                    'awol-order'
                ])
            ) {
                $syncService->syncOrder(get_class($record), $record->id);
            }

            return $record;
        });

        return $this->pdf($type, $record);
    }

    public function edit($type, $id)
    {
        $cfg = $this->config($type);
        $label = $cfg['label'];
        $record = $cfg['model']::findOrFail($id);

        abort_unless($record->isEditable(), 403, 'This document can no longer be edited.');

        return view('reports.operational.create', array_merge(
            $this->formData($record->employee_id),
            compact('type', 'label', 'record')
        ));
    }

    public function update(Request $request, $type, $id)
    {
        $this->authorizeOperationalReport('update');

        $cfg = $this->config($type);
        $record = $cfg['model']::findOrFail($id);

        abort_unless($record->isEditable(), 403, 'This document can no longer be edited.');

        // Employee and "From" location are locked after creation to preserve history.
        $data = Arr::except($request->validate($this->rules($type)), ['employee_id', 'from_location_id']);
        $data['push_update'] = 1;
        $data['updated_by'] = Auth::id();

        DB::transaction(function () use ($type, $record, $data) {
            $record->update($data);


            // if ($type === 'assignment-order' || $type === 'back-to-work' || $type === 'relieved-order' || $type === 'awol-order') {
            //     $this->syncEmployeeLocation($record);
            // }
            // Synchronize operational orders only.
            $syncService = app(EmployeeOrderSyncService::class);
            if (
                in_array($type, [
                    'assignment-order',
                    'relieved-order',
                    'back-to-work',
                    'awol-order'
                ])
            ) {
                $syncService->syncOrder(get_class($record), $record->id);
            }
        });

        return $this->pdf($type, $record->fresh());
    }

    private function leaveForm($type, $id): LeaveForm
    {
        abort_unless($type === 'leave-form', 404);

        return LeaveForm::findOrFail($id);
    }

    public function submitForApproval($type, $id)
    {
        $leave = $this->leaveForm($type, $id);

        if (!approval_step::where('module', 'leave')->exists()) {
            return response()->json(['message' => 'No approvers are set up for leave forms yet. Ask your administrator to set them up in Approval Setup.'], 422);
        }

        abort_unless((int) $leave->created_by === (int) Auth::id(), 403, 'Only the person who created this leave form can submit it.');

        app(ApprovalService::class)->submit($leave, 'leave');

        return response()->json(['message' => 'Leave form submitted for approval.']);
    }

    public function approve(Request $request, $type, $id)
    {
        app(ApprovalService::class)->approve($this->leaveForm($type, $id), 'leave', $request->remarks);

        return response()->json(['message' => 'Leave form approved.']);
    }

    public function reject(Request $request, $type, $id)
    {
        app(ApprovalService::class)->reject($this->leaveForm($type, $id), $request->remarks);

        return response()->json(['message' => 'Leave form rejected.']);
    }

    public function voidRecord($type, $id)
    {
        $this->authorizeOperationalReport('delete');

        $cfg = $this->config($type);
        $record = $cfg['model']::findOrFail($id);

        if ($type === 'leave-form' && $record->status === 'Approved') {
            return redirect()->back()->withErrors(['void' => 'An approved leave form can no longer be voided.']);
        }

        if (!$record->isVoid()) {
            $record->markVoid(Auth::id());
        }

        return redirect()->back()->with('success', 'Document voided successfully.');
    }

    public function reprint($type, $id)
    {
        $cfg = $this->config($type);

        return $this->pdf($type, $cfg['model']::findOrFail($id));
    }
}