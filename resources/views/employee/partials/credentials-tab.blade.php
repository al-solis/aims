{{-- SKILLS INVENTORY & CREDENTIALS --}}
{{-- Include inside @if ($employee) ... @endif, within #employee-tab-content (after the history panel). --}}
<div id="employeeCredentialSection" data-employee-id="{{ $employee->id }}">
    <div class="hidden" id="credentials" role="tabpanel" aria-labelledby="credentials-tab">
        <h3 class="ft-section-title">Skills Inventory &amp; Credentials</h3>

        <div class="grid gap-3 mb-3 sm:grid-cols-1 md:grid-cols-3">
            <div class="w-full">
                <label for="cred_type" class="ft-label">Type <span class="text-red-600">*</span></label>
                <select id="cred_type" class="ft-field">
                    <option value="license">License</option>
                    <option value="permit">Permit</option>
                    <option value="training">Training</option>
                    <option value="certification">Certification</option>
                </select>
            </div>
            <div class="w-full">
                <label for="cred_name" class="ft-label"><span id="cred_name_label">Name</span> <span
                        class="text-red-600">*</span></label>
                <input type="text" id="cred_name" class="ft-field" maxlength="150"
                    placeholder="e.g. Security Guard License">
            </div>
            <div class="w-full">
                <label for="cred_reference_no" class="ft-label">Reference / License No.</label>
                <input type="text" id="cred_reference_no" class="ft-field" maxlength="100">
            </div>
        </div>

        <div class="grid gap-3 mb-3 sm:grid-cols-1 md:grid-cols-3">
            <div class="w-full">
                <label for="cred_issuing_body" class="ft-label">Issuing Body / Provider</label>
                <input type="text" id="cred_issuing_body" class="ft-field" maxlength="150">
            </div>
            <div class="w-full cred-credential-only">
                <label for="cred_issue_date" class="ft-label">Issued Date</label>
                <input type="date" id="cred_issue_date" class="ft-field">
            </div>
            <div class="w-full cred-credential-only">
                <label for="cred_expiry_date" class="ft-label">Expiry Date</label>
                <input type="date" id="cred_expiry_date" class="ft-field">
            </div>
        </div>

        {{-- Training-only fields --}}
        <div id="cred_training_fields" class="hidden">
            <div class="grid gap-3 mb-3 sm:grid-cols-1 md:grid-cols-4">
                <div class="w-full">
                    <label for="cred_training_date" class="ft-label">Training Date <span
                            class="text-red-600">*</span></label>
                    <input type="date" id="cred_training_date" class="ft-field">
                </div>
                <div class="w-full">
                    <label for="cred_period_from" class="ft-label">Period From <span
                            class="text-red-600">*</span></label>
                    <input type="date" id="cred_period_from" class="ft-field">
                </div>
                <div class="w-full">
                    <label for="cred_period_to" class="ft-label">Period To <span class="text-red-600">*</span></label>
                    <input type="date" id="cred_period_to" class="ft-field">
                </div>
                <div class="w-full">
                    <label for="cred_training_amount" class="ft-label">Training Amount (&#8369;)</label>
                    <input type="number" id="cred_training_amount" class="ft-field" min="0" step="0.01"
                        placeholder="0.00">
                    <p id="cred_amount_hint" class="hidden text-xs text-amber-700 mt-1"></p>
                </div>
            </div>
            <label class="flex items-center gap-2 mb-3 text-sm" style="color: var(--ft-ink);">
                <input type="checkbox" id="cred_for_deduction" checked>
                Include in ATD masterlist (deduct the training amount)
            </label>
        </div>

        <div class="grid gap-3 mb-4 sm:grid-cols-1 md:grid-cols-3">
            <div class="w-full md:col-span-2">
                <label for="cred_file" class="ft-label">Supporting Document (PDF, JPG, PNG &middot; max 5MB)</label>
                <input type="file" id="cred_file" class="ft-field" accept=".pdf,.jpg,.jpeg,.png">
                <p id="cred_file_hint" class="text-xs text-gray-500 mt-1"></p>
            </div>
            <div class="flex items-end gap-2">
                <button id="add-credential-btn" type="button" class="ft-btn ft-btn-primary"
                    @if (!$canCreate || !$canUpdate) disabled @endif>
                    Add Credential
                </button>
                <button id="cancel-credential-btn" type="button" class="ft-btn ft-btn-ghost hidden">Cancel</button>
            </div>
        </div>

        <div class="ft-table-wrap">
            <table class="ft-table" id="employeeCredentialsTable">
                <thead>
                    <tr>
                        <th scope="col">Type</th>
                        <th scope="col">Name</th>
                        <th scope="col">Reference / Issuer</th>
                        <th scope="col">Validity / Period</th>
                        <th scope="col">Amount</th>
                        <th scope="col">ATD</th>
                        <th scope="col">File</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody id="employeeCredentialsBody">
                    <tr id="no-credentials-row">
                        <td colspan="8" class="ft-empty">Loading credentials...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function() {
        const section = document.getElementById('employeeCredentialSection');
        if (!section) return;

        const employeeId = section.dataset.employeeId;
        const csrf = '{{ csrf_token() }}';
        const $ = id => document.getElementById(id);
        const money = new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: 'PHP'
        });
        const TYPE_LABEL = {
            license: 'License',
            permit: 'Permit',
            training: 'Training',
            certification: 'Certification'
        };
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        // Dates arrive as YYYY-MM-DD; format without Date() to avoid timezone shifts.
        const fmtDate = s => {
            if (!s) return '';
            const [y, m, d] = s.slice(0, 10).split('-').map(Number);
            return new Date(y, m - 1, d).toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric',
                year: 'numeric'
            });
        };
        const today = () => new Date().toISOString().slice(0, 10);

        async function request(url, method = 'GET', formData = null) {
            const opts = {
                method: method === 'GET' || method === 'DELETE' ? method : 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                }
            };
            if (formData) {
                if (method === 'PUT') formData.append('_method', 'PUT');
                opts.body = formData;
            }
            const res = await fetch(url, opts);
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

        function toggleTypeFields() {
            const isTraining = $('cred_type').value === 'training';
            $('cred_training_fields').classList.toggle('hidden', !isTraining);
            document.querySelectorAll('.cred-credential-only').forEach(el => el.classList.toggle('hidden',
                isTraining));
            $('cred_name_label').textContent = isTraining ? 'Training Name' : 'Name';
        }
        $('cred_type').addEventListener('change', toggleTypeFields);

        function resetForm() {
            ['cred_name', 'cred_reference_no', 'cred_issuing_body', 'cred_issue_date', 'cred_expiry_date',
                'cred_training_date', 'cred_period_from', 'cred_period_to', 'cred_training_amount', 'cred_file'
            ].forEach(id => $(id).value = '');
            $('cred_type').value = 'license';
            $('cred_type').disabled = false;
            $('cred_for_deduction').checked = true;
            $('cred_training_amount').disabled = false;
            $('cred_for_deduction').disabled = false;
            $('cred_amount_hint').classList.add('hidden');
            $('cred_file_hint').textContent = '';
            const btn = $('add-credential-btn');
            btn.textContent = 'Add Credential';
            delete btn.dataset.recordId;
            $('cancel-credential-btn').classList.add('hidden');
            toggleTypeFields();
        }
        $('cancel-credential-btn').addEventListener('click', resetForm);

        const atdBadge = status => {
            if (!status) return '<span class="text-gray-400">&mdash;</span>';
            const colors = {
                pending: 'bg-gray-100 text-gray-700',
                ongoing: 'bg-amber-100 text-amber-800',
                settled: 'bg-green-100 text-green-800',
                cancelled: 'bg-red-100 text-red-700'
            };
            return `<span class="rounded px-2 py-0.5 text-xs font-medium ${colors[status] || ''}">${esc(status)}</span>`;
        };

        function renderRow(r) {
            $('no-credentials-row')?.remove();
            const isTraining = r.credential_type === 'training';
            const expired = !isTraining && r.expiry_date && r.expiry_date < today();

            const validity = isTraining ?
                `${fmtDate(r.period_from)} &ndash; ${fmtDate(r.period_to)}<div class="text-xs text-gray-500">Trained ${fmtDate(r.training_date)}</div>` :
                `${r.issue_date ? fmtDate(r.issue_date) : ''}${r.expiry_date ? ' &ndash; ' + fmtDate(r.expiry_date) : ''}` +
                (expired ?
                    ' <span class="rounded bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">Expired</span>' :
                    '');

            const tr = document.createElement('tr');
            tr.id = `credential-row-${r.id}`;
            tr.innerHTML =
                `
                <td>${TYPE_LABEL[r.credential_type] || ''}</td>
                <td>${esc(r.name)}</td>
                <td>${esc(r.reference_no)}<div class="text-xs text-gray-500">${esc(r.issuing_body)}</div></td>
                <td>${validity}</td>
                <td>${isTraining && r.training_amount !== null ? money.format(r.training_amount) : ''}</td>
                <td>${isTraining ? atdBadge(r.atd_status) : ''}</td>
                <td>${r.has_file ? `<a class="underline" target="_blank" rel="noopener" href="/employee-credentials/${r.id}/file">${esc(r.file_name || 'View')}</a>` : ''}</td>
                <td>${actionButtons(`editCredential(${r.id})`, `deleteCredential(${r.id})`, 'Edit credential', 'Delete credential')}</td>`;

            const existing = $(tr.id);
            existing ? existing.replaceWith(tr) : $('employeeCredentialsBody').appendChild(tr);
        }

        function showEmptyRow() {
            const body = $('employeeCredentialsBody');
            if (!body.children.length) {
                body.innerHTML =
                    '<tr id="no-credentials-row"><td colspan="8" class="ft-empty">No credentials found.</td></tr>';
            }
        }

        async function load() {
            try {
                const data = await request(`/employee/${employeeId}/credentials`);
                $('employeeCredentialsBody').innerHTML = '';
                (data.record || []).forEach(renderRow);
                showEmptyRow();
            } catch (e) {
                console.error(e);
                showToast('Failed to load credentials', 'error');
            }
        }

        $('add-credential-btn').addEventListener('click', async function() {
            const btn = this;
            const recordId = btn.dataset.recordId;
            const type = $('cred_type').value;

            const fd = new FormData();
            fd.append('credential_type', type);
            fd.append('name', $('cred_name').value.trim());
            fd.append('reference_no', $('cred_reference_no').value.trim());
            fd.append('issuing_body', $('cred_issuing_body').value.trim());
            if (type === 'training') {
                fd.append('training_date', $('cred_training_date').value);
                fd.append('period_from', $('cred_period_from').value);
                fd.append('period_to', $('cred_period_to').value);
                fd.append('training_amount', $('cred_training_amount').value);
                fd.append('for_deduction', $('cred_for_deduction').checked ? 1 : 0);
            } else {
                fd.append('issue_date', $('cred_issue_date').value);
                fd.append('expiry_date', $('cred_expiry_date').value);
            }
            if ($('cred_file').files[0]) fd.append('file', $('cred_file').files[0]);

            btn.disabled = true;
            try {
                const data = recordId ?
                    await request(`/employee-credentials/${recordId}`, 'PUT', fd) :
                    await request(`/employee/${employeeId}/credentials`, 'POST', fd);
                renderRow(data.record);
                resetForm();
                showToast(data.message || 'Credential saved', 'success');
            } catch (e) {
                showToast(e.message || 'An error occurred', 'error');
            } finally {
                btn.disabled = false;
            }
        });

        window.editCredential = async function(id) {
            try {
                const {
                    record: r
                } = await request(`/employee-credentials/${id}`);
                $('cred_type').value = r.credential_type;
                $('cred_type').disabled = true; // changing type would orphan the ATD line
                $('cred_name').value = r.name || '';
                $('cred_reference_no').value = r.reference_no || '';
                $('cred_issuing_body').value = r.issuing_body || '';
                $('cred_issue_date').value = r.issue_date || '';
                $('cred_expiry_date').value = r.expiry_date || '';
                $('cred_training_date').value = r.training_date || '';
                $('cred_period_from').value = r.period_from || '';
                $('cred_period_to').value = r.period_to || '';
                $('cred_training_amount').value = r.training_amount ?? '';
                $('cred_for_deduction').checked = !!r.for_deduction;
                const locked = !!r.atd_locked;
                $('cred_training_amount').disabled = locked;
                $('cred_for_deduction').disabled = locked;
                $('cred_amount_hint').textContent = locked ?
                    `Locked: ATD ${r.atd_code || ''} already has a settlement schedule.` : '';
                $('cred_amount_hint').classList.toggle('hidden', !locked);
                $('cred_file').value = '';
                $('cred_file_hint').textContent = r.has_file ?
                    `Current file: ${r.file_name}. Choose a new file only to replace it.` : '';

                const btn = $('add-credential-btn');
                btn.textContent = 'Update Credential';
                btn.dataset.recordId = id;
                $('cancel-credential-btn').classList.remove('hidden');
                toggleTypeFields();
                $('cred_name').focus();
            } catch (e) {
                showToast('Failed to load credential details', 'error');
            }
        };

        window.deleteCredential = async function(id) {
            if (!canDelete) {
                showToast('You do not have permission to delete this credential.', 'error');
                return;
            }
            const row = $(`credential-row-${id}`);
            if (!row) return;
            const name = row.children[1]?.textContent.trim() || 'this credential';
            if (!confirm(`Are you sure you want to delete ${name}?`)) return;

            try {
                const data = await request(`/employee-credentials/${id}`, 'DELETE');
                row.remove();
                showEmptyRow();
                if ($('add-credential-btn').dataset.recordId == id) resetForm();
                showToast(data.message || 'Credential deleted', 'success');
            } catch (e) {
                showToast(e.message || 'An error occurred', 'error');
            }
        };

        // Enter in a text field saves the credential, not the whole employee form
        ['cred_name', 'cred_reference_no', 'cred_issuing_body', 'cred_training_amount'].forEach(id => {
            $(id).addEventListener('keydown', e => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('add-credential-btn').click();
                }
            });
        });

        document.addEventListener('DOMContentLoaded', () => {
            toggleTypeFields();
            load();
        });
    })();
</script>
