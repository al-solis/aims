<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\asset;
use App\Models\clearance_detail;
use App\Models\clearance_header;
use App\Models\employee;
use App\Models\location;
use App\Models\user;
use App\Models\clearance_approval;
use App\Models\approval_step;

class ClearanceHeaderController extends Controller
{
    private const CLEARANCE_CODE = 'CM-01';

    private function authorizeClearance(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::CLEARANCE_CODE, $action),
            403,
            'You do not have permission in Clearance Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeClearance('read');
        $canCreate = Auth::user()->hasAccess(self::CLEARANCE_CODE, 'create');
        $canUpdate = Auth::user()->hasAccess(self::CLEARANCE_CODE, 'update');
        $canDelete = Auth::user()->hasAccess(self::CLEARANCE_CODE, 'delete');

        $search = $request->input('search');
        $status = $request->input('status');
        $searchloc = $request->input('searchloc');
        $searchtype = $request->input('searchtype');

        $employees = employee::where('status', '1')
            ->orderByRaw('LTRIM(RTRIM(last_name)) ASC')
            ->orderByRaw('LTRIM(RTRIM(first_name)) ASC')
            ->orderByRaw('LTRIM(RTRIM(middle_name)) ASC')
            ->get();
        $locations = Location::orderByRaw('LTRIM(RTRIM(name)) ASC')->get();

        $userLocation = DB::table('users as u')
            ->leftJoin('employees as e', 'u.employee_code', '=', 'e.employee_code')
            ->select('u.id', 'e.location_id')
            ->where('u.id', Auth::id())
            ->first();

        $totalRequests = clearance_header::count();
        $pendingRequests = clearance_header::where('status', '0')->count();
        $overdueRequests = clearance_header::where('expected_date', '<', now())
            ->where('status', '!=', '2')
            ->count();
        $completedRequests = clearance_header::where('status', '2')->count();
        // $lastApprovalStatus = clearance_approval::where('approver_id', Auth::id())
        //     ->orderBy('created_at', 'desc')
        //     ->first();

        $query = clearance_header::with('approvalHistory');

        if ($search) {
            $query->whereHas('employee', function ($q) use ($search) {
                $q->whereLike('first_name', "%{$search}%")
                    ->orWhereLike('last_name', "%{$search}%")
                    ->orWhereLike('middle_name', "%{$search}%");
            });
        }

        if ($searchloc) {
            $query->whereHas('employee.location', function ($q) use ($searchloc) {
                $q->where('id', $searchloc);
            });
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($searchtype !== null) {
            $query->where('type', $searchtype);
        }

        $clearanceHeaders = $query->orderBy('created_at', 'desc')->paginate(config('app.paginate'))
            ->appends([
                'search' => $search,
                'status' => $status,
                'searchloc' => $searchloc,
                'searchtype' => $searchtype
            ]);

        return view('clearance.index', compact(
            'clearanceHeaders',
            'totalRequests',
            'pendingRequests',
            'overdueRequests',
            'completedRequests',
            'employees',
            'locations',
            'searchloc',
            'searchtype',
            'userLocation',
            'canCreate',
            'canUpdate',
            'canDelete'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeClearance('create');

        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'remarks' => 'nullable|string',
        ]);

        $employee = employee::findOrFail($request->employee_id);
        $year = now()->year;
        $trxNo = 'CLR-' . $year . '-' . str_pad(clearance_header::count() + 1, 5, '0', STR_PAD_LEFT);
        $clearanceHeader = clearance_header::create([
            'request_number' => $trxNo,
            'employee_id' => $employee->id,
            'type' => $request->type,
            'expected_date' => $request->expected_date,
            'status' => 0, // Set initial status to pending
            'remarks' => $request->remarks,
            'created_by' => Auth::id(),
            'created_at' => now(),
        ]);

        $assignedAssets = asset::where('assigned_to', $employee->id)->get();
        foreach ($assignedAssets as $asset) {
            clearance_detail::create([
                'clearance_header_id' => $clearanceHeader->id,
                'asset_id' => $asset->id,
                'quantity' => 1,
                'returned_quantity' => 0,
                'purchase_cost' => $asset->cost,
                'actual_cost' => $asset->cost,
                'total' => $asset->cost,
                'remarks' => null,
                'status' => 0, // Set initial status to pending
                'created_by' => Auth::id(),
                'created_at' => now(),
            ]);
        }

        return redirect()->route('clearance.index')->with('success', 'Clearance request created successfully.');
    }

