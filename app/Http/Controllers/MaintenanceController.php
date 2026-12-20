<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\asset;
use App\Models\department;
use App\Models\employee;
use App\Models\job_order_setting;
use App\Models\location;
use App\Models\maintenance as Maintenance;
use App\Models\NumberSequence;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MaintenanceController extends Controller
{
    private const MAINTENANCE_CODE = 'MM-01';
    private const FORM_CODE = 'JOB_ORDER';

    // Assets already in maintenance (4) or retired (5) cannot be put on a job order.
    private const UNAVAILABLE_ASSET_STATUSES = [4, 5];

    private function authorizeMaintenance(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::MAINTENANCE_CODE, $action),
            403,
            'You do not have permission in Maintenance Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeMaintenance('read');
        $canCreate = Auth::user()->hasAccess(self::MAINTENANCE_CODE, 'create');
        $canUpdate = Auth::user()->hasAccess(self::MAINTENANCE_CODE, 'update');
        $canDelete = Auth::user()->hasAccess(self::MAINTENANCE_CODE, 'delete');

        $search = $request->input('search');
        $status = $request->input('status');
        $searchType = $request->input('searchType');

        $scheduledMaintenances = Maintenance::where('status', 1)->count();
        $inprogressMaintenances = Maintenance::where('status', 2)->count();
        $completedThisMonthMaintenances = Maintenance::where('status', 3)
            ->whereMonth('updated_at', now()->month)
            ->whereYear('updated_at', now()->year)
            ->count();
        $overdueMaintenances = Maintenance::where('status', 1)
            ->where('scheduled_date', '<', now())
            ->count();

        $assets = asset::whereNotIn('status', self::UNAVAILABLE_ASSET_STATUSES)
            ->orderBy('name')
            ->get();

        $maintenances = Maintenance::with('items.asset');

        if ($search) {
            $maintenances->where(function ($q) use ($search) {
                $q->where('maintenance_code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('technician', 'like', "%{$search}%")
                    ->orWhereHas('items.asset', function ($a) use ($search) {
                        $a->where('name', 'like', "%{$search}%")
                            ->orWhere('asset_code', 'like', "%{$search}%")
                            ->orWhere('serial', 'like', "%{$search}%");
                    });
            });
        }
        if ($status) {
            $maintenances->where('priority', $status);
        }

        if ($searchType) {
            $maintenances->where('type', $searchType);
        }

        $maintenances = $maintenances
            ->orderBy('created_at', 'desc')
            ->paginate(config('app.pagination_limit'))
            ->appends(request()->query());

        // For the multi-asset pickers in the Schedule and Edit windows.
        $assetOptions = $assets->map(fn($a) => ['id' => $a->id, 'code' => $a->asset_code, 'name' => $a->name])->values();
        $itemsByMaintenance = $maintenances->getCollection()->mapWithKeys(fn($m) => [
            $m->id => $m->items->map(fn($i) => [
                'asset_id' => $i->asset_id,
                'code' => $i->asset?->asset_code,
                'name' => $i->asset?->name,
                'problem' => $i->problem,
            ])->values(),
        ]);

        $myLocationId = Auth::user()->employee?->location_id;

        // What the "Requesting unit" list offers for each type.
        $unitOptions = [
            'location' => location::where('status', 1)->orderBy('name')->get(['id', 'name'])
                ->map(fn($l) => ['id' => $l->id, 'name' => $l->name])->values(),
            'department' => department::where(fn($q) => $q->where('is_active', 1)->orWhereNull('is_active'))
                ->orderBy('name')->get(['id', 'name'])
                ->map(fn($d) => ['id' => $d->id, 'name' => $d->name])->values(),
            'employee' => employee::where('status', '!=', '0')->orderBy('last_name')->orderBy('first_name')
                ->get(['id', 'first_name', 'last_name', 'employee_code'])
                ->map(fn($e) => ['id' => $e->id, 'name' => "{$e->last_name}, {$e->first_name} — {$e->employee_code}"])->values(),
        ];

        return view(
            'maintenance.index',
            compact(
                'maintenances',
                'scheduledMaintenances',
                'inprogressMaintenances',
                'completedThisMonthMaintenances',
                'overdueMaintenances',
                'assets',
                'assetOptions',
                'itemsByMaintenance',
                'unitOptions',
                'myLocationId',
                'canCreate',
                'canUpdate',
                'canDelete'
            )
        );
    }

    public function store(Request $request)
    {
        $this->authorizeMaintenance('create');

        $data = $request->validate([
            'asset_ids' => 'required|array|min:1',
            'asset_ids.*' => 'integer|distinct|exists:assets,id',
            'problems' => 'nullable|array',
            'problems.*' => 'nullable|string|max:500',
            ...$this->unitRules($request, ''),
            'date_received_admin' => 'nullable|date|after_or_equal:today',
            'scheduled_date' => 'required|date|after_or_equal:today',
            'priority' => 'required|in:1,2,3,4',
            'type' => 'required|in:1,2,3,4,5',
            'description' => 'nullable|string|max:255',
            'technician' => 'nullable|string|max:255',
            'cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
            'admin_remarks' => 'nullable|array',
            'admin_remarks.*' => Rule::in(array_keys(Maintenance::ADMIN_REMARKS)),
            'other_remarks' => 'nullable|string|max:100',
        ], ['asset_ids.required' => 'Select at least one asset.', 'asset_ids.min' => 'Select at least one asset.']);

        $assetIds = array_map('intval', $data['asset_ids']);

        DB::transaction(function () use ($data, $assetIds) {
            $assets = asset::whereIn('id', $assetIds)->lockForUpdate()->get()
                ->sortBy(fn($a) => array_search($a->id, $assetIds))->values();

            $this->ensureAvailable($assets, $assetIds);

            $sequence = NumberSequence::whereRaw('LOWER(form_code) = LOWER(?)', [self::FORM_CODE])
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                throw ValidationException::withMessages([
                    'maintenance_code' => "Number sequence '" . self::FORM_CODE . "' is not set up. Please configure it in Number Series first.",
                ]);
            }

            $maintenance = Maintenance::create([
                'maintenance_code' => $sequence->generateNextNumber(),
                'asset_id' => $assets->first()->id,
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'scheduled_date' => $data['scheduled_date'],
                'priority' => $data['priority'],
                'technician' => $data['technician'] ?? null,
                'cost' => $data['cost'] ?? 0,
                'notes' => $data['notes'] ?? null,
                'status' => 1,
                ...$this->unitValues($data, ''),
                'date_received_admin' => $data['date_received_admin'] ?? null,
                'date_requested' => now()->toDateString(),
                'admin_remarks' => $this->remarksString($data['admin_remarks'] ?? []),
                'other_remarks' => $data['other_remarks'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($assets as $a) {
                $maintenance->items()->create([
                    'asset_id' => $a->id,
                    'problem' => $data['problems'][$a->id] ?? null,
                    'previous_status' => $a->status,
                ]);
            }

            asset::whereIn('id', $assetIds)->update(['status' => 4]);
        });

        return redirect()->route('maintenance.index')->with('success', 'Job order created successfully.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeMaintenance('update');

        $maintenance = Maintenance::with('items')->findOrFail($id);

        if (in_array((int) $maintenance->status, [3, 4], true)) {
            return redirect()->route('maintenance.index')
                ->withErrors(['status' => 'A completed or voided job order can no longer be edited.']);
        }

        $data = $request->validate([
            'edit_asset_ids' => 'nullable|array',
            'edit_asset_ids.*' => 'integer|distinct|exists:assets,id',
            'edit_problems' => 'nullable|array',
            'edit_problems.*' => 'nullable|string|max:500',
            ...$this->unitRules($request, 'edit_'),
            'edit_date_received_admin' => 'nullable|date|after_or_equal:' . ($maintenance->date_requested ?? $maintenance->created_at)->format('Y-m-d'),
            'edit_scheduled_date' => 'required|date|after_or_equal:' . $maintenance->created_at->format('Y-m-d'),
            'edit_priority' => 'required|in:1,2,3,4',
            'edit_type' => 'required|in:1,2,3,4,5',
            'edit_description' => 'nullable|string|max:255',
            'edit_technician' => 'nullable|string|max:255',
            'edit_cost' => 'nullable|numeric|min:0',
            'edit_notes' => 'nullable|string|max:500',
            'edit_admin_remarks' => 'nullable|array',
            'edit_admin_remarks.*' => Rule::in(array_keys(Maintenance::ADMIN_REMARKS)),
            'edit_other_remarks' => 'nullable|string|max:100',
        ]);

        DB::transaction(function () use ($maintenance, $data) {
            // Assets can only be added or removed while the job order is still Scheduled.
            if ((int) $maintenance->status === 1) {
                $this->syncAssets($maintenance, array_map('intval', $data['edit_asset_ids'] ?? []), $data['edit_problems'] ?? []);
            } else {
                foreach ($maintenance->items as $item) {
                    if (array_key_exists($item->asset_id, $data['edit_problems'] ?? [])) {
                        $item->update(['problem' => $data['edit_problems'][$item->asset_id]]);
                    }
                }
            }

            $maintenance->update([
                'type' => $data['edit_type'],
                'description' => $data['edit_description'] ?? null,
                'scheduled_date' => $data['edit_scheduled_date'],
                'priority' => $data['edit_priority'],
                'technician' => $data['edit_technician'] ?? null,
                'cost' => $data['edit_cost'] ?? 0,
                'notes' => $data['edit_notes'] ?? null,
                ...$this->unitValues($data, 'edit_'),
                'date_received_admin' => $data['edit_date_received_admin'] ?? null,
                'admin_remarks' => $this->remarksString($data['edit_admin_remarks'] ?? []),
                'other_remarks' => $data['edit_other_remarks'] ?? null,
                'updated_by' => Auth::id(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('maintenance.index')->with('success', 'Job order updated successfully.');
    }

    public function markAsInProgress($id)
    {
        $this->authorizeMaintenance('update');

        $maintenance = Maintenance::with('items')->findOrFail($id);

        if ((int) $maintenance->status !== 1) {
            return response()->json(['success' => false, 'message' => 'Only a scheduled job order can be started.'], 422);
        }

        DB::transaction(function () use ($maintenance) {
            $maintenance->update([
                'status' => 2,
                'updated_by' => Auth::id(),
                'updated_at' => now(),
            ]);

            asset::whereIn('id', $maintenance->items->pluck('asset_id'))->update(['status' => 4]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Maintenance marked as in progress successfully.'
        ]);
    }

    public function markAsComplete($id)
    {
        $this->authorizeMaintenance('update');

        $maintenance = Maintenance::with('items')->findOrFail($id);

        if (in_array((int) $maintenance->status, [3, 4], true)) {
            return response()->json(['success' => false, 'message' => 'This job order is already closed.'], 422);
        }

        DB::transaction(function () use ($maintenance) {
            $maintenance->update([
                'status' => 3,
                'updated_by' => Auth::id(),
                'updated_at' => now(),
            ]);

            $this->releaseAssets($maintenance);
        });

        return response()->json([
            'success' => true,
            'message' => 'Maintenance marked as complete successfully.'
        ]);
    }

    public function voidMaintenance($id)
    {
        $this->authorizeMaintenance('delete');

        $maintenance = Maintenance::with('items')->findOrFail($id);

        if (in_array((int) $maintenance->status, [3, 4], true)) {
            return response()->json(['success' => false, 'message' => 'This job order is already closed.'], 422);
        }

        DB::transaction(function () use ($maintenance) {
            $maintenance->update([
                'status' => 4,
                'updated_by' => Auth::id(),
                'updated_at' => now(),
            ]);

            $this->releaseAssets($maintenance);
        });

        return response()->json([
            'success' => true,
            'message' => 'Maintenance voided successfully.'
        ]);
    }

    public function print($id)
    {
        $this->authorizeMaintenance('read');

        $jo = Maintenance::with('items.asset', 'creator')->findOrFail($id);
        $signatories = job_order_setting::current();
        $sequence = NumberSequence::whereRaw('LOWER(form_code) = LOWER(?)', [self::FORM_CODE])->first();

        $file = 'Job-Order-' . preg_replace('/[^\w\-]/', '-', $jo->maintenance_code) . '.pdf';

        return Pdf::loadView('reports.job-order', compact('jo', 'signatories', 'sequence'))
            ->setPaper('letter', 'portrait')
            ->stream($file);
    }

    // Validation for the "requesting unit" pair: a type plus the id of a row of that type.
    private function unitRules(Request $request, string $p): array
    {
        $tables = ['location' => 'locations', 'department' => 'departments', 'employee' => 'employees'];
        $table = $tables[$request->input($p . 'requesting_unit_type')] ?? 'locations';

        return [
            $p . 'requesting_unit_type' => ['nullable', Rule::in(array_keys($tables))],
            $p . 'requesting_unit_id' => ['nullable', 'integer', Rule::exists($table, 'id')],
        ];
    }

    // No unit chosen means neither value is saved.
    private function unitValues(array $data, string $p): array
    {
        $id = $data[$p . 'requesting_unit_id'] ?? null;

        return [
            'requesting_unit_type' => $id ? ($data[$p . 'requesting_unit_type'] ?? 'location') : null,
            'requesting_unit_id' => $id ?: null,
        ];
    }

    private function remarksString(array $keys): ?string
    {
        $keys = array_values(array_intersect(array_keys(Maintenance::ADMIN_REMARKS), $keys));

        return $keys ? implode(',', $keys) : null;
    }

    private function ensureAvailable($assets, array $assetIds): void
    {
        if ($assets->count() !== count($assetIds)) {
            throw ValidationException::withMessages(['asset_ids' => 'Some of the selected assets no longer exist.']);
        }

        $blocked = $assets->whereIn('status', self::UNAVAILABLE_ASSET_STATUSES);
        if ($blocked->isNotEmpty()) {
            throw ValidationException::withMessages([
                'asset_ids' => 'Not available for maintenance (already in maintenance or retired): '
                    . $blocked->pluck('asset_code')->implode(', ') . '.',
            ]);
        }
    }

    // Scheduled job orders only: add the new assets, drop the removed ones, update the problems.
    private function syncAssets(Maintenance $maintenance, array $assetIds, array $problems): void
    {
        if (!$assetIds) {
            throw ValidationException::withMessages(['edit_asset_ids' => 'A job order needs at least one asset.']);
        }

        $current = $maintenance->items->keyBy('asset_id');

        $removed = $current->keys()->diff($assetIds);
        foreach ($removed as $assetId) {
            $item = $current[$assetId];
            asset::where('id', $assetId)->update(['status' => $item->previous_status ?: 2]);
            $item->delete();
        }

        $addedIds = collect($assetIds)->diff($current->keys())->values()->all();
        if ($addedIds) {
            $added = asset::whereIn('id', $addedIds)->lockForUpdate()->get();
            $this->ensureAvailable($added, $addedIds);

            foreach ($added as $a) {
                $maintenance->items()->create([
                    'asset_id' => $a->id,
                    'problem' => $problems[$a->id] ?? null,
                    'previous_status' => $a->status,
                ]);
            }
            asset::whereIn('id', $addedIds)->update(['status' => 4]);
        }

        foreach ($current as $assetId => $item) {
            if (!$removed->contains($assetId) && array_key_exists($assetId, $problems)) {
                $item->update(['problem' => $problems[$assetId]]);
            }
        }

        $maintenance->update(['asset_id' => $assetIds[0]]);
    }

    // Put every asset back to the status it had before the job order.
    private function releaseAssets(Maintenance $maintenance): void
    {
        foreach ($maintenance->items as $item) {
            asset::where('id', $item->asset_id)->update(['status' => $item->previous_status ?: 2]);
        }
    }
}