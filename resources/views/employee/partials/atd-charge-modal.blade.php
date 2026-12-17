{{-- ATD CHARGE: one ATD with any number of items - lost / damaged assets and other chargeables
     (paraphernalia, supplies, uniform...). Include once per page, just before @endsection.
     Employee page (opened from Asset Accountability):  @include('employee.partials.atd-charge-modal')
     ATD masterlist page ("New ATD", pick the employee): @include('employee.partials.atd-charge-modal', ['withPicker' => true, 'canCreate' => $canCreate]) --}}
@php $withPicker = $withPicker ?? false; @endphp
@if ($canCreate)
    <div id="atdChargeModal"
        class="hidden fixed inset-0 z-[60] items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div
            class="relative w-full max-w-3xl max-h-[90vh] flex flex-col bg-white rounded-xl shadow-lg border border-[var(--ft-line)]">
            <div class="flex justify-between items-center p-4 border-b border-[var(--ft-line)]">
                <div>
                    <h3 class="text-base font-bold" style="color: var(--ft-ink);">New Authority to Deduct</h3>
                    <p id="atdChargeEmployee" class="text-xs text-gray-500"></p>
                </div>
                <button type="button" onclick="closeAtdCharge()"
                    class="text-gray-400 hover:text-gray-900 text-xl leading-none px-2"
                    aria-label="Close">&times;</button>
            </div>

            <div class="p-4 space-y-4 overflow-y-auto flex-1 min-h-0">
                @if ($withPicker)
                    <div class="relative">
                        <label for="acEmpSearch" class="ft-label">Employee <span class="text-red-600">*</span></label>
                        <input type="text" id="acEmpSearch" class="ft-field" autocomplete="off"
                            placeholder="Type name or employee code...">
                        <div id="acEmpResults"
                            class="hidden absolute z-10 mt-1 w-full max-h-56 overflow-y-auto bg-white border border-[var(--ft-line)] rounded-lg shadow-lg">
                        </div>
                        <p id="acEmpPicked" class="hidden text-sm mt-1 font-semibold" style="color: var(--ft-ink);"></p>
                    </div>
                @endif

                <div id="acItems" class="space-y-3"></div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="acAddAsset" class="ft-btn ft-btn-ghost">+ Lost / damaged
                            asset</button>
                        <button type="button" id="acAddOther" class="ft-btn ft-btn-ghost">+ Other chargeable</button>
                    </div>
                    <p id="acSummary" class="text-sm font-semibold" style="color: var(--ft-ink);"></p>
                </div>

                <p class="text-xs text-gray-500">All items go under one ATD number as Pending. The settlement schedule
                    (once/twice a month, duration) and any additional fee are set on the ATD masterlist.</p>
            </div>

            <div class="flex justify-end gap-2 p-4 border-t border-[var(--ft-line)]">
                <button type="button" class="ft-btn ft-btn-ghost" onclick="closeAtdCharge()">Cancel</button>
                <button type="button" id="acSubmit" class="ft-btn ft-btn-primary">Add to ATD</button>
            </div>
        </div>
    </div>
@endif

<script>
    window.atdCanCharge = @json((bool) $canCreate);
    window.atdPickerMode = @json((bool) $withPicker);
    window.atdEmployee = window.atdEmployee || null;
    window.atdAssets = window.atdAssets || [];
</script>