    public function show($id)
    {
        $this->authorizeClearance('read');

        $userLocation = DB::table('users as u')
            ->leftJoin('employees as e', 'u.employee_code', '=', 'e.employee_code')
            ->select('u.id', 'e.location_id')
            ->where('u.id', Auth::id())
            ->first();

        $clearanceHeader = clearance_header::with('clearance_details.asset')->findOrFail($id);
        $approvalHistory = clearance_approval::with('approver', 'location')
            ->where('clearance_id', $id)
            ->orderBy('created_at', 'asc')
            ->get();

        return view('clearance.show', compact('clearanceHeader', 'userLocation', 'approvalHistory'));
    }

    public function updateDetails(Request $request, $id)
    {
        $detailIds = $request->detail_id;
        $actuals = $request->actual;
        $statuses = $request->status;
        $totals = $request->total;

        $getStatus = clearance_header::where('id', $id)->first();

        if ($getStatus->status == 0) {
            clearance_header::where('id', $id)->update([
                'type' => $request->type,
                'expected_date' => $request->expected_date,
                'remarks' => $request->remarks,
                'updated_by' => Auth::id(),
                'updated_at' => now(),
            ]);
        } else {
            if ($detailIds || $actuals || $statuses || $totals) {

                foreach ($detailIds as $index => $detailId) {

                    clearance_detail::where('id', $detailId)->update([
                        'actual_cost' => $actuals[$index],
                        'status' => $statuses[$index],
                        'total' => $totals[$index],
                        'updated_by' => Auth::id(),
                        'updated_at' => now(),
                    ]);
                }
            }
            clearance_header::where('id', $id)->update([
                'status' => 1,
                'type' => $request->type,
                'expected_date' => $request->expected_date,
                'remarks' => $request->remarks,
                'updated_by' => Auth::id(),
                'updated_at' => now(),
            ]);
        }
        return redirect(route('clearance.index'))->with('success', 'Clearance details updated successfully.');
    }

    public function submitForApproval($id)
    {
        $this->authorizeClearance('update');

        if (!approval_step::where('module', 'clearance')->exists()) {
            return response()->json(['message' => 'No approvers are set up for clearance requests yet. Ask your administrator to set them up in Approval Setup.'], 422);
        }

        app(\App\Services\ApprovalService::class)->submit(clearance_header::findOrFail($id), 'clearance');

        return response()->json(['message' => 'Clearance request submitted for approval.']);
    }

    public function approveClearance(Request $request, $id)
    {
        $this->authorizeClearance('update');

        app(\App\Services\ApprovalService::class)->approve(clearance_header::findOrFail($id), 'clearance', $request->remarks);

        return response()->json(['message' => 'Clearance request approved.']);
    }

    public function rejectClearance(Request $request, $id)
    {
        $this->authorizeClearance('update');

        app(\App\Services\ApprovalService::class)->reject(clearance_header::findOrFail($id), $request->remarks);

        return response()->json(['message' => 'Clearance request rejected.']);
    }

    public function markAsComplete($id)
    {
        $this->authorizeClearance('update');

        clearance_header::where('id', $id)->update([
            'status' => 2,
            'updated_by' => Auth::id(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Clearance request marked as complete.']);
    }

    public function print($id)
    {
        $clearance = clearance_header::with([
            'employee.location',
            'clearance_details.asset'
        ])->findOrFail($id);

        $pdf = Pdf::loadView('reports.clearance', compact('clearance'))
            ->setPaper('letter', 'portrait');

        return $pdf->stream('Clearance-' . $clearance->request_number . '.pdf');
    }

    public function voidClearance($id)
    {
        $this->authorizeClearance('delete');
        clearance_header::where('id', $id)->update([
            'status' => 4,
            'updated_by' => Auth::id(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Clearance request voided successfully.']);
    }
}