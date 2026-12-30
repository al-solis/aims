<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Models\role;
use App\Models\employee;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    private const SET_USER = 'SET-14';

    private function authorizeUserSetup(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::SET_USER, $action),
            403,
            'You do not have permission in User Management to perform this action.'
        );
    }

    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeUserSetup('create');

        $request->validate([
            'employee_code' => [
                'required',
                'string',
                Rule::unique('users', 'employee_code'),
            ],
            'lname' => ['required', 'string', 'max:30'],
            'fname' => ['required', 'string', 'max:30'],
            'mname' => ['nullable', 'string', 'max:30'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')
            ],
            'password' => [
                'required',
                'confirmed',
                'string',
                'min:8',
                'max:20',
                Rules\Password::defaults()
            ],
            'role_id' => ['nullable', 'integer'],
            'is_active' => ['boolean'],
        ]);

        $user = User::create([
            'lname' => $request->lname,
            'fname' => $request->fname,
            'mname' => $request->mname,
            'employee_code' => $request->employee_code,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role_id' => $request->role_id ?: null,
            'role' => 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        // event(new Registered($user));

        // Auth::login($user);

        // return redirect(route('dashboard', absolute: false));
        return redirect()->route('user.index')->with('success', 'Account created successfully! Please wait for administrator approval before logging in.');
    }

    public function index(Request $request)
    {
        $this->authorizeUserSetup('read');
        $canCreate = Auth::user()->hasAccess(self::SET_USER, 'create');
        $canUpdate = Auth::user()->hasAccess(self::SET_USER, 'update');
        $canDelete = Auth::user()->hasAccess(self::SET_USER, 'delete');

        $search = $request->query('search');
        $status = $request->query('status');

        // User statistics
        $totalUsers = User::count();

        $activeUsers = User::where('is_active', true)->count();

        $inactiveUsers = User::where('is_active', false)->count();

        // Active roles
        $roles = Role::where('is_active', true)
            ->orderBy('name')
            ->get();

        $employees = employee::where('status_id', 1)
            ->orderBy('last_name', 'asc')
            ->orderBy('first_name', 'asc')
            ->orderBy('middle_name', 'asc')
            ->get();

        // Users query
        $users = User::query()
            ->with('userRole')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        // Search
        if ($search) {
            $users->where(function ($query) use ($search) {
                $query->whereLike('lname', "%{$search}%")
                    ->orWhereLike('fname', "%{$search}%")
                    ->orWhereLike('mname', "%{$search}%")
                    ->orWhereLike('employee_code', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereHas('userRole', function ($roleQuery) use ($search) {
                        $roleQuery->whereLike('name', "%{$search}%");
                    });
            });
        }

        // Status
        if ($status !== null && $status !== '') {
            $users->where('is_active', $status == '1');
        }

        // Pagination
        $users = $users
            ->paginate(config('app.paginate'))
            ->appends([
                'search' => $search,
                'status' => $status,
            ]);

        return view(
            'setup.user.index',
            compact(
                'users',
                'totalUsers',
                'activeUsers',
                'inactiveUsers',
                'employees',
                'roles',
                'canCreate',
                'canUpdate',
                'canDelete'
            )
        );
    }

    public function update($id)
    {
        $this->authorizeUserSetup('update');

        $user = User::findOrFail($id);

        $password = request('edit_password');

        $request = request();

        $data = $request->validate([
            'edit_lname' => ['required', 'string', 'max:30'],
            'edit_fname' => ['required', 'string', 'max:30'],
            'edit_mname' => ['nullable', 'string', 'max:30'],
            // 'edit_employee_code' => [
            //     'required',
            //     'string',
            //     Rule::unique('users', 'employee_code')->ignore($user->id),
            // ],
            'edit_email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'edit_role_id' => ['required'],
            'edit_is_active' => ['required'],
            'edit_password' => [
                'nullable',
                'string',
                'min:8',
                'max:20',
            ],
            'edit_confirm_password' => ['required_with:edit_password', 'same:edit_password'],
        ]);

        $data = [
            // 'lname' => $data['edit_lname'],
            // 'fname' => $data['edit_fname'],
            // 'mname' => $data['edit_mname'],
            // 'employee_code' => $data['edit_employee_code'],
            'email' => $data['edit_email'],
            'role_id' => $data['edit_role_id'],
            'is_active' => $data['edit_is_active'],
        ];

        if (!empty($password)) {
            $data['password'] = Hash::make($password);
        }

        $user->update($data);

        return redirect()->route('user.index')
            ->with('success', 'User updated successfully.');
    }

    public function getEmployeeDetails(string $employeeCode)
    {
        $this->authorizeUserSetup('read');

        $employee = employee::where('employee_code', $employeeCode)->first();

        if (!$employee) {
            return response()->json(['message' => 'Employee not found'], 404);
        }

        return response()->json([
            'lname' => $employee->last_name,
            'fname' => $employee->first_name,
            'mname' => $employee->middle_name,
            'email' => $employee->email ?? '',
        ]);
    }
}
