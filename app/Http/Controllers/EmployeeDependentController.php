<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\employee_dependent;

class EmployeeDependentController extends Controller
{
    public function show($id)
    {
        $dependent = employee_dependent::findOrFail($id);

        return response()->json(['record' => $dependent]);
    }

    public function destroy($id)
    {
        $dependent = employee_dependent::findOrFail($id);
        $dependent->delete();

        return response()->json([
            'message' => 'Dependent deleted successfully'
        ]);
    }

    public function viewDependents($employeeId)
    {
        $dependents = employee_dependent::where('employee_id', $employeeId)
            ->orderBy('id')
            ->get();

        return response()->json(['record' => $dependents]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'name' => 'required|string|max:255',
            'relationship' => 'required|string|max:100',
            'birthdate' => 'nullable|date',
        ]);

        $dependent = new employee_dependent($data);
        $dependent->created_by = auth()->id();
        $dependent->created_at = now();
        $dependent->save();

        return response()->json([
            'message' => 'Dependent created successfully',
            'record' => $dependent
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'relationship' => 'required|string|max:100',
            'birthdate' => 'nullable|date',
        ]);

        $dependent = employee_dependent::findOrFail($id);
        $dependent->fill($data);
        $dependent->updated_by = auth()->id();
        $dependent->updated_at = now();
        $dependent->save();

        return response()->json([
            'message' => 'Dependent updated successfully',
            'record' => $dependent
        ]);
    }
}
