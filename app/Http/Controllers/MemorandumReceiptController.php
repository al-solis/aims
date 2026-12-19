<?php

namespace App\Http\Controllers;

use App\Models\asset;
use App\Models\employee;
use App\Models\memorandum_receipt;
use App\Models\memorandum_receipt_item;
use App\Models\NumberSequence;
use App\Models\position;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemorandumReceiptController extends Controller
{
    private const CODE = 'AM-01';
    private const FORM_CODE = 'MEMORANDUM_RECEIPT';

    // Retired, Lost, Damaged, Vault: not with the employee, so no MR.
    private const NOT_ISSUABLE = [5, 6, 7, 8];

    private function authorizeMr(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::CODE, $action),
            403,
            'You do not have permission in Memorandum Receipt to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeMr('read');

        $canCreate = Auth::user()->hasAccess(self::CODE, 'create');
        $canDelete = Auth::user()->hasAccess(self::CODE, 'delete');

        $query = memorandum_receipt::with('employee', 'creator', 'items');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('mr_number', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($e) use ($search) {
                        $e->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('employee_code', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('searchemp')) {
            $query->where('employee_id', $request->searchemp);
        }

        if ($request->filled('status')) {
            $query->where('status', (int) $request->status);
        }

        $receipts = $query->orderByDesc('created_at')
            ->paginate(config('app.paginate'))
            ->withQueryString();

        $employees = employee::orderBy('last_name')->orderBy('first_name')->get();

        return view('asset.mr.index', compact('receipts', 'employees', 'canCreate', 'canDelete'));
    }

    public function create()
    {
        $this->authorizeMr('create');

        $employees = employee::where('status', '!=', '0')
            ->orderBy('last_name')->orderBy('first_name')->get();

        return view('asset.mr.create', compact('employees'));
    }

    // Assets currently assigned to the employee, and whether each is already on an active MR.
    public function assets($id)
    {
        $this->authorizeMr('create');

        $issued = $this->activelyIssued($id);

        $assets = asset::with('category')
            ->where('assigned_to', $id)
            ->whereNotIn('status', self::NOT_ISSUABLE)
            ->orderBy('name')
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'asset_code' => $a->asset_code,
                'name' => $a->name,
                'category' => $a->category?->name,
                'serial' => $a->serial,
                'cost' => $a->cost,
                'issued_on' => $issued[$a->id] ?? null,
            ]);

        return response()->json(['assets' => $assets]);
    }

    public function store(Request $request)
    {
        $this->authorizeMr('create');

        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'issued_date' => 'required|date|before_or_equal:today',
            'remarks' => 'nullable|string|max:500',
            'asset_ids' => 'required|array|min:1',
            'asset_ids.*' => 'integer|exists:assets,id',
        ], [
            'asset_ids.required' => 'Select at least one asset.',
            'asset_ids.min' => 'Select at least one asset.',
        ]);

        $assetIds = array_values(array_unique($data['asset_ids']));

        $mr = DB::transaction(function () use ($data, $assetIds) {
            // Lock the employee so two people cannot issue the same asset at the same time.
            $employee = employee::lockForUpdate()->findOrFail($data['employee_id']);

            $assets = asset::with('category')
                ->where('assigned_to', $employee->id)
                ->whereIn('id', $assetIds)
                ->whereNotIn('status', self::NOT_ISSUABLE)
                ->get();

            if ($assets->count() !== count($assetIds)) {
                throw ValidationException::withMessages([
                    'asset_ids' => 'Some of the selected assets are no longer assigned to this employee. Reload the list and try again.',
                ]);
            }

            $already = $this->activelyIssued($employee->id)->only($assets->pluck('id')->all());

            if ($already->isNotEmpty()) {
                $list = $assets->whereIn('id', $already->keys())
                    ->map(fn($a) => "{$a->asset_code} ({$already[$a->id]})")
                    ->implode(', ');

                throw ValidationException::withMessages([
                    'asset_ids' => "Already issued to this employee on an active MR: {$list}. Void that MR first to issue it again.",
                ]);
            }

            $sequence = NumberSequence::whereRaw('LOWER(form_code) = LOWER(?)', [self::FORM_CODE])
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                throw ValidationException::withMessages([
                    'mr_number' => "Number sequence '" . self::FORM_CODE . "' is not set up. Please configure it in Number Series first.",
                ]);
            }

            $mr = memorandum_receipt::create([
                'mr_number' => $sequence->generateNextNumber(),
                'employee_id' => $employee->id,
                'issued_date' => $data['issued_date'],
                'remarks' => $data['remarks'] ?? null,
                'status' => memorandum_receipt::ACTIVE,
                'created_by' => Auth::id(),
            ]);

            foreach ($assets as $asset) {
                $mr->items()->create([
                    'asset_id' => $asset->id,
                    'asset_code' => $asset->asset_code,
                    'name' => $asset->name,
                    'category_name' => $asset->category?->name,
                    'description' => $asset->description,
                    'serial' => $asset->serial,
                    'cost' => $asset->cost,
                ]);
            }

            return $mr;
        });

        return redirect()->route('asset.mr.index')
            ->with('success', "Memorandum Receipt {$mr->mr_number} created.")
            ->with('print_id', $mr->id);
    }

    public function print($id)
    {
        $this->authorizeMr('read');

        $mr = memorandum_receipt::with('employee.location', 'items', 'creator', 'voider')->findOrFail($id);

        $employee = $mr->employee;
        $positionName = $employee->position_id
            ? position::find($employee->position_id)?->name
            : $employee->getAttribute('position');

        $sequence = NumberSequence::whereRaw('LOWER(form_code) = LOWER(?)', [self::FORM_CODE])->first();

        $file = 'MR-' . preg_replace('/[^\w\-]/', '-', $mr->mr_number) . '.pdf';

        return Pdf::loadView('reports.memorandum-receipt', compact('mr', 'employee', 'positionName', 'sequence'))
            ->setPaper('letter', 'portrait')
            ->stream($file);
    }

    public function void(Request $request, $id)
    {
        $this->authorizeMr('delete');

        $request->validate(['reason' => 'nullable|string|max:250']);

        $mr = memorandum_receipt::findOrFail($id);

        if ($mr->isVoid()) {
            return response()->json(['message' => 'This Memorandum Receipt is already void.'], 422);
        }

        $mr->update([
            'status' => memorandum_receipt::VOID,
            'voided_by' => Auth::id(),
            'voided_at' => now(),
            'void_reason' => $request->reason,
        ]);

        return response()->json(['message' => "Memorandum Receipt {$mr->mr_number} voided. Its assets can be issued again."]);
    }

    // asset_id => MR number, for this employee's active (not void) MRs.
    private function activelyIssued($employeeId)
    {
        return memorandum_receipt_item::join('memorandum_receipts as r', 'r.id', '=', 'memorandum_receipt_items.memorandum_receipt_id')
            ->where('r.employee_id', $employeeId)
            ->where('r.status', memorandum_receipt::ACTIVE)
            ->pluck('r.mr_number', 'memorandum_receipt_items.asset_id');
    }
}
