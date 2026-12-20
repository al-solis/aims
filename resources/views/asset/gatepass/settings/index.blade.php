@extends('dashboard')
@section('content')
    <div class="ft-page max-w-3xl mx-auto px-4 py-6">
        <div class="ft-card">
            <div class="ft-card-head">
                <h1>Gate Pass Settings</h1>
                <p>Who signs the “Endorsed by”, “Noted by” and “Approved by” boxes on the printed Gate Pass form.</p>
            </div>

            <div class="ft-body">
                @if (session('success'))
                    <div class="ft-alert ft-alert-success">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="ft-alert ft-alert-error">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('gate-pass-setting.update') }}" class="space-y-8">
                    @csrf
                    @method('PUT')

                    @foreach (['endorsed_by' => 'Endorsed by', 'noted_by' => 'Noted by', 'approved_by' => 'Approved by'] as $key => $label)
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

                    <p class="text-xs text-gray-500">“Prepared by” is always the person who created the gate pass.</p>

                    <div class="ft-divider pt-5 flex space-x-2 justify-end">
                        <a href="{{ route('asset.gatepass.index') }}" class="ft-btn ft-btn-ghost">Cancel</a>
                        @if ($canUpdate)
                            <button class="ft-btn ft-btn-primary">Save</button>
                        @endif
                    </div>

                </form>
            </div>
        </div>
    </div>
@endsection
