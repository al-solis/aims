@extends('dashboard')

@section('content')
    @php
        $badge = [
            1 => ['Active', 'text-green-800 bg-green-100'],
            2 => ['Void', 'text-red-800 bg-red-100'],
        ];
    @endphp

    <div class="ft-page p-6 space-y-6 max-w-7xl mx-auto">
        <div class="ft-card">
            <div class="ft-card-head">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1>Memorandum Receipts</h1>
                        <p>Record the assets issued to each employee, and reprint or void a receipt.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('asset.index') }}" class="ft-btn ft-btn-ghost"
                            style="color: var(--ft-on-ink); background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.25);">
                            Back to Assets
                        </a>
                        <a href="{{ route('asset.mr.create') }}" @if (!$canCreate) disabled @endif
                            class="ft-btn ft-btn-primary {{ $canCreate ? '' : 'cursor-not-allowed opacity-50 pointer-events-none' }}"
                            style="color: var(--ft-ink); background: var(--ft-surface); border-color: var(--ft-surface);">
                            <i class="bi bi-plus-lg mr-1"></i> New MR
                        </a>
                    </div>
                </div>
            </div>

            {{-- Filters --}}
            <form action="{{ url()->current() }}" method="GET" class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="sm:col-span-2">
                        <label for="searchInput" class="block text-xs font-semibold text-gray-600 mb-1">Search</label>
                        <input type="text" id="searchInput" name="search" class="ft-field w-full"
                            placeholder="MR no., employee name or code..." value="{{ request('search') }}">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Employee</label>
                        <select name="searchemp" class="ft-field w-full min-w-0" onchange="this.form.submit()">
                            <option value="">All Employees</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected(request('searchemp') == $employee->id)>
                                    {{ $employee->last_name }}, {{ $employee->first_name }} — {{ $employee->employee_code }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Status</label>
                        <select name="status" class="ft-field w-full min-w-0" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="1" @selected(request('status') === '1')>Active</option>
                            <option value="2" @selected(request('status') === '2')>Void</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 mt-4">
                    @if (request()->hasAny(['search', 'searchemp', 'status']))
                        <a href="{{ url()->current() }}" class="ft-btn ft-btn-ghost"><i class="bi bi-x-lg mr-1"></i>
                            Reset</a>
                    @endif
                    <button type="submit" class="ft-btn ft-btn-primary"><i class="bi bi-funnel mr-1"></i> Filter</button>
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
                            @if (session('print_id'))
                                <a href="{{ route('asset.mr.print', session('print_id')) }}" target="_blank"
                                    class="ft-btn ft-btn-primary"><i class="bi bi-printer mr-1"></i> Print MR</a>
                            @endif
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
                                <th>MR No.</th>
                                <th>Employee</th>
                                <th>Assets</th>
                                <th>Date Issued</th>
                                <th>Created By</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($receipts as $mr)
                                @php [$label, $tone] = $badge[$mr->status] ?? ['Unknown', 'text-gray-800 bg-gray-100']; @endphp
                                <tr>
                                    <td class="font-semibold" style="color: var(--ft-ink);">{{ $mr->mr_number }}</td>
                                    <td>
                                        {{ $mr->employee ? $mr->employee->last_name . ', ' . $mr->employee->first_name : 'N/A' }}
                                        <div class="text-xs text-gray-500">{{ $mr->employee?->employee_code }}</div>
                                    </td>
                                    <td>
                                        {{ $mr->items->count() }}
                                        {{ \Illuminate\Support\Str::plural('asset', $mr->items->count()) }}
                                        <div class="text-xs text-gray-500"
                                            title="{{ $mr->items->pluck('name')->implode(', ') }}">
                                            {{ \Illuminate\Support\Str::limit($mr->items->pluck('name')->implode(', '), 50) }}
                                        </div>
                                    </td>
                                    <td>{{ $mr->issued_date?->format('M d, Y') }}</td>
                                    <td>{{ $mr->creator ? $mr->creator->lname . ', ' . $mr->creator->fname : '—' }}</td>
                                    <td>
                                        <span
                                            class="px-2 py-1 text-xs font-semibold rounded-full {{ $tone }}">{{ $label }}</span>
                                        @if ($mr->isVoid())
                                            <div class="text-xs text-gray-500" title="{{ $mr->void_reason }}">
                                                {{ $mr->voided_at?->format('M d, Y') }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right space-x-2">
                                        @unless ($mr->isVoid())
                                            <a href="{{ route('asset.mr.print', $mr->id) }}" target="_blank"
                                                class="text-blue-600 hover:text-blue-900" title="Reprint">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                            @if ($canDelete)
                                                <button type="button" class="text-red-600 hover:text-red-900" title="Void"
                                                    onclick="voidMr('{{ route('asset.mr.void', $mr->id) }}', '{{ $mr->mr_number }}')">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            @endif
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="ft-empty">No memorandum receipts found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end text-xs" style="color: var(--ft-muted);">{{ $receipts->links() }}</div>
            </div>
        </div>
    </div>

    <script>
        async function voidMr(url, number) {
            if (!confirm(`Void Memorandum Receipt ${number}? Its assets can be issued again afterwards.`)) return;

            const reason = prompt('Reason for voiding (optional):');
            if (reason === null) return;

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        reason
                    })
                });
                const data = await res.json().catch(() => ({}));
                alert(data.message || (res.ok ? 'Done.' : `Request failed (HTTP ${res.status}).`));
                if (res.ok) location.reload();
            } catch (e) {
                alert('Network error. Please try again.');
            }
        }

        // Search as you type, like the other lists
        (function() {
            const input = document.getElementById('searchInput');
            let t;
            input.addEventListener('input', () => {
                clearTimeout(t);
                t = setTimeout(() => input.form.submit(), 600);
            });
            if (input.value) {
                input.focus();
                input.setSelectionRange(input.value.length, input.value.length);
            }
        })();
    </script>
@endsection
