@extends('dashboard')

@section('content')
    <div class="ft-page max-w-7xl px-4 py-8 sm:px-6 lg:px-8 mx-auto">
        <div class="ft-card">
            <div class="ft-card-head">
                <h1>Number Series Maintenance</h1>
                <p>Manage the auto-generated control numbers and formats for your reports and forms.</p>
            </div>

            <div class="ft-body">
                @if (session('success'))
                    <div class="ft-alert mb-5">{{ session('success') }}</div>
                @endif

                @if ($errors->any())
                    <div class="ft-alert ft-alert-error mb-5">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="border-b" style="border-color:var(--ft-border)">
                                <th class="py-3 px-3 w-1/4">Form/Doc Name</th>
                                <th class="py-3 px-3 w-1/4">Form Series</th>
                                <th class="py-3 px-3">Control No. Format</th>
                                <th class="py-3 px-3 w-24">Next No.</th>
                                <th class="py-3 px-3">Live Preview</th>
                                <th class="py-3 px-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sequences as $seq)
                                <tr class="border-b" style="border-color:var(--ft-border)">
                                    <form action="{{ route('numseq.update', $seq->id) }}" method="POST" class="contents">
                                        @csrf
                                        @method('PUT')

                                        <td class="py-3 px-3 font-semibold" style="color:var(--ft-ink)">
                                            {{ $seq->form_name }}
                                            <div class="text-[10px] text-gray-500 mt-1 leading-tight">
                                                {{ $seq->form_code }}
                                            </div>
                                        </td>

                                        <td class="py-3 px-3">
                                            <input type="text" name="prefix" class="ft-field text-xs"
                                                value="{{ old('prefix', $seq->prefix) }}" placeholder="e.g. FORM-26-REV">
                                        </td>

                                        <td class="py-3 px-3">
                                            <input type="text" name="format_mask"
                                                class="ft-field font-mono text-xs mask-input"
                                                value="{{ old('format_mask', $seq->format_mask) }}" required>
                                            <div class="text-[10px] text-gray-500 mt-1 leading-tight">
                                                Tokens: <code>yyyy</code>, <code>mm</code>, <code>MONTH</code>,
                                                <code>X</code> (sequence)
                                            </div>
                                        </td>

                                        <td class="py-3 px-3">
                                            <input type="number" name="current_number"
                                                class="ft-field text-xs number-input"
                                                value="{{ old('current_number', $seq->current_number) }}" required
                                                min="0">
                                        </td>

                                        <td class="py-3 px-3">
                                            <span
                                                class="preview-text font-mono text-xs font-semibold text-blue-600 bg-blue-50 px-2 py-1 rounded">
                                                <!-- JS will populate this -->
                                            </span>
                                        </td>

                                        <td class="py-3 px-3 text-right">
                                            <button type="submit" class="ft-btn ft-btn-primary">Save</button>
                                        </td>
                                    </form>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Function to generate the preview
            function generatePreview(row) {
                const maskInput = row.querySelector('.mask-input');
                const numberInput = row.querySelector('.number-input');
                const previewSpan = row.querySelector('.preview-text');

                const mask = maskInput.value;
                const num = parseInt(numberInput.value) || 0;

                if (!mask) {
                    previewSpan.textContent = '';
                    return;
                }

                // Get current date
                const now = new Date();
                const months = ["January", "February", "March", "April", "May", "June", "July", "August",
                    "September", "October", "November", "December"
                ];
                const monthName = months[now.getMonth()];
                const monthNum = String(now.getMonth() + 1).padStart(2, '0');
                const year4 = now.getFullYear();
                const year2 = String(year4).slice(-2);

                // Replace date tokens
                let preview = mask
                    .replace(/MONTH/g, monthName)
                    .replace(/Month/g, monthName)
                    .replace(/mm/g, monthNum)
                    .replace(/yyyy/g, year4)
                    .replace(/yy/g, year2);

                // Replace sequence tokens (X)
                preview = preview.replace(/X+/g, function(match) {
                    return String(num).padStart(match.length, '0');
                });

                previewSpan.textContent = preview;
            }

            // Attach listeners to all inputs
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach(row => {
                const maskInput = row.querySelector('.mask-input');
                const numberInput = row.querySelector('.number-input');

                if (maskInput && numberInput) {
                    maskInput.addEventListener('input', () => generatePreview(row));
                    numberInput.addEventListener('input', () => generatePreview(row));

                    // Initial render
                    generatePreview(row);
                }
            });
        });
    </script>
@endsection
