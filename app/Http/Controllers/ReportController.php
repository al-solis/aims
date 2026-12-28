<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\DispositionReportExport;
use App\Exports\MonthlyMonitoringExport;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use App\Models\odometer as Odometer;
use App\Models\asset as Asset;
use App\Models\employee as Employee;
use App\Models\category as Category;
use App\Models\location as Location;
use App\Models\maintenance as Maintenance;
use App\Models\suppliescategory as SuppliesCategory;
use App\Models\supplies as Supplies;
use App\Models\supplier as Supplier;
use App\Models\receiving_header;
use App\Models\receiving_detail;
use App\Models\issuance_header;
use App\Models\issuance_detail;
use App\Models\ddo_header;
use App\Models\ddo_detail;
use App\Models\numseq;
use App\Models\budget_header;
use App\Models\budget_detail;
use App\Models\User;
use App\Models\budget_routing;
use App\Models\budget_approval;
use App\Models\mdr_exc_loc;
use App\Models\NumberSequence;
use App\Models\report_file;
use App\Models\employee_status;

class ReportController extends Controller
{
    // ReportController.php
    public function index()
    {
        // Load data for dropdowns
        $categories = Category::all();
        $suppliesCategories = SuppliesCategory::all();
        $locations = Location::orderByRaw('LTRIM(RTRIM(name))')->get();
        $vehicles = Asset::whereHas('category', function ($query) {
            $query->where('asset_type', 2);
        })->get();
        $suppliers = Supplier::orderBy('name')->get();
        $employees = Employee::orderBy('last_name')->get();
        $sig1 = Employee::orderByRaw('last_name ASC, first_name ASC, middle_name ASC')->get();
        $sig2 = Employee::orderByRaw('last_name ASC, first_name ASC, middle_name ASC')->get();
        $sig3 = Employee::orderByRaw('last_name ASC, first_name ASC, middle_name ASC')->get();
        $employeeStatuses = employee_status::orderBy('name')->get();

        return view(
            'reports.index',
            compact(
                'categories',
                'suppliesCategories',
                'locations',
                'vehicles',
                'suppliers',
                'employees',
                'sig1',
                'sig2',
                'sig3',
                'employeeStatuses',
            )
        );
    }

    private function authorizeReport(string $key): void
    {
        $codes = collect(config('report_keys', []))
            ->filter(fn($r) => $r['key'] === $key)
            ->keys();

        abort_unless(
            $codes->isNotEmpty() && Auth::user()
                ->accessibleSubModules('REP', main: false)
                ->whereIn('sub_modules.code', $codes)
                ->exists(),
            403,
            'You do not have access to this report.'
        );
    }

