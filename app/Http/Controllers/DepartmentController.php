<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use App\Models\department;
use App\Models\employee;

class DepartmentController extends Controller
{
    private const SET_DEPARTMENT = 'SET-20';

    private function authorizeDepartmentSetup(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::SET_DEPARTMENT, $action),
            403,
            'You do not have permission in Department Management to perform this action.'
        );
    }
    public function index(Request $request)
    {
        $this->authorizeDepartmentSetup('read');
        $canCreate = Auth::user()->hasAccess(self::SET_DEPARTMENT, 'create');
        $canUpdate = Auth::user()->hasAccess(self::SET_DEPARTMENT, 'update');
        $canDelete = Auth::user()->hasAccess(self::SET_DEPARTMENT, 'delete');

        $search = $request->input('search');
        $status = $request->input('status');
        $totalDepartments = department::count();
        $activeDepartments = department::where('is_active', 1)->count();
        $inactiveDepartments = department::where('is_active', 0)->count();

        $query = department::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%");
                $q->orWhereLike('description', "%{$search}%");
            });
        }

        if ($status !== null) {
            $query = $query->where('is_active', $status);
        }

        $departments = $query->orderBy('name', 'asc')->paginate(config('app.paginate'));

        return view(
            'setup.department.index',
            compact(
                'departments',
                'totalDepartments',
                'activeDepartments',
                'inactiveDepartments',
                'canCreate',
                'canUpdate',
                'canDelete'
            )
        );
    }

    public function store(Request $request)
    {
        $this->authorizeDepartmentSetup('create');

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) {
                    $exists = department::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->exists();

                    if ($exists) {
                        $fail('The department name has already been taken.');
                    }

                }
            ],
            'description' => 'nullable|string|max:150',
        ]);

        department::create([
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => $request->status,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('department.index')->with('success', 'Department created successfully.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeDepartmentSetup('update');

        $docType = department::findOrFail($id);

        $isCodeLocked = employee::where('department_id', $docType->id)->exists();

        $request->validate([
            'edit_name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) use ($id) {
                    $exists = department::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->where('id', '!=', $id)->exists();

                    if ($exists) {
                        $fail('The department name has already been taken.');
                    }
                }
            ],
            'edit_description' => 'nullable|string|max:150',
            'edit_status' => [
                'required',
                function ($attribute, $value, $fail) use ($isCodeLocked, $docType) {
                    if ($isCodeLocked && (int) $value === 0 && (int) $docType->is_active === 1) {
                        $fail('This department cannot be deactivated because it is currently being used in employee.');
                    }
                },
            ],
        ]);


        $docType->update([
            'name' => $request->edit_name,
            'description' => $request->edit_description,
            'is_active' => $request->edit_status,
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('department.index')->with('success', 'Department updated successfully.');
    }
}
