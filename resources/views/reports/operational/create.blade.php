@extends('dashboard')

@section('content')
    <link rel="stylesheet" href="{{ asset('assets/css/select2.min.css') }}">
    @php
        use Carbon\Carbon;

        $isEdit = isset($record) && $record;
        $isMove = in_array($type, ['assignment-order', 'relieved-order', 'back-to-work', 'awol-order']);
        $isLeave = $type === 'leave-form';
        $formAction = $isEdit
            ? route('reports.operational.update', [$type, $record->id])
            : route('reports.operational.store', $type);

        // Date fields normalised to Y-m-d for <input type="date">
        $dateValue = fn($field, $default = '') => $isEdit && $record->$field
            ? Carbon::parse($record->$field)->format('Y-m-d')
            : $default;

        $leaveTypes = ['Emergency Leave', 'Sick Leave', 'Vacation Leave'];
        $signatories = $isLeave
            ? ['requested_by' => 'Requested By', 'recommended_by' => 'Recommended By', 'approved_by' => 'Approved By']
            : ['received_by' => 'Received By', 'prepared_by' => 'Prepared By', 'approved_by' => 'Approved By'];
    @endphp

    <div class="ft-page max-w-6xl px-4 py-10 sm:px-6 lg:px-8 lg:py-6 mx-auto">

        {{-- Errors (filled by JS after an AJAX submit) --}}
        <div id="formErrors" class="ft-alert ft-alert-error mb-4 hidden"></div>

        @if (!empty($approvalMissing))
            <div class="ft-alert ft-alert-error mb-4">
                Leave approval is not set up yet, so leave forms can't be submitted.
                Ask your administrator to add the approvers in Approval Setup.
            </div>
        @endif

        <div class="ft-card">
            <div class="ft-card-head">
                <h1>{{ $isEdit ? 'Edit' : 'New' }} {{ $label }}</h1>
                <p>Fill in the details below to generate and print the document.</p>
            </div>

            <div class="ft-body">
                <form action="{{ $formAction }}" method="POST" id="operationalForm">
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="grid grid-cols-1 gap-8 lg:grid-cols-2">

                        {{-- LEFT COLUMN: Document Details --}}
                        <div>
                            <h3 class="ft-section-title" style="margin-top: 0;">Document Details</h3>
                            <p class="text-xs text-gray-500 mb-4">Fields marked <span class="text-red-600">*</span> are
                                required.</p>

                            <div class="space-y-4">
                                {{-- Employee --}}
                                <div>
                                    <label class="ft-label">Employee <span class="text-red-600">*</span></label>

                                    @if ($isEdit)
                                        <select class="ft-field select2" disabled>
                                            @foreach ($employees as $employee)
                                                <option value="{{ $employee->id }}" @selected($record->employee_id == $employee->id)>
                                                    {{ $employee->last_name }}, {{ $employee->first_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" name="employee_id" value="{{ $record->employee_id }}">
                                        <p class="text-xs text-amber-600 mt-1"><i class="bi bi-lock-fill"></i> Employee
                                            cannot be changed for an existing document.</p>
                                    @else
                                        <select id="employee_id" name="employee_id" class="ft-field select2" required>
                                            <option value="">Select employee</option>
                                            @foreach ($employees as $employee)
                                                <option value="{{ $employee->id }}"
                                                    data-location="{{ $employee->location_id }}">
                                                    {{ $employee->last_name }}, {{ $employee->first_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @endif
                                </div>

                                {{-- Assignment / Relieved order fields --}}
                                @if ($isMove)
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label
                                                class="ft-label">{{ $type === 'relieved-order' || $type === 'awol-order' ? 'Relieved From' : 'From Location' }}</label>
                                            <select id="from_location_id" name="from_location_id" class="ft-field select2"
                                                @if ($isEdit) disabled @endif>
                                                <option value="">Auto-detect from employee</option>
                                                @foreach ($locations as $location)
                                                    <option value="{{ $location->id }}" @selected(($record->from_location_id ?? '') == $location->id)>
                                                        {{ $location->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @if ($isEdit)
                                                <input type="hidden" name="from_location_id"
                                                    value="{{ $record->from_location_id }}">
                                            @endif
                                        </div>
                                        <div>
                                            <label class="ft-label">
                                                {{ $type === 'relieved-order' || $type === 'awol-order' ? 'Reassigned / Report To' : 'To Location' }}
                                                @if ($type === 'assignment-order' || $type === 'back-to-work')
                                                    <span class="text-red-600">*</span>
                                                @endif
                                            </label>
                                            <select name="to_location_id" class="ft-field select2"
                                                @if ($type === 'assignment-order') required @endif>
                                                <option value="">
                                                    {{ $type === 'relieved-order' || $type === 'awol-order' ? 'None (report to office)' : 'Select new location' }}
                                                </option>
                                                @foreach ($locations as $location)
                                                    <option value="{{ $location->id }}" @selected(($record->to_location_id ?? '') == $location->id)>
                                                        {{ $location->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    @if ($type === 'assignment-order' || $type === 'back-to-work')
                                        <div>
                                            <label class="ft-label">New Position/Designation</label>
                                            <select name="position_id" class="ft-field select2">
                                                <option value="">Select new position</option>
                                                @foreach ($positions as $position)
                                                    <option value="{{ $position->id }}" @selected(($record->position_id ?? '') == $position->id)>
                                                        {{ $position->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif

                                    <div>
                                        <label class="ft-label">Effectivity Date <span class="text-red-600">*</span></label>
                                        <input type="date" name="effectivity_date"
                                            value="{{ $dateValue('effectivity_date', now()->format('Y-m-d')) }}"
                                            class="ft-field" required>
                                    </div>
                                @endif

                                {{-- Leave form fields --}}
                                @if ($isLeave)
                                    <div>
                                        <label class="ft-label">Current Location/ Post</label>
                                        <select id="location_id" name="location_id" class="ft-field select2"
                                            @if ($isEdit) disabled @endif>
                                            <option value="">Auto-detect from employee</option>
                                            @foreach ($locations as $location)
                                                <option value="{{ $location->id }}" @selected(($record->location_id ?? '') == $location->id)>
                                                    {{ $location->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @if ($isEdit)
                                            <input type="hidden" name="location_id" value="{{ $record->location_id }}">
                                        @endif
                                    </div>
                                    <div>
                                        <label class="ft-label">Leave Type <span class="text-red-600">*</span></label>
                                        <select name="leave_type" class="ft-field" required>
                                            @foreach ($leaveTypes as $leaveType)
                                                <option value="{{ $leaveType }}" @selected(($record->leave_type ?? '') === $leaveType)>
                                                    {{ $leaveType }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="ft-label">Start Date <span class="text-red-600">*</span></label>
                                            <input type="date" name="start_date"
                                                value="{{ $dateValue('start_date', now()->format('Y-m-d')) }}"
                                                class="ft-field" required>
                                        </div>
                                        <div>
                                            <label class="ft-label">End Date <span class="text-red-600">*</span></label>
                                            <input type="date" name="end_date"
                                                value="{{ $dateValue('end_date', now()->format('Y-m-d')) }}"
                                                class="ft-field" required>
                                        </div>
                                    </div>
                                @endif

                                <div>
                                    <label class="ft-label">{{ $isLeave ? 'Reason' : 'Remarks' }}</label>
                                    <textarea name="{{ $isLeave ? 'reason' : 'remarks' }}" rows="3" class="ft-field">{{ $isEdit ? ($isLeave ? $record->reason : $record->remarks) : '' }}</textarea>
                                </div>
                            </div>
                        </div>

                        {{-- RIGHT COLUMN: Instructions / Info --}}
                        <div class="bg-gray-50 rounded-xl p-6 border border-gray-200">
                            <h3 class="font-semibold text-gray-800 mb-2">Document Information</h3>
                            <p class="text-sm text-gray-600 mb-4">
                                Saving this form will automatically generate a Control Number based on the Number Series
                                settings. A PDF will open in a new tab for printing, and you will be returned to the list.
                            </p>
                            <div class="bg-white p-4 rounded border">
                                <p class="text-xs text-gray-500 uppercase tracking-wide font-semibold mb-1">Status</p>
                                <p class="font-medium text-gray-900">
                                    {{ $isEdit ? 'Editing ' . $record->control_number : 'New Record' }}</p>
                            </div>

                            <h3 class="ft-section-title">Signatories</h3>

                            @foreach ($signatories as $field => $caption)
                                <div>
                                    <label class="ft-label">{{ $caption }}</label>
                                    <select name="{{ $field }}" class="ft-field select2 signatory">
                                        <option value="">Select employee</option>
                                        @foreach ($employees as $emp)
                                            <option value="{{ $emp->id }}" data-position="{{ $emp->position }}"
                                                @selected(($record->$field ?? '') == $emp->id)>
                                                {{ $emp->last_name }}, {{ $emp->first_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="text-xs text-gray-500 mt-1 sig-position" data-for="{{ $field }}">
                                        @php $selectedPos = $employees->firstWhere('id', $record->$field ?? 0)?->position; @endphp
                                        {{ $selectedPos ? 'Designation: ' . $selectedPos : '' }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="ft-divider mt-8 pt-5 flex justify-end gap-x-2">
                        <a href="{{ route('reports.operational.index', $type) }}" class="ft-btn ft-btn-ghost">Cancel</a>
                        <button type="submit" id="submitBtn" class="ft-btn ft-btn-primary"
                            @if (!empty($approvalMissing)) disabled @endif>
                            <i class="bi bi-printer mr-1"></i> Save & Print
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="{{ asset('assets/js/select2.min.js') }}"></script>
    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%'
            });

            $('select.signatory').on('change', function() {
                const pos = $(this).find(':selected').data('position');
                $('.sig-position[data-for="' + $(this).attr('name') + '"]')
                    .text(pos ? 'Designation: ' + pos : '');
            });

            @if (!$isEdit && $isMove)
                // Auto-fill "From" from the employee's current location when the employee changes
                $('#employee_id').on('change', function() {
                    const locId = $(this).find(':selected').data('location');
                    $('#from_location_id').val(locId ? locId : '').trigger('change');
                });
            @elseif (!$isEdit && $isLeave)
                // Auto-fill "From" from the employee's current location when the employee changes
                $('#employee_id').on('change', function() {
                    const locId = $(this).find(':selected').data('location');
                    $('#location_id').val(locId ? locId : '').trigger('change');
                });
            @endif

            // Save via AJAX so validation errors stay on this page and the list
            // can be shown after the PDF has been opened in a new tab.
            const indexUrl = @json(route('reports.operational.index', $type));
            const $errors = $('#formErrors');

            $('#operationalForm').on('submit', async function(e) {
                e.preventDefault();

                const form = this;
                const $btn = $('#submitBtn');
                $errors.addClass('hidden').empty();

                // Open the tab synchronously (inside the click) so popup blockers allow it.
                const pdfTab = window.open('', '_blank');
                $btn.prop('disabled', true);

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    if (res.ok) {
                        const url = URL.createObjectURL(await res.blob());
                        if (pdfTab) {
                            pdfTab.location.href = url;
                        } else {
                            window.open(url, '_blank');
                        }
                        // Give the PDF tab time to load the blob before leaving this page
                        setTimeout(() => window.location.href = indexUrl, 1500);
                        return;
                    }

                    if (pdfTab) pdfTab.close();

                    let messages = ['Something went wrong. Please try again.'];
                    try {
                        const body = await res.json();
                        messages = body.errors ? Object.values(body.errors).flat() : [body.message ||
                            messages[0]
                        ];
                    } catch (_) {}

                    $errors.html('<ul>' + messages.map(m => '<li>' + $('<div>').text(m).html() +
                            '</li>').join('') + '</ul>')
                        .removeClass('hidden');
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                } catch (err) {
                    if (pdfTab) pdfTab.close();
                    $errors.text('Network error. Please try again.').removeClass('hidden');
                }

                $btn.prop('disabled', false);
            });
        });
    </script>
@endsection