    public function assetSummary(Request $request)
    {
        $this->authorizeReport('asset-summary');

        $pDateRange = $request->date_range ?? 'this_month';
        $pFromDate = $request->from_date ?? '';
        $pToDate = $request->to_date ?? '';
        $pType = $request->reptype ?? 'summary';
        $pCategory = Category::find($request->category)->name ?? 'All Categories';
        $pLocation = Location::find($request->location)->name ?? 'All Locations';
        $empcode = Auth::user()->employee_code;
        $preparedBy = Employee::where('employee_code', $empcode)->first();
        $statuses = [
            1 => 'Available',
            2 => 'Active',
            3 => 'Assigned',
            4 => 'Maintenance',
            5 => 'Retired',
            6 => 'Lost',
            7 => 'Damaged',
        ];

        $pStatus = $statuses[$request->status] ?? 'All Statuses';

        $dateRangeLabels = [
            'this_month' => Carbon::now()->format('F Y'),
            'last_month' => Carbon::now()->subMonth()->format('F Y'),
            'this_quarter' => Carbon::now()->startOfQuarter()->format('F Y') . ' - ' . Carbon::now()->endOfQuarter()->format('F Y'),
            'this_year' => Carbon::now()->format('Y'),
            'custom' => 'custom',
        ];

        $query = Asset::with(['category', 'location', 'assigned_user']);

        if ($request->input('reptype') == 'summary') {
            switch ($pDateRange) {
                case 'this_month':
                    $query->whereMonth('purchase_date', Carbon::now()->month)
                        ->whereYear('purchase_date', Carbon::now()->year);
                    break;

                case 'last_month':
                    $query->whereMonth('purchase_date', Carbon::now()->subMonth()->month)
                        ->whereYear('purchase_date', Carbon::now()->subMonth()->year);
                    break;

                case 'this_quarter':
                    $query->whereBetween('purchase_date', [
                        Carbon::now()->startOfQuarter()->format('Y-m-d'),
                        Carbon::now()->endOfQuarter()->format('Y-m-d')
                    ]);
                    break;

                case 'this_year':
                    $query->whereYear('purchase_date', Carbon::now()->year);
                    break;

                case 'custom':
                    if ($pFromDate && $pToDate) {
                        $query->whereBetween('purchase_date', [$pFromDate, $pToDate]);
                    }
                    break;
            }
        } else {
            $latestIds = DB::table('employee_ids')
                ->select(
                    'employee_id',
                    DB::raw('MAX(expiry_date) as max_expiry_date')
                )
                ->where('id_type_id', 8)
                ->groupBy('employee_id');

            $queryDDO = DB::table('ddo_headers as a')
                ->join('ddo_details as b', 'a.id', '=', 'b.ddo_header_id')
                ->join('employees as c', 'b.employee_id', '=', 'c.id')
                ->leftJoinSub($latestIds, 'x', function ($join) {
                    $join->on('c.id', '=', 'x.employee_id');
                })
                ->leftJoin('employee_ids as d', function ($join) {
                    $join->on('c.id', '=', 'd.employee_id')
                        ->on('d.expiry_date', '=', 'x.max_expiry_date')
                        ->where('d.id_type_id', 8);
                })
                ->where('a.location_id', $request->location)
                ->select(
                    'c.last_name',
                    'c.first_name',
                    'c.middle_name',
                    'c.mobile',
                    'd.id_number',
                    'd.expiry_date'
                )
                ->groupBy(
                    'c.last_name',
                    'c.first_name',
                    'c.middle_name',
                    'c.mobile',
                    'd.id_number',
                    'd.expiry_date'
                );

            if ($queryDDO->exists()) {
                $employeeLists = $queryDDO
                    ->orderByRaw('TRIM(c.last_name)')
                    ->orderByRaw('TRIM(c.first_name)')
                    ->orderByRaw('TRIM(c.middle_name)')
                    ->get();
            } else {
                $employeeLists = Employee::from('employees as c')
                    ->leftJoinSub($latestIds, 'x', function ($join) {
                        $join->on('c.id', '=', 'x.employee_id');
                    })
                    ->leftJoin('employee_ids as d', function ($join) {
                        $join->on('c.id', '=', 'd.employee_id')
                            ->on('d.expiry_date', '=', 'x.max_expiry_date')
                            ->where('d.id_type_id', 8);
                    })
                    ->where('c.location_id', $request->location)
                    ->select(
                        'c.last_name',
                        'c.first_name',
                        'c.middle_name',
                        'c.mobile',
                        'd.id_number',
                        'd.expiry_date'
                    )
                    ->orderByRaw('TRIM(c.last_name)')
                    ->orderByRaw('TRIM(c.first_name)')
                    ->orderByRaw('TRIM(c.middle_name)')
                    ->get();
            }

            // Format the date in PHP (database-agnostic)
            $employeeLists = $employeeLists->map(function ($row) {
                $row->license_expiry = $row->expiry_date
                    ? Carbon::parse($row->expiry_date)->format('F j, Y')
                    : null;
                return $row;
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('location')) {
            $query->where('location_id', $request->location);
        }

        $sortField = $request->get('sort', 'name');
        $assets = $query->orderBy($sortField)->get();

        // Generate PDF or Excel
        // if ($request->format === 'excel') {
        //     return $this->exportAssetSummaryExcel($assets);
        // }
        $pDateRange = $dateRangeLabels[$pDateRange] ?? 'Custom Range';

        if ($request->input('reptype') == 'summary') {
            $pdf = PDF::loadView('reports.asset-summary', compact('assets', 'pCategory', 'pStatus', 'pLocation', 'sortField', 'pDateRange', 'dateRangeLabels', 'pFromDate', 'pToDate', 'preparedBy'))
                ->setPaper('letter', 'portrait');
            return $pdf->stream('asset-summary.pdf');
        } else {
            $pdf = PDF::loadView('reports.asset-inventory', compact('assets', 'employeeLists', 'pCategory', 'pStatus', 'pLocation', 'sortField', 'pDateRange', 'dateRangeLabels', 'pFromDate', 'pToDate', 'preparedBy'))
                ->setPaper('letter', 'portrait');
            return $pdf->stream('asset-inventory.pdf');
        }
    }

    public function odometerReport(Request $request)
    {
        $this->authorizeReport('odometer');

        $request->validate([
            'asset_id' => 'required|exists:assets,id',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        $asset = Asset::findOrFail($request->asset_id);
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = Odometer::with('employee:id,first_name,middle_name,last_name')
            ->where('asset_id', $asset->id);

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('date', [
                $request->from_date,
                $request->to_date
            ]);
        }

        $odometerReadings = $query->orderBy('date', 'desc')->get();

        $pdf = Pdf::loadView(
            'reports.odometer',
            compact(
                'asset',
                'odometerReadings',
                'fromDate',
                'toDate'
            )
        )
            ->setPaper('letter', 'portrait');

        return $pdf->stream('odometer-readings-' . $asset->asset_number . '.pdf');
    }

    public function employeeReport(Request $request)
    {
        $this->authorizeReport('employee');

        // dd($request->all());
        $reportType = $request->input('report_type', '1'); // Default to 1 if not provided
        //$reportFile = $reportType == '1' ? 'employee' : ($reportType == '2' ? 'employee-disposition' : 'employee-lesp-expiry');

        $reportFile = match ($reportType) {
            '1' => 'employee',
            '2' => 'employee-disposition',
            '3' => 'employee-lesp-expiry',
            '4' => 'employee-summary',
            '5' => 'employee-milestone',
            '6' => 'monthly-monitoring',
            default => abort(400, 'Invalid report type'),
        };

        $pDateRange = $request->date_range ?? 'this_month';
        $pFromDate = $request->from_date ?? '';
        $pToDate = $request->to_date ?? '';
        $pStatus = $reportType == '5'
            ? $request->input('milestone')
            : ($request->status ?? 1);
        $pLocation = $request->location ? Location::where('id', $request->location)->first() : null;
        $pLocationName = $pLocation ? $pLocation->name : 'All Locations';

        if ($reportType == '5') {
            $statusLabels = [
                1 => '5 Years',
                2 => '10 Years',
                3 => '15 Years',
                4 => '20 Years',
                5 => '25 Years',
                6 => '30 Years',
                7 => '35 Years',
                8 => '40 Years',
                9 => '45 Years',
                10 => '50 Years'
            ];
        } else {
            $statusLabels = [
                0 => 'Inactive',
                1 => 'Active',
                2 => 'On Leave',
                3 => 'Resigned',
                4 => 'Retired',
                5 => 'Terminated',
                6 => 'AWOL',
                7 => 'Deceased',
                8 => 'Dropped',
                9 => 'Labor',
                10 => 'Floating',
                11 => 'Rehired',
            ];
        }

        $dateRangeLabels = [
            'this_month' => Carbon::now()->format('F Y'),
            'last_month' => Carbon::now()->subMonth()->format('F Y'),
            'this_quarter' => Carbon::now()->startOfQuarter()->format('F Y') . ' - ' . Carbon::now()->endOfQuarter()->format('F Y'),
            'this_year' => Carbon::now()->format('Y'),
            'custom' => 'custom',
        ];

        if ($reportType == '5') {
            $statusLabel = $statusLabels[$pStatus] ?? 'All Milestones';
        } else {
            $statusLabel = $statusLabels[$pStatus] ?? 'All Statuses';
        }

        //dd($query->toSql());
        if ($reportType == '1') {
            //Default Report
            $query = Employee::query()->with('location');

            switch ($pDateRange) {
                case 'this_month':
                    $query->whereMonth('hire_date', Carbon::now()->month)
                        ->whereYear('hire_date', Carbon::now()->year);
                    break;

                case 'last_month':
                    $query->whereMonth('hire_date', Carbon::now()->subMonth()->month)
                        ->whereYear('hire_date', Carbon::now()->subMonth()->year);
                    break;

                case 'this_quarter':
                    $query->whereBetween('hire_date', [
                        Carbon::now()->startOfQuarter()->format('Y-m-d'),
                        Carbon::now()->endOfQuarter()->format('Y-m-d')
                    ]);
                    break;

                case 'this_year':
                    $query->whereYear('hire_date', Carbon::now()->year);
                    break;

                case 'custom':
                    if ($pFromDate && $pToDate) {
                        $query->whereBetween('hire_date', [$pFromDate, $pToDate]);
                    }
                    break;
            }

            if ($request->filled('location')) {
                $query->where('location_id', $request->location);
            }
            if ($pStatus != null && $pStatus != '') {
                $query->where('status', $pStatus);
            }

            $sortField = $request->get('sort', 'hire_date');
            $sortDirection = $request->get('direction', 'desc');

            $employees = $query->orderBy($sortField, $sortDirection)->get();
            // Generate PDF
            $pDateRange = $dateRangeLabels[$pDateRange] ?? 'Custom Range';

            $pdf = Pdf::loadView(
                'reports.' . $reportFile,
                compact(
                    'employees',
                    'pDateRange',
                    'pFromDate',
                    'pToDate',
                    'pLocationName',
                    'statusLabel',
                    'sortField',
                    'sortDirection'
                )
            )->setPaper('letter', $reportType == '2' ? 'landscape' : 'portrait');

        } elseif ($reportType == '2') {
            //Monthly Disposition Report
            $formatDate = fn($value) => $value ? Carbon::parse($value)->format('F j, Y') : null;

            // Resolve once and reuse everywhere
            $excludedLocationIds = mdr_exc_loc::pluck('location_id');

            $noOfClients = location::where('status', 1)
                ->whereNotIn('id', $excludedLocationIds)
                ->count();

            // LOWER(col) LIKE ? works the same on MSSQL, PostgreSQL and MySQL
            $noOfGuards = Employee::whereHas('employeePosition', function ($query) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%guard%']);
            })
                ->whereHas('employeeStatus', function ($query) {
                    $query->whereRaw('LOWER(name) = ?', ['active']);
                })
                ->get();

            $noOfSecurityOfficers = Employee::whereHas('employeePosition', function ($query) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%security officer%']);
            })
                ->whereHas('employeeStatus', function ($query) {
                    $query->whereRaw('LOWER(name) = ?', ['active']);
                })
                ->get();

            $noOfPrivateDetectives = Employee::whereHas('employeePosition', function ($query) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%private detective%']);
            })
                ->whereHas('employeeStatus', function ($query) {
                    $query->whereRaw('LOWER(name) = ?', ['active']);
                })
                ->get();

            $noOfSecurityConsultants = Employee::whereHas('employeePosition', function ($query) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%security consultant%']);
            })
                ->whereHas('employeeStatus', function ($query) {
                    $query->whereRaw('LOWER(name) = ?', ['active']);
                })
                ->count();

            $noOfSPAs = Employee::whereHas('employeePosition', function ($query) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%special protection agent%']);
            })
                ->whereHas('employeeStatus', function ($query) {
                    $query->whereRaw('LOWER(name) = ?', ['active']);
                })
                ->count();

