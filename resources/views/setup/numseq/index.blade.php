@extends('dashboard')

@section('content')
    <div class="ft-page max-w-7xl px-4 py-8 sm:px-6 lg:px-8 mx-auto">
        <div class="ft-card">
            <div class="ft-card-head">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1>Number Series Maintenance</h1>
                        <p>Manage the auto-generated control numbers and formats for your reports and forms.</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('setup.index') }}" class="ft-btn ft-btn-ghost"
                            style="color: var(--ft-on-ink); background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.25);">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                            Back
                        </a>
                    </div>
                </div>
            </div>

            <div class="ft-body">
                {{-- Alerts --}}
                @if ($errors->any())
                    <div id="error-alert" class="ft-alert ft-alert-error flex items-start justify-between gap-3">
                        <div class="flex items-start gap-2">
                            <svg class="h-4 w-4 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd" />
                            </svg>
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" onclick="this.closest('[id$=-alert]').style.display='none'"
                            class="hover:opacity-75 shrink-0">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @elseif (session('success'))
                    <div id="success-alert" class="ft-alert ft-alert-success flex items-center justify-between"
                        data-success="true">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd" />
                            </svg>
                            {{ session('success') }}
                        </div>
                        <button type="button" onclick="this.closest('[id$=-alert]').style.display='none'"
                            class="hover:opacity-75">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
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
