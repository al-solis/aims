<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use App\Models\cluster;
use App\Models\location;

class ClusterController extends Controller
{
    private const SET_CLUSTER = 'SET-02';

    private function authorizeClusterSetup(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::SET_CLUSTER, $action),
            403,
            'You do not have permission in Cluster Management to perform this action.'
        );
    }
    public function index(Request $request)
    {
        $this->authorizeClusterSetup('read');
        $canCreate = Auth::user()->hasAccess(self::SET_CLUSTER, 'create');
        $canUpdate = Auth::user()->hasAccess(self::SET_CLUSTER, 'update');
        $canDelete = Auth::user()->hasAccess(self::SET_CLUSTER, 'delete');

        $search = $request->input('search');
        $status = $request->input('status');
        $totalClusters = cluster::count();
        $activeClusters = cluster::where('is_active', 1)->count();
        $inactiveClusters = cluster::where('is_active', 0)->count();

        $query = cluster::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%");
                $q->orWhereLike('description', "%{$search}%");
            });
        }

        if ($status !== null) {
            $query = $query->where('is_active', $status);
        }

        $clusters = $query->orderBy('updated_at', 'desc')->paginate(config('app.paginate'));

        return view(
            'setup.cluster.index',
            compact(
                'clusters',
                'totalClusters',
                'activeClusters',
                'inactiveClusters',
                'canCreate',
                'canUpdate',
                'canDelete'
            )
        );
    }

    public function store(Request $request)
    {
        $this->authorizeClusterSetup('create');

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) {
                    $exists = cluster::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->exists();

                    if ($exists) {
                        $fail('The cluster name has already been taken.');
                    }
                }
            ],
            'description' => 'nullable|string|max:150',
        ]);

        cluster::create([
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => $request->status,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('cluster.index')->with('success', 'Cluster created successfully.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeClusterSetup('update');

        $docType = cluster::findOrFail($id);

        $isCodeLocked = location::where('cluster_id', $docType->id)
            ->where('status', 1)
            ->exists();

        $request->validate([
            'edit_name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) use ($id) {
                    $exists = cluster::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->where('id', '!=', $id)->exists();

                    if ($exists) {
                        $fail('The cluster name has already been taken.');
                    }
                }
            ],
            'edit_description' => 'nullable|string|max:150',
            'edit_status' => [
                'required',
                function ($attribute, $value, $fail) use ($isCodeLocked, $docType) {
                    if ($isCodeLocked && (int) $value === 0 && (int) $docType->is_active === 1) {
                        $fail('This cluster cannot be deactivated because it is currently being used in location.');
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

        return redirect()->route('cluster.index')->with('success', 'Cluster updated successfully.');
    }
}
