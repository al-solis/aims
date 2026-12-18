@php
    $pickerTypes = [
        'user' => ['User', 'bi-person'],
        'role' => ['Role', 'bi-shield-check'],
        'location' => ['Location', 'bi-geo-alt'],
        'department' => ['Department', 'bi-diagram-3'],
    ];
    $selectedType = $selectedType ?? 'user';
    $selectedId = $selectedId ?? null;
    $pickerId = 'pk' . \Illuminate\Support\Str::random(6);
@endphp

<div data-picker class="space-y-3">
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        @foreach ($pickerTypes as $key => [$label, $icon])
            <label class="cursor-pointer">
                <input type="radio" name="approver_type" value="{{ $key }}" class="peer sr-only"
                    @checked($selectedType === $key)>
                <span
                    class="flex flex-col items-center gap-1 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-xs font-medium text-gray-600 transition hover:border-gray-300 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-300">
                    <i class="bi {{ $icon }} text-base"></i>{{ $label }}
                </span>
            </label>
        @endforeach
    </div>

    @foreach ($pickerTypes as $key => [$label])
        <select name="approver_id" data-for="{{ $key }}" class="ft-field w-full"
            aria-label="{{ $label }}" style="{{ $selectedType === $key ? '' : 'display:none' }}"
            @disabled($selectedType !== $key)>
            <option value="">Choose {{ strtolower($label) }}…</option>
            @foreach ($options[$key] as $id => $name)
                <option value="{{ $id }}" @selected($selectedType === $key && (int) $selectedId === (int) $id)>{{ $name }}</option>
            @endforeach
        </select>
    @endforeach
</div>
