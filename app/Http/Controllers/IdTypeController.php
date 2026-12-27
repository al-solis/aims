<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use App\Models\id_type as IdType;
use App\Models\employee_id;

class IdTypeController extends Controller
{
    private const SET_ID = 'SET-07';

    private function authorizeIDSetup(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::SET_ID, $action),
            403,
            'You do not have permission in Government ID Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeIDSetup('read');
        $canCreate = Auth::user()->hasAccess(self::SET_ID, 'create');
        $canUpdate = Auth::user()->hasAccess(self::SET_ID, 'update');
        $canDelete = Auth::user()->hasAccess(self::SET_ID, 'delete');

        $search = $request->input('search');
        $status = $request->input('status');
        $totalIdTypes = IdType::count();
        $activeIdTypes = IdType::where('is_active', 1)->count();
        $inactiveIdTypes = IdType::where('is_active', 0)->count();

        $query = IdType::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%");
                $q->orWhereLike('description', "%{$search}%");
            });
        }

        if ($status !== null) {
            $query = $query->where('is_active', $status);
        }

        $idTypes = $query
            ->orderBy('updated_at', 'desc')
            ->paginate(config('app.paginate'));

        return view('setup.idtype.index', compact(
            'idTypes',
            'totalIdTypes',
            'activeIdTypes',
            'inactiveIdTypes',
            'canCreate',
            'canUpdate',
            'canDelete'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeIDSetup('create');

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) {
                    $exists = IdType::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->exists();

                    if ($exists) {
                        $fail('The name has already been taken.');
                    }
                }
            ],
            'description' => 'nullable|string|max:150',
        ]);

        IdType::create([
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => $request->status,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('idtype.index')->with('success', 'ID Type created successfully.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeIDSetup('update');

        $idType = IdType::findOrFail($id);

        if (
            in_array(
                strtolower(trim($idType->name)),
                ['lesp', 'sss', 'philhealth', 'tin', 'pag-ibig'],
                true
            )
        ) {
            return back()->withErrors([
                'error' => 'This is a system-managed ID Type and cannot be modified.'
            ]);
        }

        $isCodeLocked = employee_id::where('id_type_id', $idType->id)->exists();

        $request->validate([
            'edit_name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) use ($id) {
                    $exists = IdType::whereRaw(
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
                function ($attribute, $value, $fail) use ($isCodeLocked, $idType) {
                    if ($isCodeLocked && (int) $value === 0 && (int) $idType->is_active === 1) {
                        $fail('This id type cannot be deactivated because it is currently being used in employee.');
                    }
                },
            ],
        ]);


        $idType->update([
            'name' => $request->edit_name,
            'description' => $request->edit_description,
            'is_active' => $request->edit_status,
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('idtype.index')->with('success', 'ID Type updated successfully.');
    }
}
