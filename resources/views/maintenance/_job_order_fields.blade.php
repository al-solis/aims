{{-- Shared by the Schedule window ($prefix = '') and the Edit window ($prefix = 'edit_'). --}}
@php $p = $prefix ?? ''; @endphp

@if ($section === 'items')
    <div class="sm:col-span-2">
        <label for="{{ $p }}requesting_unit_id" class="ft-label">Requesting unit</label>
        <div class="grid gap-2 sm:grid-cols-3">
            <select name="{{ $p }}requesting_unit_type" id="{{ $p }}requesting_unit_type"
                class="ft-field" aria-label="Unit type">
                <option value="location">Location</option>
                <option value="department">Department</option>
                <option value="employee">Employee</option>
            </select>
            <div class="sm:col-span-2">
                <select name="{{ $p }}requesting_unit_id" id="{{ $p }}requesting_unit_id"
                    class="ft-field"></select>
            </div>
        </div>
    </div>

    <div class="sm:col-span-2">
        <label for="{{ $p }}asset_ids" class="ft-label">Assets <span class="text-red-600">*</span></label>
        <select name="{{ $p }}asset_ids[]" id="{{ $p }}asset_ids" class="ft-field" multiple>
            @if ($p === '')
                @foreach ($assets as $asset)
                    <option value="{{ $asset->id }}">{{ $asset->asset_code }} ({{ $asset->name }})</option>
                @endforeach
            @endif
        </select>
        <p class="mt-1 text-xs text-gray-500">Pick every asset that needs work, then describe the problem for each one.
        </p>
    </div>

    <div class="sm:col-span-2">
        <div class="ft-table-wrap">
            <table class="ft-table">
                <thead>
                    <tr>
                        <th class="w-10">No.</th>
                        <th>Asset</th>
                        <th>Nature of problem / defect</th>
                    </tr>
                </thead>
                <tbody id="{{ $p }}items_body"></tbody>
            </table>
        </div>
    </div>
@else
    <div class="sm:col-span-2">
        <p class="ft-label">Admin remarks <span class="font-normal text-gray-500">(work to be done)</span></p>
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach (\App\Models\Maintenance::ADMIN_REMARKS as $key => $label)
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="{{ $p }}admin_remarks[]" value="{{ $key }}"
                        class="{{ $p }}admin_remark rounded border-gray-300">
                    {{ $label }}
                </label>
            @endforeach
        </div>
        <input type="text" name="{{ $p }}other_remarks" id="{{ $p }}other_remarks"
            class="ft-field mt-2" maxlength="100" placeholder="If Other, specify">
    </div>

    <div class="sm:col-span-1">
        <label for="{{ $p }}date_received_admin" class="ft-label">Date received by admin</label>
        <input type="date" name="{{ $p }}date_received_admin"
            id="{{ $p }}date_received_admin" class="ft-field">
    </div>
@endif
