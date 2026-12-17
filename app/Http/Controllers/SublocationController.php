<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\sublocation as SubLocation;
use App\Models\location as Location;

class SublocationController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $active = $request->query('active');

        $locationId = $request->route('location');
        $location = Location::findOrFail($locationId);
        // Fetch sub-locations based on the location ID
        $sublocations = SubLocation::where('location_id', $locationId)->get();
        $totalSubLocations = $sublocations->count();
        $activeSubLocations = $sublocations->where('status', '1')->count();

        $query = SubLocation::query();

        if ($active !== null && $active !== '') {
            $search = '';
        }

        if ($search) {
            $query->where('location_id', $locationId)
                ->where(function ($q) use ($search) {
                    $q->whereLike('name', "%{$search}%")
                        ->orWhereLike('code', "%{$search}%")
                        ->orWhereLike('description', "%{$search}%");
                });
        } else {
            $query->where('location_id', $locationId);
        }

        if ($active !== null && $active !== '') {
            $query->where('status', $active);
        }

        $sublocations = $query->orderBy('name', 'asc')->paginate(config('app.paginate'));

        return view('setup.location.sublocation.index', compact('sublocations', 'location', 'locationId', 'totalSubLocations', 'activeSubLocations', 'search', 'active'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'location_id' => 'required|exists:locations,id',
            'code' => [
                'nullable',
                'string',
                'max:15',
                function ($attribute, $value, $fail) {
                    $exists = SubLocation::whereRaw(
                        'LOWER(code) = LOWER(?)',
                        [trim($value)]
                    )->exists();

                    if ($exists) {
                        $fail('The sub-location code has already been taken.');
                    }
                }
            ],
            'name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) {
                    $exists = SubLocation::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->exists();

                    if ($exists) {
                        $fail('The sub-location name has already been taken.');
                    }
                }
            ],
            'description' => 'nullable|string|max:150',
            'status' => 'required|integer|in:0,1,2',
        ]);

        SubLocation::create([
            'location_id' => $request->location_id,
            'code' => $request->code,
            'name' => $request->name,
            'description' => $request->description,
            'status' => $request->status,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('location.sublocation.index', ['location' => $request->location_id])->with('success', 'Sub-Location created successfully.');
    }

    public function update(Request $request, $id)
    {
        $sublocation = SubLocation::findOrFail($id);

        $request->validate([
            'edit_code' => [
                'nullable',
                'string',
                'max:15',
                function ($attribute, $value, $fail) use ($id) {
                    $exists = SubLocation::whereRaw(
                        'LOWER(code) = LOWER(?)',
                        [trim($value)]
                    )->where('id', '!=', $id)->exists();

                    if ($exists) {
                        $fail('The sub-location code has already been taken.');
                    }
                }
            ],
            'edit_name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) use ($id) {
                    $exists = SubLocation::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->where('id', '!=', $id)->exists();

                    if ($exists) {
                        $fail('The sub-location name has already been taken.');
                    }
                }
            ],
            'edit_description' => 'nullable|string|max:150',
            'edit_status' => 'required|integer|in:0,1,2',
        ]);

        $sublocation->update([
            'code' => $request->edit_code,
            'name' => $request->edit_name,
            'description' => $request->edit_description,
            'status' => $request->edit_status,
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('location.sublocation.index', ['location' => $sublocation->location_id])->with('success', 'Sub-Location updated successfully.');
    }
}
