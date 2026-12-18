<select name="approver" class="ft-field" aria-label="Approver" required>
    <option value="">Select an approver</option>
    @foreach (\App\Models\approval_step::TYPES as $type => $label)
        <optgroup label="{{ $label }}">
            @foreach ($options[$type] as $id => $name)
                <option value="{{ $type }}:{{ $id }}" @selected(($selected ?? '') === "$type:$id")>{{ $name }}</option>
            @endforeach
        </optgroup>
    @endforeach
</select>
