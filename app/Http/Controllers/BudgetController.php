<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\budget_header;
use App\Models\budget_detail;
use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\location;
use App\Models\uom;
use App\Models\numseq;
use App\Models\approval_step;

class BudgetController extends Controller
{
    private const BUDGET_CODE = 'BM-01';

    private function authorizeBudget(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::BUDGET_CODE, $action),
            403,
            'You do not have permission in Budget Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeBudget('read');

        $canCreate = Auth::user()->hasAccess(self::BUDGET_CODE, 'create');
        $canUpdate = Auth::user()->hasAccess(self::BUDGET_CODE, 'update');
        $canDelete = Auth::user()->hasAccess(self::BUDGET_CODE, 'delete');

        $search = $request->input('search');
        $searchLocation = $request->input('searchloc');
        $searchStatus = $request->input('status');

        $totalRequests = budget_header::count();
        $pendingRequests = budget_header::where('status', 0)->count();
        $overdueRequests = budget_header::where('status', 1)->where('requested_at', '<', now()->subDays(7))->count();
        $completedRequests = budget_header::where('status', 2)->count();
        $locations = location::orderByRaw('LTRIM(RTRIM(name)) ASC')->get();
        // $employees = Employee::where('status', 1)->orderByRaw('RTRIM(LTRIM(last_name))) ASC')->get();

