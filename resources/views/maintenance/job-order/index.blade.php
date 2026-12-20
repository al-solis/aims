@extends('dashboard')
@section('content')
    <div class="ft-page max-w-3xl mx-auto px-4 py-6">
        <div class="ft-card">
            <div class="ft-card-head">
                <h1>Job Order Settings</h1>
                <p>Who signs the “Checked by” and “Noted by” boxes on the printed Job Order form.</p>
            </div>

            <div class="ft-body">
                @if (session('success'))
                    <div class="ft-alert ft-alert-success">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="ft-alert ft-alert-error">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('job-order-setting.update') }}" class="space-y-8">
                    @csrf
                    @method('PUT')

                    @foreach (['checked_by' => 'Checked by', 'noted_by' => 'Noted by'] as $key => $label)
                        <section>
                            <h3 class="ft-section-title" style="margin-top: 0;">{{ $label }}</h3>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="{{ $key }}_name" class="ft-label">Name</label>
                                    <input type="text" name="{{ $key }}_name" id="{{ $key }}_name"
                                        class="ft-field" maxlength="120"
                                        value="{{ old($key . '_name', $setting->{$key . '_name'}) }}"
                                        placeholder="Printed above the line (optional)" @disabled(!$canUpdate)>
                                </div>
                                <div>
                                    <label for="{{ $key }}_title" class="ft-label">Position *</label>
                                    <input type="text" name="{{ $key }}_title" id="{{ $key }}_title"
                                        class="ft-field" maxlength="120"
                                        value="{{ old($key . '_title', $setting->{$key . '_title'}) }}" required
                                        @disabled(!$canUpdate)>
                                </div>
                            </div>
                        </section>
                    @endforeach

                    <p class="text-xs text-gray-500">“Prepared by” is always the person who created the job order.</p>


                    <div class="ft-divider pt-5 flex space-x-2 justify-end">
                        <a href="{{ route('maintenance.index') }}" class="ft-btn ft-btn-ghost">Cancel</a>
                        @if ($canUpdate)
                            <button class="ft-btn ft-btn-primary">Save</button>
                        @endif
                    </div>


                </form>
            </div>
        </div>
    </div>
@endsection
