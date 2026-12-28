<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\sublocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\asset;
use App\Models\category;
use App\Models\location;
use App\Models\employee;
use App\Models\transfer;
use App\Models\transfer_detail as TransferDetail;
use App\Models\asset_license as AssetLicense;
use App\Models\duty_order as DutyOrder;
use App\Models\clearance_header as ClearanceHeader;
use App\Models\clearance_detail as ClearanceDetail;
use App\Models\numseq;
use App\Models\supplier;
use App\Services\AssetDepreciationService;

class AssetController extends Controller
{
    private const ASSET_CODE = 'AM-01';
    private const FIREARM_ASSET_TYPE = 1; // categories.asset_type = 1 (Firearms)

    private function authorizeAsset(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::ASSET_CODE, $action),
            403,
            'You do not have permission in Asset Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeAsset('read');

        $canCreate = Auth::user()->hasAccess(self::ASSET_CODE, 'create');
        $canUpdate = Auth::user()->hasAccess(self::ASSET_CODE, 'update');
        $canDelete = Auth::user()->hasAccess(self::ASSET_CODE, 'delete');

        $search = $request->input('search');
        $searchloc = $request->input('searchloc');
        $searchcat = $request->input('searchcat');
        $searchstat = $request->input('searchstat');

        $locationid = $request->route('location');
        $locations = Location::orderByRaw('LTRIM(RTRIM(name)) ASC')->get();
        $categories = Category::where('is_active', 1)->get();
        $sublocations = Sublocation::where('status', 1)->get();
        $suppliers = Supplier::where('is_active', 1)->orderBy('name')->get();
        $employees = Employee::where('status', '!=', '0')
            ->orderBy('last_name', 'asc')
            ->orderBy('first_name', 'asc')
            ->orderBy('middle_name', 'asc')
            ->get();

