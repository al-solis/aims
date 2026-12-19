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
                <h1>New Memorandum Receipt</h1>
                <p>Choose an employee, then select the assigned assets to put on this receipt.</p>
            </div>

            <div class="ft-body">
                <form action="{{ route('asset.mr.store') }}" method="POST" id="mrForm">
                    @csrf

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label for="employee_id" class="ft-label">Employee *</label>
                            <select name="employee_id" id="employee_id" class="select2 ft-field" required>
                                <option value="">Select employee</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>
                                        {{ $employee->last_name }}, {{ $employee->first_name }} —
                                        {{ $employee->employee_code }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="issued_date" class="ft-label">Date issued *</label>
                            <input type="date" name="issued_date" id="issued_date" class="ft-field"
                                max="{{ now()->format('Y-m-d') }}" value="{{ old('issued_date', now()->format('Y-m-d')) }}"
                                required>
                        </div>

                        <div class="sm:col-span-3">
                            <label for="remarks" class="ft-label">Remarks</label>
                            <textarea name="remarks" id="remarks" rows="2" class="ft-field" placeholder="Add any notes">{{ old('remarks') }}</textarea>
                        </div>
                    </div>

                    <div class="mt-8 flex items-end justify-between gap-3">
                        <h3 class="ft-section-title" style="margin: 0;">Assigned assets</h3>
                        <p id="summary" class="text-sm text-gray-500">0 selected</p>
                    </div>

                    <div class="ft-table-wrap mt-3">
                        <table class="ft-table">
                            <thead>
                                <tr>
                                    <th class="w-10"><input type="checkbox" id="checkAll" aria-label="Select all"></th>
                                    <th>Asset code</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Serial</th>
                                    <th class="text-right">Cost</th>
                                </tr>
                            </thead>
                            <tbody id="assetRows">
                                <tr>
                                    <td colspan="6" class="ft-empty">Choose an employee to see their assigned assets.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-xs text-gray-500">
                        An asset already on an active MR for this employee is greyed out. Void that MR first to issue it
                        again.
                    </p>

                    <div class="ft-divider mt-8 pt-5 flex justify-end gap-x-2">
                        <a href="{{ route('asset.mr.index') }}" class="ft-btn ft-btn-ghost">Cancel</a>
                        <button type="submit" id="saveBtn" class="ft-btn ft-btn-primary" disabled>Create MR</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const select = document.getElementById('employee_id');
            const rows = document.getElementById('assetRows');
            const saveBtn = document.getElementById('saveBtn');
            const summary = document.getElementById('summary');
            const checkAll = document.getElementById('checkAll');
            const assetsUrl = @json(route('asset.mr.assets', ':id'));
            const previouslyChecked = @json(array_map('intval', (array) old('asset_ids', [])));

            const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
            const money = v => v === null || v === '' ? '—' : Number(v).toLocaleString('en-US', {
                minimumFractionDigits: 2
            });
            const boxes = () => [...rows.querySelectorAll('input[name="asset_ids[]"]:not(:disabled)')];

            function message(text) {
                rows.innerHTML = `<tr><td colspan="6" class="ft-empty">${esc(text)}</td></tr>`;
                refresh();
            }

            function refresh() {
                const all = boxes();
                const picked = all.filter(b => b.checked).length;
                summary.textContent = `${picked} selected`;
                saveBtn.disabled = picked === 0;
                checkAll.checked = all.length > 0 && picked === all.length;
                checkAll.disabled = all.length === 0;
            }

            async function load(employeeId) {
                if (!employeeId) return message('Choose an employee to see their assigned assets.');
                message('Loading…');

                try {
                    const res = await fetch(assetsUrl.replace(':id', employeeId), {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) throw new Error(res.status);
                    const {
                        assets
                    } = await res.json();

                    if (!assets.length) return message('This employee has no assigned assets.');

                    rows.innerHTML = assets.map(a => `
                        <tr class="${a.issued_on ? 'opacity-50' : ''}">
                            <td><input type="checkbox" name="asset_ids[]" value="${a.id}"
                                ${a.issued_on ? 'disabled' : ''} ${previouslyChecked.includes(a.id) && !a.issued_on ? 'checked' : ''}></td>
                            <td class="font-semibold" style="color: var(--ft-ink);">${esc(a.asset_code)}</td>
                            <td>${esc(a.name)}${a.issued_on ? `<div class="text-xs text-amber-700">Already on ${esc(a.issued_on)}</div>` : ''}</td>
                            <td>${esc(a.category) || '—'}</td>
                            <td>${esc(a.serial) || '—'}</td>
                            <td class="text-right tabular-nums">${money(a.cost)}</td>
                        </tr>`).join('');
                    refresh();
                } catch (e) {
                    message('Could not load the assets. Please try again.');
                }
            }

            rows.addEventListener('change', refresh);
            checkAll.addEventListener('change', () => {
                boxes().forEach(b => b.checked = checkAll.checked);
                refresh();
            });
            select.addEventListener('change', () => load(select.value));

            if (window.jQuery && jQuery.fn.select2) {
                jQuery(select).select2({
                        placeholder: 'Select employee',
                        allowClear: true,
                        width: '100%'
                    })
                    .on('change', () => load(select.value));
            }

            if (select.value) load(select.value);
        })();
    </script>
@endsection
