@extends('dashboard')

@section('content')
    <link rel="stylesheet" href="{{ asset('assets/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/form-theme.css') }}">

    <div class="ft-page max-w-5xl px-4 py-10 sm:px-6 lg:px-8 lg:py-6 mx-auto">

        @if ($errors->any())
            <div class="ft-alert ft-alert-error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="ft-card">
            <div class="ft-card-head">
                <h1>New Property Gate Pass</h1>
                <p>Authorization for the bearer to bring out supplies, materials and equipment.</p>
            </div>

            <div class="ft-body">
                <form action="{{ route('asset.gatepass.store') }}" method="POST" id="gpForm">
                    @csrf

                    <h3 class="ft-section-title" style="margin-top: 0;">Request</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="date_requested" class="ft-label">Date requested *</label>
                            <input type="date" name="date_requested" id="date_requested" class="ft-field"
                                value="{{ old('date_requested', now()->format('Y-m-d')) }}" required>
                        </div>

                        <div>
                            <label for="location_id" class="ft-label">Requesting unit *</label>
                            <select name="location_id" id="location_id" class="select2 ft-field" required>
                                <option value="">Select unit</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}" @selected(old('location_id', $me?->location_id) == $location->id)>{{ $location->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="requested_by" class="ft-label">Requested by (bearer) *</label>
                            <select name="requested_by" id="requested_by" class="select2 ft-field" required>
                                <option value="">Select employee</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected(old('requested_by', $me?->id) == $employee->id)>
                                        {{ $employee->last_name }}, {{ $employee->first_name }} —
                                        {{ $employee->employee_code }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="destination" class="ft-label">Destination *</label>
                            <input type="text" name="destination" id="destination" class="ft-field" maxlength="255"
                                value="{{ old('destination') }}" placeholder="Where the items are going" required>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="purpose" class="ft-label">Purpose *</label>
                            <textarea name="purpose" id="purpose" rows="2" class="ft-field" maxlength="1000"
                                placeholder="To be filled out by the requesting unit" required>{{ old('purpose') }}</textarea>
                        </div>
                    </div>

                    <h3 class="ft-section-title">Gate pass validity</h3>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="valid_from" class="ft-label">Period from *</label>
                            <input type="date" name="valid_from" id="valid_from" class="ft-field"
                                value="{{ old('valid_from', now()->format('Y-m-d')) }}" required>
                        </div>
                        <div>
                            <label for="valid_to" class="ft-label">Period to *</label>
                            <input type="date" name="valid_to" id="valid_to" class="ft-field"
                                value="{{ old('valid_to', now()->format('Y-m-d')) }}" required>
                        </div>
                        <div>
                            <label for="time_out" class="ft-label">Time out</label>
                            <input type="time" name="time_out" id="time_out" class="ft-field"
                                value="{{ old('time_out') }}">
                        </div>
                        <div>
                            <label for="time_in" class="ft-label">Time in</label>
                            <input type="time" name="time_in" id="time_in" class="ft-field"
                                value="{{ old('time_in') }}">
                        </div>
                    </div>

                    <h3 class="ft-section-title">Items</h3>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-stretch">
                        <div class="sm:w-40 shrink-0">
                            <select id="itemType" class="ft-field w-full" aria-label="Item type">
                                <option value="asset">Asset</option>
                                <option value="supply">Supply</option>
                            </select>
                        </div>

                        <div class="relative flex-1 min-w-0">
                            <input type="text" id="itemSearch" class="ft-field w-full" autocomplete="off"
                                placeholder="Search by name or code (at least 2 characters)…">

                            <div id="results"
                                class="mt-2 hidden w-full max-h-64 overflow-y-auto rounded-xl border bg-white shadow-sm"
                                style="border-color: var(--ft-line);"></div>
                        </div>
                    </div>

                    <div class="ft-table-wrap mt-4">
                        <table class="ft-table">
                            <thead>
                                <tr>
                                    <th class="w-10">No.</th>
                                    <th class="w-28">Qty</th>
                                    <th>Classification</th>
                                    <th>Description</th>
                                    <th class="w-12"><span class="sr-only">Remove</span></th>
                                </tr>
                            </thead>
                            <tbody id="itemRows"></tbody>
                        </table>
                    </div>

                    <div class="ft-divider mt-8 pt-5 flex justify-end gap-x-2">
                        <a href="{{ route('asset.gatepass.index') }}" class="ft-btn ft-btn-ghost">Cancel</a>
                        <button type="submit" id="saveBtn" class="ft-btn ft-btn-primary" disabled>Create Gate
                            Pass</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const lookupUrl = @json(route('asset.gatepass.lookup'));
            const items = @json($prefill);
            const rowsEl = document.getElementById('itemRows');
            const resultsEl = document.getElementById('results');
            const search = document.getElementById('itemSearch');
            const typeEl = document.getElementById('itemType');
            const saveBtn = document.getElementById('saveBtn');

            const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
            const has = (type, id) => items.some(i => i.type === type && i.id === id);

            function render() {
                if (!items.length) {
                    rowsEl.innerHTML =
                        '<tr><td colspan="5" class="ft-empty">No items yet. Search above to add assets or supplies.</td></tr>';
                } else {
                    rowsEl.innerHTML = items.map((it, n) => `
                        <tr>
                            <td>${n + 1}
                                <input type="hidden" name="items[${n}][type]" value="${it.type}">
                                <input type="hidden" name="items[${n}][id]" value="${it.id}">
                            </td>
                            <td>
                                ${it.type === 'asset'
                                    ? `<input type="hidden" name="items[${n}][qty]" value="1"><span class="text-sm">1</span>`
                                    : `<input type="number" name="items[${n}][qty]" value="${esc(it.qty)}" min="0.01" step="any"
                                                          ${it.max ? `max="${it.max}"` : ''} data-index="${n}" class="qty ft-field" required>
                                                       <span class="text-xs text-gray-500">${esc(it.unit)}</span>`}
                            </td>
                            <td>${esc(it.classification) || '—'}</td>
                            <td>
                                <span class="font-semibold" style="color: var(--ft-ink);">${esc(it.name)}</span>
                                <div class="text-xs text-gray-500">${esc(it.code)} · ${it.type === 'asset' ? 'Asset' : 'Supply'}${it.note ? ' · ' + esc(it.note) : ''}</div>
                            </td>
                            <td><button type="button" data-remove="${n}" class="text-red-600 hover:text-red-900" title="Remove"><i class="bi bi-trash3"></i></button></td>
                        </tr>`).join('');
                }
                saveBtn.disabled = items.length === 0;
            }

            rowsEl.addEventListener('click', e => {
                const btn = e.target.closest('[data-remove]');
                if (!btn) return;
                items.splice(Number(btn.dataset.remove), 1);
                render();
            });

            rowsEl.addEventListener('input', e => {
                if (e.target.classList.contains('qty')) items[Number(e.target.dataset.index)].qty = e.target
                    .value;
            });

            let timer, seq = 0;

            function runSearch() {
                const q = search.value.trim();
                if (q.length < 2) {
                    resultsEl.classList.add('hidden');
                    return;
                }

                const mine = ++seq;
                fetch(`${lookupUrl}?type=${typeEl.value}&q=${encodeURIComponent(q)}`, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    })
                    .then(r => r.ok ? r.json() : Promise.reject(r.status))
                    .then(({
                        results
                    }) => {
                        if (mine !== seq) return;
                        resultsEl.classList.remove('hidden');
                        resultsEl.innerHTML = results.length ? results.map((r, i) => `
                            <button type="button" data-pick="${i}" ${has(r.type, r.id) ? 'disabled' : ''}
                                class="flex w-full items-center justify-between gap-3 border-b px-4 py-2.5 text-left text-sm last:border-b-0 hover:bg-gray-50 disabled:opacity-50"
                                style="border-color: var(--ft-line);">
                                <span>
                                    <span class="font-semibold" style="color: var(--ft-ink);">${esc(r.name)}</span>
                                    <span class="block text-xs text-gray-500">${esc(r.code)}${r.classification ? ' · ' + esc(r.classification) : ''}${r.note ? ' · ' + esc(r.note) : ''}</span>
                                </span>
                                <span class="text-xs text-gray-500">${has(r.type, r.id) ? 'Added' : 'Add'}</span>
                            </button>`).join('') :
                            '<p class="px-4 py-3 text-sm text-gray-500">No matches.</p>';
                        resultsEl._data = results;
                    })
                    .catch(() => {
                        resultsEl.classList.remove('hidden');
                        resultsEl.innerHTML =
                            '<p class="px-4 py-3 text-sm text-red-600">Search failed. Please try again.</p>';
                    });
            }

            search.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(runSearch, 300);
            });
            typeEl.addEventListener('change', () => {
                search.value = '';
                resultsEl.classList.add('hidden');
                search.focus();
            });

            resultsEl.addEventListener('click', e => {
                const btn = e.target.closest('[data-pick]');
                if (!btn) return;
                const r = resultsEl._data[Number(btn.dataset.pick)];
                if (has(r.type, r.id)) return;
                items.push({
                    ...r,
                    qty: 1
                });
                render();
                runSearch();
            });

            document.getElementById('valid_from').addEventListener('change', e => {
                const to = document.getElementById('valid_to');
                if (to.value < e.target.value) to.value = e.target.value;
                to.min = e.target.value;
            });

            if (window.jQuery && jQuery.fn.select2) {
                jQuery('#location_id, #requested_by').select2({
                    width: '100%'
                });
            }

            render();
        })();
    </script>
@endsection
