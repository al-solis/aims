@extends('dashboard')
@section('content')
    @php
        $user = auth()->user();
        $canCreate = $user->hasAccess('SET-21', 'create') && !$inFlight;
        $canUpdate = $user->hasAccess('SET-21', 'update') && !$inFlight;
        $canDelete = $user->hasAccess('SET-21', 'delete') && !$inFlight;

        $moduleIcons = [
            'clearance' => 'bi-clipboard-check',
            'budget' => 'bi-cash-stack',
            'leave' => 'bi-calendar2-week',
        ];
        $typeStyle = [
            'user' => ['bi-person', 'bg-indigo-50 text-indigo-700'],
            'role' => ['bi-shield-check', 'bg-amber-50 text-amber-700'],
            'location' => ['bi-geo-alt', 'bg-emerald-50 text-emerald-700'],
            'department' => ['bi-diagram-3', 'bg-sky-50 text-sky-700'],
        ];
    @endphp

    <div class="ft-page max-w-5xl mx-auto px-4 py-6">
        <div class="ft-card">
            <div class="ft-card-head">
                <h1>Approval Setup</h1>
                <p>Decide who signs off on each type of request, and in what order.</p>
            </div>

            <div class="ft-body">
                @if (session('success'))
                    <div class="ft-alert ft-alert-success">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="ft-alert ft-alert-error">{{ $errors->first() }}</div>
                @endif

                <div class="grid gap-6 lg:grid-cols-[220px_1fr]">

                    {{-- Request types --}}
                    <nav class="flex gap-2 lg:flex-col" aria-label="Request types">
                        @foreach ($modules as $key => $label)
                            @php $active = $key === $module; @endphp
                            <a href="{{ route('approval-setup.index', ['module' => $key]) }}"
                                class="flex flex-1 items-center gap-3 rounded-xl border px-3 py-2.5 transition lg:flex-none {{ $active ? 'shadow-sm' : 'hover:bg-gray-50' }}"
                                style="{{ $active ? 'background: var(--ft-ink); color: var(--ft-on-ink); border-color: var(--ft-ink);' : 'border-color: var(--ft-line);' }}">
                                <i class="bi {{ $moduleIcons[$key] ?? 'bi-check2-square' }} text-lg"></i>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold leading-tight">{{ $label }}</span>
                                    <span class="block text-xs {{ $active ? 'opacity-70' : 'text-gray-500' }}">
                                        {{ $stepCounts[$key] ?? 0 }}
                                        {{ \Illuminate\Support\Str::plural('step', $stepCounts[$key] ?? 0) }}
                                    </span>
                                </span>
                            </a>
                        @endforeach
                    </nav>

                    {{-- Flow --}}
                    <section class="min-w-0">
                        <div class="mb-4">
                            <h2 class="text-lg font-semibold" style="color: var(--ft-ink);">{{ $modules[$module] }}
                                Approval Workflow</h2>
                            <p class="text-sm text-gray-500">Each request goes through these steps from top to bottom.</p>
                        </div>

                        @if ($inFlight)
                            <div
                                class="mb-4 flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                                <i class="bi bi-lock-fill mt-0.5"></i>
                                <p><strong>Steps are locked.</strong> {{ $inFlight }}
                                    {{ \Illuminate\Support\Str::plural('document', $inFlight) }} still
                                    {{ $inFlight === 1 ? 'needs' : 'need' }} approval. You can edit the steps again once
                                    {{ $inFlight === 1 ? 'it is' : 'they are' }} approved, rejected or voided.</p>
                            </div>
                        @endif

                        <ol class="relative">
                            {{-- Start --}}
                            <li class="relative flex items-center gap-4 pb-5">
                                <span class="absolute left-5 top-10 -bottom-0 w-px bg-gray-200" aria-hidden="true"></span>
                                <span
                                    class="z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-500">
                                    <i class="bi bi-send"></i>
                                </span>
                                <span class="text-sm font-medium text-gray-500">Request submitted</span>
                            </li>

                            @forelse ($steps as $step)
                                @php [$icon, $tone] = $typeStyle[$step->approver_type]; @endphp
                                <li class="relative flex gap-4 pb-5">
                                    <span class="absolute left-5 top-10 -bottom-0 w-px bg-gray-200"
                                        aria-hidden="true"></span>
                                    <span
                                        class="z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-bold"
                                        style="background: var(--ft-ink); color: var(--ft-on-ink);">{{ $loop->iteration }}</span>

                                    <div class="min-w-0 flex-1 rounded-xl border bg-white p-4 shadow-sm"
                                        style="border-color: var(--ft-line);">
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <span
                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $tone }}">
                                                    <i class="bi {{ $icon }}"></i>
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold" style="color: var(--ft-ink);">
                                                        {{ \App\Models\approval_step::approverName($step->approver_type, $step->approver_id) }}
                                                    </p>
                                                    <p class="text-xs text-gray-500">
                                                        {{ \App\Models\approval_step::TYPES[$step->approver_type] }}</p>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-1">
                                                @if ($canUpdate)
                                                    @foreach (['up' => [$loop->first, 'bi-arrow-up', 'Move up'], 'down' => [$loop->last, 'bi-arrow-down', 'Move down']] as $dir => [$off, $ico, $tip])
                                                        <form method="POST"
                                                            action="{{ route('approval-setup.move', $step) }}">
                                                            @csrf
                                                            <input type="hidden" name="direction"
                                                                value="{{ $dir }}">
                                                            <button
                                                                class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 disabled:opacity-30 disabled:hover:bg-transparent"
                                                                title="{{ $tip }}"
                                                                aria-label="{{ $tip }}"
                                                                @disabled($off)>
                                                                <i class="bi {{ $ico }}"></i>
                                                            </button>
                                                        </form>
                                                    @endforeach
                                                    <button type="button" data-toggle="edit-{{ $step->id }}"
                                                        class="rounded-lg p-2 text-gray-500 hover:bg-gray-100"
                                                        title="Change approver" aria-label="Change approver">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                @endif
                                                @if ($canDelete)
                                                    <form method="POST"
                                                        action="{{ route('approval-setup.destroy', $step) }}"
                                                        onsubmit="return confirm('Remove this approval step?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="rounded-lg p-2 text-red-500 hover:bg-red-50"
                                                            title="Remove" aria-label="Remove">
                                                            <i class="bi bi-trash3"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>

                                        @if ($canUpdate)
                                            <form id="edit-{{ $step->id }}" method="POST"
                                                action="{{ route('approval-setup.update', $step) }}"
                                                class="mt-4 hidden space-y-3 border-t pt-4"
                                                style="border-color: var(--ft-line);">
                                                @csrf
                                                @method('PUT')
                                                @include('setup.approval._picker', [
                                                    'selectedType' => $step->approver_type,
                                                    'selectedId' => $step->approver_id,
                                                ])
                                                <div class="flex justify-end gap-2">
                                                    <button type="button" data-toggle="edit-{{ $step->id }}"
                                                        class="ft-btn ft-btn-ghost">Cancel</button>
                                                    <button class="ft-btn ft-btn-primary">Save</button>
                                                </div>
                                            </form>
                                        @endif
                                    </div>
                                </li>
                            @empty
                                <li class="relative flex gap-4 pb-5">
                                    <span class="absolute left-5 top-10 -bottom-0 w-px bg-gray-200"
                                        aria-hidden="true"></span>
                                    <div class="z-10 flex-1 rounded-xl border-2 border-dashed px-4 py-8 text-center"
                                        style="border-color: var(--ft-line);">
                                        <i class="bi bi-diagram-2 text-3xl text-gray-300"></i>
                                        <p class="mt-2 font-semibold" style="color: var(--ft-ink);">No approvers yet</p>
                                        <p class="text-sm text-gray-500">{{ $modules[$module] }} can't be submitted until
                                            you add the first step.</p>
                                    </div>
                                </li>
                            @endforelse

                            {{-- End --}}
                            <li class="relative flex items-center gap-4">
                                <span
                                    class="z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                    <i class="bi bi-check-lg text-lg"></i>
                                </span>
                                <span class="text-sm font-medium text-gray-500">Approved</span>
                            </li>
                        </ol>

                        {{-- Add step --}}
                        @if ($canCreate)
                            <form method="POST" action="{{ route('approval-setup.store') }}"
                                class="mt-8 space-y-4 rounded-xl border bg-gray-50 p-4"
                                style="border-color: var(--ft-line);">
                                @csrf
                                <input type="hidden" name="module" value="{{ $module }}">
                                <div>
                                    <h3 class="font-semibold" style="color: var(--ft-ink);">Add an approval step</h3>
                                    <p class="text-sm text-gray-500">It is added to the end of the flow. Anyone who matches
                                        can approve it.</p>
                                </div>
                                @include('setup.approval._picker')
                                <div class="flex justify-end">
                                    <button class="ft-btn ft-btn-primary"><i class="bi bi-plus-lg mr-1"></i> Add
                                        step</button>
                                </div>
                            </form>
                        @endif
                    </section>
                </div>
            </div>
        </div>
    </div>

    {{-- Inline so it always runs, whatever the layout does with stacks --}}
    <script>
        document.querySelectorAll('[data-picker]').forEach(function(picker) {
            const selects = picker.querySelectorAll('select[data-for]');

            function sync() {
                const type = picker.querySelector('input[name="approver_type"]:checked')?.value;
                selects.forEach(function(s) {
                    const on = s.dataset.for === type;
                    s.style.display = on ? '' : 'none';
                    s.disabled = !on;
                    s.required = on;
                });
            }
            picker.addEventListener('change', function(e) {
                if (e.target.name === 'approver_type') sync();
            });
            sync();
        });

        document.querySelectorAll('[data-toggle]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById(btn.dataset.toggle).classList.toggle('hidden');
            });
        });
    </script>
@endsection
