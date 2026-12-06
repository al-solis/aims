@extends('dashboard')

@section('content')
    @php
        $badge = [
            'Active' => 'text-green-800 bg-green-100',
            'Approved' => 'text-green-800 bg-green-100',
            'Pending' => 'text-amber-800 bg-amber-100',
            'Rejected' => 'text-red-800 bg-red-100',
            'Void' => 'text-red-800 bg-red-100',
        ];
    @endphp

    <div class="ft-page p-6 space-y-6 max-w-7xl mx-auto">
        <div class="ft-card">
            <div class="ft-card-head">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1>{{ $title }}</h1>
                        <p>Manage and generate {{ strtolower($title) }}.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('reports.index') }}" class="ft-btn ft-btn-ghost"
                            style="color: var(--ft-on-ink); background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.25);">
                            Back to Reports
                        </a>
                        <a href="{{ route('reports.operational.create', $type) }}" class="ft-btn ft-btn-primary"
                            style="color: var(--ft-ink); background: var(--ft-surface); border-color: var(--ft-surface);">
                            <i class="bi bi-plus-lg mr-1"></i> Add New
                        </a>
                    </div>
                </div>
            </div>

            {{-- Filters --}}
            <form action="{{ url()->current() }}" method="GET" id="filterForm"
                class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                    {{-- Search (full row) --}}
                    <div class="sm:col-span-2 lg:col-span-4">
                        <label for="searchInput" class="block text-xs font-semibold text-gray-600 mb-1">Search</label>
                        <input type="text" id="searchInput" name="search" class="ft-field w-full"
                            placeholder="Search by control no., name or description..." value="{{ request('search') }}">
                    </div>

                    {{-- Employee: wider when there are no location filters --}}
                    @php $hasLoc = in_array($type, ['assignment-order', 'back-to-work', 'relieved-order', 'awol-order']); @endphp
                    <div class="{{ $hasLoc ? '' : 'sm:col-span-2' }}">
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Employee</label>
                        <select name="searchemp" class="ft-field w-full min-w-0" onchange="this.form.submit()">
                            <option value="">All Employees</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}"
                                    {{ request('searchemp') == $employee->id ? 'selected' : '' }}>
                                    {{ $employee->last_name }}, {{ $employee->first_name }} —
                                    {{ $employee->employee_code }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if ($hasLoc)
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">From Location</label>
                            <select name="searchfromloc" class="ft-field w-full min-w-0" onchange="this.form.submit()">
                                <option value="">All From Locations</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}"
                                        {{ request('searchfromloc') == $location->id ? 'selected' : '' }}>
                                        {{ $location->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">To Location</label>
                            <select name="searchtoloc" class="ft-field w-full min-w-0" onchange="this.form.submit()">
                                <option value="">All To Locations</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}"
                                        {{ request('searchtoloc') == $location->id ? 'selected' : '' }}>
                                        {{ $location->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Status</label>
                        <select name="status" class="ft-field w-full min-w-0" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
                            <option value="2" {{ request('status') === '2' ? 'selected' : '' }}>Void</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 mt-4">
                    @if (request()->hasAny(['search', 'searchemp', 'searchfromloc', 'searchtoloc', 'status']))
                        <a href="{{ url()->current() }}" class="ft-btn ft-btn-ghost">
                            <i class="bi bi-x-lg mr-1"></i> Reset
                        </a>
                    @endif
                    <button type="submit" class="ft-btn ft-btn-primary">
                        <i class="bi bi-funnel mr-1"></i> Filter
                    </button>
                </div>
            </form>

            <div class="ft-body space-y-6">
                @if (session('success'))
                    <div class="ft-alert ft-alert-success">{{ session('success') }}</div>
                @endif

                <div class="ft-table-wrap">
                    <table class="ft-table">
                        <thead>
                            <tr>
                                <th>Control No.</th>
                                <th>Employee</th>
                                <th>Details</th>
                                <th>Date Created</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($records as $record)
                                @php $status = $record->statusLabel(); @endphp
                                <tr>
                                    <td class="font-semibold" style="color: var(--ft-ink);">{{ $record->control_number }}
                                    </td>
                                    <td>
                                        @if ($record->employee)
                                            {{ $record->employee->last_name }}, {{ $record->employee->first_name }}
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td>
                                        @if ($type === 'assignment-order' || $type === 'back-to-work' || $type === 'awol-order')
                                            To: {{ $record->toLocation->name ?? 'N/A' }}
                                            <div class="text-xs text-gray-500">Effective
                                                {{ \Carbon\Carbon::parse($record->effectivity_date)->format('M d, Y') }}
                                            </div>
                                        @elseif ($type === 'relieved-order')
                                            From: {{ $record->fromLocation->name ?? 'N/A' }}
                                            <div class="text-xs text-gray-500">Effective
                                                {{ \Carbon\Carbon::parse($record->effectivity_date)->format('M d, Y') }}
                                            </div>
                                        @else
                                            {{ $record->leave_type }}
                                            <div class="text-xs text-gray-500">
                                                {{ \Carbon\Carbon::parse($record->start_date)->format('M d') }} -
                                                {{ \Carbon\Carbon::parse($record->end_date)->format('M d, Y') }}
                                                ({{ $record->totalDays() }}
                                                {{ \Illuminate\Support\Str::plural('day', $record->totalDays()) }})
                                            </div>
                                        @endif
                                    </td>
                                    <td>{{ $record->created_at?->format('M d, Y') }}</td>
                                    <td>
                                        <span
                                            class="px-2 py-1 text-xs font-semibold rounded-full {{ $badge[$status] ?? 'text-gray-800 bg-gray-100' }}">{{ $status }}</span>
                                    </td>
                                    <td class="text-right space-x-2">
                                        @unless ($record->isVoid())
                                            <a href="{{ route('reports.operational.reprint', [$type, $record->id]) }}"
                                                target="_blank" class="text-blue-600 hover:text-blue-900" title="Reprint">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        @endunless

                                        @if ($record->isEditable())
                                            <a href="{{ route('reports.operational.edit', [$type, $record->id]) }}"
                                                class="text-yellow-600 hover:text-yellow-900" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        @endif

                                        @unless ($record->isVoid())
                                            <form action="{{ route('reports.operational.void', [$type, $record->id]) }}"
                                                method="POST" class="inline-block"
                                                onsubmit="return confirm('Are you sure you want to void this document?');">
                                                @csrf
                                                <button type="submit" class="text-red-600 hover:text-red-900" title="Void">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="ft-empty">No records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            (function() {
                const input = document.getElementById('searchInput');
                let t;
                input.addEventListener('input', () => {
                    clearTimeout(t);
                    t = setTimeout(() => input.form.submit(), 600);
                });
                // Keep the cursor at the end after the page reloads with a search value
                if (input.value) {
                    input.focus();
                    input.setSelectionRange(input.value.length, input.value.length);
                }
            })();
        </script>
    @endpush
@endsection