        $query = budget_header::with('location', 'requester', 'approvalHistory');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('apv_no', "%{$search}%")
                    ->orWhereLike('purpose', "%{$search}%")
                    ->orWhereLike('remarks', "%{$search}%");
            });
        }
        if ($searchLocation) {
            $query->where('location_id', $searchLocation);
        }
        if ($searchStatus !== null) {
            if (in_array($searchStatus, ['0', '1', '2', '3', '4'])) {
                $query->where('status', $searchStatus);
            } else {
                $query->whereHas('latestApproval', function ($q) use ($searchStatus) {
                    if ($searchStatus === '5') {
                        $q->where('approved', 1);
                    } elseif ($searchStatus === '6') {
                        $q->where('approved', 0);
                    }
                });
            }
        }

        $budgets = $query->with('budgetDetails')
            ->orderBy('created_at', 'desc')
            ->paginate(config('app.paginate'));

        $userLocation = DB::table('users as u')
            ->leftJoin('employees as e', 'u.employee_code', '=', 'e.employee_code')
            ->select('u.id', 'e.location_id')
            ->where('u.id', Auth::id())
            ->first();

        return view(
            'budget.index',
            compact(
                'budgets',
                'totalRequests',
                'pendingRequests',
                'overdueRequests',
                'completedRequests',
                'locations',
                'userLocation',
                'canCreate',
                'canUpdate',
                'canDelete'
            )
        );
    }

    public function show($id)
    {
        $locations = location::orderByRaw('LTRIM(RTRIM(name)) ASC')->get();
        $uoms = uom::orderBy('name')->get();
        $budget = budget_header::with('budgetDetails.unit')->findOrFail($id);
        return view('budget.show', compact('budget', 'locations', 'uoms'));
    }

    public function create(Request $request, $id = null)
    {
        $this->authorizeBudget('create');

        $locations = location::orderByRaw('LTRIM(RTRIM(name)) ASC')->get();
        $uoms = uom::orderBy('name')->get();
        $budget = null;
        return view('budget.show', compact('locations', 'uoms', 'budget'));
    }

    public function store(Request $request)
    {
        $this->authorizeBudget('create');

        $request->validate([
            'location_id_display' => 'required|exists:locations,id',
            'purpose' => 'required|string',
            'remarks' => 'nullable|string',
            'items' => 'required|array|min:1',
        ]);

        $numseq = numseq::where('name', 'BUDGET')->first();
        $numseq->increment('current_number');

        $apvNo = $numseq->prefix . str_pad($numseq->current_number, $numseq->number_length, '0', STR_PAD_LEFT);
        $totalAmount = collect($request->items)->sum('total_price');

        $budget = budget_header::create([
            'apv_no' => $apvNo,
            'requested_by' => Auth::id(),
            'location_id' => $request->location_id_display,
            'purpose' => $request->purpose,
            'remarks' => $request->remarks,
            'total_amount' => $totalAmount,
            'status' => 0,
            'requested_at' => now(),
        ]);

        foreach ($request->items as $item) {

            budget_detail::create([
                'budget_header_id' => $budget->id,
                'quantity' => $item['quantity'],
                'item_code' => $item['item_code'],
                'item_description' => $item['item_description'],
                'unit_id' => $item['unit_id'],
                'unit_price' => $item['unit_price'],
                'total_price' => $item['total_price'],
                'created_by' => Auth::id(),
            ]);
        }

        return redirect()
            ->route('budget.index')
            ->with('success', 'Budget request created successfully.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeBudget('update');

        $request->validate([
            'location_id' => 'required|exists:locations,id',
            'purpose' => 'required|string',
            'remarks' => 'nullable|string',
            'items' => 'required|array|min:1',
        ]);

        $budget = budget_header::findOrFail($id);

        $totalAmount = collect($request->items)->sum('total_price');

        $budget->update([
            'location_id' => $request->location_id,
            'purpose' => $request->purpose,
            'remarks' => $request->remarks,
            'total_amount' => $totalAmount,
        ]);

        // delete old details
        budget_detail::where('budget_header_id', $budget->id)->delete();

        // recreate details
        foreach ($request->items as $item) {

            budget_detail::create([
                'budget_header_id' => $budget->id,
                'quantity' => $item['quantity'],
                'item_code' => $item['item_code'],
                'item_description' => $item['item_description'],
                'unit_price' => $item['unit_price'],
                'total_price' => $item['total_price'],
                'unit_id' => $item['unit_id'],
                'created_by' => Auth::id(),
            ]);
        }

        return redirect()
            ->route('budget.index')
            ->with('success', 'Budget request updated successfully.');
    }

    public function submitForApproval($id)
    {
        $this->authorizeBudget('update');

        if (!approval_step::where('module', 'budget')->exists()) {
            return response()->json(['message' => 'No approvers are set up for budget requests yet. Ask your administrator to set them up in Approval Setup.'], 422);
        }

        app(\App\Services\ApprovalService::class)->submit(budget_header::findOrFail($id), 'budget');

        return response()->json(['message' => 'Budget request submitted for approval.']);
    }

    public function approveRequest(Request $request, $id)
    {
        $this->authorizeBudget('update');

        app(\App\Services\ApprovalService::class)->approve(budget_header::findOrFail($id), 'budget', $request->remarks);

        return response()->json(['message' => 'Budget request approved.']);
    }

    public function rejectRequest(Request $request, $id)
    {
        $this->authorizeBudget('update');

        app(\App\Services\ApprovalService::class)->reject(budget_header::findOrFail($id), $request->remarks);

        return response()->json(['message' => 'Budget request rejected.']);
    }

    public function voidBudget(Request $request, $id)
    {
        $this->authorizeBudget('update');

        $budget = budget_header::findOrFail($id);

        if (!in_array($budget->status, [0, 1]) || Auth::id() != $budget->requested_by) {
            return response()->json(['message' => 'Only pending or submitted budgets can be voided by the requester.']);
        }

        $budget->update([
            'status' => 4,
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Budget request voided.']);
    }

    public function printBudget($id)
    {
        $budget = budget_header::with('budgetDetails.unit', 'location', 'requester', 'latestApproval')->findOrFail($id);
        $pdf = Pdf::loadView('reports.budget-request-form', compact('budget'))
            ->setPaper('letter', 'portrait');

        return $pdf->stream('Budget-' . $budget->id . '.pdf');
    }

    public function getApprovalHistory($id)
    {
        $budget = budget_header::findOrFail($id);

        $history = $budget->approvalHistory()
            ->with('approver')
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($item) {

                $actions = [
                    1 => 'Approved',
                    0 => 'Rejected',
                ];

                return [
                    'location' => $item->location->name ?? '',
                    'approver' => $item->approver->lname . ', ' . $item->approver->fname,
                    'action' => $actions[$item->approved] ?? 'Unknown',
                    'date' => $item->created_at->format('Y-m-d h:i A'),
                    'remarks' => $item->remarks,
                ];
            });

        return response()->json([
            'history' => $history
        ]);
    }
}