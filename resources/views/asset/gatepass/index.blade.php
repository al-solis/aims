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
                        <h1>Property Gate Pass</h1>
                        <p>Authorize assets and supplies to leave the premises, then reprint or void the pass.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('asset.index') }}" class="ft-btn ft-btn-ghost"
                            style="color: var(--ft-on-ink); background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.25);">
                            Back to Assets
                        </a>
                        <a href="{{ route('asset.gatepass.create') }}" @if (!$canCreate) disabled @endif
                            class="ft-btn ft-btn-primary {{ $canCreate ? '' : 'cursor-not-allowed opacity-50 pointer-events-none' }}"
                            style="color: var(--ft-ink); background: var(--ft-surface); border-color: var(--ft-surface);">
                            <i class="bi bi-plus-lg mr-1"></i> New Gate Pass
                        </a>

                        <a href="{{ $canUpdate ? route('gate-pass-setting.index') : '#' }}"
                            @unless ($canUpdate) aria-disabled="true" tabindex="-1" @endunless
                            class="ft-btn ft-btn-ghost {{ !$canUpdate ? 'cursor-not-allowed opacity-50 pointer-events-none' : '' }}"
                            style="color: var(--ft-on-ink); background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.25);">
                            <i class="bi bi-pen"></i>
                            Setup Signatory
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
                            placeholder="Gate pass no., bearer or destination..." value="{{ request('search') }}">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Requesting unit</label>
                        <select name="searchloc" class="ft-field w-full min-w-0" onchange="this.form.submit()">
                            <option value="">All units</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @selected(request('searchloc') == $location->id)>{{ $location->name }}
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
                    @if (request()->hasAny(['search', 'searchloc', 'status']))
                        <a href="{{ url()->current() }}" class="ft-btn ft-btn-ghost"><i class="bi bi-x-lg mr-1"></i>
                            Reset</a>
                    @endif
                    <button type="submit" class="ft-btn ft-btn-primary"><i class="bi bi-funnel mr-1"></i> Filter</button>
                </div>
            </form>

            <div class="ft-body space-y-6">
                @if ($errors->any())
                    <div class="ft-alert ft-alert-error">{{ $errors->first() }}</div>
                @endif
                @if (session('success'))
                    <div class="ft-alert ft-alert-success flex flex-wrap items-center justify-between gap-2">
                        <span>{{ session('success') }}</span>
                        @if (session('print_id'))
                            <a href="{{ route('asset.gatepass.print', session('print_id')) }}" target="_blank"
                                class="ft-btn ft-btn-primary"><i class="bi bi-printer mr-1"></i> Print Gate Pass</a>
                        @endif
                    </div>
                @endif

                <div class="ft-table-wrap">
                    <table class="ft-table">
                        <thead>
                            <tr>
                                <th>Gate Pass No.</th>
                                <th>Requesting Unit</th>
                                <th>Bearer</th>
                                <th>Destination</th>
                                <th>Valid</th>
                                <th>Items</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($passes as $pass)
                                @php [$label, $tone] = $badge[$pass->status] ?? ['Unknown', 'text-gray-800 bg-gray-100']; @endphp
                                <tr>
                                    <td class="font-semibold" style="color: var(--ft-ink);">
                                        {{ $pass->gatepass_number }}
                                        <div class="text-xs font-normal text-gray-500">
                                            {{ $pass->date_requested?->format('M d, Y') }}</div>
                                    </td>
                                    <td>{{ $pass->location?->name ?? '—' }}</td>
                                    <td>
                                        {{ $pass->bearer ? $pass->bearer->last_name . ', ' . $pass->bearer->first_name : 'N/A' }}
                                    </td>
                                    <td>{{ $pass->destination }}</td>
                                    <td class="whitespace-nowrap">
                                        {{ $pass->valid_from?->format('M d') }} – {{ $pass->valid_to?->format('M d, Y') }}
                                    </td>
                                    <td>
                                        {{ $pass->items->count() }}
                                        {{ \Illuminate\Support\Str::plural('item', $pass->items->count()) }}
                                        <div class="text-xs text-gray-500"
                                            title="{{ $pass->items->pluck('description')->implode(', ') }}">
                                            {{ \Illuminate\Support\Str::limit($pass->items->pluck('description')->implode(', '), 45) }}
                                        </div>
                                    </td>
                                    <td>
                                        <span
                                            class="px-2 py-1 text-xs font-semibold rounded-full {{ $tone }}">{{ $label }}</span>
                                        @if ($pass->isVoid())
                                            <div class="text-xs text-gray-500" title="{{ $pass->void_reason }}">
                                                {{ $pass->voided_at?->format('M d, Y') }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right space-x-2 whitespace-nowrap">
                                        @unless ($pass->isVoid())
                                            <a href="{{ route('asset.gatepass.print', $pass->id) }}" target="_blank"
                                                class="text-blue-600 hover:text-blue-900" title="Reprint">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                            @if ($canDelete)
                                                <button type="button" class="text-red-600 hover:text-red-900" title="Void"
                                                    onclick="voidPass('{{ route('asset.gatepass.void', $pass->id) }}', '{{ $pass->gatepass_number }}')">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            @endif
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="ft-empty">No gate passes found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end text-xs" style="color: var(--ft-muted);">{{ $passes->links() }}</div>
            </div>
        </div>
    </div>

    <script>
        async function voidPass(url, number) {
            if (!confirm(`Void Gate Pass ${number}? This cannot be undone.`)) return;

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
