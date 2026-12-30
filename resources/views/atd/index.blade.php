@extends('dashboard')
@section('content')
    @php
        $peso = fn($v) => '₱' . number_format((float) $v, 2);
        $statusClass = [
            'pending' => 'bg-gray-100 text-gray-700',
            'ongoing' => 'bg-amber-100 text-amber-800',
            'settled' => 'bg-green-100 text-green-800',
            'cancelled' => 'bg-red-100 text-red-700',
        ];
        $cards = [
            ['title' => 'Total Receivable', 'value' => $peso($stats['receivable'])],
            ['title' => 'Collected', 'value' => $peso($stats['collected'])],
            ['title' => 'Outstanding', 'value' => $peso($stats['outstanding'])],
            ['title' => 'Settled / Open', 'value' => $stats['settled'] . ' / ' . $stats['open']],
        ];
    @endphp

    <div class="ft-page p-6 space-y-6 max-w-7xl mx-auto">
        <div class="ft-card">
            <div class="ft-card-head">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1>ATD Masterlist</h1>
                        <p>Authority to Deduct &mdash; training costs, lost/ damaged asset and other deductions with their
                            settlement plan
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('employee.index') }}" class="ft-btn ft-btn-ghost"
                            style="color: var(--ft-on-ink); background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.25);">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                            Back
                        </a>

                        @if ($canCreate)
                            <div class="flex justify-end">
                                <button type="button" class="ft-btn ft-btn-primary" onclick="openAtdCharge()">New
                                    ATD</button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="p-5 space-y-5">


                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($cards as $card)
                        <div class="ft-info" style="padding: 1rem;">
                            <p class="ft-eyebrow">{{ $card['title'] }}</p>
                            <p class="text-xl font-semibold mt-0.5" style="color: var(--ft-ink);">{{ $card['value'] }}</p>
                        </div>
                    @endforeach
                </div>

                {{-- Filters --}}
                <form action="" method="GET" class="flex flex-col md:flex-row gap-3">
                    <div class="md:w-1/3 w-full">
                        <input type="text" name="search" class="ft-field" value="{{ $search }}"
                            placeholder="Search ATD no., employee or description...">
                    </div>
                    <div class="md:w-2/3 w-full flex flex-col md:flex-row gap-3">
                        <select name="source" class="ft-field flex-1" onchange="this.form.submit()">
                            <option value="">All Sources</option>
                            <option value="training" @selected($source === 'training')>Training</option>
                            <option value="lost_asset" @selected($source === 'lost_asset')>Lost Asset</option>
                            <option value="damaged_asset" @selected($source === 'damaged_asset')>Damaged Asset</option>
                            <option value="other" @selected($source === 'other')>Other Charges (paraphernalia, supplies...)
                            </option>
                        </select>
                        <select name="status" class="ft-field flex-1" onchange="this.form.submit()">
                            <option value="">All Statuses</option>
                            @foreach (['pending' => 'Pending', 'ongoing' => 'Ongoing', 'settled' => 'Settled', 'cancelled' => 'Cancelled'] as $k => $label)
                                <option value="{{ $k }}" @selected($status === $k)>{{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>

                {{-- Table --}}
                <div class="ft-table-wrap">
                    <table class="ft-table">
                        <thead>
                            <tr>
                                <th scope="col">ATD No.</th>
                                <th scope="col">Employee</th>
                                <th scope="col">Description</th>
                                <th scope="col">Date</th>
                                <th scope="col" class="text-right">Cost</th>
                                <th scope="col" class="text-right">Add'l Fee</th>
                                <th scope="col" class="text-right">Total Receivable</th>
                                <th scope="col">Settlement Terms</th>
                                <th scope="col" class="text-right">Paid</th>
                                <th scope="col" class="text-right">Balance</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($atds as $atd)
                                <tr id="atd-row-{{ $atd->id }}">
                                    <td class="font-semibold whitespace-nowrap">{{ $atd->atd_code }}</td>
                                    <td>
                                        {{ $atd->employee?->last_name }}, {{ $atd->employee?->first_name }}
                                        <div class="text-xs text-gray-500">{{ $atd->employee?->employee_code }}</div>
                                    </td>
                                    <td>
                                        {{ $atd->description }}
                                        <div class="text-xs text-gray-500">
                                            {{ $atd->source_label }}
                                        </div>
                                    </td>
                                    <td>{{ optional($atd->reference_date)->format('M d, Y') }}</td>
                                    <td class="text-right">{{ $peso($atd->amount) }}</td>
                                    <td class="text-right">
                                        {{ (float) $atd->additional_fee > 0 ? $peso($atd->additional_fee) : '—' }}</td>
                                    <td class="text-right font-semibold">{{ $peso($atd->total_receivable) }}</td>
                                    <td>
                                        @if ($atd->hasPlan())
                                            {{ $atd->deduction_frequency === 'twice' ? 'Twice' : 'Once' }} a month &times;
                                            {{ $atd->duration_months }} mo
                                            <div class="text-xs text-gray-500">from {{ $atd->start_month->format('M Y') }}
                                            </div>
                                        @else
                                            <span class="text-gray-400">Not set</span>
                                        @endif
                                    </td>
                                    <td class="text-right">{{ $peso($atd->amount_paid) }}</td>
                                    <td class="text-right">{{ $peso($atd->balance) }}</td>
                                    <td>
                                        <span
                                            class="rounded px-2 py-0.5 text-xs font-medium {{ $statusClass[$atd->status] ?? '' }}">
                                            {{ $atd->status === 'settled' ? 'Settled' : ucfirst($atd->status) }}
                                        </span>
                                        @if ($atd->status === 'settled' && $atd->settled_at)
                                            <div class="text-xs text-gray-500">{{ $atd->settled_at->format('M d, Y') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <button type="button" class="ft-btn ft-btn-ghost"
                                                onclick="openAtd({{ $atd->id }})">View</button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="ft-empty">No ATD records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $atds->links() }}
            </div>
        </div>
    </div>

    {{-- ATD details modal --}}
    <div id="atdModal" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div
            class="relative w-full max-w-3xl max-h-[90vh] overflow-y-auto bg-white rounded-xl shadow-lg border border-[var(--ft-line)]">
            <div class="flex justify-between items-center p-4 border-b border-[var(--ft-line)]">
                <h3 class="text-base font-bold" style="color: var(--ft-ink);" id="atdTitle">ATD</h3>
                <button type="button" onclick="closeAtd()"
                    class="text-gray-400 hover:text-gray-900 text-xl leading-none px-2" aria-label="Close">&times;</button>
            </div>

            <div class="p-4 space-y-5">
                {{-- Summary --}}
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-sm">
                    <div>
                        <p class="ft-eyebrow">Charges</p>
                        <p id="sumAmount"></p>
                    </div>
                    <div>
                        <p class="ft-eyebrow">Add'l Fee</p>
                        <p id="sumFee"></p>
                    </div>
                    <div>
                        <p class="ft-eyebrow">Total Receivable</p>
                        <p id="sumTotal" class="font-semibold"></p>
                    </div>
                    <div>
                        <p class="ft-eyebrow">Paid</p>
                        <p id="sumPaid"></p>
                    </div>
                    <div>
                        <p class="ft-eyebrow">Balance</p>
                        <p id="sumBalance" class="font-semibold"></p>
                    </div>
                </div>
                <p id="sumNote" class="text-xs text-gray-500"></p>

                {{-- Charged items --}}
                <div id="itemsWrap" class="hidden">
                    <h4 class="ft-section-title">Charged Items</h4>
                    <div class="ft-table-wrap">
                        <table class="ft-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Item</th>
                                    <th class="text-right">Cost</th>
                                    <th class="text-right">Charged</th>
                                    <th>Document</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody"></tbody>
                        </table>
                    </div>
                </div>

                {{-- Adjust the amount of one lost/damaged asset item --}}
                <div id="adjustWrap" class="hidden border border-[var(--ft-line)] rounded-lg p-3">
                    <h4 class="ft-section-title" id="aTitle">Adjust Charge</h4>
                    <p id="aHint" class="text-xs text-gray-500 mb-2"></p>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="aAmount" class="ft-label">Amount to Charge (&#8369;)</label>
                            <input type="number" id="aAmount" class="ft-field" min="0" step="0.01">
                        </div>
                        <div>
                            <label for="aReason" class="ft-label">Reason for Change</label>
                            <input type="text" id="aReason" class="ft-field" maxlength="1000"
                                placeholder="Required if different from cost">
                        </div>
                        <div>
                            <label for="aDoc" class="ft-label">Reference Document</label>
                            <input type="file" id="aDoc" class="ft-field" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                    </div>
                    <div class="mt-3 flex justify-end gap-2">
                        <button type="button" id="closeAdjustBtn" class="ft-btn ft-btn-ghost">Close</button>
                        <button type="button" id="saveAdjustBtn" class="ft-btn ft-btn-primary">Save Amount</button>
                    </div>
                </div>

                {{-- Terms --}}
                <div>
                    <h4 class="ft-section-title">Settlement Terms</h4>
                    <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-4">
                        <div>
                            <label for="tFrequency" class="ft-label">Deduction</label>
                            <select id="tFrequency" class="ft-field">
                                <option value="once">Once a month</option>
                                <option value="twice">Twice a month</option>
                            </select>
                        </div>
                        <div>
                            <label for="tDuration" class="ft-label">Duration (months)</label>
                            <input type="number" id="tDuration" class="ft-field" min="1" max="60"
                                value="1">
                        </div>
                        <div>
                            <label for="tStart" class="ft-label">Start Month</label>
                            <input type="month" id="tStart" class="ft-field">
                        </div>
                        <div>
                            <label for="tFee" class="ft-label">Additional Fee (&#8369;)</label>
                            <input type="number" id="tFee" class="ft-field" min="0" step="0.01"
                                placeholder="0.00">
                        </div>
                    </div>
                    <div class="mt-3" id="tFeeRemarksWrap">
                        <label for="tFeeRemarks" class="ft-label">Additional Fee Remarks</label>
                        <input type="text" id="tFeeRemarks" class="ft-field" maxlength="255"
                            placeholder="What the additional fee covers (required when a fee is entered)">
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-3">
                        <p id="tPreview" class="text-xs text-gray-500"></p>
                        <button type="button" id="saveTermsBtn" class="ft-btn ft-btn-primary"
                            @if (!$canUpdate) disabled @endif>Save Terms</button>
                    </div>
                </div>

                {{-- Installments --}}
                <div>
                    <h4 class="ft-section-title">Installments</h4>
                    <div class="ft-table-wrap">
                        <table class="ft-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Due Date</th>
                                    <th class="text-right">Amount</th>
                                    <th>Status</th>
                                    <th>Payroll Ref</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="schedBody"></tbody>
                        </table>
                    </div>
                </div>

                {{-- Cancel (no deductions yet) --}}
                <div id="cancelWrap" class="hidden border-t border-[var(--ft-line)] pt-4">
                    <label for="cancelRemarks" class="ft-label">Cancel this charge (entered by mistake or waived)</label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text" id="cancelRemarks" class="ft-field" maxlength="500"
                            placeholder="Reason for cancelling (required)">
                        <button type="button" id="cancelBtn" class="ft-btn ft-btn-ghost whitespace-nowrap">Cancel
                            Charge</button>
                    </div>
                </div>

                {{-- Settle outside payroll --}}
                <div id="settleWrap" class="hidden border-t border-[var(--ft-line)] pt-4">
                    <label for="settleRemarks" class="ft-label">Settle the remaining balance outside payroll
                        (e.g. paid in cash)</label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text" id="settleRemarks" class="ft-field" maxlength="500"
                            placeholder="Remarks / receipt reference (required)">
                        <button type="button" id="settleBtn" class="ft-btn ft-btn-primary whitespace-nowrap"
                            @if (!$canUpdate) disabled @endif>Mark as Settled</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const csrf = '{{ csrf_token() }}';
            const canUpdate = @json($canUpdate);
            const $ = id => document.getElementById(id);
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
            const fmtDate = s => {
                if (!s) return '';
                const [y, m, d] = s.slice(0, 10).split('-').map(Number);
                return new Date(y, m - 1, d).toLocaleDateString('en-US', {
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric'
                });
            };
            const BADGE = {
                pending: 'bg-gray-100 text-gray-700',
                ongoing: 'bg-amber-100 text-amber-800',
                settled: 'bg-green-100 text-green-800',
                deducted: 'bg-green-100 text-green-800',
                cancelled: 'bg-red-100 text-red-700'
            };

            let current = null;
            let dirty = false;

            function toast(message, type) {
                const t = document.createElement('div');
                t.className = 'ft-alert fixed top-4 right-4 z-[60] max-w-sm shadow-lg ' +
                    (type === 'success' ? 'ft-alert-success' : 'ft-alert-error');
                t.textContent = message;
                document.body.appendChild(t);
                setTimeout(() => t.remove(), 3000);
            }

            async function api(url, method = 'GET', body = null) {
                const res = await fetch(url, {
                    method,
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: body ? JSON.stringify(body) : null
                });
                let data = {};
                try {
                    data = await res.json();
                } catch (e) {}
                if (!res.ok) {
                    const first = data.errors ? Object.values(data.errors)[0][0] : null;
                    throw new Error(first || data.message || 'Request failed');
                }
                return data;
            }

            function preview() {
                if (!current) return;
                const perMonth = $('tFrequency').value === 'twice' ? 2 : 1;
                const months = parseInt($('tDuration').value, 10) || 0;
                const total = Number(current.amount) + (parseFloat($('tFee').value) || 0);
                const count = perMonth * months;
                $('tPreview').textContent = count > 0 ?
                    `${count} installment${count > 1 ? 's' : ''} of about ${peso(total / count)} (total ${peso(total)})` :
                    '';
                $('tFeeRemarksWrap').classList.toggle('hidden', !(parseFloat($('tFee').value) > 0));
            }
            ['tFrequency', 'tDuration', 'tFee'].forEach(id => {
                $(id).addEventListener('input', preview);
                $(id).addEventListener('change', preview);
            });

            let adjusting = null;

            function renderItems(a) {
                const items = a.items || [];
                $('itemsWrap').classList.toggle('hidden', items.length === 0);
                $('itemsBody').innerHTML = items.map(i => {
                    const cost = i.asset_linked ? peso(i.acquisition_cost) :
                        `${Number(i.quantity)} x ${peso(i.unit_cost)}`;
                    const adjusted = i.asset_linked && Number(i.amount) !== Number(i.acquisition_cost);
                    const actions = [];
                    if (a.can_edit_items && canUpdate && i.asset_linked) {
                        actions.push(
                            `<button type="button" class="ft-btn ft-btn-ghost" onclick="adjustItem(${i.id})">Adjust</button>`
                        );
                    }
                    if (a.can_remove_items && canUpdate) {
                        actions.push(
                            `<button type="button" class="ft-btn ft-btn-ghost" onclick="removeItem(${i.id})">Remove</button>`
                        );
                    }
                    return `<tr>
                        <td>${esc(i.label)}</td>
                        <td>${esc(i.description)}${i.incident_date ? `<div class="text-xs text-gray-500">${fmtDate(i.incident_date)}</div>` : ''}</td>
                        <td class="text-right">${cost}</td>
                        <td class="text-right">${peso(i.amount)}${adjusted && i.adjustment_reason ? `<div class="text-xs text-gray-500">${esc(i.adjustment_reason)}</div>` : ''}</td>
                        <td>${i.document_url ? `<a class="underline" target="_blank" rel="noopener" href="${i.document_url}">${esc(i.document_name || 'View')}</a>` : ''}</td>
                        <td class="text-center"><div class="flex items-center justify-center gap-1">${actions.join('')}</div></td>
                    </tr>`;
                }).join('');
            }

            window.adjustItem = function(itemId) {
                const i = (current.items || []).find(x => x.id === itemId);
                if (!i) return;
                adjusting = i;
                $('aTitle').textContent = 'Adjust: ' + i.description;
                $('aAmount').value = i.amount;
                $('aReason').value = i.adjustment_reason || '';
                $('aDoc').value = '';
                $('aHint').textContent = `Defaults to the acquisition cost (${peso(i.acquisition_cost)}). ` +
                    'Changing it requires a reason and a reference document (e.g. repair quotation, official receipt).';
                $('adjustWrap').classList.remove('hidden');
                $('aAmount').focus();
            };

            window.removeItem = async function(itemId) {
                if (!confirm('Remove this item from the ATD?')) return;
                try {
                    const data = await api(`/atd-items/${itemId}`, 'DELETE');
                    dirty = true;
                    render(data.atd);
                    toast(data.message, 'success');
                } catch (e) {
                    toast(e.message, 'error');
                }
            };

            function render(a) {
                current = a;
                $('atdTitle').textContent = (a.atd_code ? a.atd_code + ' — ' : '') + a.description;
                $('sumAmount').textContent = peso(a.amount);
                $('sumFee').textContent = Number(a.additional_fee) > 0 ? peso(a.additional_fee) : '—';
                $('sumTotal').textContent = peso(a.total_receivable);
                $('sumPaid').textContent = peso(a.amount_paid);
                $('sumBalance').textContent = peso(a.balance);

                const parts = [`<strong>${esc(a.source_label)}</strong>`];
                if (Number(a.additional_fee) > 0 && a.additional_fee_remarks) {
                    parts.push(`Additional fee: ${esc(a.additional_fee_remarks)}`);
                }
                if (a.status === 'settled') {
                    parts.push('Settled' + (a.settled_at ? ' on ' + fmtDate(a.settled_at) : '') +
                        (a.settlement_remarks ? ' — ' + esc(a.settlement_remarks) : ''));
                }
                if (a.status === 'cancelled') {
                    parts.push('Cancelled' + (a.cancel_remarks ? ' — ' + esc(a.cancel_remarks) : ''));
                }
                $('sumNote').innerHTML = parts.join(' &middot; ');

                renderItems(a);
                adjusting = null;
                $('adjustWrap').classList.add('hidden');
                $('cancelWrap').classList.toggle('hidden', !(a.can_cancel && canUpdate));
                $('cancelRemarks').value = '';

                const editable = a.status === 'pending' && canUpdate;
                $('tFrequency').value = a.deduction_frequency || 'once';
                $('tDuration').value = a.duration_months || 1;
                $('tStart').value = a.start_month || '';
                $('tFee').value = Number(a.additional_fee) > 0 ? a.additional_fee : '';
                $('tFeeRemarks').value = a.additional_fee_remarks || '';
                ['tFrequency', 'tDuration', 'tStart', 'tFee', 'tFeeRemarks'].forEach(id => $(id).disabled = !editable);
                $('saveTermsBtn').classList.toggle('hidden', a.status !== 'pending');
                preview();

                const firstPending = (a.schedules.find(s => s.status === 'pending') || {}).id;
                $('schedBody').innerHTML = a.schedules.length ? a.schedules.map(s => `
                    <tr>
                        <td>${s.installment_no}</td>
                        <td>${fmtDate(s.due_date)}</td>
                        <td class="text-right">${peso(s.amount)}</td>
                        <td><span class="rounded px-2 py-0.5 text-xs font-medium ${BADGE[s.status] || ''}">${s.status === 'deducted' ? 'Deducted' : esc(s.status)}</span>
                            ${s.deducted_at ? `<div class="text-xs text-gray-500">${fmtDate(s.deducted_at)}</div>` : ''}</td>
                        <td>${esc(s.payroll_ref)}</td>
                        <td class="text-center">${s.id === firstPending && canUpdate && ['pending','ongoing'].includes(a.status)
                            ? `<button type="button" class="ft-btn ft-btn-primary" onclick="deductInstallment(${s.id})">Mark deducted</button>` : ''}</td>
                    </tr>`).join('') :
                    '<tr><td colspan="6" class="ft-empty">No schedule yet. Set the settlement terms above.</td></tr>';

                $('settleWrap').classList.toggle('hidden', !['pending', 'ongoing'].includes(a.status));
                $('settleRemarks').value = '';
            }

            window.openAtd = async function(id) {
                try {
                    dirty = false;
                    render(await api(`/atd-masterlist/${id}/schedule`));
                    $('atdModal').classList.remove('hidden');
                    $('atdModal').classList.add('flex');
                } catch (e) {
                    toast(e.message, 'error');
                }
            };

            window.closeAtd = function() {
                $('atdModal').classList.add('hidden');
                $('atdModal').classList.remove('flex');
                if (dirty) location.reload();
            };

            $('saveTermsBtn').addEventListener('click', async () => {
                try {
                    const data = await api(`/atd-masterlist/${current.id}/terms`, 'PUT', {
                        deduction_frequency: $('tFrequency').value,
                        duration_months: $('tDuration').value,
                        start_month: $('tStart').value,
                        additional_fee: $('tFee').value || 0,
                        additional_fee_remarks: $('tFeeRemarks').value.trim()
                    });
                    dirty = true;
                    render(data.atd);
                    toast(data.message, 'success');
                } catch (e) {
                    toast(e.message, 'error');
                }
            });

            window.deductInstallment = async function(scheduleId) {
                const ref = prompt('Payroll reference (optional):', '');
                if (ref === null) return;
                try {
                    const data = await api(`/atd-schedules/${scheduleId}/deduct`, 'POST', {
                        payroll_ref: ref.trim()
                    });
                    dirty = true;
                    render(data.atd);
                    toast(data.message, 'success');
                } catch (e) {
                    toast(e.message, 'error');
                }
            };

            $('closeAdjustBtn').addEventListener('click', () => {
                adjusting = null;
                $('adjustWrap').classList.add('hidden');
            });

            $('saveAdjustBtn').addEventListener('click', async () => {
                if (!adjusting) return;
                const fd = new FormData();
                fd.append('_method', 'PUT');
                fd.append('amount', $('aAmount').value);
                fd.append('adjustment_reason', $('aReason').value.trim());
                if ($('aDoc').files[0]) fd.append('reference_document', $('aDoc').files[0]);
                try {
                    const res = await fetch(`/atd-items/${adjusting.id}`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf
                        },
                        body: fd
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        const first = data.errors ? Object.values(data.errors)[0][0] : null;
                        throw new Error(first || data.message || 'Request failed');
                    }
                    dirty = true;
                    render(data.atd);
                    toast(data.message, 'success');
                } catch (e) {
                    toast(e.message, 'error');
                }
            });

            $('cancelBtn').addEventListener('click', async () => {
                const remarks = $('cancelRemarks').value.trim();
                if (!remarks) {
                    toast('Please enter the reason for cancelling.', 'error');
                    return;
                }
                if (!confirm('Cancel this charge? This cannot be undone.')) return;
                try {
                    const data = await api(`/atd-masterlist/${current.id}/cancel`, 'POST', {
                        cancel_remarks: remarks
                    });
                    dirty = true;
                    render(data.atd);
                    toast(data.message, 'success');
                } catch (e) {
                    toast(e.message, 'error');
                }
            });

            $('settleBtn').addEventListener('click', async () => {
                const remarks = $('settleRemarks').value.trim();
                if (!remarks) {
                    toast('Please enter the settlement remarks.', 'error');
                    return;
                }
                if (!confirm(
                        `Mark this ATD as fully settled? The remaining balance of ${peso(current.balance)} will be treated as paid.`
                    )) return;
                try {
                    const data = await api(`/atd-masterlist/${current.id}/settle`, 'POST', {
                        settlement_remarks: remarks
                    });
                    dirty = true;
                    render(data.atd);
                    toast(data.message, 'success');
                } catch (e) {
                    toast(e.message, 'error');
                }
            });

            $('atdModal').addEventListener('click', e => {
                if (e.target === $('atdModal')) closeAtd();
            });
        })();
    </script>
    @include('employee.partials.atd-charge-modal', ['withPicker' => true, 'canCreate' => $canCreate])
@endsection
