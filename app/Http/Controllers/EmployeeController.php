<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\employee as Employee;
use App\Models\location as Location;
use App\Models\id_type as IdType;
use App\Models\employee_id as EmployeeId;
use App\Models\asset;
use App\Models\category;
use App\Models\asset_license;
use App\Models\uploaded_file as UploadedFile;
use App\Models\numseq;
use App\Models\unused_sequence;
use App\Models\document_type;
use App\Models\employee_status;
use App\Models\position;
use App\Models\department;

class EmployeeController extends Controller
{
    private $tempFolder = 'temp/employees';

    private const EMPLOYEES_CODE = 'EM-01';

    private function authorizeEmployee(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::EMPLOYEES_CODE, $action),
            403,
            'You do not have permission in Employee Management to perform this action.'
        );
    }

    /** Zero-pads the ID No using the employee number sequence length. */
    private function padIdNo(string $idno): string
    {
        $length = (int) numseq::where('name', 'employee_number')->value('number_length');

        return str_pad((string) (int) $idno, $length, '0', STR_PAD_LEFT);
    }

    /** Compares by integer value, so 12, 00012 and 000012 are the same ID No. */
    private function idNoExists(string $idno, $ignoreId = null): bool
    {
        $number = (int) $idno;

        return Employee::where('employee_code', 'like', '%' . $number)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->pluck('employee_code')
            ->contains(fn($code) => ctype_digit((string) $code) && (int) $code === $number);
    }

    private function idNoRules($ignoreId = null): array
    {
        return [
            'bail',
            'required',
            'regex:/^[0-9]{1,10}$/',
            function ($attribute, $value, $fail) use ($ignoreId) {
                if ((int) $value === 0) {
                    $fail('ID No must be greater than zero.');
                } elseif ($this->idNoExists($value, $ignoreId)) {
                    $fail('ID number already exists in another record.');
                }
            },
        ];
    }

    private function employeeMessages(): array
    {
        return [
            'idno.required' => 'ID No is required.',
            'idno.regex' => 'ID No must be digits only (up to 10), with no spaces.',
        ];
    }

    public function index(Request $request)
    {
        $this->authorizeEmployee('read');
        $canCreate = Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'create');
        $canUpdate = Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'update');
        $canDelete = Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'delete');

        $search = $request->query('search');
        $searchStatus = $request->query('searchStatus');
        $searchloc = $request->query('searchloc');
        $searchdoc = $request->query('searchdoc');
        $searchtype = $request->query('searchtype');
        $searchPosition = $request->query('searchPosition');

        $locations = Location::where('status', 1)->orderByRaw('LTRIM(RTRIM(name)) ASC')->get();
        $query = Employee::query();
        $totalEmployees = Employee::count();
        $activeEmployees = Employee::whereIn('status_id', [1, 11])->count();
        $onleaveEmployees = Employee::whereIn('status_id', [2, 10])->count();
        $inactiveEmployees = Employee::whereIn('status_id', [3, 4, 5, 6, 7, 8, 9, 12])->count();

        $employeeStatuses = employee_status::orderBy('name')->get();
        $positions = position::where('is_active', 1)->orderBy('name')->get();
        $departments = department::where('is_active', 1)->orderBy('name')->get();

        $docTypes = document_type::where('is_active', 1)->get();

        // If status or location is selected and search exists, redirect without search
        if (($searchStatus || $searchloc || $searchtype || $searchPosition) && $search) {
            return redirect()->route('employee.index', [
                'searchStatus' => $searchStatus,
                'searchloc' => $searchloc,
                'searchtype' => $searchtype,
                'searchPosition' => $searchPosition
            ]);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('last_name', "%{$search}%");
                $q->orWhereLike('first_name', "%{$search}%");
                $q->orWhereLike('middle_name', "%{$search}%");
                $q->orWhereLike('employee_code', "%{$search}%");
                $q->orWhereLike('position', "%{$search}%");
                // $q->orWhereHas('location', function ($locQuery) use ($search) {
                //     $locQuery->where('name', 'like', '%' . $search . '%');
                // }, '=', 0);
                $q->orWhereLike('email', "%{$search}%");
                $q->orWhereLike('mobile', "%{$search}%");
            });
        }

        if ($searchloc) {
            $query->where('location_id', $searchloc);
        }

        if ($searchStatus !== null && $searchStatus !== '') {
            $query->where('status_id', $searchStatus);
        }

        if ($searchtype !== null && $searchtype !== '') {
            $query->where('employment_type', $searchtype);
        }

        if ($searchdoc) {
            $query->whereHas('uploadedFiles', function ($fileQuery) use ($searchdoc) {
                $fileQuery->where('document_type_id', $searchdoc);
            });
        }

        if ($searchPosition !== null && $searchPosition !== '') {
            $query->where('position_id', $searchPosition);
        }

        $employees = $query->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('middle_name')
            ->paginate(config('app.paginate'))
            ->appends([
                'search' => $search,
                'searchloc' => $searchloc,
                'searchStatus' => $searchStatus,
                'searchtype' => $searchtype,
                'searchPosition' => $searchPosition
            ]);

        return view('employee.index', compact(
            'employees',
            'locations',
            'departments',
            'employeeStatuses',
            'positions',
            'totalEmployees',
            'activeEmployees',
            'onleaveEmployees',
            'inactiveEmployees',
            'search',
            'searchStatus',
            'searchloc',
            'docTypes',
            'canCreate',
            'canUpdate',
            'canDelete'
        ));
    }

    public function create()
    {
        $this->authorizeEmployee('read');
        $canCreate = Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'create');
        $canUpdate = Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'update');
        $canDelete = Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'delete');

        $numberSequence = unused_sequence::where('name', 'employee_number')
            ->where('created_by', Auth::id())
            ->first();

        if (!$numberSequence) {

            // Get the main number sequence configuration
            $num = numseq::where('name', 'employee_number')->first();

            if (!$num) {
                abort(500, 'Employee number sequence is not configured.');
            }

            // Get the next number
            $nextNumber = $num->current_number + 1;

            // Apply padding only if number_length is greater than 0
            if ((int) $num->number_length > 0) {
                $employeeNumber = str_pad(
                    $nextNumber,
                    (int) $num->number_length,
                    '0',
                    STR_PAD_LEFT
                );
            } else {
                $employeeNumber = (string) $nextNumber;
            }

            // Add prefix if configured
            if (!empty($num->prefix)) {
                $employeeNumber = $num->prefix . $employeeNumber;
            }

            // Insert into unused sequence
            $numberSequence = unused_sequence::create([
                'name' => 'employee_number',
                'control_number' => $employeeNumber,
                'created_by' => Auth::id(),
            ]);

            // Update the main sequence
            $num->update([
                'current_number' => $nextNumber,
            ]);
        } else {
            $employeeNumber = $numberSequence->control_number;
        }

        return view('employee.create', [
            'employee' => null,
            'employeeNumber' => $employeeNumber,
            'canCreate' => $canCreate,
            'canUpdate' => $canUpdate,
            'canDelete' => $canDelete,
            'locations' => Location::orderByRaw('LTRIM(RTRIM(name)) ASC')->get(),
            'positions' => position::where('is_active', 1)->orderBy('name')->get(),
            'departments' => department::where('is_active', 1)->orderBy('name')->get(),
            'employeeStatuses' => employee_status::where('is_active', 1)->orderBy('name')->get(),
        ]);
    }

    public function edit(Employee $employee)
    {
        $this->authorizeEmployee('read');
        $canCreate = Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'create');
        $canUpdate = Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'update');
        $canDelete = Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'delete');

        return view('employee.create', [
            'employee' => $employee,
            'canCreate' => $canCreate,
            'canUpdate' => $canUpdate,
            'canDelete' => $canDelete,
            'locations' => Location::orderByRaw('LTRIM(RTRIM(name)) ASC')->get(),
            'idTypes' => IdType::where('is_active', 1)->get(),
            'employeeIds' => EmployeeId::where('employee_id', $employee->id)->get(),
            'positions' => position::where('is_active', 1)->orderBy('name')->get(),
            'departments' => department::where('is_active', 1)->orderBy('name')->get(),
            'employeeStatuses' => employee_status::where('is_active', 1)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeEmployee('create');

        $request->validate([
            'idno' => $this->idNoRules(),
            'fname' => 'required|string|max:50',
            'mname' => 'nullable|string|max:50',
            'lname' => 'required|string|max:50',
            'date_hired' => 'required|date',
            'rehirable' => 'nullable|boolean',
            'termination_date' => 'nullable|date|after:date_hired',
            'gender' => 'required|integer|in:1,2',
            'marital_status' => 'required|integer|in:1,2,3,4',
            'birth_date' => ['nullable', 'date', 'before:today', 'before:date_hired'],
            'email' => ['nullable', 'email', 'max:35', Rule::unique('employees', 'email')],
            'mobile' => [
                'nullable',
                'min:11',
                'max:11',
                'regex:/^09\d{9}$/',
                Rule::unique('employees', 'mobile'),
            ],
            'position_id' => ['required', 'exists:positions,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'employment_type' => 'required|integer|in:1,2,3,4',
            'monthly_salary' => 'nullable|numeric|min:0',
            'daily_rate' => 'nullable|numeric|min:0',
            'sss_rate' => 'nullable|numeric|min:0',
            'philhealth_rate' => 'nullable|numeric|min:0',
            'pagibig_rate' => 'nullable|numeric|min:0',
            'policy_name' => 'nullable|string|max:255',
            'policy_no' => 'nullable|string|max:50',
            'address' => 'required|string|max:255',
            'city' => 'nullable|string|max:50',
            'state' => 'nullable|string|max:50',
            'country' => 'nullable|string|max:50',
            'zip' => 'nullable|string|max:20',
            'highest_education' => 'nullable|string|max:150',
            'school' => 'nullable|string|max:150',
            'course' => 'nullable|string|max:150',
            'year_attended' => 'nullable|string|max:50',
            'emergency' => 'nullable|string|max:50',
            'emergency_no' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^(\+63|0)[0-9\s\-()]{8,15}$|^\(0\d{1,2}\)[\s\-]?\d{3,4}[\s\-]?\d{4}$/',
                Rule::unique('employees', 'emergency_phone'),
            ],
            'status_id' => 'required|integer|exists:employee_statuses,id',
            'employee_path' => 'nullable|string',
            'egovph_id' => 'nullable|string|max:3000',
            'facebook' => 'nullable|string|max:3000',
            'linked_in' => 'nullable|string|max:3000',
            'twitter' => 'nullable|string|max:3000',
            'instagram' => 'nullable|string|max:3000',
        ], $this->employeeMessages());

        $idno = $this->padIdNo($request->idno);
        $photoPath = null;

        try {
            // Check if there's a temp photo to move
            if (
                $request->filled('employee_path') &&
                Str::contains($request->employee_path, $this->tempFolder)
            ) {
                $tempPath = $request->employee_path;

                if (Storage::disk('public')->exists($tempPath)) {

                    Storage::disk('public')->makeDirectory('employees');

                    $extension = pathinfo($tempPath, PATHINFO_EXTENSION);
                    $photoPath = 'employees/employee_' . time() . '_' . Str::random(8) . '.' . $extension;

                    Storage::disk('public')->move($tempPath, $photoPath);
                }
            }

            Employee::create([
                'employee_code' => $idno,
                'rehirable' => $request->boolean('rehirable'),
                'first_name' => $request->fname,
                'middle_name' => $request->mname,
                'last_name' => $request->lname,
                'position_id' => $request->position_id,
                'location_id' => $request->location_id ?? null,
                'department_id' => $request->department_id ?? null,
                'employment_type' => $request->employment_type,
                'monthly_salary' => $request->monthly_salary,
                'daily_rate' => $request->daily_rate,
                'sss_rate' => $request->sss_rate,
                'philhealth_rate' => $request->philhealth_rate,
                'pagibig_rate' => $request->pagibig_rate,
                'policy_name' => $request->policy_name,
                'policy_no' => $request->policy_no,
                'policy_coverage' => $request->policy_coverage ?? 0,
                'policy_start' => $request->policy_start,
                'policy_end' => $request->policy_end,
                'email' => $request->email,
                'mobile' => $request->mobile,
                'hire_date' => $request->date_hired,
                'termination_date' => $request->termination_date,
                'gender' => $request->gender,
                'marital_status' => $request->marital_status,
                'date_of_birth' => $request->birth_date,
                'address' => $request->address,
                'city' => $request->city,
                'state' => $request->state,
                'country' => $request->country,
                'postal_code' => $request->zip,
                'highest_education' => $request->highest_education,
                'school' => $request->school,
                'course' => $request->course,
                'year_attended' => $request->year_attended,
                'emergency_contact' => $request->emergency,
                'emergency_phone' => $request->emergency_no,
                'status_id' => $request->status_id,
                'photo_path' => $photoPath,
                'egovph_id' => $request->egovph_id,
                'facebook' => $request->facebook,
                'linked_in' => $request->linked_in,
                'twitter' => $request->twitter,
                'instagram' => $request->instagram,
                'created_by' => Auth::id(),
            ]);

            DB::table('unused_sequences')
                ->where('name', 'employee_number')
                ->where('control_number', $idno)
                ->where('created_by', Auth::id())
                ->delete();

        } catch (\Throwable $e) {          // ← replaces catch (\Exception $e)
            report($e);

            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }

            return back()->withInput()->withErrors([
                'error' => 'Failed to save employee: ' . $e->getMessage()
            ]);
        }

        return redirect()
            ->route('employee.index')
            ->with('success', 'Employee created successfully.');
    }

    public function update(Request $request, Employee $employee)
    {
        $this->authorizeEmployee('update');

        $request->validate([
            'idno' => $this->idNoRules($employee->id),
            'fname' => 'required|string|max:50',
            'mname' => 'nullable|string|max:50',
            'lname' => 'required|string|max:50',
            'date_hired' => 'required|date',
            'rehirable' => 'nullable|boolean',
            'termination_date' => 'nullable|date|after:date_hired',
            'gender' => 'required|integer|in:1,2',
            'marital_status' => 'required|integer|in:1,2,3,4',
            'birth_date' => ['nullable', 'date', 'before:today', 'before:date_hired'],
            'email' => [
                'nullable',
                'email',
                'max:100',
                Rule::unique('employees', 'email')->ignore($employee->id),
            ],
            'mobile' => [
                'nullable',
                'regex:/^09\d{9}$/',
                'min:11',
                'max:11',
                Rule::unique('employees', 'mobile')->ignore($employee->id),
            ],
            'position_id' => ['required', 'exists:positions,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'employment_type' => 'required|integer|in:1,2,3,4',
            'monthly_salary' => 'nullable|numeric|min:0',
            'daily_rate' => 'nullable|numeric|min:0',
            'sss_rate' => 'nullable|numeric|min:0',
            'philhealth_rate' => 'nullable|numeric|min:0',
            'pagibig_rate' => 'nullable|numeric|min:0',
            'policy_name' => 'nullable|string|max:255',
            'policy_no' => 'nullable|string|max:50',
            'address' => 'required|string|max:255',
            'city' => 'nullable|string|max:50',
            'state' => 'nullable|string|max:50',
            'country' => 'nullable|string|max:50',
            'zip' => 'nullable|string|max:20',
            'emergency' => 'nullable|string|max:50',
            'emergency_no' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^(\+63|0)[0-9\s\-()]{8,15}$|^\(0\d{1,2}\)[\s\-]?\d{3,4}[\s\-]?\d{4}$/',
                Rule::unique('employees', 'emergency_phone')->ignore($employee->id),
            ],
            'status_id' => 'required|integer|exists:employee_statuses,id',
            'employee_path' => 'nullable|string',
            'highest_education' => 'nullable|string|max:150',
            'school' => 'nullable|string|max:150',
            'course' => 'nullable|string|max:150',
            'year_attended' => 'nullable|string|max:50',
            'egovph_id' => 'nullable|string|max:3000',
            'facebook' => 'nullable|string|max:3000',
            'linked_in' => 'nullable|string|max:3000',
            'twitter' => 'nullable|string|max:3000',
            'instagram' => 'nullable|string|max:3000',
        ], $this->employeeMessages());

        $idno = $this->padIdNo($request->idno);
        $photoPath = $employee->photo_path;

        try {
            // Check if there's a new temp photo to move
            if (
                $request->filled('employee_path') &&
                Str::contains($request->employee_path, $this->tempFolder)
            ) {
                $tempPath = $request->employee_path;

                if (Storage::disk('public')->exists($tempPath)) {

                    Storage::disk('public')->makeDirectory('employees');

                    $extension = pathinfo($tempPath, PATHINFO_EXTENSION);
                    $newPhotoPath = 'employees/employee_' . time() . '_' . Str::random(8) . '.' . $extension;

                    Storage::disk('public')->move($tempPath, $newPhotoPath);

                    // Delete old photo if exists
                    if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                        Storage::disk('public')->delete($photoPath);
                    }

                    $photoPath = $newPhotoPath;
                }
            }

            $employee->update([
                'employee_code' => $idno,
                'rehirable' => $request->boolean('rehirable'),
                'first_name' => $request->fname,
                'middle_name' => $request->mname,
                'last_name' => $request->lname,
                'gender' => $request->gender,
                'marital_status' => $request->marital_status,
                'position_id' => $request->position_id,
                'location_id' => $request->location_id ?? null,
                'department_id' => $request->department_id ?? null,
                'employment_type' => $request->employment_type,
                'monthly_salary' => $request->monthly_salary,
                'daily_rate' => $request->daily_rate,
                'sss_rate' => $request->sss_rate,
                'philhealth_rate' => $request->philhealth_rate,
                'pagibig_rate' => $request->pagibig_rate,
                'policy_name' => $request->policy_name,
                'policy_no' => $request->policy_no,
                'policy_coverage' => $request->policy_coverage ?? 0,
                'policy_start' => $request->policy_start,
                'policy_end' => $request->policy_end,
                'email' => $request->email,
                'mobile' => $request->mobile,
                'hire_date' => $request->date_hired,
                'termination_date' => $request->termination_date,
                'date_of_birth' => $request->birth_date,
                'address' => $request->address,
                'city' => $request->city,
                'state' => $request->state,
                'country' => $request->country,
                'postal_code' => $request->zip,
                'highest_education' => $request->highest_education,
                'school' => $request->school,
                'course' => $request->course,
                'year_attended' => $request->year_attended,
                'emergency_contact' => $request->emergency,
                'emergency_phone' => $request->emergency_no,
                'status_id' => $request->status_id,
                'photo_path' => $photoPath,
                'egovph_id' => $request->egovph_id,
                'facebook' => $request->facebook,
                'linked_in' => $request->linked_in,
                'twitter' => $request->twitter,
                'instagram' => $request->instagram,
                'updated_by' => Auth::id(),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors([
                'error' => 'Failed to update employee. Please try again.'
            ]);
        }
        return redirect()
            ->route('employee.index')
            ->with('success', 'Employee updated successfully.');
    }

    public function uploadImage(Request $request)
    {
        abort_unless(
            Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'create')
                || Auth::user()->hasAccess(self::EMPLOYEES_CODE, 'update'),
            403
        );

        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:3072',
        ], [
            'photo.max' => 'Image exceeds the 3MB limit.',
            'photo.uploaded' => 'Image could not be uploaded. It may exceed the server upload limit.',
            'photo.image' => 'The file must be an image.',
            'photo.mimes' => 'Only JPG, PNG, GIF or WEBP images are allowed.',
        ]);

        $file = $request->file('photo');

        // Extension is taken from the file content, not the client's file name
        $fileName = 'temp_' . time() . '_' . Str::random(10) . '.' . $file->extension();

        $path = $file->storeAs($this->tempFolder, $fileName, 'public');

        return response()->json([
            'path' => $path,
            'temp_name' => $fileName,
            'url' => asset('storage/' . $path)
        ]);
    }

    // Cleanup old temp files (optional, can be run via scheduler)
    private function cleanupTempFiles()
    {
        $files = Storage::disk('public')->files($this->tempFolder);

        foreach ($files as $file) {
            if (Storage::disk('public')->lastModified($file) < now()->subDay()->timestamp) {
                Storage::disk('public')->delete($file);
            }
        }
    }

    public function cleanupTempFile(Request $request)
    {
        $request->validate([
            'file_path' => 'required|string'
        ]);

        // Only allow deletion from temp folder
        if (Str::contains($request->file_path, $this->tempFolder)) {
            Storage::disk('public')->delete($request->file_path);
            return response()->json(['success' => true]);
        }

        return response()->json(['error' => 'Invalid file path'], 400);
    }

    public function checkIdNo(Request $request)
    {
        $idno = (string) $request->input('idno');

        if (!ctype_digit($idno) || (int) $idno === 0) {
            return response()->json(['exists' => false, 'padded' => null]);
        }

        return response()->json([
            'exists' => $this->idNoExists($idno, $request->input('id')),
            'padded' => $this->padIdNo($idno),
        ]);
    }

    // Get employee IDs (for AJAX refresh)
    public function getEmployeeIds($employeeId)
    {
        $employee = Employee::findOrFail($employeeId);
        $ids = $employee->employeeIds()->with('idType')->get();

        return response()->json($ids);
    }

    // Get single employee ID (for editing)
    public function getEmployeeId($employeeId, $id)
    {
        $employeeIdRecord = EmployeeId::where('employee_id', $employeeId)
            ->where('id', $id)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'id' => $employeeIdRecord
        ]);
    }

    // Store employee ID (AJAX)
    public function storeEmployeeId(Request $request, $employeeId)
    {
        $request->validate([
            'id_type_id' => 'required|exists:id_types,id',
            'id_number' => 'required|string|max:50|unique:employee_ids,id_number,' . $employeeId,
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:issue_date'
        ]);

        $employeeIdRecord = EmployeeId::create([
            'employee_id' => $employeeId,
            'id_type_id' => $request->id_type_id,
            'id_number' => $request->id_number,
            'issue_date' => $request->issue_date,
            'expiry_date' => $request->expiry_date,
            'badge' => $request->badge
        ]);

        $employeeIdRecord->load('idType');

        return response()->json([
            'success' => true,
            'message' => 'ID added successfully',
            'id' => $employeeIdRecord
        ]);
    }

    // Update employee ID (AJAX)
    public function updateEmployeeId(Request $request, $employeeId, $id)
    {
        $request->validate([
            'id_type_id' => 'required|exists:id_types,id',
            'id_number' => 'required|string|max:50|unique:employee_ids,id_number,' . $id,
            'badge' => 'nullable|string|max:50',
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:issue_date'
        ]);

        $employeeIdRecord = EmployeeId::where('employee_id', $employeeId)
            ->where('id', $id)
            ->firstOrFail();

        $employeeIdRecord->update([
            'id_type_id' => $request->id_type_id,
            'id_number' => $request->id_number,
            'badge' => $request->badge,
            'issue_date' => $request->issue_date,
            'expiry_date' => $request->expiry_date
        ]);

        $employeeIdRecord->load('idType');

        return response()->json([
            'success' => true,
            'message' => 'ID updated successfully',
            'id' => $employeeIdRecord
        ]);
    }

    // Delete employee ID (AJAX)
    public function destroyEmployeeId($employeeId, $id)
    {
        $employeeIdRecord = EmployeeId::where('employee_id', $employeeId)
            ->where('id', $id)
            ->firstOrFail();

        $employeeIdRecord->delete();

        return response()->json([
            'success' => true,
            'message' => 'ID deleted successfully'
        ]);
    }

    public function viewAccountability($id)
    {
        $assets = Asset::with(['category', 'location', 'licenses'])
            ->where('assigned_to', $id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'assets' => $assets
        ]);
    }

    // public function uploadFiles(Request $request, $empId)
    // {
    //     $employee = Employee::findOrFail($empId);

    //     if ($request->hasFile('files')) {
    //         $uploadedFiles = [];

    //         foreach ($request->file('files') as $file) {
    //             $fileName = 'employee_' . $empId . '_' . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
    //             $path = $file->storeAs('employee_files', $fileName, 'public');

    //             $uploadedFiles[] = [
    //                 'file_name' => $fileName,
    //                 'file_path' => $path,
    //                 'url' => asset('storage/' . $path)
    //             ];
    //         }

    //         return response()->json([
    //             'success' => true,
    //             'files' => $uploadedFiles
    //         ]);
    //     }

    //     return response()->json(['error' => 'No files uploaded'], 400);
    // }

}