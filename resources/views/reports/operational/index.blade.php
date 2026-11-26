@extends('dashboard')

@section('content')
    @php
        $badge = [
            'Active' => 'text-green-800 bg-green-100',
            'Approved' => 'text-green-800 bg-green-100',
            'Pending' => 'text-amber-800 bg-amber-100',
            'Rejected' => 'text-red-800 bg-red-100',
            'Void' => 'text-red-800 bg-red-100',
        ];
    @endphp

    <div class="ft-page p-6 space-y-6 max-w-7xl mx-auto">
        <div class="ft-card">
            <div class="ft-card-head">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1>{{ $title }}</h1>
                        <p>Manage and generate {{ strtolower($title) }}.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('reports.index') }}" class="ft-btn ft-btn-ghost"
                            style="color: var(--ft-on-ink); background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.25);">
                            Back to Reports
                        </a>
                        <a href="{{ route('reports.operational.create', $type) }}" class="ft-btn ft-btn-primary"
                            style="color: var(--ft-ink); background: var(--ft-surface); border-color: var(--ft-surface);">
                            <i class="bi bi-plus-lg mr-1"></i> Add New
                        </a>
                    </div>
                </div>
            </div>

            <div class="ft-body space-y-6">
                @if (session('success'))
                    <div class="ft-alert ft-alert-success">{{ session('success') }}</div>
                @endif

                <div class="ft-table-wrap">
                    <table class="ft-table">
                        <thead>
                            <tr>
                                <th>Control No.</th>
                                <th>Employee</th>
                                <th>Details</th>
                                <th>Date Created</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($records as $record)
                                @php $status = $record->statusLabel(); @endphp
                                <tr>
                                    <td class="font-semibold" style="color: var(--ft-ink);">{{ $record->control_number }}
                                    </td>
                                    <td>
                                        @if ($record->employee)
                                            {{ $record->employee->last_name }}, {{ $record->employee->first_name }}
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td>
                                        @if ($type === 'assignment-order' || $type === 'back-to-work')
                                            To: {{ $record->toLocation->name ?? 'N/A' }}
                                            <div class="text-xs text-gray-500">Effective
                                                {{ \Carbon\Carbon::parse($record->effectivity_date)->format('M d, Y') }}
                                            </div>
                                        @elseif ($type === 'relieved-order')
                                            From: {{ $record->fromLocation->name ?? 'N/A' }}
                                            <div class="text-xs text-gray-500">Effective
                                                {{ \Carbon\Carbon::parse($record->effectivity_date)->format('M d, Y') }}
                                            </div>
                                        @else
                                            {{ $record->leave_type }}
                                            <div class="text-xs text-gray-500">
                                                {{ \Carbon\Carbon::parse($record->start_date)->format('M d') }} -
                                                {{ \Carbon\Carbon::parse($record->end_date)->format('M d, Y') }}
                                                ({{ $record->totalDays() }}
                                                {{ \Illuminate\Support\Str::plural('day', $record->totalDays()) }})
                                            </div>
                                        @endif
                                    </td>
                                    <td>{{ $record->created_at?->format('M d, Y') }}</td>
                                    <td>
                                        <span
                                            class="px-2 py-1 text-xs font-semibold rounded-full {{ $badge[$status] ?? 'text-gray-800 bg-gray-100' }}">{{ $status }}</span>
                                    </td>
                                    <td class="text-right space-x-2">
                                        @unless ($record->isVoid())
                                            <a href="{{ route('reports.operational.reprint', [$type, $record->id]) }}"
                                                target="_blank" class="text-blue-600 hover:text-blue-900" title="Reprint">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        @endunless

                                        @if ($record->isEditable())
                                            <a href="{{ route('reports.operational.edit', [$type, $record->id]) }}"
                                                class="text-yellow-600 hover:text-yellow-900" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        @endif

                                        @unless ($record->isVoid())
                                            <form action="{{ route('reports.operational.void', [$type, $record->id]) }}"
                                                method="POST" class="inline-block"
                                                onsubmit="return confirm('Are you sure you want to void this document?');">
                                                @csrf
                                                <button type="submit" class="text-red-600 hover:text-red-900" title="Void">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="ft-empty">No records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
