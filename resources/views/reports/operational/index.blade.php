@extends('dashboard')

@section('content')
    @php
        $badge = [
            'Active' => 'text-green-800 bg-green-100',
            'Approved' => 'text-green-800 bg-green-100',
            'Pending' => 'text-amber-800 bg-amber-100',
            'Submitted' => 'text-indigo-800 bg-indigo-100',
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

                <div class="ft-table-wrap">
                    <table class="ft-table">
                        <thead>
                            <tr>
                                <th>Control No.</th>
                                <th>Employee</th>
                                <th>Details</th>
                                <th>Date Created</th>
                                <th>Status</th>
                                @if ($type === 'leave-form')
                                    <th>Current Approver</th>
                                @endif
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($records as $record)
                                @php $status = $record->statusLabel(); @endphp
                                <tr>
                                    <td class="font-semibold" style="color: var(--ft-ink);">
                                        @if ($type === 'leave-form')
                                            <button type="button" onclick="openLeaveDrawer({{ $record->id }})"
                                                class="font-semibold underline decoration-dotted underline-offset-4 hover:decoration-solid"
                                                title="View details">{{ $record->control_number }}</button>
                                        @else
                                            {{ $record->control_number }}
                                        @endif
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
                                    @if ($type === 'leave-form')
                                        <td>{{ $record->status === 'Submitted' ? $record->current_approver_name : '—' }}
                                        </td>
                                    @endif
                                    <td class="text-right space-x-2">
                                        @unless ($record->isVoid())
                                            <a href="{{ route('reports.operational.reprint', [$type, $record->id]) }}"
                                                target="_blank" class="text-blue-600 hover:text-blue-900" title="Reprint">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        @endunless

                                        @if ($type === 'leave-form')
                                            @if ($record->isApprovalDraft() && $record->created_by == auth()->id())
                                                <button type="button" class="text-indigo-600 hover:text-indigo-900"
                                                    title="Submit for approval"
                                                    onclick="leaveAction('{{ route('reports.operational.submit', [$type, $record->id]) }}', 'submit', '{{ $record->control_number }}')">
                                                    <i class="bi bi-send"></i>
                                                </button>
                                            @endif
                                            @if ($record->canBeApprovedBy(auth()->user()))
                                                <button type="button" class="text-green-600 hover:text-green-900"
                                                    title="Approve"
                                                    onclick="leaveAction('{{ route('reports.operational.approve', [$type, $record->id]) }}', 'approve', '{{ $record->control_number }}', true)">
                                                    <i class="bi bi-check-circle"></i>
                                                </button>
                                                <button type="button" class="text-red-600 hover:text-red-900"
                                                    title="Reject"
                                                    onclick="leaveAction('{{ route('reports.operational.reject', [$type, $record->id]) }}', 'reject', '{{ $record->control_number }}', true)">
                                                    <i class="bi bi-hand-thumbs-down"></i>
                                                </button>
                                            @endif
                                        @endif

                                        @if ($record->isEditable())
                                            <a href="{{ route('reports.operational.edit', [$type, $record->id]) }}"
                                                class="text-yellow-600 hover:text-yellow-900" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        @endif

                                        @unless ($record->isVoid() || ($type === 'leave-form' && $record->status === 'Approved'))
                                            <form action="{{ route('reports.operational.void', [$type, $record->id]) }}"
                                                method="POST" class="inline-block"
                                                onsubmit="return confirm('Are you sure you want to void this document?');">
                                                @csrf
                                                <button type="submit" class="text-red-600 hover:text-red-900"
                                                    title="Void">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $type === 'leave-form' ? 7 : 6 }}" class="ft-empty">No records found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>


    @if ($type === 'leave-form')
        @php
            $person = fn($e) => $e ? trim($e->last_name . ', ' . $e->first_name) : '—';
            $leaveDrawer = $records
                ->mapWithKeys(
                    fn($r) => [
                        $r->id => [
                            'control' => $r->control_number,
                            'status' => $r->statusLabel(),
                            'employee' => $person($r->employee),
                            'employee_code' => $r->employee?->employee_code,
                            'location' => $r->location?->name ?? '—',
                            'leave_type' => $r->leave_type,
                            'dates' =>
                                \Carbon\Carbon::parse($r->start_date)->format('M d, Y') .
                                ' – ' .
                                \Carbon\Carbon::parse($r->end_date)->format('M d, Y'),
                            'days' => $r->totalDays(),
                            'reason' => $r->reason,
                            'requested_by' => $person($r->requester),
                            'recommended_by' => $person($r->recommender),
                            'approved_by' => $person($r->approver),
                            'created_by' => $r->creator ? $r->creator->lname . ', ' . $r->creator->fname : '—',
                            'created_at' => $r->created_at?->format('M d, Y h:i A'),
                            'submitted_at' => $r->submitted_at?->format('M d, Y h:i A'),
                            'awaiting' => $r->status === 'Submitted' ? $r->current_approver_name : null,
                            'history' => $r->approvalHistory
                                ->sortBy('created_at')
                                ->map(
                                    fn($h) => [
                                        'location' => $h->location?->name ?? '—',
                                        'approver' => $h->approver
                                            ? $h->approver->lname . ', ' . $h->approver->fname
                                            : '—',
                                        'approved' => (int) $h->approved === 1,
                                        'date' => $h->created_at?->format('M d, Y h:i A'),
                                        'remarks' => $h->remarks,
                                    ],
                                )
                                ->values(),
                        ],
                    ],
                )
                ->all();
        @endphp

        {{-- Details drawer --}}
        <div id="leaveDrawerOverlay" class="fixed inset-0 z-40 hidden bg-black/40" onclick="closeLeaveDrawer()"></div>
        <aside id="leaveDrawer" role="dialog" aria-modal="true" aria-labelledby="leaveDrawerTitle"
            class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md translate-x-full flex-col bg-white shadow-2xl transition-transform duration-200">
            <header class="flex items-start justify-between gap-3 border-b p-5" style="border-color: var(--ft-line);">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Leave Form</p>
                    <h2 id="leaveDrawerTitle" class="text-lg font-bold" style="color: var(--ft-ink);"></h2>
                    <span id="leaveDrawerStatus"
                        class="mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-semibold"></span>
                </div>
                <button type="button" onclick="closeLeaveDrawer()"
                    class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </header>
            <div id="leaveDrawerBody" class="flex-1 space-y-6 overflow-y-auto p-5"></div>
        </aside>

        <script>
            const LEAVE_DATA = @json($leaveDrawer);
            const LEAVE_BADGE = @json($badge);
        </script>
    @endif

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

    {{-- Inline, so it runs even if the layout doesn't print the scripts stack --}}
    <script>
        const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));

        function openLeaveDrawer(id) {
            const d = LEAVE_DATA[id];
            if (!d) return;

            const row = (label, value) => `
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">${esc(label)}</dt>
                        <dd class="mt-0.5 text-sm" style="color: var(--ft-ink);">${value ? esc(value) : '—'}</dd>
                    </div>`;

            const history = d.history.length ? d.history.map(h => `
                    <li class="relative pl-6">
                        <span class="absolute left-0 top-1.5 h-3 w-3 rounded-full ${h.approved ? 'bg-emerald-500' : 'bg-red-500'}"></span>
                        <p class="text-sm font-semibold" style="color: var(--ft-ink);">
                            ${h.approved ? 'Approved' : 'Rejected'} · ${esc(h.approver)}</p>
                        <p class="text-xs text-gray-500">${esc(h.location)} · ${esc(h.date)}</p>
                        ${h.remarks ? `<p class="mt-1 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700">${esc(h.remarks)}</p>` : ''}
                    </li>`).join('') : '<li class="text-sm text-gray-500">No approval activity yet.</li>';

            document.getElementById('leaveDrawerTitle').textContent = d.control;
            const badge = document.getElementById('leaveDrawerStatus');
            badge.className = 'mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-semibold ' + (LEAVE_BADGE[d
                .status] || 'text-gray-800 bg-gray-100');
            badge.textContent = d.status;

            document.getElementById('leaveDrawerBody').innerHTML = `
                    ${d.awaiting ? `<div class="flex gap-3 rounded-xl border border-indigo-200 bg-indigo-50 p-3 text-sm text-indigo-900">
                            <i class="bi bi-hourglass-split mt-0.5"></i><p>Waiting for <strong>${esc(d.awaiting)}</strong></p></div>` : ''}

                    <section>
                        <h3 class="mb-3 text-sm font-bold" style="color: var(--ft-ink);">Details</h3>
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-4">
                            ${row('Employee', d.employee)}
                            ${row('Employee code', d.employee_code)}
                            ${row('Location', d.location)}
                            ${row('Leave type', d.leave_type)}
                            <div class="col-span-2">${row('Dates', d.dates + ' (' + d.days + (d.days === 1 ? ' day)' : ' days)'))}</div>
                            <div class="col-span-2">${row('Reason', d.reason)}</div>
                        </dl>
                    </section>

                    <section>
                        <h3 class="mb-3 text-sm font-bold" style="color: var(--ft-ink);">Signatories</h3>
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-4">
                            ${row('Requested by', d.requested_by)}
                            ${row('Recommended by', d.recommended_by)}
                            ${row('Approved by', d.approved_by)}
                        </dl>
                    </section>

                    <section>
                        <h3 class="mb-3 text-sm font-bold" style="color: var(--ft-ink);">Approval history</h3>
                        <ol class="space-y-4 border-l pl-3 ml-1.5" style="border-color: var(--ft-line);">${history}</ol>
                    </section>

                    <section>
                        <h3 class="mb-3 text-sm font-bold" style="color: var(--ft-ink);">Record</h3>
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-4">
                            ${row('Created by', d.created_by)}
                            ${row('Created', d.created_at)}
                            ${row('Submitted', d.submitted_at)}
                        </dl>
                    </section>`;

            document.getElementById('leaveDrawerOverlay').classList.remove('hidden');
            document.getElementById('leaveDrawer').classList.remove('translate-x-full');
        }

        function closeLeaveDrawer() {
            document.getElementById('leaveDrawerOverlay').classList.add('hidden');
            document.getElementById('leaveDrawer').classList.add('translate-x-full');
        }

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') closeLeaveDrawer();
        });

        async function leaveAction(url, action, controlNumber, askRemarks = false) {
            if (!confirm(`Are you sure you want to ${action} leave form ${controlNumber}?`)) return;

            let remarks = null;
            if (askRemarks) {
                remarks = prompt('Enter remarks (optional):');
                if (remarks === null) return;
            }

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        remarks
                    })
                });
                const data = await res.json().catch(() => ({}));
                alert(data.message || (res.ok ? 'Done.' : `Request failed (HTTP ${res.status}). Please try again.`));
                if (res.ok) location.reload();
            } catch (e) {
                alert('Network error. Please try again.');
            }
        }
    </script>
@endsection
