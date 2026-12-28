<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use App\Models\supplies as Supplies;
use App\Models\uom as UOM;
use App\Models\issuance_header;
use App\Models\issuance_detail;
use App\Models\employee;
use App\Models\location as Location;
use App\Models\asset as Asset;


class IssuanceController extends Controller
{
    private const SUPPLIES_CODE = 'SUP-01';

    private function authorizeSupplies(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::SUPPLIES_CODE, $action),
            403,
            'You do not have permission in Supplies Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeSupplies('read');

        $canCreate = Auth::user()->hasAccess(self::SUPPLIES_CODE, 'create');
        $canUpdate = Auth::user()->hasAccess(self::SUPPLIES_CODE, 'update');
        $canDelete = Auth::user()->hasAccess(self::SUPPLIES_CODE, 'delete');

        $search = $request->input('search');
        $searchlocation = $request->input('searchlocation');
        $searchemployee = $request->input('searchemployee');
        $query = issuance_header::with('issuedTo', 'Location')
            ->withSum('details as issued_qty', 'quantity')
            ->withSum('details as returned_qty', 'return_qty');

        $employees = employee::orderBy('last_name')->get();
        $locations = Location::orderByRaw('LTRIM(RTRIM(name)) ASC')->get();
        $uoms = UOM::orderBy('name')->get();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('issuance_number', "%{$search}%")
                    ->orWhereLike('purpose', "%{$search}%")
                    ->orWhereLike('remarks', "%{$search}%");
            });
        }

        if ($searchemployee != null) {
            $query->where('issued_to', $searchemployee);
        }

        if ($searchlocation != null) {
            $query->where('location_id', $searchlocation);
        }

        $issuances = $query->orderBy('created_at', 'desc')->paginate(config('app.paginate'))
            ->appends($request->only('search', 'searchemployee', 'searchlocation'))
        ;

        return view('supplies.issuance.index', compact('issuances', 'employees', 'uoms', 'locations', 'canCreate', 'canUpdate', 'canDelete'));
    }

    public function create()
    {
        $this->authorizeSupplies('create');

        $supplies = Supplies::with('category')->where('status', 1)
            ->where('available_stock', '>', 0)
            ->orderBy('name')->get();
        $firearms = Asset::whereHas('category', fn($q) => $q->where('asset_type', 1))
            ->whereIn('status', [1, 2, 3, 8])
            ->whereNotNull('assigned_to')
            ->orderBy('name')->orderBy('serial')->get();
        $employees = employee::whereIn('status', [1])
            ->orderBy('last_name')->get();
        $locations = Location::orderBy('name')->get();
        $uoms = UOM::orderBy('name')->get();

        return view('supplies.issuance.create', compact('supplies', 'employees', 'locations', 'uoms', 'firearms'));
    }

    public function store(Request $request)
    {
        $this->authorizeSupplies('create');

        $request->validate([
            'purpose' => 'required|string',
            'issuance_date' => 'required|date',
            'issued_to' => 'required|exists:employees,id',
            'location_id' => 'nullable',
            'remarks' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.supplies_id' => 'required|exists:supplies,id',
            'items.*.uom_id' => 'required|exists:uoms,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.total_price' => 'required|numeric|min:0',
            'items.*.asset_id' => 'nullable|exists:assets,id',
        ]);
        // dd($request->all());

        try {
            DB::beginTransaction();

            // Generate transaction number
            $transactionNumber = $this->generateTransactionNumber();

            // Create issuance header
            $issuanceHeader = issuance_header::create([
                'issuance_number' => $transactionNumber,
                'purpose' => $request->purpose,
                'issuance_date' => $request->issuance_date,
                'issued_to' => $request->issued_to,
                'location_id' => $request->location_id,
                'remarks' => $request->remarks,
                'status' => 1, // Set status to posted                 
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            // dd($issuanceHeader);
            // Create issuance details. Stock is checked line by line under a row lock,
            // so repeated products (e.g. ammo for two firearms) cannot oversell.
            foreach ($request->items as $item) {
                $supply = Supplies::with('category')->lockForUpdate()->findOrFail($item['supplies_id']);

                if ($supply->available_stock < $item['quantity']) {
                    DB::rollBack();
                    return redirect()->back()
                        ->withInput()
                        ->withErrors(['error' => 'Insufficient stock for ' . $supply->name . '. Available: ' . $supply->available_stock]);
                }

                $isAmmo = $supply->isAmmo();
                $assetId = $isAmmo ? ($item['asset_id'] ?? null) : null;

                if ($isAmmo && !Asset::whereKey($assetId)->where('assigned_to', $request->issued_to)->whereHas('category', fn($q) => $q->where('asset_type', 1))->exists()) {
                    DB::rollBack();
                    return redirect()->back()
                        ->withInput()
                        ->withErrors(['error' => 'Select a firearm assigned to the employee for ' . $supply->name . '.']);
                }

                issuance_detail::create([
                    'issuance_header_id' => $issuanceHeader->id,
                    'supply_id' => $supply->id,
                    'asset_id' => $assetId,
                    'quantity' => $item['quantity'],
                    'unused_qty' => $isAmmo ? $item['quantity'] : 0,
                    'return_qty' => 0,
                    'uom_id' => $item['uom_id'],
                    'unit_cost' => $item['unit_price'],
                    'total_cost' => $item['total_price'],
                ]);

                $this->updateInventory($supply->id, $item['quantity']);
            }

            DB::commit();

            return redirect()->route('issuance.index')
                ->with('success', 'Issuance transaction #' . $transactionNumber . ' has been saved successfully.');

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => 'Failed to save issuance transaction. ' . $e->getMessage()]);
        }
    }

    private function generateTransactionNumber()
    {
        $year = date('Y');
        $month = date('m');

        $lastIssuance = issuance_header::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderBy('id', 'desc')
            ->first();

        if ($lastIssuance) {
            $lastNumber = intval(substr($lastIssuance->issuance_number, -5));
            $newNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '00001';
        }

        return 'ISS-' . $year . $month . '-' . $newNumber;
    }

    private function updateInventory($productId, $quantity)
    {
        $supply = Supplies::lockForUpdate()->find($productId);
        if ($supply) {
            $supply->available_stock -= $quantity;
            $supply->total_stock -= $quantity;
            $supply->save();
        }
    }

    public function show($id)
    {
        $this->authorizeSupplies('read');

        $issuance = issuance_header::with([
            'details.supply',
            'details.uom',
            'details.asset',
            'issuedTo',
            'Location'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $issuance
        ]);
    }

    public function void($id)
    {
        $this->authorizeSupplies('delete');

        try {
            return DB::transaction(function () use ($id) {
                $issuance = issuance_header::lockForUpdate()->findOrFail($id);

                if ($issuance->status == 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Issuance transaction is already voided.'
                    ]);
                }

                $issuance->update(['status' => 0, 'updated_by' => Auth::id()]);

                // Returned quantities are already back in stock, so only reverse the rest
                foreach ($issuance->details as $detail) {
                    $this->updateInventory($detail->supply_id, -($detail->quantity - $detail->return_qty));
                    $detail->update(['unused_qty' => 0]);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Issuance transaction #' . $issuance->issuance_number . ' has been voided successfully.'
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to void transaction. ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update the unused quantity of each line and credit any returned quantity back to stock.
     */
    public function returnItems(Request $request, $id)
    {
        $this->authorizeSupplies('update');

        $data = $request->validate([
            'lines' => 'required|array|min:1',
            'lines.*.unused_qty' => 'required|numeric|min:0',
            'lines.*.return_qty' => 'required|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($data, $id) {
                $issuance = issuance_header::lockForUpdate()->findOrFail($id);

                if ($issuance->status != 1) {
                    throw new \DomainException('Items on a voided issuance cannot be returned.');
                }

                $details = $issuance->details()->with('supply')->get()->keyBy('id');

                foreach ($data['lines'] as $detailId => $line) {
                    $detail = $details->get($detailId)
                        ?? throw new \DomainException('Item does not belong to this issuance.');

                    $unused = round((float) $line['unused_qty'], 2);
                    $returned = round((float) $line['return_qty'], 2);

                    if ($unused > round($detail->quantity - $detail->return_qty, 2)) {
                        throw new \DomainException('Unused quantity of ' . $detail->supply->name . ' is more than what is still issued.');
                    }

                    if ($returned > $unused) {
                        throw new \DomainException('Return quantity of ' . $detail->supply->name . ' is more than the unused quantity.');
                    }

                    $detail->update([
                        'unused_qty' => round($unused - $returned, 2),
                        'return_qty' => round($detail->return_qty + $returned, 2),
                    ]);

                    if ($returned > 0) {
                        $this->updateInventory($detail->supply_id, -$returned);
                    }
                }

                $issuance->update(['updated_by' => Auth::id()]);
            });
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'message' => 'Items updated successfully.']);
    }

    public function print($id)
    {
        $printedBy = employee::where('employee_code', Auth::user()->employee_code)->first();

        $issuances = issuance_header::with([
            'details.supply',
            'details.uom',
            'issuedTo'
        ])->findOrFail($id);

        $pdf = Pdf::loadView('reports.issuance', compact('issuances', 'printedBy'))
            ->setPaper('letter', 'portrait');

        return $pdf->stream('issuance_' . $issuances->issuance_number . '.pdf');
    }

    public function printTransmittal($id)
    {
        $empCode = Auth::user()->employee_code;

        $preparedBy = employee::where('employee_code', $empCode)->first();

        $issuances = issuance_header::with([
            'details.supply',
            'details.uom',
            'issuedTo'
        ])->findOrFail($id);

        $pdf = Pdf::loadView('reports.supplies-transmittal', compact('issuances', 'preparedBy'))
            ->setPaper('letter', 'portrait');

        return $pdf->stream('transmittal_' . $issuances->issuance_number . '.pdf');
    }
}