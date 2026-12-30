@extends('dashboard')
@section('content')
    <div class="ft-page p-6 space-y-6 max-w-7xl mx-auto">

        <div class="ft-card">
            <div class="ft-card-head">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1>User Management</h1>
                        <p>Manage system users, view statistics, and maintain user information.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('setup.index') }}" class="ft-btn ft-btn-ghost"
                            style="color: var(--ft-on-ink); background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.25);">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                            Back
                        </a>
                        <button data-modal-target="add-modal" data-modal-toggle="add-modal"
                            @if (!$canCreate) disabled @endif
                            class="ft-btn ft-btn-primary {{ !$canCreate ? 'cursor-not-allowed opacity-50' : '' }}"
                            style="color: var(--ft-ink); background: var(--ft-surface); border-color: var(--ft-surface);">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Add User
                        </button>
                    </div>
                </div>
            </div>

            <div class="ft-body space-y-6">

                {{-- Stats Cards --}}
                @php
                    $cards = [
                        [
                            'title' => 'Total Users',
                            'value' => $totalUsers,
                            'icon' =>
                                '<svg class="w-5 h-5" style="color: var(--ft-accent);" fill="currentColor" viewBox="0 0 16 16"><path d="M11 5a3 3 0 1 1-6 0 3 3 0 0 1 6 0m-9 8c0 1 1 1 1 1h5v-1a2 2 0 0 1 .01-.2 4.49 4.49 0 0 1 1.534-3.693Q8.844 9.002 8 9c-5 0-6 3-6 4m7 0a1 1 0 0 1 1-1v-1a2 2 0 1 1 4 0v1a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm3-3a1 1 0 0 0-1 1v1h2v-1a1 1 0 0 0-1-1"/></svg>',
                        ],
                        [
                            'title' => 'Active',
                            'value' => $activeUsers,
                            'icon' =>
                                '<svg class="w-5 h-5" style="color: var(--ft-success-text);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>',
                        ],
                        [
                            'title' => 'Inactive',
                            'value' => $inactiveUsers,
                            'icon' =>
                                '<svg class="w-5 h-5" style="color: var(--ft-danger-text);" fill="currentColor" viewBox="0 0 16 16"><path d="M2.146 2.854a.5.5 0 1 1 .708-.708L8 7.293l5.146-5.147a.5.5 0 0 1 .708.708L8.707 8l5.147 5.146a.5.5 0 0 1-.708.708L8 8.707l-5.146 5.147a.5.5 0 0 1-.708-.708L7.293 8z"/></svg>',
                        ],
                    ];
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @foreach ($cards as $card)
                        <div class="ft-info flex items-center gap-4" style="padding: 1rem;">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0"
                                style="background: var(--ft-surface); border: 1px solid var(--ft-line);">
                                {!! $card['icon'] !!}
                            </div>
                            <div>
                                <p class="ft-eyebrow">{{ $card['title'] }}</p>
                                <p class="text-xl font-semibold mt-0.5" style="color: var(--ft-ink);">{{ $card['value'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Alerts --}}
                @if ($errors->any())
                    <div id="error-alert" class="ft-alert ft-alert-error flex items-start justify-between gap-3">
                        <div class="flex items-start gap-2">
                            <svg class="h-4 w-4 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd" />
                            </svg>
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" onclick="this.closest('[id$=-alert]').style.display='none'"
                            class="hover:opacity-75 shrink-0">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @elseif (session('success'))
                    <div id="success-alert" class="ft-alert ft-alert-success flex items-center justify-between"
                        data-success="true">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd" />
                            </svg>
                            {{ session('success') }}
                        </div>
                        <button type="button" onclick="this.closest('[id$=-alert]').style.display='none'"
                            class="hover:opacity-75">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @endif

                {{-- Filters --}}
                <form action="" method="GET" class="flex flex-col md:flex-row gap-3">
                    <div class="md:w-2/3 w-full">
                        <input type="text" name="search" placeholder="Search by name or description..." class="ft-field"
                            value="{{ request()->query('search') }}">
                    </div>
                    <div class="md:w-1/3 w-full">
                        <select name="status" class="ft-field" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        @if (request()->hasAny(['search', 'searchloc', 'searchdoc', 'searchStatus', 'searchPosition', 'searchtype']))
                            <a href="{{ url()->current() }}" class="ft-btn ft-btn-ghost">
                                <i class="bi bi-x-lg mr-1"></i> Reset
                            </a>
                        @endif
                        <button type="submit" class="ft-btn ft-btn-primary">
                            <i class="bi bi-funnel mr-1"></i> Filter
                        </button>
                    </div>
                </form>

                {{-- Table --}}
                <div class="ft-table-wrap">
                    <table class="ft-table">
                        <thead>
                            <tr>
                                <th scope="col" class="w-[80px]">Emp Code</th>
                                <th scope="col" class="w-[150px]">Last Name</th>
                                <th scope="col" class="w-[150px]">First Name</th>
                                <th scope="col" class="w-[150px]">Middle Name</th>
                                <th scope="col" class="w-[200px]">Email</th>
                                <th scope="col" class="w-[150px]">Role</th>
                                <th scope="col" class="w-[80px]">Status</th>
                                <th scope="col" class="text-center w-[20px]">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                                <tr>
                                    <td class="whitespace-normal break-all align-top font-semibold"
                                        style="color: var(--ft-ink);">
                                        {{ $user->employee_code }}
                                    </td>
                                    <td class="whitespace-normal break-all align-top" style="color: var(--ft-text);">
                                        {{ $user->lname }}
                                    </td>
                                    <td class="whitespace-normal break-all align-top" style="color: var(--ft-text);">
                                        {{ $user->fname }}
                                    </td>
                                    <td class="whitespace-normal break-all align-top" style="color: var(--ft-muted);">
                                        {{ $user->mname ?? '—' }}
                                    </td>
                                    <td class="whitespace-normal break-all align-top" style="color: var(--ft-muted);">
                                        {{ $user->email }}
                                    </td>
                                    <td class="whitespace-normal break-all align-top" style="color: var(--ft-text);">
                                        {{ $user->userRole ? $user->userRole->name : '—' }}
                                    </td>
                                    <td>
                                        @php
                                            $statuses = [
                                                0 => ['class' => 'ft-badge-no', 'label' => 'Inactive'],
                                                1 => ['class' => 'ft-badge-ok', 'label' => 'Active'],
                                            ];
                                            $status = $statuses[$user->is_active] ?? [
                                                'class' => 'ft-badge-na',
                                                'label' => 'Unknown',
                                            ];
                                        @endphp
                                        <span class="ft-badge {{ $status['class'] }}">
                                            {{ $status['label'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex items-center justify-center">
                                            <button type="button" @if (!$canUpdate) disabled @endif
                                                title="Edit user : {{ $user->lname }}, {{ $user->fname }} {{ $user->mname }}"
                                                data-modal-target="edit-modal" data-modal-toggle="edit-modal"
                                                data-id="{{ $user->id }}"
                                                data-employee_code="{{ $user->employee_code }}"
                                                data-lname="{{ $user->lname }}" data-fname="{{ $user->fname }}"
                                                data-mname="{{ $user->mname }}" data-role_id="{{ $user->role_id }}"
                                                data-email="{{ $user->email }}" data-status="{{ $user->is_active }}"
                                                onclick="openEditModal(this)"
                                                class="p-1.5 rounded text-gray-500 hover:bg-gray-200 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-300 transition-colors
                                                {{ !$canUpdate ? 'cursor-not-allowed opacity-50' : '' }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                                    fill="currentColor" viewBox="0 0 16 16">
                                                    <path
                                                        d="M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814z" />
                                                    <path fill-rule="evenodd"
                                                        d="M1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5z" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="ft-empty">No users found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (!$canCreate && !$canUpdate)
                    <p class="mt-2 mr-auto rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        You don't have permission to create or update user information.
                    </p>
                @elseif (!$canCreate)
                    <p class="mt-2 mr-auto rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        You don't have permission to create user information.
                    </p>
                @elseif (!$canUpdate)
                    <p class="mt-2 mr-auto rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        You don't have permission to update user information.
                    </p>
                @endif

                {{-- Pagination --}}
                <div class="flex flex-col md:flex-row items-stretch md:items-center justify-end text-xs"
                    style="color: var(--ft-muted);">
                    {{ $users->links() }}
                </div>
            </div>
        </div>
    </div>

    <!-- Create user modal -->
    <div id="add-modal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-modal md:h-full bg-black/50 backdrop-blur-sm">
        <div class="relative p-4 w-full max-w-md h-full md:h-auto">
            <!-- Modal content -->
            <div class="relative bg-white rounded-xl shadow-lg border border-[var(--ft-line)] sm:p-1">
                <!-- Modal header -->
                <div class="flex justify-between items-center p-4 rounded-t border-b border-[var(--ft-line)]">
                    <h3 class="text-base font-bold text-[var(--ft-ink)]">
                        Add New User
                    </h3>
                    <button type="button"
                        class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center transition-colors"
                        data-modal-toggle="add-modal">
                        <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <span class="sr-only">Close modal</span>
                    </button>
                </div>
                <!-- Modal body -->
                <div class="p-4 overflow-y-auto max-h-[70vh]">
                    <form action="{{ route('user.store') }}" method="POST">
                        @csrf
                        <div class="grid gap-4 mb-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="employee_code" class="ft-label">
                                    Employee Code <span class="text-red-600">*</span>
                                </label>
                                <select id="employee_code" name="employee_code" class="ft-field select2" required>
                                    <option>Select employee</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->employee_code }}">{{ $employee->employee_code }} —
                                            {{ $employee->last_name }}, {{ $employee->first_name }}
                                            {{ $employee->middle_name }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">
                                    Enter the employee code used in Employee Information.
                                </p>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="lname" class="ft-label">Last Name <span
                                        class="text-red-600">*</span></label>
                                <input type="text" name="lname" id="lname" class="ft-field"
                                    placeholder="e.g. Dela Cruz" required readonly>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="fname" class="ft-label">Given Name <span
                                        class="text-red-600">*</span></label>
                                <input type="text" name="fname" id="fname" class="ft-field"
                                    placeholder="e.g. Juan" required readonly>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="mname" class="ft-label">Middle Name</label>
                                <input type="text" name="mname" id="mname" class="ft-field"
                                    placeholder="e.g. Solis" readonly>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="email" class="ft-label">Email <span class="text-red-600">*</span></label>
                                <input type="email" name="email" id="email" class="ft-field"
                                    placeholder="e.g. juandelacruz@yahoo.com" required>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="password" class="ft-label">Password <span
                                        class="text-red-600">*</span></label>
                                <input type="password" name="password" id="password" class="ft-field" minlength="8"
                                    maxlength="20" required>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="password_confirmation" class="ft-label">Confirm Password <span
                                        class="text-red-600">*</span></label>
                                <input type="password" name="password_confirmation" id="password_confirmation"
                                    class="ft-field" minlength="8" maxlength="20" required>
                            </div>

                            <div class="md:col-span-1">
                                <label for="role_id" class="ft-label">Role <span class="text-red-600">*</span></label>
                                <select id="role_id" name="role_id" class="ft-field" required>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="md:col-span-1">
                                <label for="is_active" class="ft-label">Status <span
                                        class="text-red-600">*</span></label>
                                <select id="is_active" name="is_active" class="ft-field" required>
                                    <option value='1'>Active</option>
                                    <option value='0'>Inactive</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="ft-btn ft-btn-primary w-full justify-center">
                            <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20"
                                xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd"
                                    d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            Add User
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- End create user modal -->

    <!-- Modal Edit -->
    <div id="edit-modal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full bg-black/50 backdrop-blur-sm">
        <div class="relative p-4 w-full max-w-md max-h-full">
            <!-- Modal content -->
            <div class="relative bg-white rounded-xl shadow-lg border border-[var(--ft-line)] sm:p-1">
                <!-- Modal header -->
                <div class="flex items-center justify-between p-4 border-b border-[var(--ft-line)]">
                    <h3 class="text-base font-bold text-[var(--ft-ink)]">
                        Update User
                    </h3>
                    <button type="button"
                        class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center transition-colors"
                        data-modal-toggle="edit-modal">
                        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                        <span class="sr-only">Close</span>
                    </button>
                </div>
                <!-- Modal body -->
                <div class="p-4 overflow-y-auto max-h-[70vh]">
                    <form id="editForm" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="edit_id" id="edit_id">

                        <div class="grid gap-4 mb-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="edit_employee_code" class="ft-label">Employee Code <span
                                        class="text-red-600">*</span></label>
                                <select id="edit_employee_code" name="edit_employee_code" class="ft-field select2"
                                    required disabled>
                                    <option>Select employee</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->employee_code }}">{{ $employee->employee_code }} —
                                            {{ $employee->last_name }}, {{ $employee->first_name }}
                                            {{ $employee->middle_name }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">
                                    Enter the employee code used in Employee Information.
                                </p>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="edit_lname" class="ft-label">Last Name <span
                                        class="text-red-600">*</span></label>
                                <input type="text" name="edit_lname" id="edit_lname" class="ft-field"
                                    placeholder="e.g. Dela Cruz" required readonly>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="edit_fname" class="ft-label">Given Name <span
                                        class="text-red-600">*</span></label>
                                <input type="text" name="edit_fname" id="edit_fname" class="ft-field"
                                    placeholder="e.g. Juan" required readonly>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="edit_mname" class="ft-label">Middle Name</label>
                                <input type="text" name="edit_mname" id="edit_mname" class="ft-field"
                                    placeholder="e.g. Solis" readonly>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="edit_email" class="ft-label">Email <span
                                        class="text-red-600">*</span></label>
                                <input type="email" name="edit_email" id="edit_email" class="ft-field"
                                    placeholder="e.g. juandelacruz@yahoo.com" required>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="edit_password" class="ft-label">Password </label>
                                <input type="password" name="edit_password" id="edit_password" class="ft-field"
                                    minlength="8" maxlength="20">
                            </div>

                            <div class="sm:col-span-2">
                                <label for="edit_confirm_password" class="ft-label">Confirm Password </label>
                                <input type="password" name="edit_confirm_password" id="edit_confirm_password"
                                    class="ft-field" minlength="8" maxlength="20">
                            </div>

                            <div class="md:col-span-1">
                                <label for="edit_role_id" class="ft-label">Role <span
                                        class="text-red-600">*</span></label>
                                <select id="edit_role_id" name="edit_role_id" class="ft-field" required>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="md:col-span-1">
                                <label for="edit_is_active" class="ft-label">Status <span
                                        class="text-red-600">*</span></label>
                                <select id="edit_is_active" name="edit_is_active" class="ft-field" required>
                                    <option value='1'>Active</option>
                                    <option value='0'>Inactive</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="ft-btn ft-btn-primary w-full justify-center">
                            Update User
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- End edit modal -->

    <script>
        $(document).ready(function() {
            $('#employee_code').select2({
                placeholder: "Select employee",
                allowClear: true,
                width: '100%',
                dropdownParent: $('#add-modal')
            });

            $('#edit_employee_code').select2({
                placeholder: "Select employee",
                allowClear: true,
                width: '100%',
                dropdownParent: $('#edit-modal')
            });

            // Focus first field when Flowbite modal becomes visible
            function focusFirstField(modalId, fieldId) {
                const modal = document.getElementById(modalId);

                const observer = new MutationObserver(function() {
                    if (!modal.classList.contains('hidden')) {

                        setTimeout(function() {
                            const field = $('#' + fieldId);

                            if (field.hasClass('select2-hidden-accessible')) {
                                field.select2('open');

                                setTimeout(function() {
                                    $('.select2-container--open .select2-search__field')
                                        .trigger('focus');
                                }, 100);
                            } else {
                                field.trigger('focus');
                            }

                        }, 150);
                    }
                });

                observer.observe(modal, {
                    attributes: true,
                    attributeFilter: ['class']
                });
            }

            // Initialize focus observers
            focusFirstField('add-modal', 'employee_code');
            focusFirstField('edit-modal', 'edit_email');

            // ---- DEBUG: confirm handler is attached ----
            // console.log('Employee select handler attached:', $('#employee_code').length > 0);

            function loadEmployee(code, prefix) {
                if (!code) return;

                console.log('Fetching employee:', code);

                $.ajax({
                        url: "{{ route('user.employee.details', ['employeeCode' => '__CODE__']) }}".replace(
                            '__CODE__', encodeURIComponent(code)),
                        type: 'GET',
                        dataType: 'json',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .done(function(data) {
                        console.log('Employee data received:', data);
                        $('#' + prefix + 'lname').val(data.lname || '');
                        $('#' + prefix + 'fname').val(data.fname || '');
                        $('#' + prefix + 'mname').val(data.mname || '');
                        if (!$('#' + prefix + 'email').val()) {
                            $('#' + prefix + 'email').val(data.email || '');
                        }
                    })
                    .fail(function(xhr) {
                        console.error('Employee fetch failed:', xhr.status, xhr.responseText);
                        $('#' + prefix + 'lname, #' + prefix + 'fname, #' + prefix + 'mname').val('');
                    });
            }

            // Add modal
            $('#employee_code').on('select2:select', function(e) {
                loadEmployee(e.params.data.id, '');
            });

            // Edit modal
            $('#edit_employee_code').on('select2:select', function(e) {
                loadEmployee(e.params.data.id, 'edit_');
            });

        });

        function clearModalFields() {
            // Clear all form fields
            const form = document.querySelector('form');
            form.reset();

            // Remove any success messages after a delay
            setTimeout(() => {
                const successMessage = document.querySelector('[data-success]');
                if (successMessage) {
                    successMessage.remove();
                }
            }, 3000);
        }

        function openEditModal(button) {
            const id = button.getAttribute('data-id');
            document.getElementById('edit_id').value = button.getAttribute('data-id');
            $('#edit_employee_code')
                .val(button.getAttribute('data-employee_code'))
                .trigger('change');

            document.getElementById('edit_lname').value = button.getAttribute('data-lname');
            document.getElementById('edit_fname').value = button.getAttribute('data-fname');
            document.getElementById('edit_mname').value = button.getAttribute('data-mname');
            document.getElementById('edit_email').value = button.getAttribute('data-email');
            document.getElementById('edit_is_active').value = button.getAttribute('data-status');
            document.getElementById('edit_role_id').value = button.getAttribute('data-role_id');

            const form = document.getElementById('editForm');
            form.action = `user/${id}`;
        }
    </script>
@endsection