            $noOfTrainingDirectors = Employee::whereHas('employeePosition', function ($query) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%training director%']);
            })
                ->whereHas('employeeStatus', function ($query) {
                    $query->whereRaw('LOWER(name) = ?', ['active']);
                })
                ->count();

            $noOfTrainingOfficers = Employee::whereHas('employeePosition', function ($query) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%training officer%']);
            })
                ->whereHas('employeeStatus', function ($query) {
                    $query->whereRaw('LOWER(name) = ?', ['active']);
                })
                ->count();

            $totalSecEmployees = Employee::whereHas('employeePosition', function ($query) {
                $query->where(function ($q) {
                    $q->whereRaw('LOWER(name) LIKE ?', ['%guard%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%security officer%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%private detective%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%security consultant%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%special protection agent%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%training director%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%training officer%']);
                });
            })
                ->whereHas('employeeStatus', function ($query) {
                    $query->whereRaw('LOWER(name) = ?', ['active']);
                })
                ->count();

            $noOfFirearms = Asset::with('location')
                ->whereIn('category_id', function ($query) {
                    $query->select('id')
                        ->from('categories')
                        ->where('asset_type', 1);
                })
                ->whereIn('status', [1, 2, 3, 8])
                ->get();

            // Firearms (category 1) with no employee assigned, tied to a location
            $locationAssets = Asset::whereIn('category_id', function ($query) {
                $query->select('id')
                    ->from('categories')
                    ->where('asset_type', 1);
            })
                ->whereNull('assigned_to')
                ->whereNotNull('location_id')
                ->whereNotIn('location_id', $excludedLocationIds)
                ->whereIn('status', [1, 2, 3, 8])
                ->when($request->filled('location'), fn($q) => $q->where('location_id', $request->location))
                ->get()
                ->groupBy('location_id');

            // ---------------------------------------------------------------------
            // Employees + firearms
            // The old GROUP BY (with MAX(ids.expiry_date) + TO_CHAR) only removed
            // duplicates, so DISTINCT does the same job on every database and the
            // date is formatted in PHP below.
            // ---------------------------------------------------------------------
            $query = DB::table('employees as e')
                ->join('locations as l', 'e.location_id', '=', 'l.id')
                ->whereNotIn('l.id', $excludedLocationIds)
                ->leftJoin('assets as a', function ($join) {
                    $join->on('a.assigned_to', '=', 'e.id')
                        ->whereIn('a.category_id', function ($query) {
                            $query->select('id')
                                ->from('categories')
                                ->where('asset_type', 1);
                        }); // firearms only
                })
                ->leftJoin('employee_ids as ids', function ($join) {
                    $join->on('e.id', '=', 'ids.employee_id')
                        ->where('ids.id_type_id', 8); // LESP ID
                })
                ->leftJoin('employee_ids as ids2', function ($join) {
                    $join->on('e.id', '=', 'ids2.employee_id')
                        ->where('ids2.id_type_id', 1); // SSS ID
                })
                ->where('e.status', 1)
                ->distinct()
                ->select(
                    'l.id as location_id',
                    'l.name as location_name',
                    'l.address as location_address',
                    'ids.id_number as license_no',
                    'ids.expiry_date as license_expiry',
                    'ids2.id_number as sss_no',
                    'e.id as employee_id',
                    'e.first_name',
                    'e.middle_name',
                    'e.last_name',
                    'e.gender',
                    'e.highest_education',
                    'e.position',
                    'e.sss_rate',
                    'a.manufacturer as asset_kind',
                    'a.model as asset_make',
                    'a.serial as asset_serial'
                );

            if ($request->filled('location')) {
                $query->where('e.location_id', $request->location);
            }

            $employees = $query
                ->get()
                ->map(function ($row) use ($formatDate) {
                    $row->id_expiration = $formatDate($row->license_expiry);
                    return $row;
                })
                ->groupBy('location_id')
                ->map(fn($locGroup) => $locGroup->groupBy('employee_id'));

            $sortField = $request->get('sort', 'hire_date');
            $sortDirection = $request->get('direction', 'desc');

            // ---------------------------------------------------------------------
            // Employee gains
            // ---------------------------------------------------------------------
            $queryGains = DB::table('employees as e')
                ->join('locations as l', 'e.location_id', '=', 'l.id')
                ->whereNotIn('l.id', $excludedLocationIds)
                ->leftJoinSub(
                    DB::table('employee_history')
                        ->select('employee_id', DB::raw('MAX(end_date) as max_end_date'))
                        ->groupBy('employee_id'),
                    'h_max',
                    'e.id',
                    '=',
                    'h_max.employee_id'
                )
                ->leftJoin('employee_history as h', function ($join) {
                    $join->on('e.id', '=', 'h.employee_id')
                        ->on('h.end_date', '=', 'h_max.max_end_date');
                })
                ->where('e.status', 1);

            // ---------------------------------------------------------------------
            // Employee losses
            // ---------------------------------------------------------------------
            $queryLosses = DB::table('employees as e')
                ->join('locations as l', 'e.location_id', '=', 'l.id')
                ->whereNotIn('l.id', $excludedLocationIds)
                ->whereIn('e.status', [3, 4, 5]) // resigned, retired, terminated
                ->whereNotNull('e.termination_date');

            // whereMonth / whereYear / whereBetween are translated by Laravel for each driver
            switch ($pDateRange) {
                case 'this_month':
                    $queryGains->whereMonth('e.hire_date', Carbon::now()->month)
                        ->whereYear('e.hire_date', Carbon::now()->year);

                    $queryLosses->whereMonth('e.termination_date', Carbon::now()->month)
                        ->whereYear('e.termination_date', Carbon::now()->year);
                    break;

                case 'last_month':
                    $queryGains->whereMonth('e.hire_date', Carbon::now()->subMonth()->month)
                        ->whereYear('e.hire_date', Carbon::now()->subMonth()->year);

                    $queryLosses->whereMonth('e.termination_date', Carbon::now()->subMonth()->month)
                        ->whereYear('e.termination_date', Carbon::now()->subMonth()->year);
                    break;

                case 'this_quarter':
                    $queryGains->whereBetween('e.hire_date', [
                        Carbon::now()->startOfQuarter()->format('Y-m-d'),
                        Carbon::now()->endOfQuarter()->format('Y-m-d'),
                    ]);

                    $queryLosses->whereBetween('e.termination_date', [
                        Carbon::now()->startOfQuarter()->format('Y-m-d'),
                        Carbon::now()->endOfQuarter()->format('Y-m-d'),
                    ]);
                    break;

                case 'this_year':
                    $queryGains->whereYear('e.hire_date', Carbon::now()->year);
                    $queryLosses->whereYear('e.termination_date', Carbon::now()->year);
                    break;

                case 'custom':
                    if ($pFromDate && $pToDate) {
                        $queryGains->whereBetween('e.hire_date', [$pFromDate, $pToDate]);
                        $queryLosses->whereBetween('e.termination_date', [$pFromDate, $pToDate]);
                    }
                    break;
            }

            // MAX() is portable; the date is formatted in PHP afterwards
            $queryGains = $queryGains->select(
                'l.name as location_name',
                DB::raw('MAX(h.end_date) as end_date'),
                'e.first_name',
                'e.middle_name',
                'e.last_name',
                'e.position',
                'e.hire_date',
                'h.company as previous_employer'
            );

            $queryLosses = $queryLosses->select(
                'l.name as location_name',
                DB::raw('MAX(e.termination_date) as end_date'),
                'e.first_name',
                'e.middle_name',
                'e.last_name',
                'e.position',
                'e.termination_date',
                'e.status'
            );

            $gains = $queryGains->groupBy(
                'l.name',
                'e.first_name',
                'e.middle_name',
                'e.last_name',
                'e.position',
                'e.hire_date',
                'h.company'
            )
                ->orderBy('e.last_name')
                ->orderBy('e.first_name')
                ->get()
                ->map(function ($row) use ($formatDate) {
                    $row->end_date = $formatDate($row->end_date);
                    return $row;
                });

            $losses = $queryLosses->groupBy(
                'l.name',
                'e.first_name',
                'e.middle_name',
                'e.last_name',
                'e.position',
                'e.termination_date',
                'e.status'
            )
                ->orderBy('e.last_name')
                ->orderBy('e.first_name')
                ->get()
                ->map(function ($row) use ($formatDate) {
                    $row->end_date = $formatDate($row->end_date);
                    return $row;
                });

            $dateRangeLabels = $dateRangeLabels[$pDateRange] ?? 'custom';

            $viewData = compact(
                'employees',
                'locationAssets',
                'pDateRange',
                'dateRangeLabels',
                'pFromDate',
                'pToDate',
                'pLocationName',
                'statusLabel',
                'sortField',
                'sortDirection',
                'gains',
                'losses',
                'noOfClients',
                'noOfGuards',
                'noOfSecurityOfficers',
                'noOfPrivateDetectives',
                'noOfSecurityConsultants',
                'noOfSPAs',
                'noOfTrainingDirectors',
                'noOfTrainingOfficers',
                'totalSecEmployees',
                'noOfFirearms'
            );

            // EXCEL
            if ($request->input('format') === 'excel') {
                return Excel::download(
                    new DispositionReportExport($viewData),
                    'monthly-disposition-report.xlsx'
                );
            }

            // PDF
            $pdf = Pdf::loadView('reports.' . $reportFile, $viewData)
                ->setPaper('letter', 'landscape')
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isPhpEnabled' => true,
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'chroot' => public_path(),
                ]);

        } elseif ($reportType == '3') {
            //Expiring LESP
            $query = employee::query()->with('location');

            switch ($pDateRange) {
                case 'this_month':
                    $query->whereHas('employeeIds', function ($q) {
                        $q->whereHas('idType', function ($idType) {
                            $idType->whereRaw('LOWER(name) = ?', ['lesp']);
                        })
                            ->whereMonth('expiry_date', Carbon::now()->month)
                            ->whereYear('expiry_date', Carbon::now()->year);
                    });
                    break;

                case 'last_month':
                    $query->whereHas('employeeIds', function ($q) {
                        $date = Carbon::now()->subMonth();

                        $q->whereHas('idType', function ($idType) {
                            $idType->whereRaw('LOWER(name) = ?', ['lesp']);
                        })
                            ->whereMonth('expiry_date', $date->month)
                            ->whereYear('expiry_date', $date->year);
                    });
                    break;

                case 'this_quarter':
                    $query->whereHas('employeeIds', function ($q) {
                        $q->whereHas('idType', function ($idType) {
                            $idType->whereRaw('LOWER(name) = ?', ['lesp']);
                        })
                            ->whereBetween('expiry_date', [
                                Carbon::now()->startOfQuarter()->toDateString(),
                                Carbon::now()->endOfQuarter()->toDateString()
                            ]);
                    });
                    break;

                case 'this_year':
                    $query->whereHas('employeeIds', function ($q) {
                        $q->whereHas('idType', function ($idType) {
                            $idType->whereRaw('LOWER(name) = ?', ['lesp']);
                        })
                            ->whereYear('expiry_date', Carbon::now()->year);
                    });
                    break;

                case 'custom':
                    if ($pFromDate && $pToDate) {
                        $query->whereHas('employeeIds', function ($q) use ($pFromDate, $pToDate) {
                            $q->whereHas('idType', function ($idType) {
                                $idType->whereRaw('LOWER(name) = ?', ['lesp']);
                            })
                                ->whereBetween('expiry_date', [$pFromDate, $pToDate]);
                        });
                    }
                    break;
            }

            if ($request->filled('location')) {
                $query->where('location_id', $request->location);
            }
            if ($pStatus != null && $pStatus != '') {
                $query->where('status', $pStatus);
            }

            $employees = $query->get()->sortBy('employeeIds.0.expiry_date');
            ;

            $dateRangeLabels = [
                'this_month' => Carbon::now()->format('F Y'),
                'last_month' => Carbon::now()->subMonth()->format('F Y'),
                'this_quarter' => Carbon::now()->startOfQuarter()->format('F Y') . ' - ' . Carbon::now()->endOfQuarter()->format('F Y'),
                'this_year' => Carbon::now()->format('Y'),
                'custom' => 'custom',
            ];

            $pDateRange = $dateRangeLabels[$pDateRange] ?? 'Custom Range';

            // Generate PDF
            $pdf = Pdf::loadView(
                'reports.' . $reportFile,
                compact(
                    'employees',
                    'pDateRange',
                    'pFromDate',
                    'pToDate',
                    'pLocationName',
                    'statusLabel',
                    'pDateRange',
                )
            )->setPaper('letter', 'portrait')
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isPhpEnabled' => true,
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'chroot' => public_path(),
                ]);

        } elseif ($reportType == '4') {
            //Summary Report           
            // Base query: hire date range + location + status (blank status = all statuses)
            $base = Employee::query();

            switch ($pDateRange) {
                case 'this_month':
                    $base->whereMonth('hire_date', Carbon::now()->month)
                        ->whereYear('hire_date', Carbon::now()->year);
                    break;
                case 'last_month':
                    $base->whereMonth('hire_date', Carbon::now()->subMonth()->month)
                        ->whereYear('hire_date', Carbon::now()->subMonth()->year);
                    break;
                case 'this_quarter':
                    $base->whereBetween('hire_date', [
                        Carbon::now()->startOfQuarter()->format('Y-m-d'),
                        Carbon::now()->endOfQuarter()->format('Y-m-d'),
                    ]);
                    break;
                case 'this_year':
                    $base->whereYear('hire_date', Carbon::now()->year);
                    break;
                case 'custom':
                    if ($pFromDate && $pToDate) {
                        $base->whereBetween('hire_date', [$pFromDate, $pToDate]);
                    }
                    break;
            }

            if ($request->filled('location')) {
                $base->where('location_id', $request->location);
            }
            if ($request->filled('status')) {
                $base->where('status', $request->status);
            }

            // 1) Count per status
            $statusCounts = (clone $base)
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->orderBy('status')
                ->pluck('total', 'status');

            $grandTotal = $statusCounts->sum();

            // 2) Location x Status matrix
            $locationNames = Location::pluck('name', 'id');

            $rows = (clone $base)
                ->select('location_id', 'status', DB::raw('COUNT(*) as total'))
                ->groupBy('location_id', 'status')
                ->get();

            $statusColumns = $statusCounts->keys()->sort()->values();

            $matrix = $rows
                ->groupBy(fn($r) => $locationNames[$r->location_id] ?? 'No Location')
                ->map(fn($g) => $g->pluck('total', 'status'))
                ->sortKeys();

            $columnTotals = $statusColumns->mapWithKeys(
                fn($s) => [$s => $matrix->sum(fn($m) => $m[$s] ?? 0)]
            );

            $pDateRange = $dateRangeLabels[$pDateRange] ?? 'Custom Range';

            $pdf = Pdf::loadView(
                'reports.' . $reportFile,
                compact(
                    'pDateRange',
                    'pFromDate',
                    'pToDate',
                    'pLocationName',
                    'statusLabel',
                    'statusLabels',
                    'statusCounts',
                    'grandTotal',
                    'statusColumns',
                    'matrix',
                    'columnTotals'
                )
            )->setPaper('letter', $statusColumns->count() > 5 ? 'landscape' : 'portrait')
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isPhpEnabled' => true,
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'chroot' => public_path(),
                ]);

        } elseif ($reportType == '5') {
            //Employee Years of Service Report
            $today = Carbon::today();

            // Active employees with at least 5 years of service
            $query = Employee::query()
                ->with('location')
                ->whereHas('employeeStatus', function ($query) {
                    $query->whereRaw('LOWER(name) = ?', ['active']);
                })
                ->whereNotNull('hire_date')
                ->whereDate('hire_date', '<=', $today->copy()->subYearsNoOverflow(5));

            // Specific milestone: N years or more, but less than N+5 (50 Years = open-ended)
            if ($request->filled('milestone')) {
                $years = (int) $request->milestone * 5;

                $query->whereDate('hire_date', '<=', $today->copy()->subYearsNoOverflow($years));

                if ($years < 50) {
                    $query->whereDate('hire_date', '>', $today->copy()->subYearsNoOverflow($years + 5));
                }
            }

            if ($request->filled('location')) {
                $query->where('location_id', $request->location);
            }

            $employees = $query->orderBy('hire_date')->get()
                ->each(function ($emp) use ($today) {
                    $yrs = Carbon::parse($emp->hire_date)->diffInYears($today, true);
                    $emp->years_of_service = (int) floor($yrs);
                    $emp->milestone = min(intdiv($emp->years_of_service, 5) * 5, 50);
                });

            $employees = $employees->sortBy([
                ['milestone', 'desc'],
                [fn($e) => mb_strtolower($e->last_name), 'asc'],
                [fn($e) => mb_strtolower($e->first_name), 'asc'],
            ])->values();

            // [5 => [...], 10 => [...], ...]
            $groups = $employees->groupBy('milestone')->sortKeysDesc();

            $pdf = Pdf::loadView(
                'reports.' . $reportFile,
                compact(
                    'employees',
                    'groups',
                    'pFromDate',
                    'pToDate',
                    'pLocationName',
                    'statusLabel'
                )
            )->setPaper('letter', 'portrait')
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isPhpEnabled' => true,
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'chroot' => public_path(),
                ]);

        } elseif ($reportType == '6') {
            //Monthly Monitoring Report
            $viewData = $this->monthlyMonitoringData($request, $pDateRange, $pFromDate, $pToDate);

            if ($request->input('format') === 'excel') {
                return Excel::download(
                    new MonthlyMonitoringExport($viewData),
                    'monthly-monitoring-report.xlsx'
                );
            }

            $pdf = Pdf::loadView('reports.' . $reportFile, $viewData + ['isExcel' => false])
                ->setPaper('legal', 'landscape')
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isHtml5ParserEnabled' => true,
                    'chroot' => public_path(),
                ]);

        } else {
            abort(400, 'Invalid report type');
        }

        return $pdf->stream('employee-report.pdf');
    }

    private function monthlyMonitoringData(Request $request, string $dateRange, ?string $from, ?string $to): array
    {
        $now = Carbon::now();

        [$start, $end] = match ($dateRange) {
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'this_quarter' => [$now->copy()->startOfQuarter(), $now->copy()->endOfQuarter()],
            'this_year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'custom' => [
                $from ? Carbon::parse($from) : $now->copy()->startOfMonth(),
                $to ? Carbon::parse($to)->endOfDay() : $now->copy()->endOfMonth(),
            ],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };

        // Active employees only, hired on or before the end of the period
        $sortField = $request->input('sort') === 'hire_date' ? 'hire_date' : 'last_name';
        $direction = $request->input('direction') === 'desc' ? 'desc' : 'asc';

        $employees = Employee::with(['employeeIds.idType', 'credentials', 'employeePosition', 'location'])
            ->whereHas('employeeStatus', fn($q) => $q->whereRaw('LOWER(name) = ?', ['active']))
            ->where(fn($q) => $q->whereNull('hire_date')->orWhereDate('hire_date', '<=', $end))
            ->when($request->filled('location'), fn($q) => $q->where('location_id', $request->location))
            ->orderBy($sortField, $direction)
            ->orderBy('first_name')
            ->get();

        $employees->each(fn($e) => $e->monitoring = $this->monitoringIds($e, $end));

        $employeeIds = $employees->pluck('id');
        $locationOfEmployee = $employees->pluck('location_id', 'id');

        // Firearms and equipment: held by a listed employee, or unassigned at a location
        $assets = Asset::with(['category', 'licenses'])
            ->whereIn('status', [1, 2, 3, 8])
            ->where(function ($q) use ($request, $employeeIds) {
                $q->whereIn('assigned_to', $employeeIds)
                    ->orWhere(function ($u) use ($request) {
                        $u->whereNull('assigned_to')
                            ->whereNotNull('location_id')
                            ->when($request->filled('location'), fn($x) => $x->where('location_id', $request->location));
                    });
            })
            ->orderBy('name')
            ->orderBy('serial')
            ->get();

        $assetLocation = fn($a) => $locationOfEmployee[$a->assigned_to] ?? $a->location_id ?? 0;

        // Location of each listed firearm, keyed by asset id
        $firearmLocations = $assets
            ->filter(fn($a) => (int) ($a->category->asset_type ?? 0) === 1)
            ->mapWithKeys(fn($a) => [$a->id => $assetLocation($a)]);

        $assets = $assets->groupBy($assetLocation);

        // Ammo still on hand (unused and not returned), issued up to the end of the period
        $ammo = issuance_detail::with(['supply', 'uom', 'issuanceHeader'])
            ->whereHas('supply.category', fn($q) => $q->whereRaw('LOWER(supplies_code) = ?', ['ammo']))
            ->whereHas('issuanceHeader', fn($q) => $q->where('status', 1)->whereDate('issuance_date', '<=', $end))
            ->where('unused_qty', '>', 0)
            ->where(function ($q) use ($request, $employeeIds, $firearmLocations) {
                // Linked to a listed firearm, or an older line with no firearm recorded
                $q->whereIn('asset_id', $firearmLocations->keys())
                    ->orWhere(function ($old) use ($request, $employeeIds) {
                    $old->whereNull('asset_id')
                        ->whereHas('issuanceHeader', function ($h) use ($request, $employeeIds) {
                            $h->where(function ($w) use ($request, $employeeIds) {
                                $w->whereIn('issued_to', $employeeIds)
                                    ->orWhere(function ($u) use ($request) {
                                        $u->whereNull('issued_to')
                                            ->when($request->filled('location'), fn($x) => $x->where('location_id', $request->location));
                                    });
                            });
                        });
                });
            })
            ->get()
            ->groupBy(fn($d) => $firearmLocations[$d->asset_id]
                ?? $locationOfEmployee[$d->issuanceHeader->issued_to]
                ?? $d->issuanceHeader->location_id ?? 0);

        $locationIds = $employees->pluck('location_id')->map(fn($id) => $id ?? 0)
            ->merge($assets->keys())
            ->merge($ammo->keys())
            ->unique();

        $locations = Location::whereIn('id', $locationIds)->get()->keyBy('id');

        $detachments = $locationIds
            ->map(function ($locationId) use ($locations, $employees, $assets, $ammo) {
                $staff = $employees->filter(fn($e) => (int) $e->location_id === (int) $locationId);
                $position = fn($e) => strtolower($e->employeePosition->name ?? '');

                $officers = $staff->filter(fn($e) => str_contains($position($e), 'security officer'));
                $guards = $staff->diff($officers)->filter(fn($e) => str_contains($position($e), 'guard'));
                $female = $guards->filter(fn($e) => (string) $e->gender === '2');

                $sections = [
                    'SECURITY OFFICERS' => $officers,
                    'SECURITY GUARD' => $guards->diff($female),
                    'FEMALE GUARDS' => $female,
                    'OTHER PERSONNEL' => $staff->diff($officers)->diff($guards),
                ];

                [$firearms, $equipment] = ($assets[$locationId] ?? collect())
                    ->partition(fn($a) => (int) ($a->category->asset_type ?? 0) === 1);

                [$linked, $unlinked] = ($ammo[$locationId] ?? collect())
                    ->partition(fn($d) => $d->asset_id !== null);

                $linked = $linked->groupBy('asset_id');

                // Older lines have no firearm, so match those on the person holding one
                $pending = $unlinked->groupBy(fn($d) => $d->issuanceHeader->issued_to ?? 0);

                $describe = fn($details) => $details
                    ->groupBy('supply_id')
                    ->map(fn($g) => trim(($g->sum('unused_qty') + 0) . ' ' . ($g->first()->uom->name ?? '') . ' ' . ($g->first()->supply->name ?? '')))
                    ->implode(', ');

                $firearmRows = $firearms->values()->map(function ($asset) use ($linked, &$pending, $describe) {
                    $license = $asset->licenses->sortByDesc('expiration_date')->first();
                    $holder = $asset->assigned_to;
                    $details = collect($linked->get($asset->id));

                    if ($holder && $pending->has($holder)) {
                        $details = $details->concat($pending->pull($holder));
                    }

                    return [
                        'name' => trim($asset->name . ' ' . $asset->caliber),
                        'serial' => $asset->serial,
                        'license_no' => $license->license_number ?? $license->license_no ?? '',
                        'ammo' => $describe($details),
                        'expiry' => $license?->expiration_date,
                    ];
                });

                $location = $locations[$locationId] ?? null;

                return [
                    'name' => $location->name ?? 'No Location',
                    'sections' => array_filter($sections, fn($s) => $s->isNotEmpty()),
                    'firearms' => $firearmRows,
                    'otherAmmo' => $describe($pending->flatten(1)),
                    'equipment' => $equipment->values(),
                    'preparedBy' => $staff->first(fn($e) => str_contains($position($e), 'commander')),
                ];
            })
            ->sortBy('name')
            ->values();

        return [
            'detachments' => $detachments,
            'periodStart' => $start,
            'periodEnd' => $end,
            'sig1' => $this->resolveSignatureEmployee($request->sig1),
            'sig2' => $this->resolveSignatureEmployee($request->sig2),
        ];
    }

    /**
     * Map an employee's ID and credential records to report columns, using the latest expiry per ID type.
     */
    private function monitoringIds(Employee $employee, Carbon $end): array
    {
        $byType = $employee->employeeIds
            ->sortByDesc('expiry_date')
            ->groupBy(function ($id) {
                $name = preg_replace('/[^a-z]/', '', strtolower($id->idType->name ?? ''));

                return preg_replace('/(number|no|id|license|clearance|certificate)+$/', '', $name);
            })
            ->map->first();

        $find = fn(string ...$names) => collect($names)->map(fn($n) => $byType->get($n))->filter()->first();

        $lesp = $find('lesp');

        return [
            'lesp_no' => $lesp->id_number ?? '',
            'lesp_expiry' => $lesp->expiry_date ?? null,
            'sss' => $find('sss')->id_number ?? '',
            'pagibig' => $find('pagibig', 'hdmf')->id_number ?? '',
            'tin' => $find('tin')->id_number ?? '',
            'philhealth' => $find('philhealth', 'phic')->id_number ?? '',
        ] + $this->monitoringCredentials($employee, $end);
    }

    /**
     * MED, NP, PNP, DT, Brgy and RLM, matched on the credential name.
     */
    private function monitoringCredentials(Employee $employee, Carbon $end): array
    {
        $patterns = [
            'med' => '/\bmed(ical)?\b/i',
            'np' => '/\bnp\b|neuro|psych/i',
            'pnp' => '/\bpnp\b|\bpolice\b/i',
            'dt' => '/\bdt\b|drug/i',
            'brgy' => '/\bbrgy\b|barangay/i',
            'rlm' => '/\brlm\b/i',
        ];

        $matches = fn(string $key) => $employee->credentials
            ->filter(fn($c) => preg_match($patterns[$key], $c->name ?? ''));

        // "Yes" when at least one matching record is still valid at the end of the period
        $valid = fn(string $key) => $matches($key)->contains(
            fn($c) => !$c->expiry_date || $c->expiry_date->gte($end->copy()->startOfDay())
        ) ? 'Yes' : '';

        return [
            'med' => $valid('med'),
            'np' => $valid('np'),
            'pnp' => $valid('pnp'),
            'dt' => $valid('dt'),
            'brgy' => $valid('brgy'),
            'rlm_expiry' => $matches('rlm')->max('expiry_date'),
        ];
    }

    public function dutyDetailOrderReport(Request $request)
    {
        $this->authorizeReport('duty-detail-order');
        $request->validate([
            'location' => 'required|exists:locations,id',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'sig1' => 'nullable|exists:employees,id',
            'sig2' => 'nullable|exists:employees,id',
        ]);

        $pLocation = Location::find($request->location)->name ?? 'All Locations';
        $pFromDate = $request->from_date ?? '';
        $pToDate = $request->to_date ?? '';
        $sig1 = $this->resolveSignatureEmployee($request->sig1);
        $sig2 = $this->resolveSignatureEmployee($request->sig2);

        $withDDOSetup = ddo_header::where('location_id', $request->location)
            ->exists();

        if ($withDDOSetup) {
            // DB::statement("SET SESSION group_concat_max_len = 1000000");

            $query = DB::table('ddo_headers as a')
                ->join('ddo_details as b', 'a.id', '=', 'b.ddo_header_id')
                ->join('employees as c', 'b.employee_id', '=', 'c.id')
                ->leftJoin('locations as l', 'a.location_id', '=', 'l.id')

                ->leftJoin('assets as d', function ($join) {
                    $join->on('d.assigned_to', '=', 'c.id')
                        ->whereIn('d.category_id', function ($query) {
                            $query->select('id')
                                ->from('categories')
                                ->where('asset_type', 1); //Firearms
                        });
                })

                ->leftJoin('asset_licenses as e', 'e.asset_id', '=', 'd.id')

                ->where('c.status', 1)
                ->where('a.location_id', $request->location)

                ->select(
                    'c.id as employee_id',
                    'c.last_name',
                    'c.first_name',
                    'c.middle_name',
                    'c.position',

                    'l.name as location_name',
                    'l.address as location_address',

                    'd.id as asset_id',
                    'd.subcategory',
                    'd.caliber',
                    'd.manufacturer',
                    'd.model',
                    'd.name as asset_name',
                    'd.serial',

                    DB::raw('MAX(e.expiration_date) as expiration_date')
                )

                ->groupBy(
                    'c.id',
                    'c.last_name',
                    'c.first_name',
                    'c.middle_name',
                    'c.position',
                    'l.name',
                    'l.address',
                    'd.id',
                    'd.subcategory',
                    'd.caliber',
                    'd.model',
                    'd.manufacturer',
                    'd.name',
                    'd.serial'
                );
        } else {
            $query = DB::table('employees as c')
                ->join('locations as l', 'c.location_id', '=', 'l.id')
                ->leftJoin('assets as d', function ($join) {
                    $join->on('d.assigned_to', '=', 'c.id')
                        ->whereIn('d.category_id', function ($query) {
                            $query->select('id')
                                ->from('categories')
                                ->where('asset_type', 1); // firearm filter HERE
                        });
                })
                ->leftJoin('asset_licenses as e', 'e.asset_id', '=', 'd.id')
                ->where('c.status', 1)
                ->where('c.location_id', $request->location)

                ->select(
                    'c.id as employee_id',
                    'c.last_name',
                    'c.first_name',
                    'c.middle_name',
                    'c.position',
                    'l.name as location_name',
                    'l.address as location_address',
                    'd.id as asset_id',
                    'd.subcategory',
                    'd.manufacturer',
                    'd.caliber',
                    'd.model',
                    'd.name as asset_name',
                    'd.serial',

                    DB::raw('MAX(e.expiration_date) as expiration_date')
                )
                ->groupBy(
                    'c.id',
                    'c.last_name',
                    'c.first_name',
                    'c.middle_name',
                    'c.position',
                    'l.name',
                    'l.address',
                    'd.id',
                    'd.subcategory',
                    'd.caliber',
                    'd.model',
                    'd.manufacturer',
                    'd.name',
                    'd.serial'
                );
        }

        $unionQuery = DB::table('assets as d')
            ->join('locations as l', 'd.location_id', '=', 'l.id')
            ->leftJoin('asset_licenses as e', 'e.asset_id', '=', 'd.id')

            ->whereIn('d.category_id', function ($query) {
                $query->select('id')
                    ->from('categories')
                    ->where('asset_type', 1); // firearms only, same as the main query
            })
            ->where('d.location_id', $request->location)
            ->whereNull('d.assigned_to')                   // unassigned assets only

            ->select(
                DB::raw('CAST(0 AS INTEGER) as employee_id'),
                DB::raw("CAST('' AS VARCHAR(255)) as last_name"),
                DB::raw("CAST('' AS VARCHAR(255)) as first_name"),
                DB::raw("CAST('' AS VARCHAR(255)) as middle_name"),
                DB::raw("CAST('' AS VARCHAR(255)) as position"),

                'l.name as location_name',
                'l.address as location_address',

                'd.id as asset_id',
                'd.subcategory',
                'd.caliber',
                'd.manufacturer',
                'd.model',
                'd.name as asset_name',
                'd.serial',

                DB::raw('MAX(e.expiration_date) as expiration_date')
            )

            ->groupBy(
                'l.name',
                'l.address',
                'd.id',
                'd.subcategory',
                'd.caliber',
                'd.model',
                'd.manufacturer',
                'd.name',
                'd.serial'
            );

        // APPLY UNION
        $query = $query
            ->union($unionQuery)
            ->get();

        $employees = $query
            ->groupBy('location_name')
            ->map(function ($locGroup) {
                return $locGroup
                    ->sortBy([
                        ['last_name', 'asc'],
                        ['first_name', 'asc'],
                        ['asset_name', 'asc'],
                    ])
                    ->groupBy('employee_id');
            });

        // dd($employees);

        if ($request->draft) {
            $ddoFormatted = 'DRAFT - ' . Carbon::parse($request->from_date)->format('F Y');
        } else {
            //old number series logic
            // $ddoseq = numseq::where('name', 'ddo')
            //     ->where('month', Carbon::parse($request->from_date)->month)
            //     ->where('year', Carbon::parse($request->from_date)->year)
            //     ->first();

            // if ($ddoseq) {
            //     $ddoseq->current_number += 1;
            //     $ddoseq->save();
            // } else {
            //     $ddoseq = numseq::create([
            //         'name' => 'ddo',
            //         'month' => Carbon::parse($request->from_date)->month,
            //         'year' => Carbon::parse($request->from_date)->year,
            //         'current_number' => 1,
            //         'number_length' => 5,
            //         'created_by' => Auth::user()->id,
            //         'created_at' => now(),
            //     ]);
            // }

            // $monthYear = Carbon::parse($request->from_date)->format('F Y'); // April 2026
            // $sequence = str_pad($ddoseq->current_number, 3, '0', STR_PAD_LEFT); // 004

            // $ddoFormatted = $monthYear . '-' . $sequence;
            $ddoFormatted = $this->nextControlNumber('DDO');
        }

        $reportFile = $this->getReportFileName('DDO');
        $formSeries = $this->getFormSeries('DDO');
        $pdf = Pdf::loadView(
            'reports.' . $reportFile,
            compact(
                'employees',
                'pFromDate',
                'pToDate',
                'pLocation',
                'ddoFormatted',
                'formSeries',
                'sig1',
                'sig2',
            )
        )->setPaper('letter', 'portrait');

        return $pdf->stream($reportFile . '.pdf');
    }


    public function suppliesReport(Request $request)
    {
        // dd($request->all());
        $this->authorizeReport('supplies');
        $pCategory = SuppliesCategory::find($request->category)->name ?? 'All Categories';
        $pSupplier = Supplier::find($request->supplier)->name ?? 'All Suppliers';

        $statuses = [
            0 => 'Inactive',
            1 => 'Active',
        ];

        $balanceLabel = [
            'balance' => 'With Balance',
            'zero_balance' => 'Zero Balance',
            'reorder' => 'At or Below Reorder Level',
        ];

        $pBalance = $balanceLabel[$request->balance] ?? '';
        $pStatus = $statuses[$request->status] ?? 'All Statuses';



        $query = Supplies::with(['category', 'uom', 'supplier']);

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('supplier')) {
            $query->where('supplier_id', $request->supplier);
        }

        if ($request->filled('balance')) {
            if ($request->balance == 'balance') {
                $query->where('available_stock', '>', 0);
            } elseif ($request->balance == 'zero_balance') {
                $query->where('available_stock', '=', 0);
            } elseif ($request->balance == 'reorder') {
                $query->whereColumn('available_stock', '<=', 'reorder_quantity');
            }
        }

        $sortField = $request->get('sort', 'name');
        $supplies = $query->orderBy($sortField)->get();

        // Generate PDF or Excel
        // if ($request->format === 'excel') {
        //     return $this->exportAssetSummaryExcel($assets);
        // }

        $pdf = PDF::loadView(
            'reports.supplies-summary',
            compact('supplies', 'pCategory', 'pStatus', 'pSupplier', 'sortField', 'pBalance')
        )
            ->setPaper('letter', 'landscape');
        return $pdf->stream('supplies-summary.pdf');
    }

    public function suppliesReceivingReport(Request $request)
    {
        //dd($request->all());
        $this->authorizeReport('supplies-receiving');
        $pDateRange = $request->date_range ?? 'this_month';
        $pFromDate = $request->from_date ?? '';
        $pToDate = $request->to_date ?? '';
        $pType = $request->reptype ?? 'summary';
        $pSupplier = Supplier::find($request->supplier)->name ?? 'All Suppliers';
        $pEmployee = Employee::find($request->employee)->last_name ?? 'All Employees';

        $dateRangeLabels = [
            'this_month' => Carbon::now()->format('F Y'),
            'last_month' => Carbon::now()->subMonth()->format('F Y'),
            'this_quarter' => Carbon::now()->startOfQuarter()->format('F Y') . ' - ' . Carbon::now()->endOfQuarter()->format('F Y'),
            'this_year' => Carbon::now()->format('Y'),
            'custom' => 'custom',
        ];

        $orientation = $pType == 'summary' ? 'portrait' : 'landscape';

        $query = receiving_header::query()->with('details.product', 'supplier', 'receiver', 'details.uom');

        switch ($pDateRange) {
            case 'this_month':
                $query->whereMonth('received_date', Carbon::now()->month)
                    ->whereYear('received_date', Carbon::now()->year);
                break;

            case 'last_month':
                $query->whereMonth('received_date', Carbon::now()->subMonth()->month)
                    ->whereYear('received_date', Carbon::now()->subMonth()->year);
                break;

            case 'this_quarter':
                $query->whereBetween('received_date', [
                    Carbon::now()->startOfQuarter()->format('Y-m-d'),
                    Carbon::now()->endOfQuarter()->format('Y-m-d')
                ]);
                break;

            case 'this_year':
                $query->whereYear('received_date', Carbon::now()->year);
                break;

            case 'custom':
                if ($pFromDate && $pToDate) {
                    $query->whereBetween('received_date', [$pFromDate, $pToDate]);
                }
                break;
        }

        if ($request->filled('supplier')) {
            $query->where('supplier_id', $request->supplier);
        }

        if ($request->filled('employee')) {
            $query->where('received_by', $request->employee);
        }

        $query->where('status', 1);

        $receiving = $query->orderBy('received_date', 'desc')->get();
        // Generate PDF
        $pDateRange = $dateRangeLabels[$pDateRange] ?? 'Custom Range';

        $pdf = Pdf::loadView(
            'reports.supplies-receiving-' . strtolower($pType),
            compact(
                'receiving',
                'pDateRange',
                'pFromDate',
                'pToDate',
                'pSupplier',
                'pEmployee',
                'pType'
            )
        )->setPaper('letter', $orientation);

        return $pdf->stream('supplies-receiving-report.pdf');
    }

    public function suppliesIssuanceReport(Request $request)
    {
        $this->authorizeReport('supplies-issuance');
        // dd($request->all());
        $pDateRange = $request->date_range ?? 'this_month';
        $pFromDate = $request->from_date ?? '';
        $pToDate = $request->to_date ?? '';
        $pType = $request->reptype ?? 'summary';
        $pSupplier = Supplier::find($request->supplier)->name ?? 'All Suppliers';
        $pLocation = Location::find($request->location)->name ?? 'All Locations';
        $pEmployee = Employee::find($request->employee)->last_name ?? 'All Employees';

        $dateRangeLabels = [
            'this_month' => Carbon::now()->format('F Y'),
            'last_month' => Carbon::now()->subMonth()->format('F Y'),
            'this_quarter' => Carbon::now()->startOfQuarter()->format('F Y') . ' - ' . Carbon::now()->endOfQuarter()->format('F Y'),
            'this_year' => Carbon::now()->format('Y'),
            'custom' => 'custom',
        ];

        $orientation = $pType == 'summary' ? 'portrait' : 'landscape';

        $query = issuance_header::query()->with('details.supply', 'location', 'issuedTo', 'details.uom');

        switch ($pDateRange) {
            case 'this_month':
                $query->whereMonth('issuance_date', Carbon::now()->month)
                    ->whereYear('issuance_date', Carbon::now()->year);
                break;

            case 'last_month':
                $query->whereMonth('issuance_date', Carbon::now()->subMonth()->month)
                    ->whereYear('issuance_date', Carbon::now()->subMonth()->year);
                break;

            case 'this_quarter':
                $query->whereBetween('issuance_date', [
                    Carbon::now()->startOfQuarter()->format('Y-m-d'),
                    Carbon::now()->endOfQuarter()->format('Y-m-d')
                ]);
                break;

            case 'this_year':
                $query->whereYear('issuance_date', Carbon::now()->year);
                break;

            case 'custom':
                if ($pFromDate && $pToDate) {
                    $query->whereBetween('issuance_date', [$pFromDate, $pToDate]);
                }
                break;
        }

        if ($request->filled('location')) {
            $query->where('location_id', $request->location);
        }

        if ($request->filled('employee')) {
            $query->where('issued_to', $request->employee);
        }

        $query->where('status', 1);

        $issued = $query->orderBy('issuance_date', 'desc')->get();
        // Generate PDF
        $pDateRange = $dateRangeLabels[$pDateRange] ?? 'Custom Range';

        $pdf = Pdf::loadView(
            'reports.supplies-issuance-' . strtolower($pType),
            compact(
                'issued',
                'pDateRange',
                'pFromDate',
                'pToDate',
                'pLocation',
                'pEmployee',
                'pType'
            )
        )->setPaper('letter', $orientation);

        return $pdf->stream('supplies-issuance-report.pdf');
    }

    public function budgetRequestReport(Request $request)
    {
        // dd($request->all());
        $this->authorizeReport('budget-request');
        $pDateRange = $request->date_range ?? 'this_month';
        $pFromDate = $request->from_date ?? '';
        $pToDate = $request->to_date ?? '';
        $pType = $request->reptype ?? 'summary';
        $pStatus = $request->status !== null ? (int) $request->status : null;
        $pLocation = $request->location ? Location::find($request->location)->name ?? 'All Locations' : 'All Locations';
        $pEmployee = $request->employee ? Employee::find($request->employee)?->last_name . ', ' . Employee::find($request->employee)?->first_name . ' ' . Employee::find($request->employee)?->middle_name ?? 'All Employees' : 'All Employees';

        $dateRangeLabels = [
            'this_month' => Carbon::now()->format('F Y'),
            'last_month' => Carbon::now()->subMonth()->format('F Y'),
            'this_quarter' => Carbon::now()->startOfQuarter()->format('F Y') . ' - ' . Carbon::now()->endOfQuarter()->format('F Y'),
            'this_year' => Carbon::now()->format('Y'),
            'custom' => 'custom',
        ];

        // $orientation = $pType == 'summary' ? 'portrait' : 'landscape';
        $orientation = 'portrait';
        $query = budget_header::query()
            ->with([
                'budgetDetails',
                'location',
                'requester',
                'latestApproval'
            ]);

        switch ($pDateRange) {
            case 'this_month':
                $query->whereMonth('requested_at', Carbon::now()->month)
                    ->whereYear('requested_at', Carbon::now()->year);
                break;

            case 'last_month':
                $query->whereMonth('requested_at', Carbon::now()->subMonth()->month)
                    ->whereYear('requested_at', Carbon::now()->subMonth()->year);
                break;

            case 'this_quarter':
                $query->whereBetween('requested_at', [
                    Carbon::now()->startOfQuarter()->format('Y-m-d'),
                    Carbon::now()->endOfQuarter()->format('Y-m-d')
                ]);
                break;

            case 'this_year':
                $query->whereYear('requested_at', Carbon::now()->year);
                break;

            case 'custom':
                if ($pFromDate && $pToDate) {
                    $query->whereBetween('requested_at', [$pFromDate, $pToDate]);
                }
                break;
        }

        if ($request->filled('location')) {
            $query->where('location_id', $request->location);
        }

        if ($request->filled('employee')) {
            $empCode = Employee::find($request->employee)->employee_code ?? null;
            $user = User::where('employee_code', $empCode)->first();
            $query->where('requested_by', $user->id);
        }

        if ($pStatus !== null) {

            // Pending / Submitted / Voided
            if (in_array($pStatus, [0, 1, 4])) {
                $query->where('status', $pStatus);
            }

            // Approved
            elseif ($pStatus == 2) {
                $query->whereHas('latestApproval', function ($q) {
                    $q->where('approved', 1);
                });
            }

            // Disapproved
            elseif ($pStatus == 3) {
                $query->whereHas('latestApproval', function ($q) {
                    $q->where('approved', 0);
                });
            }
        }

        $status = [
            0 => 'Pending',
            1 => 'Submitted',
            2 => 'Approved',
            3 => 'Rejected',
            4 => 'Voided',
        ];

        $pStatus = $status[$request->status] ?? 'All Statuses';
        $requests = $query->orderBy('requested_at')->get();
        // Generate PDF
        $pDateRange = $dateRangeLabels[$pDateRange] ?? 'Custom Range';
        $pdf = Pdf::loadView(
            'reports.budget-request-' . strtolower($pType),
            compact(
                'requests',
                'pDateRange',
                'pFromDate',
                'pToDate',
                'pLocation',
                'pEmployee',
                'pType',
                'pStatus'
            )
        )->setPaper('letter', $orientation);
        return $pdf->stream('budget-request-report.pdf');
    }

    public function maintenanceReport(Request $request)
    {
        // Validate request
        // dd($request->all());
        $this->authorizeReport('maintenance');
        $rules = [
            'date_range' => 'required|in:this_month,last_month,this_quarter,this_year,custom',
            'type' => 'nullable|in:0,1,2,3,4',
            'include_costs' => 'nullable|boolean',
            'include_technicians' => 'nullable|boolean',
        ];

        if ($request->date_range === 'custom') {
            $rules['from_date'] = 'required|date';
            $rules['to_date'] = 'required|date|after_or_equal:from_date';
        }
        //dd($request->all());
        // $request->validate($rules); //DISABLED

        // Get parameter labels for display
        $dateRangeLabels = [
            'this_month' => Carbon::now()->format('F Y'),
            'last_month' => Carbon::now()->subMonth()->format('F Y'),
            'this_quarter' => Carbon::now()->startOfQuarter()->format('F Y') . ' - ' . Carbon::now()->endOfQuarter()->format('F Y'),
            'this_year' => Carbon::now()->format('Y'),
            'custom' => 'Custom Range',
        ];

        $typeLabels = [
            '0' => 'All Types',
            '1' => 'Preventive',
            '2' => 'Corrective',
            '3' => 'Emergency',
            '4' => 'Inspection',
        ];

        $statusLabels = [
            'pending' => 'Pending',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];

        $priorityLabels = [
            '1' => 'Low',
            '2' => 'Medium',
            '3' => 'High',
            '4' => 'Critical',
        ];

        // Build query
        $query = Maintenance::with('asset');

        // Apply date filter based on scheduled_date
        $this->applyMaintenanceDateFilter($query, $request);

        // Apply maintenance type filter
        if ($request->filled('type')) {
            if ($request->type != '0' && $request->type != '' && $request->type != null) {
                $query->where('type', $request->type);
            }
        }

        // Get results
        $maintenances = $query->orderBy('scheduled_date', 'desc')->get();

        // Calculate statistics
        $statistics = $this->calculateMaintenanceStatistics($maintenances);

        // Get parameter display values
        $pDateRange = $dateRangeLabels[$request->date_range] ?? 'Custom Range';
        $pType = $request->filled('type') ? ($typeLabels[$request->type] ?? 'All Types') : 'All Types';
        $pFromDate = $request->from_date ?? '';
        $pToDate = $request->to_date ?? '';

        // Prepare data for view
        $data = [
            'maintenances' => $maintenances,
            'statistics' => $statistics,
            'typeLabels' => $typeLabels,
            'statusLabels' => $statusLabels,
            'priorityLabels' => $priorityLabels,
            'pDateRange' => $pDateRange,
            'pType' => $pType,
            'pFromDate' => $pFromDate,
            'pToDate' => $pToDate,
            'include_costs' => $request->boolean('include_costs'),
            'include_technicians' => $request->boolean('include_technicians'),
            'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
        ];

        // Check format and return appropriate response
        // if ($request->format === 'excel') {
        //     // For now, just return a message since Excel export not implemented
        //     return back()->with('info', 'Excel export coming soon. Using PDF instead.');
        // }
        // return view('reports.maintenance', $data);

        $pdf = Pdf::loadView('reports.maintenance', $data);
        $pdf->setPaper('letter', 'landscape');

        $filename = 'maintenance-report-' . Carbon::now()->format('Y-m-d') . '.pdf';

        return $pdf->stream($filename);

        // Generate PDF
        try {
            $pdf = Pdf::loadView('reports.maintenance', $data);
            $pdf->setPaper('letter', 'landscape');

            $filename = 'maintenance-report-' . Carbon::now()->format('Y-m-d') . '.pdf';

            return $pdf->stream($filename);

        } catch (\Exception $e) {
            // dd($e->getMessage());
            return back()->with('error', 'PDF generation failed: ' . $e->getMessage());
        }
    }

    private function applyMaintenanceDateFilter($query, Request $request)
    {
        switch ($request->date_range) {
            case 'this_month':
                $query->whereMonth('scheduled_date', Carbon::now()->month)
                    ->whereYear('scheduled_date', Carbon::now()->year);
                break;

            case 'last_month':
                $query->whereMonth('scheduled_date', Carbon::now()->subMonth()->month)
                    ->whereYear('scheduled_date', Carbon::now()->subMonth()->year);
                break;

            case 'this_quarter':
                $query->whereBetween('scheduled_date', [
                    Carbon::now()->startOfQuarter()->format('Y-m-d'),
                    Carbon::now()->endOfQuarter()->format('Y-m-d')
                ]);
                break;

            case 'this_year':
                $query->whereYear('scheduled_date', Carbon::now()->year);
                break;

            case 'custom':
                $query->whereBetween('scheduled_date', [
                    $request->from_date,
                    $request->to_date
                ]);
                break;
        }
    }

    private function calculateMaintenanceStatistics($maintenances)
    {
        $totalCost = 0;
        $pendingCount = 0;
        $inProgressCount = 0;
        $completedCount = 0;
        $cancelledCount = 0;

        $typeCount = [
            '1' => 0, // Preventive
            '2' => 0, // Corrective
            '3' => 0, // Emergency
            '4' => 0, // Inspection
        ];

        $priorityCount = [
            'low' => 0,
            'medium' => 0,
            'high' => 0,
            'critical' => 0,
        ];

        foreach ($maintenances as $maintenance) {
            // Sum costs
            $totalCost += $maintenance->cost ?? 0;

            // Count by status
            switch ($maintenance->status) {
                case 1:
                    $pendingCount++;
                    break;
                case 2:
                    $inProgressCount++;
                    break;
                case 3:
                    $completedCount++;
                    break;
                case 4:
                    $cancelledCount++;
                    break;
            }

            // Count by type
            if (isset($typeCount[$maintenance->type])) {
                $typeCount[$maintenance->type]++;
            }

            // Count by priority
            if (isset($priorityCount[$maintenance->priority])) {
                $priorityCount[$maintenance->priority]++;
            }
        }

        // Calculate average cost
        $averageCost = $maintenances->count() > 0 ? $totalCost / $maintenances->count() : 0;

        // Get unique assets count
        $uniqueAssets = $maintenances->pluck('asset_id')->unique()->count();

        return [
            'total_maintenances' => $maintenances->count(),
            'total_cost' => $totalCost,
            'average_cost' => $averageCost,
            'unique_assets' => $uniqueAssets,
            'pending_count' => $pendingCount,
            'in_progress_count' => $inProgressCount,
            'completed_count' => $completedCount,
            'cancelled_count' => $cancelledCount,
            'by_type' => $typeCount,
            'by_priority' => $priorityCount,
        ];
    }

    private function nextControlNumber(string $code): string
    {
        $sequence = NumberSequence::whereRaw('LOWER(form_code) = LOWER(?)', [$code])
            ->lockForUpdate()
            ->first();

        if (!$sequence) {
            throw ValidationException::withMessages([
                'control_number' => "Number sequence '{$code}' is not set up. Please configure it in Number Series first.",
            ]);
        }

        return $sequence->generateNextNumber();
    }

    private function getReportFileName(string $formCode): string
    {
        $reportFile = report_file::whereRaw('LOWER(form_code) = LOWER(?)', [$formCode])->first();
        if (!$reportFile) {
            throw ValidationException::withMessages([
                'report_file' => "Report file for form code '{$formCode}' is not set up. Please configure it in Report Files first.",
            ]);
        }

        return $reportFile->alternate_file ?? $reportFile->file_name;
    }

    private function getFormSeries(string $formCode)
    {
        $series = NumberSequence::whereRaw('LOWER(form_code) = LOWER(?)', [$formCode])->first();
        return $series ? $series->prefix : '';
    }

    private function resolveSignatureEmployee($employeeId): ?Employee
    {
        if (!$employeeId) {
            return null;
        }

        return Employee::select(
            'id',
            'employee_code',
            'first_name',
            'middle_name',
            'last_name',
            'position_id',
            'location_id',
        )
            ->with('location:id,name')
            ->find($employeeId);
    }

}