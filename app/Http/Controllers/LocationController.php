<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\location as Location;
use App\Models\sublocation as SubLocation;
use App\Models\cluster;
use App\Models\employee;
use App\Models\asset;
use App\Models\LeaveForm;
use App\Models\issuance_header;
use App\Models\budget_header;


class LocationController extends Controller
{
    private const SET_LOCATION = 'SET-03';

    private function authorizeLocationSetup(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::SET_LOCATION, $action),
            403,
            'You do not have permission in Location Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeLocationSetup('read');
        $canCreate = Auth::user()->hasAccess(self::SET_LOCATION, 'create');
        $canUpdate = Auth::user()->hasAccess(self::SET_LOCATION, 'update');
        $canDelete = Auth::user()->hasAccess(self::SET_LOCATION, 'delete');

        $search = $request->query('search');
        $status = $request->query('status');
        $cluster = $request->query('cluster');

        $clusters = cluster::where('is_active', 1)->get();

        $query = Location::query();
        $totalLocations = Location::count();
        $activeLocations = Location::where('status', 1)->count();
        $totalSubLocations = SubLocation::count();

        if ($status !== null && $status !== '') {
            $search = '';
        }

        if ($search) {
            $query->where(function (Builder $q) use ($search) {
                $q->whereLike('name', "%{$search}%");
                $q->orWhereLike('code', "%{$search}%");
                $q->orWhereLike('description', "%{$search}%");
                $q->orWhereLike('address', "%{$search}%");
                $q->orWhereLike('contact_number', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($cluster !== null && $cluster !== '') {
            $query->where('cluster_id', $cluster);
        }

        // Pins for the overview map (respects the current filters, ignores pagination)
        $mapLocations = (clone $query)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->select('id', 'code', 'name', 'address', 'latitude', 'longitude', 'employee_count', 'status')
            ->withCount('employees')
            ->get();

        $locations = $query->orderBy('updated_at', 'desc')
            ->withCount(['sublocations', 'employees'])
            ->paginate(config('app.paginate'));

        return view('setup.location.index', compact(
            'locations',
            'clusters',
            'totalLocations',
            'activeLocations',
            'totalSubLocations',
            'search',
            'status',
            'mapLocations',
            'canCreate',
            'canUpdate',
            'canDelete'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeLocationSetup('create');

        $request->validate([
            'cluster' => 'required|exists:clusters,id',
            'code' => [
                'nullable',
                'string',
                'max:15',
                function ($attribute, $value, $fail) {
                    $exists = location::whereRaw(
                        'LOWER(code) = LOWER(?)',
                        [trim($value)]
                    )->exists();

                    if ($exists) {
                        $fail('The location code has already been taken.');
                    }
                }
            ],
            'name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) {
                    $exists = location::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->exists();

                    if ($exists) {
                        $fail('The location name has already been taken.');
                    }
                }
            ],
            'description' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:255',
            'contact_number' => [
                'required',
                'string',
                'max:20',
                'regex:/^(\+63|0)[0-9\s\-()]{8,15}$|^\(0\d{1,2}\)[\s\-]?\d{3,4}[\s\-]?\d{4}$/',
            ],
            'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude',
            'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude',
            'employee_count' => 'nullable|integer|min:0',
            'status' => 'required|integer|in:0,1,2',
        ]);

        Location::create([
            'code' => $request->code,
            'name' => $request->name,
            'description' => $request->description,
            'address' => $request->address,
            'contact_number' => $request->contact_number,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'employee_count' => $request->employee_count ?? 0,
            'status' => $request->status,
            'cluster_id' => $request->cluster,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('location.index')->with('success', 'Location created successfully.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeLocationSetup('update');

        $location = Location::findOrFail($id);

        $isCodeLocked = employee::where('location_id', $location->id)->exists()
            || asset::where('location_id', $location->id)->exists()
            || LeaveForm::where('location_id', $location->id)
                ->whereRaw('LOWER(status) = ?', ['approved'])->exists()
            || issuance_header::where('location_id', $location->id)
                ->where('status', 1)->exists()
            || budget_header::where('location_id', $location->id)
                ->whereIn('status', [0, 1, 2, 3])->exists()
            || SubLocation::where('location_id', $location->id)
                ->where('status', 1)->exists();


        $request->validate([
            'edit_code' => [
                'nullable',
                'string',
                'max:15',
                function ($attribute, $value, $fail) use ($id) {
                    $exists = location::whereRaw(
                        'LOWER(code) = LOWER(?)',
                        [trim($value)]
                    )->where('id', '!=', $id)->exists();

                    if ($exists) {
                        $fail('The location code has already been taken.');
                    }
                }
            ],
            'edit_name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) use ($id) {
                    $exists = location::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->where('id', '!=', $id)->exists();

                    if ($exists) {
                        $fail('The location name has already been taken.');
                    }
                }
            ],
            'edit_description' => 'nullable|string|max:150',
            'edit_address' => 'nullable|string|max:255',
            'edit_contact_number' => [
                'required',
                'string',
                'max:20',
                'regex:/^(\+63|0)[0-9\s\-()]{8,15}$|^\(0\d{1,2}\)[\s\-]?\d{3,4}[\s\-]?\d{4}$/',
            ],
            'edit_latitude' => 'nullable|numeric|between:-90,90|required_with:edit_longitude',
            'edit_longitude' => 'nullable|numeric|between:-180,180|required_with:edit_latitude',
            'edit_employee_count' => 'nullable|integer|min:0',
            'edit_cluster' => 'required|exists:clusters,id',
            'edit_status' => [
                'required',
                function ($attribute, $value, $fail) use ($isCodeLocked, $location) {
                    if ($isCodeLocked && (int) $value === 0 && (int) $location->status === 1) {
                        $fail('This location cannot be deactivated because it is currently being used in employee, asset, leave, supplies issuance, budget request, or sub-location.');
                    }
                },
            ],
        ]);

        $location->update([
            'cluster_id' => $request->edit_cluster,
            'code' => $request->edit_code,
            'name' => $request->edit_name,
            'description' => $request->edit_description,
            'address' => $request->edit_address,
            'contact_number' => $request->edit_contact_number,
            'latitude' => $request->edit_latitude,
            'longitude' => $request->edit_longitude,
            'employee_count' => $request->edit_employee_count ?? 0,
            'status' => $request->edit_status,
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('location.index')->with('success', 'Location updated successfully.');
    }

    public function getSublocations($locationId)
    {
        $sublocations = SubLocation::where('location_id', $locationId)->get();
        return response()->json($sublocations);
    }
}