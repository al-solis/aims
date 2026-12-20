<?php

namespace App\Http\Controllers;

use App\Models\asset;
use App\Models\employee;
use App\Models\gate_pass;
use App\Models\location;
use App\Models\NumberSequence;
use App\Models\position;
use App\Models\supplies as Supplies;
use App\Models\gate_pass_setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GatePassController extends Controller
{
    private const CODE = 'AM-01';
    private const FORM_CODE = 'GATEPASS';

    // Retired and Lost assets cannot leave the premises.
    private const BLOCKED_ASSET_STATUSES = [5, 6];

    private function authorizeGatePass(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::CODE, $action),
            403,
            'You do not have permission in Gate Pass to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeGatePass('read');

        $canCreate = Auth::user()->hasAccess(self::CODE, 'create');
        $canUpdate = Auth::user()->hasAccess(self::CODE, 'update');
        $canDelete = Auth::user()->hasAccess(self::CODE, 'delete');

        $query = gate_pass::with('location', 'bearer', 'creator', 'items');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('gatepass_number', 'like', "%{$search}%")
                    ->orWhere('destination', 'like', "%{$search}%")
                    ->orWhereHas('bearer', function ($e) use ($search) {
                        $e->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('employee_code', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('searchloc')) {
            $query->where('location_id', $request->searchloc);
        }

        if ($request->filled('status')) {
            $query->where('status', (int) $request->status);
        }

        $passes = $query->orderByDesc('created_at')->paginate(config('app.paginate'))->withQueryString();
        $locations = location::where('status', 1)->orderBy('name')->get();

        return view('asset.gatepass.index', compact('passes', 'locations', 'canCreate', 'canUpdate', 'canDelete'));
    }

    public function create(Request $request)
    {
        $this->authorizeGatePass('create');

        $me = Auth::user()->employee;
        $employees = employee::where('status', '!=', '0')->orderBy('last_name')->orderBy('first_name')->get();
        $locations = location::where('status', 1)->orderBy('name')->get();
        $prefill = $this->prefill((array) $request->old('items', []));

        return view('asset.gatepass.create', compact('me', 'employees', 'locations', 'prefill'));
    }

    // Search assets or supplies to add to the gate pass.
    public function lookup(Request $request)
    {
        $this->authorizeGatePass('create');

        $q = trim((string) $request->query('q'));

        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        if ($request->query('type') === 'supply') {
            $results = Supplies::with('category', 'uom')
                ->where('status', 1)
                ->where(fn($w) => $w->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%"))
                ->orderBy('name')->limit(15)->get()
                ->map(fn($s) => $this->supplyRow($s));
        } else {
            $results = asset::with('category', 'assigned_user')
                ->whereNotIn('status', self::BLOCKED_ASSET_STATUSES)
                ->where(fn($w) => $w->where('name', 'like', "%{$q}%")
                    ->orWhere('asset_code', 'like', "%{$q}%")
                    ->orWhere('serial', 'like', "%{$q}%"))
                ->orderBy('name')->limit(15)->get()
                ->map(fn($a) => $this->assetRow($a));
        }

        return response()->json(['results' => $results]);
    }

    public function store(Request $request)
    {
        $this->authorizeGatePass('create');

        $data = $request->validate([
            'date_requested' => 'required|date',
            'location_id' => 'required|exists:locations,id',
            'requested_by' => 'required|exists:employees,id',
            'destination' => 'required|string|max:255',
            'purpose' => 'required|string|max:1000',
            'valid_from' => 'required|date|after_or_equal:date_requested',
            'valid_to' => 'required|date|after_or_equal:valid_from',
            'time_out' => 'nullable|date_format:H:i',
            'time_in' => 'nullable|date_format:H:i',
            'items' => 'required|array|min:1',
            'items.*.type' => 'required|in:asset,supply',
            'items.*.id' => 'required|integer',
            'items.*.qty' => 'nullable|numeric|min:0.01|max:999999',
        ], [
            'items.required' => 'Add at least one asset or supply.',
            'items.min' => 'Add at least one asset or supply.',
        ]);

        $items = collect($data['items']);
        $assetIds = $items->where('type', 'asset')->pluck('id')->map(fn($v) => (int) $v)->unique()->values();
        // The same supply listed twice is combined into one line.
        $supplyQty = $items->where('type', 'supply')->groupBy('id')
            ->map(fn($rows) => round((float) $rows->sum('qty'), 2));

        $pass = DB::transaction(function () use ($data, $assetIds, $supplyQty) {
            $assets = asset::with('category')
                ->whereIn('id', $assetIds)
                ->whereNotIn('status', self::BLOCKED_ASSET_STATUSES)
                ->get();

            if ($assets->count() !== $assetIds->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Some selected assets are retired, lost or no longer exist. Remove them and try again.',
                ]);
            }

            $supplies = Supplies::with('category', 'uom')
                ->whereIn('id', $supplyQty->keys())
                ->where('status', 1)
                ->get();

            if ($supplies->count() !== $supplyQty->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Some selected supplies are inactive or no longer exist. Remove them and try again.',
                ]);
            }

            foreach ($supplies as $supply) {
                $qty = $supplyQty[$supply->id];

                if ($supply->available_stock !== null && $qty > (float) $supply->available_stock) {
                    throw ValidationException::withMessages([
                        'items' => "Only " . (float) $supply->available_stock . " of {$supply->name} is available, but {$qty} was requested.",
                    ]);
                }
            }

            $sequence = NumberSequence::whereRaw('LOWER(form_code) = LOWER(?)', [self::FORM_CODE])
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                throw ValidationException::withMessages([
                    'gatepass_number' => "Number sequence '" . self::FORM_CODE . "' is not set up. Please configure it in Number Series first.",
                ]);
            }

            $pass = gate_pass::create([
                'gatepass_number' => $sequence->generateNextNumber(),
                'date_requested' => $data['date_requested'],
                'location_id' => $data['location_id'],
                'requested_by' => $data['requested_by'],
                'destination' => $data['destination'],
                'purpose' => $data['purpose'],
                'valid_from' => $data['valid_from'],
                'valid_to' => $data['valid_to'],
                'time_out' => $data['time_out'] ?? null,
                'time_in' => $data['time_in'] ?? null,
                'status' => gate_pass::ACTIVE,
                'created_by' => Auth::id(),
            ]);

            foreach ($assets as $a) {
                $pass->items()->create([
                    'item_type' => 'asset',
                    'asset_id' => $a->id,
                    'qty' => 1,
                    'unit' => null,
                    'classification' => $a->category?->name,
                    'item_code' => $a->asset_code,
                    'description' => trim($a->name . ($a->description ? ' — ' . $a->description : '')),
                    'serial' => $a->serial,
                ]);
            }

            foreach ($supplies as $s) {
                $pass->items()->create([
                    'item_type' => 'supply',
                    'supply_id' => $s->id,
                    'qty' => $supplyQty[$s->id],
                    'unit' => $s->uom?->code ?? $s->uom?->name,
                    'classification' => $s->category?->name,
                    'item_code' => $s->code,
                    'description' => trim($s->name . ($s->description ? ' — ' . $s->description : '')),
                ]);
            }

            return $pass;
        });

        return redirect()->route('asset.gatepass.index')
            ->with('success', "Gate Pass {$pass->gatepass_number} created.")
            ->with('print_id', $pass->id);
    }

    public function print($id)
    {
        $this->authorizeGatePass('read');
        $signatories = gate_pass_setting::current();

        $pass = gate_pass::with('location', 'bearer', 'items', 'creator')->findOrFail($id);

        $bearer = $pass->bearer;
        $positionName = $bearer?->position_id
            ? position::find($bearer->position_id)?->name
            : $bearer?->getAttribute('position');

        $sequence = NumberSequence::whereRaw('LOWER(form_code) = LOWER(?)', [self::FORM_CODE])->first();

        $file = 'Gate-Pass-' . preg_replace('/[^\w\-]/', '-', $pass->gatepass_number) . '.pdf';

        return Pdf::loadView('reports.gate-pass', compact('pass', 'bearer', 'positionName', 'signatories', 'sequence'))
            ->setPaper('letter', 'portrait')
            ->stream($file);
    }

    public function void(Request $request, $id)
    {
        $this->authorizeGatePass('delete');

        $request->validate(['reason' => 'nullable|string|max:250']);

        $pass = gate_pass::findOrFail($id);

        if ($pass->isVoid()) {
            return response()->json(['message' => 'This Gate Pass is already void.'], 422);
        }

        $pass->update([
            'status' => gate_pass::VOID,
            'voided_by' => Auth::id(),
            'voided_at' => now(),
            'void_reason' => $request->reason,
        ]);

        return response()->json(['message' => "Gate Pass {$pass->gatepass_number} voided."]);
    }

    private function assetRow($a): array
    {
        return [
            'type' => 'asset',
            'id' => $a->id,
            'code' => $a->asset_code,
            'name' => $a->name,
            'classification' => $a->category?->name,
            'unit' => null,
            'note' => $a->assigned_user ? 'Assigned to ' . $a->assigned_user->last_name . ', ' . $a->assigned_user->first_name : null,
            'max' => 1,
        ];
    }

    private function supplyRow($s): array
    {
        return [
            'type' => 'supply',
            'id' => $s->id,
            'code' => $s->code,
            'name' => $s->name,
            'classification' => $s->category?->name,
            'unit' => $s->uom?->code ?? $s->uom?->name,
            'note' => $s->available_stock !== null ? 'Available: ' . (float) $s->available_stock : null,
            'max' => $s->available_stock !== null ? (float) $s->available_stock : null,
        ];
    }

    // Rebuild the item rows after a failed submit, keeping the quantities that were typed.
    private function prefill(array $old): array
    {
        $rows = collect($old);
        if ($rows->isEmpty()) {
            return [];
        }

        $assets = asset::with('category', 'assigned_user')
            ->whereIn('id', $rows->where('type', 'asset')->pluck('id'))->get()->keyBy('id');
        $supplies = Supplies::with('category', 'uom')
            ->whereIn('id', $rows->where('type', 'supply')->pluck('id'))->get()->keyBy('id');

        return $rows->map(function ($r) use ($assets, $supplies) {
            $model = $r['type'] === 'supply' ? $supplies->get($r['id']) : $assets->get($r['id']);
            if (!$model) {
                return null;
            }

            $row = $r['type'] === 'supply' ? $this->supplyRow($model) : $this->assetRow($model);
            $row['qty'] = $r['type'] === 'supply' ? ($r['qty'] ?? 1) : 1;

            return $row;
        })->filter()->values()->all();
    }
}