        $query = Asset::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%");
                $q->orWhereLike('asset_code', "%{$search}%");
                $q->orWhereLike('description', "%{$search}%");
                $q->orWhereLike('serial', "%{$search}%");
                $q->orWhereHas('assigned_user', function ($q) use ($search) {
                    $q->whereLike('first_name', "%{$search}%")
                        ->orWhereLike('last_name', "%{$search}%")
                        ->orWhereLike('middle_name', "%{$search}%");
                });
            });
        }

        if ($searchloc) {
            $query->where('location_id', $searchloc);
        }
        if ($searchcat) {
            $query->where('category_id', $searchcat);
        }

        if ($searchstat !== null) {
            $query->where('status', $searchstat);
        }

        $assets = $query->with('licenses')
            ->orderBy('purchase_date', 'desc')
            ->orderBy('asset_code', 'desc')
            ->paginate(config('app.paginate'))
            ->appends([
                'search' => $search,
                'searchcat' => $searchcat,
                'searchloc' => $searchloc,
                'searchstat' => $searchstat,
                'selected_assets' => $request->input('selected_assets', '')
            ]);

        return view('asset.index', compact('assets', 'canCreate', 'canUpdate', 'canDelete', 'categories', 'locations', 'sublocations', 'employees', 'suppliers'));
    }

    public function store(Request $request, Asset $asset)
    {
        $this->authorizeAsset('create');

        $request->validate([
            // 'asset_code' => 'required|string|max:25|unique:assets,asset_code,' . $asset->id,
            'name' => 'required|string|max:50',
            'description' => 'nullable|string|max:250',
            'category_id' => 'required|exists:categories,id',
            'cost' => 'nullable|numeric',
            'purchase_date' => 'nullable|date|before_or_equal:' . now()->format(format: 'm/d/Y'),
            'manufacturer' => 'nullable|string|max:150',
            'model' => 'nullable|string|max:150',
            'serial' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('assets', 'serial'),
            ],
            'pms_date' => 'nullable|date',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'etr_no' => 'nullable|string|max:50',
            'placed_in_service_date' => 'nullable|date|after_or_equal:purchase_date',
            'depreciation_start_months' => 'nullable|integer|min:0|max:120',
            'useful_life_months' => 'nullable|integer|min:1|max:600',
            'salvage_value' => 'nullable|numeric|min:0|lte:cost',
            'function_test' => 'nullable|in:Passed,Failed',
        ]);

        $year = Carbon::parse($request->purchase_date)->year;
        $count = Asset::where('category_id', $request->category_id)
            ->whereYear('purchase_date', $year)
            ->count() + 1;
        $sequence = str_pad($count, 5, '0', STR_PAD_LEFT);
        $category = Category::find($request->category_id);
        $isFirearm = $category->asset_type == self::FIREARM_ASSET_TYPE;
        $assetcode = "{$category->asset_code}-{$year}-{$sequence}";


        $asset = Asset::create([
            'asset_code' => $assetcode,
            'name' => $request->name,
            'description' => $request->description,
            'category_id' => $request->category_id,
            'subcategory' => $request->subcategory,
            'cost' => $request->cost ?? 0,
            'supplier_id' => $request->supplier_id ?: null,
            'etr_no' => $request->etr_no,
            'placed_in_service_date' => $request->placed_in_service_date ?: null,
            'depreciation_start_months' => (int) ($request->depreciation_start_months ?? 0),
            'useful_life_months' => $request->useful_life_months ?: null,
            'salvage_value' => $request->salvage_value ?? 0,
            'purchase_date' => $request->purchase_date,
            'manufacturer' => $request->manufacturer,
            // Firearm-only fields (Type = subcategory, Make = manufacturer)
            'caliber' => $isFirearm ? $request->caliber : null,
            'pms_date' => $isFirearm ? $request->pms_date : null,
            'function_test' => $isFirearm ? $request->function_test : null,
            'model' => $request->model,
            'serial' => $request->serial,
            'assigned_to' => $request->assigned_to ?? null,
            'status' => $request->assigned_to ? 3 : 2,
            'location_id' => empty($request->location_id)
                ? null
                : $request->location_id,
            'subloc_id' => empty($request->sublocation_id)
                ? null
                : $request->sublocation_id,
            'warranty' => $request->warranty,
            'remarks' => $request->remarks,
            'condition' => $request->condition ?? 1,
            'created_by' => Auth::id(),
            'created_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Asset created successfully.');
    }

    public function depreciation(Asset $asset, AssetDepreciationService $service)
    {
        $this->authorizeAsset('read');

        $asset->load(['category', 'supplier']);
        $schedule = $service->build($asset);

        return view('asset.depreciation', compact('asset', 'schedule'));
    }

    public function depreciationPdf(Asset $asset, AssetDepreciationService $service)
    {
        $this->authorizeAsset('read');

        $asset->load(['category', 'supplier']);
        $schedule = $service->build($asset);

        $pdf = Pdf::loadView('reports.depreciation', compact('asset', 'schedule'))
            ->setPaper('letter', 'portrait');

        return $pdf->stream('depreciation_' . $asset->asset_code . '.pdf');
    }

    public function printAssetLabel(Request $request)
    {
        $assetIds = $request->input('asset_ids', []);

        if (is_string($assetIds)) {
            $assetIds = explode(',', $assetIds);
        }

        $assetIds = array_values(
            array_filter(array_map('intval', (array) $assetIds))
        );

        if (empty($assetIds)) {
            return redirect()->back()->with('error', 'No assets selected for label printing.');
        }

        // dd($assetIds);

        $assets = Asset::with(['category', 'location', 'assigned_user'])
            ->whereIn('id', $assetIds)
            ->get();

        // dd($assets);
        $pdf = Pdf::loadView('asset.asset_labels', compact('assets'))
            ->setPaper([0, 0, 198.5, 70.9], 'portrait');

        return $pdf->stream('asset_labels.pdf');
    }

    public function generateQRCode(Request $request)
    {
        $assetIds = $request->input('asset_ids', []);

        if (is_string($assetIds)) {
            $assetIds = explode(',', $assetIds);
        }

        $assetIds = array_values(
            array_filter(array_map('intval', (array) $assetIds))
        );

        if (empty($assetIds)) {
            return redirect()->back()->with('error', 'No assets selected for QR code generation.');
        }

        // dd($assetIds);

        $assets = Asset::with(['category', 'location', 'assigned_user'])
            ->whereIn('id', $assetIds)
            ->get();

        foreach ($assets as $asset) {
            $asset->qr = base64_encode(
                QrCode::format('svg')
                    ->size(120)
                    ->margin(1)
                    ->generate($asset->asset_code)
            );
        }

        // dd($assets);

        // 35mm x 13mm
        $width = 35 * 2.83465; // 99.21 pt
        $height = 13 * 2.83465; // 36.85 pt

        $pdf = Pdf::loadView('asset.asset_qr', compact('assets'))
            ->setPaper([0, 0, $width, $height], 'portrait');

        return $pdf->stream('asset_qr_codes.pdf');
    }

    public function update(Request $request, Asset $asset)
    {
        $this->authorizeAsset('update');

        $request->validate([
            'edit_name' => 'required|string|max:50',
            'edit_description' => 'nullable|string|max:250',
            'edit_category_id' => 'required|exists:categories,id',
            'edit_cost' => 'nullable|numeric',
            'edit_purchase_date' => 'nullable|date|before_or_equal:' . now()->format(format: 'm/d/Y'),
            'edit_manufacturer' => 'nullable|string|max:150',
            'edit_model' => 'nullable|string|max:150',
            'edit_serial' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('assets', 'serial')->ignore($asset->id)
            ],
            'edit_pms_date' => 'nullable|date',
            'edit_supplier_id' => 'nullable|exists:suppliers,id',
            'edit_etr_no' => 'nullable|string|max:50',
            'edit_placed_in_service_date' => 'nullable|date|after_or_equal:edit_purchase_date',
            'edit_depreciation_start_months' => 'nullable|integer|min:0|max:120',
            'edit_useful_life_months' => 'nullable|integer|min:1|max:600',
            'edit_salvage_value' => 'nullable|numeric|min:0|lte:edit_cost',
            'edit_function_test' => 'nullable|in:Passed,Failed',
        ]);

        $category = Category::find($request->edit_category_id);
        $isFirearm = $category->asset_type == self::FIREARM_ASSET_TYPE;

        $asset->update([
            'name' => $request->edit_name,
            'description' => $request->edit_description,
            'category_id' => $request->edit_category_id,
            'subcategory' => $request->edit_subcategory,
            'cost' => $request->edit_cost ?? 0,
            'supplier_id' => $request->edit_supplier_id ?: null,
            'etr_no' => $request->edit_etr_no,
            'placed_in_service_date' => $request->edit_placed_in_service_date ?: null,
            'depreciation_start_months' => (int) ($request->edit_depreciation_start_months ?? 0),
            'useful_life_months' => $request->edit_useful_life_months ?: null,
            'salvage_value' => $request->edit_salvage_value ?? 0,
            'purchase_date' => $request->edit_purchase_date,
            'condition' => $request->edit_condition,
            'manufacturer' => $request->edit_manufacturer,
            // Firearm-only fields are cleared if the category is not Firearms
            'caliber' => $isFirearm ? $request->edit_caliber : null,
            'pms_date' => $isFirearm ? $request->edit_pms_date : null,
            'function_test' => $isFirearm ? $request->edit_function_test : null,
            'model' => $request->edit_model,
            'serial' => $request->edit_serial,
            'assigned_to' => empty($request->hidden_edit_assigned_to)
                ? $request->edit_assigned_to
                : $request->hidden_edit_assigned_to,
            'status' => empty($request->hidden_edit_assigned_to) && empty($request->edit_assigned_to) ? 2 : 3,
            'location_id' => empty($request->hidden_edit_location_id)
                ? null
                : $request->hidden_edit_location_id,
            'subloc_id' => empty($request->hidden_edit_sublocation_id)
                ? null
                : $request->hidden_edit_sublocation_id,
            'warranty' => $request->edit_warranty,
            'remarks' => $request->edit_remarks,
            'updated_by' => Auth::id(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Asset updated successfully.');
    }

    //asset toggle session
    public function saveSelection(Request $request)
    {
        $selectedAssets = $request->input('selected_assets', '');

        if ($selectedAssets) {
            $assetIds = explode(',', $selectedAssets);
            // Filter out empty values
            $assetIds = array_filter($assetIds, function ($id) {
                return !empty($id);
            });
            // Store in session
            session(['selected_assets' => array_values($assetIds)]);
        } else {
            session()->forget('selected_assets');
        }

        return response()->json(['success' => true]);
    }

    public function clearSelection()
    {
        session()->forget('selected_assets');
        return response()->json(['success' => true]);
    }

    // public function printARE(Request $request)
    // {
    //     $id = $request->empId;

    //     $employee = Employee::with('location')
    //         ->findOrFail($id);

    //     $assets = Asset::with('category', 'location')
    //         ->where('assigned_to', $id)
    //         ->orderBy('name')
    //         ->get();

    //     $pdf = PDF::loadView('reports.are', compact('employee', 'assets'))
    //         ->setPaper('letter', 'portrait');

    //     return $pdf->stream('are.pdf');
    // }

    public function printARE(Request $request)
    {
        $id = $request->empId;
        $assetIdsParam = $request->assetIds;
        $printedBy = Employee::where('employee_code', Auth::user()->employee_code)->first();

        $employee = Employee::with('location')
            ->findOrFail($id);

        // Get assets filtered by the selected asset IDs if provided
        if ($assetIdsParam) {
            $assetIdsArray = explode(',', $assetIdsParam);
            $assets = Asset::with('category', 'location')
                ->where('assigned_to', $id)
                ->whereIn('id', $assetIdsArray)
                ->orderBy('name')
                ->get();
        } else {
            // Fallback: get all assets if no IDs provided (for backward compatibility)
            $assets = Asset::with('category', 'location')
                ->where('assigned_to', $id)
                ->orderBy('name')
                ->get();
        }

        $pdf = PDF::loadView('reports.are', compact('employee', 'assets', 'printedBy'))
            ->setPaper('letter', 'portrait');

        return $pdf->stream('are.pdf');
    }

    // public function printDutyDetail(Request $request)
    // {
    //     $id = $request->empId;

    //     $employee = Employee::with('location')
    //         ->findOrFail($id);

    //     //generate duty orders for the employee
    //     $assetList = Asset::with('licenses')
    //         ->where('assigned_to', $id)
    //         ->where('category_id', 1)
    //         ->whereDoesntHave('duty_orders', function ($query) use ($id) {
    //             $query->where('employee_id', $id);
    //         })
    //         ->get();

    //     $now = Carbon::now();
    //     $lastOrderNo = DutyOrder::whereYear('created_at', $now->year)
    //         ->whereMonth('created_at', $now->month)
    //         ->lockForUpdate()
    //         ->max('order_number');

    //     if ($assetList->isEmpty()) {
    //         // $lastOrder = DutyOrder::with('asset')
    //         //     ->where('employee_id', $id)
    //         //     ->orderBy('created_at', 'desc')
    //         //     ->first();
    //         $currentAssets = Asset::where('assigned_to', $id)
    //             ->where('category_id', 1)
    //             ->pluck('id');

    //         $lastDutyOrder = DutyOrder::whereIn('asset_id', $currentAssets)
    //             ->where('employee_id', $id)
    //             ->orderBy('created_at', 'desc')
    //             ->first();

    //         $newOrderNo = $lastDutyOrder ? $lastDutyOrder->order_number : null;
    //     } else {
    //         $parts = explode('-', $lastOrderNo);
    //         $lastOrderId = (int) end($parts);
    //         $newOrderNo = $now->format('F Y') . '-' . str_pad(($lastOrderId ?? 0) + 1, 3, '0', STR_PAD_LEFT);
    //     }

    //     foreach ($assetList as $asset) {
    //         $expiryDate = $asset->licenses->min('expiration_date');
    //         if (!$expiryDate) {
    //             $expiryDate = null;
    //         }

    //         DutyOrder::create([
    //             'order_number' => $newOrderNo,
    //             'employee_id' => $id,
    //             'asset_id' => $asset->id,
    //             'expiry_date' => $expiryDate ?? null,
    //             'created_by' => Auth::id(),
    //             'created_at' => now(),
    //         ]);
    //     }

    //     $assets = Asset::with('category', 'location', 'licenses', 'duty_orders')
    //         ->where('assigned_to', $id)
    //         ->where('category_id', 1)
    //         ->orderBy('name')
    //         ->get();

    //     $pdf = PDF::loadView('reports.dutydetail', compact('employee', 'assets', 'newOrderNo'))
    //         ->setPaper('letter', 'portrait');

    //     return $pdf->stream('duty_detail.pdf');
    // }

    public function printDutyDetail(Request $request)
    {
        $id = $request->empId;
        $assetIdsParam = $request->assetIds;

        $employee = Employee::with('location')
            ->findOrFail($id);

        // Get asset IDs to process (from request or all assets)
        if ($assetIdsParam) {
            $assetIdsArray = explode(',', $assetIdsParam);
        } else {
            // Fallback: get all assets if no IDs provided
            $assetIdsArray = Asset::where('assigned_to', $id)
                ->where('category_id', 1)
                ->pluck('id')
                ->toArray();
        }

        // Check which of these assets already have duty orders
        $existingDutyOrders = DutyOrder::where('employee_id', $id)
            ->whereIn('asset_id', $assetIdsArray)
            ->pluck('asset_id')
            ->toArray();

        // Filter out assets that already have duty orders
        $newAssetIds = array_diff($assetIdsArray, $existingDutyOrders);

        // Only create duty orders for assets that don't have them yet
        if (!empty($newAssetIds)) {
            $now = Carbon::now();
            // $lastOrderNo = DutyOrder::whereYear('created_at', $now->year)
            //     ->whereMonth('created_at', $now->month)
            //     ->lockForUpdate()
            //     ->max('order_number');

            $now = now();

            $lastNo = numseq::where('name', 'ddo')
                ->where('year', $now->year)
                ->where('month', $now->month)
                ->value('current_number') ?? 0;

            $nextNo = $lastNo + 1;

            if ($lastNo == 0) {
                //insert to num sequence
                DB::table('numseqs')->insert([
                    'name' => 'ddo',
                    'month' => $now->month,
                    'year' => $now->year,
                    'current_number' => 1,
                    'created_by' => 1,
                    'created_at' => $now,
                ]);
            } else {
                DB::table('numseqs')
                    ->where('name', 'ddo')
                    ->where('year', $now->year)
                    ->where('month', $now->month)
                    ->increment('current_number', 1, [
                        'updated_at' => $now,
                    ]);
            }

            $nextDdoNo = $now->format('F Y') . '-' . str_pad($nextNo, 3, '0', STR_PAD_LEFT);

            foreach ($newAssetIds as $assetId) {
                $asset = Asset::find($assetId);
                if ($asset) {
                    $expiryDate = $asset->licenses->min('expiration_date');

                    DutyOrder::create([
                        'order_number' => $nextDdoNo,
                        'employee_id' => $id,
                        'asset_id' => $asset->id,
                        'expiry_date' => $expiryDate ?? null,
                        'created_by' => Auth::id(),
                        'created_at' => now(),
                    ]);
                }
            }
        }

        // Get all assets for display (both existing and newly created duty orders)
        $assets = Asset::with('category', 'location', 'licenses', 'duty_orders')
            ->where('assigned_to', $id)
            ->where('category_id', 1)
            ->whereIn('id', $assetIdsArray)
            ->orderBy('name')
            ->get();

        // Get the order number from the first asset's duty order, or generate a new one
        $firstDutyOrder = DutyOrder::where('employee_id', $id)
            ->whereIn('asset_id', $assetIdsArray)
            ->first();

        $orderNumber = $firstDutyOrder ? $firstDutyOrder->order_number : null;

        $pdf = PDF::loadView('reports.dutydetail', compact('employee', 'assets', 'orderNumber'))
            ->setPaper('letter', 'portrait');

        return $pdf->stream('duty_detail.pdf');
    }

    public function retire($id)
    {
        $this->authorizeAsset('delete');
        $asset = Asset::findOrFail($id);

        if ($asset->status == 5) {
            return response()->json(['success' => false, 'message' => 'Asset is already retired.']);
        }

        if ($asset->status == 4) {
            return response()->json(['success' => false, 'message' => 'Asset is scheduled for maintenance. Please complete or void the maintenance before retiring this asset.']);
        }

        //Check for active clearance
        $activeClearance = ClearanceDetail::where('asset_id', $id)
            ->whereHas('clearance_header', function ($query) {
                $query->whereIn('status', [0, 1, 3]);
            })
            ->exists();

        if ($activeClearance) {
            return response()->json(['success' => false, 'message' => 'Asset is currently part of an active clearance. Please complete or void the clearance before retiring this asset.']);
        }

        $asset->status = 5; // Set status to Retired
        $asset->updated_by = Auth::id();
        $asset->updated_at = now();
        $asset->save();

        return response()->json(['success' => true]);
    }
}
