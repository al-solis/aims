@extends('dashboard')
@section('content')
    @php
        $s = $schedule['summary'];
        $money = fn($v) => number_format($v, 2);
    @endphp

    <div class="ft-page p-6 space-y-6 max-w-7xl mx-auto">
        <div class="ft-card">
            <div class="ft-card-head">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1>Depreciation Schedule</h1>
                        <p>{{ $asset->asset_code }} &mdash; {{ $asset->name }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ url()->previous() === url()->current() ? route('asset.index') : url()->previous() }}"
                            class="ft-btn ft-btn-ghost text-white border-transparent hover:bg-white/20">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>Back</a>
                        @if ($schedule['ready'])
                            <a href="{{ route('asset.depreciation.pdf', $asset->id) }}" target="_blank"
                                class="ft-btn ft-btn-primary">Download PDF</a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="p-4 space-y-4">
                {{-- Asset details --}}
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 text-sm">
                    <div><span style="color: var(--ft-muted);">Category</span><br>{{ $asset->category->name ?? '-' }}</div>
                    <div><span style="color: var(--ft-muted);">Supplier</span><br>{{ $asset->supplier->name ?? '-' }}</div>
                    <div><span style="color: var(--ft-muted);">ETR No.</span><br>{{ $asset->etr_no ?: '-' }}</div>
                    <div><span style="color: var(--ft-muted);">Date
                            Acquired</span><br>{{ $asset->purchase_date ? \Carbon\Carbon::parse($asset->purchase_date)->format('M d, Y') : '-' }}
                    </div>
                </div>

                @if (!$schedule['ready'])
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                        No schedule yet. Set the {{ implode(', ', $schedule['missing']) }} on this asset to generate one.
                    </p>
                @else
                    {{-- Summary --}}
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 text-sm">
                        <div><span style="color: var(--ft-muted);">Acquisition
                                Cost</span><br><strong>{{ $money($s['cost']) }}</strong></div>
                        <div><span style="color: var(--ft-muted);">Salvage
                                Value</span><br><strong>{{ $money($s['salvage']) }}</strong></div>
                        <div><span style="color: var(--ft-muted);">Depreciable
                                Amount</span><br><strong>{{ $money($s['depreciable']) }}</strong></div>
                        <div><span style="color: var(--ft-muted);">Monthly
                                Depreciation</span><br><strong>{{ $money($s['monthly']) }}</strong></div>
                        <div><span style="color: var(--ft-muted);">Placed in
                                Service</span><br>{{ $s['placed_in_service']->format('M d, Y') }}</div>
                        <div><span style="color: var(--ft-muted);">Depreciation
                                Start</span><br>{{ $s['start']->format('M Y') }}</div>
                        <div><span style="color: var(--ft-muted);">Fully
                                Depreciated</span><br>{{ $s['end']->format('M Y') }} ({{ $s['months'] }} months)</div>
                        <div><span style="color: var(--ft-muted);">As of {{ $s['as_of']->format('M d, Y') }}</span><br>
                            Accum. {{ $money($s['accumulated_to_date']) }} &middot; NBV
                            <strong>{{ $money($s['book_value_to_date']) }}</strong>
                        </div>
                    </div>

                    {{-- Schedule --}}
                    <div class="ft-table-wrap">
                        <table class="ft-table">
                            <thead>
                                <tr>
                                    <th class="text-center w-[60px]">No.</th>
                                    <th>Period</th>
                                    <th class="text-right">Beginning Book Value</th>
                                    <th class="text-right">Depreciation Expense</th>
                                    <th class="text-right">Accumulated Depreciation</th>
                                    <th class="text-right">Ending Book Value</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($schedule['rows'] as $row)
                                    <tr>
                                        <td class="text-center">{{ $row['no'] }}</td>
                                        <td>{{ $row['period_end']->format('M Y') }}
                                            <span style="color: var(--ft-muted);">(as of
                                                {{ $row['period_end']->format('M d, Y') }})</span>
                                        </td>
                                        <td class="text-right">{{ $money($row['beginning']) }}</td>
                                        <td class="text-right">{{ $money($row['expense']) }}</td>
                                        <td class="text-right">{{ $money($row['accumulated']) }}</td>
                                        <td class="text-right">{{ $money($row['ending']) }}</td>
                                        <td class="text-center">
                                            <span
                                                class="{{ $row['elapsed'] ? 'ft-badge-ok' : 'ft-badge' }}">{{ $row['elapsed'] ? 'Elapsed' : 'Upcoming' }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="text-xs" style="color: var(--ft-muted);">
                        Straight-line method, monthly, full-month convention. Monthly expense = (cost &minus; salvage value)
                        &divide; useful life;
                        the last month absorbs rounding so the book value ends at the salvage value.
                    </p>
                @endif
            </div>
        </div>
    </div>
@endsection
