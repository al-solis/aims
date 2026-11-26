<?php

namespace App\Http\Controllers;

use App\Models\AssignmentOrder;
use App\Models\employee;
use App\Models\LeaveForm;
use App\Models\Location;
use App\Models\NumberSequence;
use App\Models\RelievedOrder;
use App\Models\BacktoWork;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OperationalReportController extends Controller
{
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
                'with' => ['employee', 'creator', 'requester', 'recommender', 'approver'],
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
            $rules['position'] = 'nullable|string|max:255';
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
        $sequence = NumberSequence::where('form_code', $code)->lockForUpdate()->first();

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
    private function syncEmployeeLocation($order): void
    {
        $latestId = $order::where('employee_id', $order->employee_id)
            ->where('status', 1)
            ->orderByDesc('id')
            ->value('id');

        if ($latestId === $order->id) {
            $updateData = [];

            if ($order->to_location_id) {
                $updateData['location_id'] = $order->to_location_id;
            }

            // Update position if provided in the document
            if (!empty($order->position)) {
                $updateData['position'] = $order->position;
            }

            if (!empty($updateData)) {
                employee::whereKey($order->employee_id)->update($updateData);
            }
        }
    }

    private function formData(?string $currentEmployeeId = null): array
    {
        $employees = employee::where('status', 1)
            ->when($currentEmployeeId, fn($q) => $q->orWhere('id', $currentEmployeeId))
            ->with('location')
            ->orderBy('last_name')
            ->get();

        return [
            'employees' => $employees,
            'locations' => Location::orderBy('name')->get(),
        ];
    }

    private function pdf(string $type, $record)
    {
        $cfg = $this->config($type);
        $record->loadMissing($cfg['with']);
        $sequence = NumberSequence::where('form_code', $cfg['code'])->first();

        $file = $cfg['file'] . '-' . preg_replace('/[^\w\-]/', '-', $record->control_number) . '.pdf';
        // dd($file);
        return Pdf::loadView('reports.operational.pdf.' . $cfg['view'], compact('record', 'sequence'))
            ->setPaper('letter', 'portrait')
            ->stream($file);
    }

    /* --------------------------------------------------------------------- */

    public function index($type)
    {
        $cfg = $this->config($type);
        $title = $cfg['title'];
        $records = $cfg['model']::with($cfg['with'])->orderByDesc('created_at')->get();

        return view('reports.operational.index', compact('records', 'title', 'type'));
    }

    public function create($type)
    {
        $cfg = $this->config($type);
        $label = $cfg['label'];
        $record = null;

        return view('reports.operational.create', array_merge(
            $this->formData(),
            compact('type', 'label', 'record')
        ));
    }

    public function store(Request $request, $type)
    {
        $cfg = $this->config($type);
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
                $data['status'] = 1;
            }

            $record = $cfg['model']::create($data);

            // Sync employee location and position for Assignment Orders and Back to Work
            if ($type === 'assignment-order' || $type === 'back-to-work') {
                $this->syncEmployeeLocation($record);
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
        $cfg = $this->config($type);
        $record = $cfg['model']::findOrFail($id);

        abort_unless($record->isEditable(), 403, 'This document can no longer be edited.');

        // Employee and "From" location are locked after creation to preserve history.
        $data = Arr::except($request->validate($this->rules($type)), ['employee_id', 'from_location_id']);
        $data['updated_by'] = Auth::id();

        DB::transaction(function () use ($type, $record, $data) {
            $record->update($data);

            if ($type === 'assignment-order' || $type === 'back-to-work') {
                $this->syncEmployeeLocation($record);
            }
        });

        return $this->pdf($type, $record->fresh());
    }

    public function voidRecord($type, $id)
    {
        $cfg = $this->config($type);
        $record = $cfg['model']::findOrFail($id);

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