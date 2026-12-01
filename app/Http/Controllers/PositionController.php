<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\position;

class PositionController extends Controller
{
    private const SET_POSITION = 'SET-18';

    private function authorizePositionSetup(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::SET_POSITION, $action),
            403,
            'You do not have permission in Employee Position Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizePositionSetup('read');
        $canCreate = Auth::user()->hasAccess(self::SET_POSITION, 'create');
        $canUpdate = Auth::user()->hasAccess(self::SET_POSITION, 'update');
        $canDelete = Auth::user()->hasAccess(self::SET_POSITION, 'delete');

        $search = $request->input('search');
        $status = $request->input('status');
        $class = $request->input('class');
        $totalPositions = position::count();
        $activePositions = position::where('is_active', 1)->count();
        $inactivePositions = position::where('is_active', 0)->count();

        $query = position::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
                $q->orWhere('description', 'like', '%' . $search . '%');
                $q->orWhere('code', 'like', '%' . $search . '%');
            });
        }

        if ($status !== null) {
            $query = $query->where('is_active', $status);
        }

        if ($class !== null) {
            $query = $query->where('type', $class);
        }

        $positions = $query->paginate(config('app.paginate'));

        return view('setup.position.index', compact(
            'positions',
            'totalPositions',
            'activePositions',
            'inactivePositions',
            'canCreate',
            'canUpdate',
            'canDelete'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizePositionSetup('create');

        $request->validate([
            'name' => 'required|string|max:60',
            'description' => 'nullable|string|max:150',
            'type' => 'required|integer|in:1,2',
        ]);

        position::create([
            'code' => $request->code,
            'name' => $request->name,
            'description' => $request->description,
            'asset_code' => $request->asset_code,
            'is_active' => $request->status,
            'type' => $request->type,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('position.index')->with('success', 'Position created successfully.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizePositionSetup('update');

        $request->validate([
            'edit_code' => 'nullable|string|max:30',
            'edit_name' => 'required|string|max:60',
            'edit_description' => 'nullable|string|max:150',
            'edit_type' => 'required|integer|in:1,2',
        ]);

        $position = position::findOrFail($id);
        $position->update([
            'code' => $request->edit_code,
            'name' => $request->edit_name,
            'description' => $request->edit_description,
            'is_active' => $request->edit_status,
            'type' => $request->edit_type,
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('position.index')->with('success', 'Position updated successfully.');
    }
}
