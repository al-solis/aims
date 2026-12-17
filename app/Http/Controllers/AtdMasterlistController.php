<?php

namespace App\Http\Controllers;

use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\atd_schedule as AtdSchedule;
use App\Models\employee as Employee;
use App\Models\asset as Asset;
use App\Models\atd_masterlist as AtdMasterlist;
use App\Models\atd_item as AtdItem;

/**
 * Lost-asset deductions for the ATD masterlist.
 * (Training lines are created automatically by EmployeeCredentialController.)
 */
class AtdMasterlistController extends Controller
{
    private const EMPLOYEES_CODE = 'EM-01';
    private const DISK = 'local';

    private function authorizeEmployee(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::EMPLOYEES_CODE, $action),
            403,
            'You do not have permission in Employee Management to perform this action.'
        );
    }

    /**
     * One ATD (one ATD number, one settlement plan) for one employee, covering any number of items:
     * lost assets, damaged assets and other chargeables (paraphernalia, supplies, uniform...).
     * Terms (once/twice, duration) and any additional fee are set afterwards on the ATD masterlist page.
     */
    public function storeCharge(Request $request, Employee $employee)
    {
        $this->authorizeEmployee('create');

        $items = $request->input('items');
        if (!is_array($items) || count($items) === 0) {
            return response()->json(['message' => 'Add at least one item.'], 422);
        }

        $types = [AtdItem::TYPE_LOST, AtdItem::TYPE_DAMAGED, AtdItem::TYPE_OTHER];

        $rules = ['items' => 'required|array|min:1|max:50'];
        foreach ($items as $i => $item) {
            $rules["items.$i.item_type"] = ['required', Rule::in($types)];
            $rules["items.$i.incident_date"] = 'required|date';
            $rules["items.$i.reference_document"] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120';

            if (($item['item_type'] ?? null) === AtdItem::TYPE_OTHER) {
                $rules["items.$i.charge_category"] = ['required', Rule::in(AtdMasterlist::CATEGORIES)];
                $rules["items.$i.item_description"] = 'required|string|max:150';
                $rules["items.$i.quantity"] = 'required|numeric|min:0.01|max:99999';
                $rules["items.$i.unit_cost"] = 'required|numeric|min:0.01|max:9999999999';
            } else {
                $rules["items.$i.asset_id"] = 'required|integer|exists:assets,id';
                $rules["items.$i.amount"] = 'nullable|numeric|min:0|max:9999999999';
                $rules["items.$i.adjustment_reason"] = 'nullable|string|max:1000';
                $rules["items.$i.mark_asset_status"] = 'nullable|boolean';
            }
        }
        $request->validate($rules);

        // ---- build and check every row before anything is saved
        $rows = [];
        $assets = [];
        $seen = [];

        foreach ($items as $i => $item) {
            $n = $i + 1;
            $type = $item['item_type'];
            $date = $item['incident_date'];
            $doc = $request->file("items.$i.reference_document");

            if ($type === AtdItem::TYPE_OTHER) {
                $qty = round((float) $item['quantity'], 2);
                $unit = round((float) $item['unit_cost'], 2);
                $qtyTxt = rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.');

                $rows[$i] = [
                    'item_type' => $type,
                    'asset_id' => null,
                    'charge_category' => $item['charge_category'],
                    'description' => ucfirst($item['charge_category']) . ': ' . trim($item['item_description'])
                        . ' (' . $qtyTxt . ' x ₱' . number_format($unit, 2) . ')',
                    'incident_date' => $date,
                    'quantity' => $qty,
                    'unit_cost' => $unit,
                    'acquisition_cost' => null,
                    'amount' => round($qty * $unit, 2),
                    'adjustment_reason' => null,
                ];
                continue;
            }

            $asset = Asset::find($item['asset_id']);

            if (isset($seen[$asset->id])) {
                return response()->json(['message' => "Item $n: the same asset is listed twice."], 422);
            }
            $seen[$asset->id] = true;

            if ((int) $asset->assigned_to !== (int) $employee->id) {
                return response()->json(['message' => "Item $n: this asset is not assigned to the selected employee."], 422);
            }

            $alreadyCharged = AtdItem::where('asset_id', $asset->id)
                ->whereIn('item_type', [AtdItem::TYPE_LOST, AtdItem::TYPE_DAMAGED])
                ->whereHas('atd', fn($q) => $q->where('status', '!=', AtdMasterlist::STATUS_CANCELLED))
                ->exists();

            if ($alreadyCharged) {
                return response()->json(['message' => "Item $n: this asset already has an active charge in the ATD masterlist. Cancel that ATD first if it was entered by mistake."], 422);
            }

            // Acquisition cost is stored in assets.cost
            $cost = round((float) ($asset->cost ?? 0), 2);
            $amount = isset($item['amount']) && $item['amount'] !== '' ? round((float) $item['amount'], 2) : $cost;

            if ($amount <= 0) {
                return response()->json(['message' => "Item $n: enter the amount to charge. This asset has no acquisition cost on record."], 422);
            }

            $error = $this->adjustmentError($cost, $amount, $item['adjustment_reason'] ?? null, (bool) $doc);
            if ($error) {
                return response()->json(['message' => "Item $n: $error"], 422);
            }

            $assets[$i] = $asset;
            $rows[$i] = [
                'item_type' => $type,
                'asset_id' => $asset->id,
                'charge_category' => null,
                'description' => ($type === AtdItem::TYPE_LOST ? 'Lost asset' : 'Damaged asset') . ': '
                    . trim(($asset->asset_code ?? '') . ' ' . ($asset->name ?? '')),
                'incident_date' => $date,
                'quantity' => 1,
                'unit_cost' => null,
                'acquisition_cost' => $cost,
                'amount' => $amount,
                'adjustment_reason' => $amount !== $cost ? ($item['adjustment_reason'] ?? null) : null,
            ];
        }

        // ---- store documents, then save everything in one transaction
        $stored = [];
        try {
            foreach ($rows as $i => &$row) {
                $doc = $request->file("items.$i.reference_document");
                $row['reference_document_path'] = $doc ? $doc->store("atd_references/{$employee->id}", self::DISK) : null;
                $row['reference_document_name'] = $doc ? $doc->getClientOriginalName() : null;
                if ($row['reference_document_path']) {
                    $stored[] = $row['reference_document_path'];
                }
            }
            unset($row);

            $atd = DB::transaction(function () use ($rows, $assets, $items, $employee) {
                $atd = AtdMasterlist::create([
                    'employee_id' => $employee->id,
                    'source_type' => AtdMasterlist::SOURCE_CHARGE,
                    'description' => 'Charges',
                    'reference_date' => min(array_column($rows, 'incident_date')),
                    'amount' => round(array_sum(array_column($rows, 'amount')), 2),
                    'status' => AtdMasterlist::STATUS_PENDING,
                    'created_by' => Auth::id(),
                ]);

                foreach ($rows as $i => $row) {
                    AtdItem::create($row + [
                        'atd_masterlist_id' => $atd->id,
                        'created_by' => Auth::id(),
                    ]);

                    // Optional: reflect the loss/damage on the asset itself (6 = Lost, 7 = Damaged).
                    // The employee stays on the asset record so accountability history is kept.
                    if (isset($assets[$i]) && filter_var($items[$i]['mark_asset_status'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                        $assets[$i]->status = $row['item_type'] === AtdItem::TYPE_LOST ? 6 : 7;
                        $assets[$i]->save();
                    }
                }

                $atd->recalculate(Auth::id());   // summary description from the items

                return $atd;
            });
        } catch (DomainException $e) {
            foreach ($stored as $path) {
                $this->deleteFile($path);
            }
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            foreach ($stored as $path) {
                $this->deleteFile($path);
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'ATD ' . $atd->atd_code . ' added with ' . count($rows) . ' item' . (count($rows) > 1 ? 's' : ''),
            'record' => $atd,
        ]);
    }

    /** Adjust the amount of one lost/damaged asset item (reason + document needed when it differs from cost). */
    public function updateItem(Request $request, AtdItem $item)
    {
        $this->authorizeEmployee('update');

        $atd = $item->atd;
        if ($atd->status !== AtdMasterlist::STATUS_PENDING) {
            return response()->json(['message' => 'Only ATDs with no deductions yet can be changed.'], 422);
        }
        if (!$item->isAssetLinked()) {
            return response()->json(['message' => 'Only lost/damaged asset items can be adjusted. For other items, remove the item or cancel the ATD and enter it again.'], 422);
        }



        $request->validate([
            'amount' => 'required|numeric|min:0.01|max:9999999999',
            'adjustment_reason' => 'nullable|string|max:1000',
            'reference_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $cost = round((float) $item->acquisition_cost, 2);
        $amount = round((float) $request->amount, 2);

        $error = $this->adjustmentError(
            $cost,
            $amount,
            $request->adjustment_reason,
            $request->hasFile('reference_document') || (bool) $item->reference_document_path
        );
        if ($error) {
            return response()->json(['message' => $error], 422);
        }

        $newPath = $request->hasFile('reference_document')
            ? $request->file('reference_document')->store("atd_references/{$atd->employee_id}", self::DISK)
            : null;
        $oldPath = $item->reference_document_path;

        try {
            DB::transaction(function () use ($item, $atd, $amount, $cost, $request, $newPath) {
                $item->update([
                    'amount' => $amount,
                    'adjustment_reason' => $amount !== $cost ? $request->adjustment_reason : null,
                    'reference_document_path' => $newPath ?: $item->reference_document_path,
                    'reference_document_name' => $newPath ? $request->file('reference_document')->getClientOriginalName() : $item->reference_document_name,
                    'updated_by' => Auth::id(),
                ]);

                $atd->recalculate(Auth::id());
            });
        } catch (\Throwable $e) {
            $this->deleteFile($newPath);
            throw $e;
        }

        if ($newPath) {
            $this->deleteFile($oldPath);
        }

        return response()->json([
            'success' => true,
            'message' => 'Charge amount updated',
            'atd' => $this->presentSchedule($atd->fresh()),
        ]);
    }

    /** Remove one item from a pending ATD (an ATD keeps at least one item; otherwise cancel it). */
    public function destroyItem(AtdItem $item)
    {
        $this->authorizeEmployee('update');

        $atd = $item->atd;
        if ($atd->status !== AtdMasterlist::STATUS_PENDING) {
            return response()->json(['message' => 'Only ATDs with no deductions yet can be changed.'], 422);
        }
        if ($atd->items()->count() <= 1) {
            return response()->json(['message' => 'An ATD needs at least one item. Cancel the ATD instead.'], 422);
        }

        $path = $item->reference_document_path;

        DB::transaction(function () use ($item, $atd) {
            $item->delete();
            $atd->recalculate(Auth::id());
        });

        $this->deleteFile($path);

        return response()->json([
            'success' => true,
            'message' => 'Item removed',
            'atd' => $this->presentSchedule($atd->fresh()),
        ]);
    }

    // ------------------------------------------------------------------
    // Masterlist page + settlement plan
    // ------------------------------------------------------------------

    public function index(Request $request)
    {
        $this->authorizeEmployee('read');
        $canCreate = Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'create');
        $canUpdate = Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'update');

        $search = $request->query('search');
        $source = $request->query('source');
        $status = $request->query('status');

        $query = AtdMasterlist::with('employee', 'items');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('atd_code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($e) use ($search) {
                        $e->where('last_name', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%")
                            ->orWhere('employee_code', 'like', "%{$search}%");
                    });
            });
        }
        if ($source === 'training') {
            $query->where('source_type', AtdMasterlist::SOURCE_TRAINING);
        } elseif ($source) {
            // lost_asset | damaged_asset | other  -> ATDs that contain at least one such item
            $query->whereHas('items', fn($q) => $q->where('item_type', $source));
        }
        if ($status) {
            $query->where('status', $status);
        }

        $atds = $query
            ->orderByRaw("CASE status WHEN 'ongoing' THEN 0 WHEN 'pending' THEN 1 WHEN 'settled' THEN 2 ELSE 3 END")
            ->orderByDesc('reference_date')
            ->orderByDesc('id')
            ->paginate(config('app.paginate'))
            ->appends($request->query());

        $live = AtdMasterlist::where('status', '!=', AtdMasterlist::STATUS_CANCELLED);
        $totals = (clone $live)->selectRaw('COALESCE(SUM(total_receivable),0) AS receivable, COALESCE(SUM(amount_paid),0) AS paid')->first();

        $stats = [
            'receivable' => (float) $totals->receivable,
            'collected' => (float) $totals->paid,
            'outstanding' => (float) $totals->receivable - (float) $totals->paid,
            'settled' => AtdMasterlist::where('status', AtdMasterlist::STATUS_SETTLED)->count(),
            'open' => AtdMasterlist::whereIn('status', [AtdMasterlist::STATUS_PENDING, AtdMasterlist::STATUS_ONGOING])->count(),
        ];

        return view('atd.index', compact('atds', 'stats', 'search', 'source', 'status', 'canCreate', 'canUpdate'));
    }

    // ------------------------------------------------------------------
    // Employee picker for "New ATD" on the masterlist page
    // ------------------------------------------------------------------

    public function searchEmployees(Request $request)
    {
        $this->authorizeEmployee('read');

        $term = trim((string) $request->query('q'));
        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $results = Employee::query()
            ->where(function ($q) use ($term) {
                $q->where('last_name', 'like', "%{$term}%")
                    ->orWhere('first_name', 'like', "%{$term}%")
                    ->orWhere('employee_code', 'like', "%{$term}%");
            })
            ->orderBy('last_name')->orderBy('first_name')
            ->limit(15)
            ->get(['id', 'employee_code', 'first_name', 'middle_name', 'last_name'])
            ->map(fn($e) => [
                'id' => $e->id,
                'employee_code' => $e->employee_code,
                'name' => trim($e->last_name . ', ' . $e->first_name . ' ' . $e->middle_name),
            ]);

        return response()->json(['results' => $results]);
    }

    /** Assets currently assigned to the employee; assets that already carry an active charge are flagged. */
    public function employeeAssets(Employee $employee)
    {
        $this->authorizeEmployee('read');

        $assets = Asset::with('category:id,name')
            ->where('assigned_to', $employee->id)
            ->orderBy('asset_code')
            ->get();

        $charged = AtdItem::whereIn('asset_id', $assets->pluck('id'))
            ->whereIn('item_type', [AtdItem::TYPE_LOST, AtdItem::TYPE_DAMAGED])
            ->whereHas('atd', fn($q) => $q->where('status', '!=', AtdMasterlist::STATUS_CANCELLED))
            ->pluck('asset_id')
            ->all();

        return response()->json([
            'assets' => $assets->map(fn($a) => [
                'id' => $a->id,
                'asset_code' => $a->asset_code,
                'name' => $a->name,
                'category' => optional($a->category)->name,
                'cost' => $a->cost,
                'status' => $a->status,
                'charged' => in_array($a->id, $charged),
            ])->values(),
        ]);
    }

    public function schedule(AtdMasterlist $atd)
    {
        $this->authorizeEmployee('read');

        return response()->json($this->presentSchedule($atd));
    }

    /** Set or change the settlement plan and additional fee. Only while nothing has been deducted. */
    public function updateTerms(Request $request, AtdMasterlist $atd)
    {
        $this->authorizeEmployee('update');

        if ($atd->status !== AtdMasterlist::STATUS_PENDING) {
            return response()->json(['message' => 'Terms can no longer be changed because deductions have started or the line is closed.'], 422);
        }

        $request->validate([
            'deduction_frequency' => ['required', Rule::in(['once', 'twice'])],
            'duration_months' => 'required|integer|min:1|max:60',
            'start_month' => 'required|date_format:Y-m',
            'additional_fee' => 'nullable|numeric|min:0|max:9999999999',
            'additional_fee_remarks' => [
                Rule::requiredIf(fn() => (float) $request->additional_fee > 0),
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $fee = round((float) $request->additional_fee, 2);

        $atd->update([
            'deduction_frequency' => $request->deduction_frequency,
            'duration_months' => (int) $request->duration_months,
            'start_month' => $request->start_month . '-01',
            'additional_fee' => $fee,
            'additional_fee_remarks' => $fee > 0 ? $request->additional_fee_remarks : null,
            'updated_by' => Auth::id(),
        ]);

        // update() only rebuilds when a field changed; make sure a first-time plan always has a schedule
        if (!$atd->schedules()->exists()) {
            $atd->rebuildSchedule();
        }

        return response()->json([
            'success' => true,
            'message' => 'Settlement terms saved',
            'atd' => $this->presentSchedule($atd->fresh()),
        ]);
    }

    /** Mark one installment as deducted (payroll). Auto-tags the line as settled after the last one. */
    public function deductInstallment(Request $request, AtdSchedule $schedule)
    {
        $this->authorizeEmployee('update');

        $request->validate(['payroll_ref' => 'nullable|string|max:100']);

        try {
            $atd = DB::transaction(function () use ($schedule, $request) {
                $atd = AtdMasterlist::lockForUpdate()->findOrFail($schedule->atd_masterlist_id);
                $schedule->refresh();

                if (!in_array($atd->status, [AtdMasterlist::STATUS_PENDING, AtdMasterlist::STATUS_ONGOING], true)) {
                    throw new DomainException('This ATD line is already ' . $atd->status . '.');
                }
                if ($schedule->status !== 'pending') {
                    throw new DomainException('This installment is already ' . $schedule->status . '.');
                }
                if ($atd->schedules()->where('status', 'pending')->where('installment_no', '<', $schedule->installment_no)->exists()) {
                    throw new DomainException('Deduct the earlier installments first.');
                }

                $schedule->update([
                    'status' => 'deducted',
                    'deducted_at' => now(),
                    'deducted_by' => Auth::id(),
                    'payroll_ref' => $request->payroll_ref,
                ]);

                $paid = round((float) $atd->schedules()->where('status', 'deducted')->sum('amount'), 2);
                $remaining = $atd->schedules()->where('status', 'pending')->exists();

                $atd->update([
                    'amount_paid' => $paid,
                    'status' => $remaining ? AtdMasterlist::STATUS_ONGOING : AtdMasterlist::STATUS_SETTLED,
                    'settled_at' => $remaining ? null : now(),
                    'updated_by' => Auth::id(),
                ]);

                return $atd;
            });
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $atd->status === AtdMasterlist::STATUS_SETTLED ? 'Installment deducted. ATD fully settled.' : 'Installment deducted',
            'atd' => $this->presentSchedule($atd->fresh()),
        ]);
    }

    /** Settle the whole balance outside payroll (e.g. paid in cash). Remaining installments are cancelled. */
    public function settle(Request $request, AtdMasterlist $atd)
    {
        $this->authorizeEmployee('update');

        $request->validate(['settlement_remarks' => 'required|string|max:500']);

        if (!in_array($atd->status, [AtdMasterlist::STATUS_PENDING, AtdMasterlist::STATUS_ONGOING], true)) {
            return response()->json(['message' => 'This ATD line is already ' . $atd->status . '.'], 422);
        }

        DB::transaction(function () use ($atd, $request) {
            $atd->schedules()->where('status', 'pending')->update(['status' => 'cancelled']);

            $atd->update([
                'amount_paid' => $atd->total_receivable,
                'status' => AtdMasterlist::STATUS_SETTLED,
                'settled_at' => now(),
                'settlement_remarks' => $request->settlement_remarks,
                'updated_by' => Auth::id(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'ATD marked as settled',
            'atd' => $this->presentSchedule($atd->fresh()),
        ]);
    }

    private function presentSchedule(AtdMasterlist $atd): array
    {
        $atd->load('schedules', 'items');

        return [
            'id' => $atd->id,
            'atd_code' => $atd->atd_code,
            'description' => $atd->description,
            'status' => $atd->status,
            'source_type' => $atd->source_type,
            'source_label' => $atd->source_label,
            'can_cancel' => $atd->source_type !== AtdMasterlist::SOURCE_TRAINING
                && $atd->status === AtdMasterlist::STATUS_PENDING,
            'items' => $atd->items->map(fn($i) => [
                'id' => $i->id,
                'item_type' => $i->item_type,
                'label' => $i->label,
                'description' => $i->description,
                'incident_date' => optional($i->incident_date)->format('Y-m-d'),
                'quantity' => $i->quantity,
                'unit_cost' => $i->unit_cost,
                'acquisition_cost' => $i->acquisition_cost,
                'amount' => $i->amount,
                'adjustment_reason' => $i->adjustment_reason,
                'asset_linked' => $i->isAssetLinked(),
                'document_name' => $i->reference_document_path ? $i->reference_document_name : null,
                'document_url' => $i->reference_document_path ? route('atd.item.document', $i) : null,
            ])->values(),
            'can_edit_items' => $atd->status === AtdMasterlist::STATUS_PENDING
                && $atd->source_type === AtdMasterlist::SOURCE_CHARGE,
            'can_remove_items' => $atd->status === AtdMasterlist::STATUS_PENDING
                && $atd->source_type === AtdMasterlist::SOURCE_CHARGE
                && $atd->items->count() > 1,
            'cancel_remarks' => $atd->cancelled_remarks,
            'amount' => $atd->amount,
            'additional_fee' => $atd->additional_fee,
            'additional_fee_remarks' => $atd->additional_fee_remarks,
            'total_receivable' => $atd->total_receivable,
            'amount_paid' => $atd->amount_paid,
            'balance' => $atd->balance,
            'deduction_frequency' => $atd->deduction_frequency,
            'duration_months' => $atd->duration_months,
            'start_month' => optional($atd->start_month)->format('Y-m'),
            'settled_at' => optional($atd->settled_at)->format('Y-m-d'),
            'settlement_remarks' => $atd->settlement_remarks,
            'schedules' => $atd->schedules->map(fn($r) => [
                'id' => $r->id,
                'installment_no' => $r->installment_no,
                'due_date' => optional($r->due_date)->format('Y-m-d'),
                'amount' => $r->amount,
                'status' => $r->status,
                'deducted_at' => optional($r->deducted_at)->format('Y-m-d'),
                'payroll_ref' => $r->payroll_ref,
            ])->values(),
        ];
    }

    /** Cancel a charge that has no deductions yet (entered by mistake, waived...). */
    public function cancel(Request $request, AtdMasterlist $atd)
    {
        $this->authorizeEmployee('update');

        $request->validate(['cancel_remarks' => 'required|string|max:500']);

        if ($atd->source_type === AtdMasterlist::SOURCE_TRAINING) {
            return response()->json(['message' => 'A training line is removed by unchecking "Include in ATD masterlist" on the training record.'], 422);
        }
        if ($atd->status !== AtdMasterlist::STATUS_PENDING) {
            return response()->json(['message' => 'Only charges with no deductions yet can be cancelled.'], 422);
        }

        DB::transaction(function () use ($atd, $request) {
            $atd->schedules()->where('status', 'pending')->update(['status' => 'cancelled']);

            $atd->update([
                'status' => AtdMasterlist::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_remarks' => $request->cancel_remarks,
                'updated_by' => Auth::id(),
            ]);
        });

        // Restore linked assets to status 3 (available/returned) for this ATD
        $assetIds = $atd->items()
            ->whereNotNull('asset_id')
            ->whereIn('item_type', ['lost_asset', 'damaged_asset'])
            ->pluck('asset_id')
            ->unique()
            ->values();

        if ($assetIds->isNotEmpty()) {
            Asset::whereIn('id', $assetIds)->update([
                'status' => 3,
                'updated_by' => Auth::id(),
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Charge cancelled',
            'atd' => $this->presentSchedule($atd->fresh()),
        ]);
    }

    public function itemDocument(AtdItem $item)
    {
        $this->authorizeEmployee('read');

        abort_unless(
            $item->reference_document_path && Storage::disk(self::DISK)->exists($item->reference_document_path),
            404
        );

        return Storage::disk(self::DISK)->response($item->reference_document_path, $item->reference_document_name);
    }

    /**
     * Amount differs from acquisition cost => reason + reference document are mandatory.
     */
    private function adjustmentError(float $cost, float $amount, ?string $reason, bool $hasDocument): ?string
    {
        if ($amount === $cost) {
            return null;
        }

        if (!filled($reason)) {
            return 'Please give the reason for changing the amount from the acquisition cost.';
        }

        return $hasDocument
            ? null
            : 'Please attach a reference document that supports the changed amount.';
    }

    private function deleteFile(?string $path): void
    {
        if ($path && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
