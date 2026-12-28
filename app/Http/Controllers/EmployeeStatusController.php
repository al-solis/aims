<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\employee_status;
use App\Models\employee;

class EmployeeStatusController extends Controller
{
    private const SET_STATUS = 'SET-19';

    private function authorizeStatusSetup(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::SET_STATUS, $action),
            403,
            'You do not have permission in Employee Status Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeStatusSetup('read');
        $canCreate = Auth::user()->hasAccess(self::SET_STATUS, 'create');
        $canUpdate = Auth::user()->hasAccess(self::SET_STATUS, 'update');
        $canDelete = Auth::user()->hasAccess(self::SET_STATUS, 'delete');

        $search = $request->input('search');
        $status = $request->input('status');
        $class = $request->input('class');
        $totalStatuses = employee_status::count();
        $activeStatuses = employee_status::where('is_active', 1)->count();
        $inactiveStatuses = employee_status::where('is_active', 0)->count();

        $query = employee_status::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%");
                $q->orWhereLike('description', "%{$search}%");
            });
        }

        if ($status !== null) {
            $query = $query->where('is_active', $status);
        }

        $statuses = $query->orderBy('name', 'asc')->paginate(config('app.paginate'));

        return view('setup.employee-status.index', compact(
            'statuses',
            'totalStatuses',
            'activeStatuses',
            'inactiveStatuses',
            'canCreate',
            'canUpdate',
            'canDelete'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeStatusSetup('create');

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:20',
                function ($attribute, $value, $fail) {
                    $exists = employee_status::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->exists();

                    if ($exists) {
                        $fail('The name has already been taken.');
                    }
                },
            ],
            'description' => 'nullable|string|max:150',
            'status' => 'required|boolean',
        ]);

        employee_status::create([
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => $request->status,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('employee-status.index')->with('success', 'Status created successfully.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeStatusSetup('update');

        $status = employee_status::findOrFail($id);

        if (
            in_array(
                strtolower(trim($status->name)),
                ['active'],
                true
            )
        ) {
            return back()->withErrors([
                'error' => 'This is a system-managed status and cannot be modified.'
            ]);
        }

        $isCodeLocked = employee::where('status_id', $status->id)->exists();

        $request->validate([
            'edit_name' => [
                'required',
                'string',
                'max:20',
                function ($attribute, $value, $fail) use ($id) {
                    $exists = employee_status::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->where('id', '!=', $id)->exists();

                    if ($exists) {
                        $fail('The name has already been taken.');
                    }
                }
            ],
            'edit_description' => 'nullable|string|max:150',
            'edit_status' => [
                'required',
                function ($attribute, $value, $fail) use ($isCodeLocked, $status) {
                    if ($isCodeLocked && (int) $value === 0 && (int) $status->is_active === 1) {
                        $fail('This employee status cannot be deactivated because it is currently being used.');
                    }
                },
            ],
        ]);


        $status->update([
            'name' => $request->edit_name,
            'description' => $request->edit_description,
            'is_active' => $request->edit_status,
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('employee-status.index')->with('success', 'Status updated successfully.');
    }
}