@if ($canCreate)
    <script>
        (function() {
            const $ = id => document.getElementById(id);
            const csrf = '{{ csrf_token() }}';
            const peso = v => '₱' + Number(v || 0).toLocaleString('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
            const assets = () => window.atdAssets || [];
            const rows = () => Array.from($('acItems').querySelectorAll('.ac-row'));
            const f = (row, name) => row.querySelector(`[data-f="${name}"]`);

            function toast(message, type) {
                const t = document.createElement('div');
                t.className = 'ft-alert fixed top-4 right-4 z-[70] max-w-sm shadow-lg ' +
                    (type === 'success' ? 'ft-alert-success' : 'ft-alert-error');
                t.textContent = message;
                document.body.appendChild(t);
                setTimeout(() => t.remove(), 4000);
            }

            // ---------- row templates ----------
            const assetRowHtml = () => `
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold" style="color: var(--ft-ink);">Item <span class="ac-num"></span> &mdash; Lost / damaged asset</p>
                    <button type="button" class="ac-remove text-gray-400 hover:text-red-600 text-xl leading-none" title="Remove item" aria-label="Remove item">&times;</button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="ft-label">Type <span class="text-red-600">*</span></label>
                        <select data-f="item_type" class="ft-field">
                            <option value="lost_asset">Lost asset</option>
                            <option value="damaged_asset">Damaged asset</option>
                        </select>
                    </div>
                    <div>
                        <label class="ft-label"><span data-f="date_label">Date Lost</span> <span class="text-red-600">*</span></label>
                        <input type="date" data-f="incident_date" class="ft-field">
                    </div>
                </div>
                <div>
                    <label class="ft-label">Assigned Asset <span class="text-red-600">*</span></label>
                    <select data-f="asset_id" class="ft-field"></select>
                    <p data-f="no_assets" class="hidden text-xs text-red-600 mt-1">No assigned asset available to charge.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="ft-label">Acquisition Cost</label>
                        <input type="text" data-f="cost" class="ft-field" readonly>
                    </div>
                    <div>
                        <label class="ft-label">Amount to Charge (&#8369;) <span class="text-red-600">*</span></label>
                        <input type="number" data-f="amount" class="ft-field" min="0" step="0.01">
                    </div>
                </div>
                <div data-f="justify" class="hidden">
                    <label class="ft-label">Reason for Changing the Amount <span class="text-red-600">*</span></label>
                    <input type="text" data-f="adjustment_reason" class="ft-field" maxlength="1000" placeholder="e.g. repair cost per quotation">
                    <p class="text-xs text-amber-700 mt-1">The amount differs from the acquisition cost. Attach a reference document.</p>
                </div>
                <div>
                    <label class="ft-label">Reference Document <span data-f="doc_req" class="hidden text-red-600">*</span>
                        <span class="text-gray-500 font-normal">(incident report, quotation, receipt &middot; PDF, JPG, PNG &middot; max 5MB)</span></label>
                    <input type="file" data-f="doc" class="ft-field" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <label class="flex items-center gap-2 text-sm" style="color: var(--ft-ink);">
                    <input type="checkbox" data-f="mark_status">
                    <span>Also mark the asset as <span data-f="mark_label">Lost</span> in the asset list</span>
                </label>`;

            const otherRowHtml = () => `
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold" style="color: var(--ft-ink);">Item <span class="ac-num"></span> &mdash; Other chargeable</p>
                    <button type="button" class="ac-remove text-gray-400 hover:text-red-600 text-xl leading-none" title="Remove item" aria-label="Remove item">&times;</button>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="ft-label">Category <span class="text-red-600">*</span></label>
                        <select data-f="charge_category" class="ft-field">
                            <option value="paraphernalia">Paraphernalia</option>
                            <option value="supplies">Supplies</option>
                            <option value="uniform">Uniform</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ft-label">Item Description <span class="text-red-600">*</span></label>
                        <input type="text" data-f="item_description" class="ft-field" maxlength="150" placeholder="e.g. Baton, Raincoat, Ballpen (box)">
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-4">
                    <div>
                        <label class="ft-label">Date Issued / Charged <span class="text-red-600">*</span></label>
                        <input type="date" data-f="incident_date" class="ft-field">
                    </div>
                    <div>
                        <label class="ft-label">Quantity <span class="text-red-600">*</span></label>
                        <input type="number" data-f="quantity" class="ft-field" min="0.01" step="0.01" value="1">
                    </div>
                    <div>
                        <label class="ft-label">Unit Cost (&#8369;) <span class="text-red-600">*</span></label>
                        <input type="number" data-f="unit_cost" class="ft-field" min="0.01" step="0.01">
                    </div>
                    <div>
                        <label class="ft-label">Total</label>
                        <input type="text" data-f="total" class="ft-field" readonly>
                    </div>
                </div>
                <div>
                    <label class="ft-label">Reference Document <span class="text-gray-500 font-normal">(optional &middot; PDF, JPG, PNG &middot; max 5MB)</span></label>
                    <input type="file" data-f="doc" class="ft-field" accept=".pdf,.jpg,.jpeg,.png">
                </div>`;

            // ---------- asset selects ----------
            const assetById = id => assets().find(a => String(a.id) === String(id));

            // Each asset can appear only once in the form, and already-charged assets are disabled.
            function syncAssetSelects() {
                const assetRows = rows().filter(r => r.dataset.kind === 'asset');
                const chosen = assetRows.map(r => f(r, 'asset_id').value).filter(Boolean);

                assetRows.forEach(r => {
                    const sel = f(r, 'asset_id');
                    const mine = sel.value;
                    sel.innerHTML = assets().map(a => {
                        const takenElsewhere = chosen.includes(String(a.id)) && String(a.id) !== mine;
                        const disabled = a.charged || takenElsewhere;
                        return `<option value="${a.id}" ${disabled ? 'disabled' : ''}>${esc(a.asset_code)} — ${esc(a.name)}${a.charged ? ' (already charged)' : ''}</option>`;
                    }).join('');
                    sel.value = mine;
                    f(r, 'no_assets').classList.toggle('hidden', assets().length > 0);
                });
            }

            function pickDefaultAsset(row, preselect) {
                const taken = rows().filter(r => r !== row && r.dataset.kind === 'asset').map(r => f(r, 'asset_id')
                    .value);
                const free = assets().find(a => !a.charged && !taken.includes(String(a.id)));
                const sel = f(row, 'asset_id');
                sel.value = preselect ? String(preselect) : (free ? String(free.id) : '');
                const a = assetById(sel.value);
                f(row, 'amount').value = a && a.cost ? Number(a.cost).toFixed(2) : '';
            }

            function refreshRow(row) {
                if (row.dataset.kind === 'asset') {
                    const type = f(row, 'item_type').value;
                    f(row, 'date_label').textContent = type === 'damaged_asset' ? 'Date Damaged' : 'Date Lost';
                    f(row, 'mark_label').textContent = type === 'damaged_asset' ? 'Damaged' : 'Lost';

                    const a = assetById(f(row, 'asset_id').value);
                    f(row, 'cost').value = a ? peso(a.cost) : '';
                    const amt = f(row, 'amount').value;
                    const differs = !!a && amt !== '' &&
                        Math.round(parseFloat(amt) * 100) !== Math.round(Number(a.cost || 0) * 100);
                    f(row, 'justify').classList.toggle('hidden', !differs);
                    f(row, 'doc_req').classList.toggle('hidden', !differs);
                } else {
                    const t = (parseFloat(f(row, 'quantity').value) || 0) * (parseFloat(f(row, 'unit_cost').value) ||
                        0);
                    f(row, 'total').value = t > 0 ? peso(t) : '';
                }
            }

            function rowAmount(row) {
                return row.dataset.kind === 'asset' ?
                    (parseFloat(f(row, 'amount').value) || 0) :
                    (parseFloat(f(row, 'quantity').value) || 0) * (parseFloat(f(row, 'unit_cost').value) || 0);
            }

            function refreshAll() {
                rows().forEach((r, i) => {
                    r.querySelector('.ac-num').textContent = i + 1;
                    refreshRow(r);
                });
                const list = rows();
                const total = list.reduce((s, r) => s + rowAmount(r), 0);
                $('acSummary').textContent = list.length ?
                    `${list.length} item${list.length > 1 ? 's' : ''} · Total ${peso(total)}` : '';
            }

            function addRow(kind, preselectAsset = null) {
                const row = document.createElement('div');
                row.className = 'ac-row border border-[var(--ft-line)] rounded-lg p-3 space-y-3';
                row.dataset.kind = kind;
                row.innerHTML = kind === 'asset' ? assetRowHtml() : otherRowHtml();
                $('acItems').appendChild(row);

                if (kind === 'asset') {
                    syncAssetSelects();
                    pickDefaultAsset(row, preselectAsset);
                    syncAssetSelects();
                }
                refreshAll();
                return row;
            }

            // ---------- open / close ----------
            window.openAtdCharge = function(assetId = null, type = null) {
                if (window.atdPickerMode) {
                    window.atdEmployee = null;
                    window.atdAssets = [];
                    $('acEmpSearch').value = '';
                    $('acEmpPicked').classList.add('hidden');
                    $('acEmpResults').classList.add('hidden');
                } else if (!window.atdEmployee) {
                    toast('Open the employee\'s assigned assets first.', 'error');
                    return;
                }

                $('acItems').innerHTML = '';
                $('atdChargeEmployee').textContent = window.atdEmployee ? (window.atdEmployee.name || '') : '';

                const startOther = type === 'other' || (!assetId && !window.atdPickerMode && !assets().length);
                const row = addRow(startOther ? 'other' : 'asset', assetId);
                if (!startOther && type === 'damaged_asset') {
                    f(row, 'item_type').value = 'damaged_asset';
                    refreshAll();
                }

                $('atdChargeModal').classList.remove('hidden');
                $('atdChargeModal').classList.add('flex');
            };

            window.closeAtdCharge = function() {
                $('atdChargeModal').classList.add('hidden');
                $('atdChargeModal').classList.remove('flex');
            };

            // ---------- events ----------
            $('acAddAsset').addEventListener('click', () => addRow('asset'));
            $('acAddOther').addEventListener('click', () => addRow('other'));

            $('acItems').addEventListener('click', e => {
                if (!e.target.closest('.ac-remove')) return;
                if (rows().length <= 1) {
                    toast('An ATD needs at least one item.', 'error');
                    return;
                }
                e.target.closest('.ac-row').remove();
                syncAssetSelects();
                refreshAll();
            });

            $('acItems').addEventListener('input', e => {
                const row = e.target.closest('.ac-row');
                if (row) refreshAll();
            });

            $('acItems').addEventListener('change', e => {
                const row = e.target.closest('.ac-row');
                if (!row) return;
                if (e.target.dataset.f === 'asset_id') {
                    const a = assetById(e.target.value);
                    f(row, 'amount').value = a && a.cost ? Number(a.cost).toFixed(2) : '';
                    syncAssetSelects();
                }
                refreshAll();
            });

            // ---------- employee picker (ATD masterlist page) ----------
            if (window.atdPickerMode) {
                let timer = null;
                $('acEmpSearch').addEventListener('input', () => {
                    clearTimeout(timer);
                    const q = $('acEmpSearch').value.trim();
                    if (q.length < 2) {
                        $('acEmpResults').classList.add('hidden');
                        return;
                    }
                    timer = setTimeout(async () => {
                        try {
                            const res = await fetch(
                                `/atd-masterlist/employees?q=${encodeURIComponent(q)}`, {
                                    headers: {
                                        'Accept': 'application/json'
                                    }
                                });
                            const data = await res.json();
                            $('acEmpResults').innerHTML = data.results.length ?
                                data.results.map(e =>
                                    `<button type="button" class="block w-full text-left px-3 py-2 text-sm hover:bg-gray-100" data-id="${e.id}" data-name="${esc(e.name)}">${esc(e.name)} <span class="text-xs text-gray-500">${esc(e.employee_code)}</span></button>`
                                ).join('') :
                                '<div class="px-3 py-2 text-sm text-gray-500">No employees found.</div>';
                            $('acEmpResults').classList.remove('hidden');
                        } catch (err) {
                            toast('Failed to search employees', 'error');
                        }
                    }, 250);
                });

                $('acEmpResults').addEventListener('click', async e => {
                    const btn = e.target.closest('button[data-id]');
                    if (!btn) return;
                    window.atdEmployee = {
                        id: btn.dataset.id,
                        name: btn.dataset.name
                    };
                    $('acEmpSearch').value = '';
                    $('acEmpResults').classList.add('hidden');
                    $('acEmpPicked').textContent = btn.dataset.name;
                    $('acEmpPicked').classList.remove('hidden');
                    $('atdChargeEmployee').textContent = btn.dataset.name;
                    try {
                        const res = await fetch(`/atd-masterlist/employees/${btn.dataset.id}/assets`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        window.atdAssets = (await res.json()).assets || [];
                    } catch (err) {
                        window.atdAssets = [];
                        toast('Failed to load assigned assets', 'error');
                    }
                    // a different employee => every asset row starts over with that employee's assets
                    rows().filter(r => r.dataset.kind === 'asset').forEach(r => f(r, 'asset_id').innerHTML =
                        '');
                    rows().filter(r => r.dataset.kind === 'asset').forEach(r => {
                        syncAssetSelects();
                        pickDefaultAsset(r, null);
                    });
                    syncAssetSelects();
                    refreshAll();
                });
            }

            // ---------- submit ----------
            $('acSubmit').addEventListener('click', async function() {
                const btn = this;
                if (!window.atdEmployee) {
                    toast('Please select the employee first.', 'error');
                    return;
                }

                const fd = new FormData();
                rows().forEach((row, i) => {
                    const p = `items[${i}]`;
                    if (row.dataset.kind === 'asset') {
                        fd.append(`${p}[item_type]`, f(row, 'item_type').value);
                        fd.append(`${p}[asset_id]`, f(row, 'asset_id').value);
                        fd.append(`${p}[incident_date]`, f(row, 'incident_date').value);
                        fd.append(`${p}[amount]`, f(row, 'amount').value);
                        fd.append(`${p}[adjustment_reason]`, f(row, 'adjustment_reason').value
                            .trim());
                        fd.append(`${p}[mark_asset_status]`, f(row, 'mark_status').checked ? 1 : 0);
                    } else {
                        fd.append(`${p}[item_type]`, 'other');
                        fd.append(`${p}[charge_category]`, f(row, 'charge_category').value);
                        fd.append(`${p}[item_description]`, f(row, 'item_description').value
                            .trim());
                        fd.append(`${p}[incident_date]`, f(row, 'incident_date').value);
                        fd.append(`${p}[quantity]`, f(row, 'quantity').value);
                        fd.append(`${p}[unit_cost]`, f(row, 'unit_cost').value);
                    }
                    const file = f(row, 'doc').files[0];
                    if (file) fd.append(`${p}[reference_document]`, file);
                });

                btn.disabled = true;
                try {
                    const res = await fetch(`/employee/${window.atdEmployee.id}/atd/charges`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf
                        },
                        body: fd
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        let msg = data.errors ? Object.values(data.errors)[0][0] : (data.message ||
                            'Request failed');
                        // "items.2.amount" -> "item 3 amount"
                        msg = msg.replace(/items\.(\d+)\.([a-z_]+)/g, (m, i, name) =>
                            `item ${+i + 1} ${name.replace(/_/g, ' ')}`);
                        throw new Error(msg);
                    }
                    closeAtdCharge();
                    toast(data.message || 'Added to ATD', 'success');
                    if (window.atdPickerMode) setTimeout(() => location.reload(), 900);
                } catch (err) {
                    toast(err.message || 'An error occurred', 'error');
                } finally {
                    btn.disabled = false;
                }
            });

            $('atdChargeModal').addEventListener('click', e => {
                if (e.target === $('atdChargeModal')) closeAtdCharge();
            });
        })();
    </script>
@endif
