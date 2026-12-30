@extends('dashboard')

@section('content')
    <div class="ft-page max-w-7xl px-4 py-8 sm:px-6 lg:px-8 mx-auto">

        <div class="ft-card">
            <div class="ft-card-head">
                <h1>Company Information</h1>
                <p>Manage your organization's registered business information,
                    licenses and regulatory permits.</p>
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

                {{-- Company Profile --}}
                <form action="{{ route('company.update') }}" method="POST" enctype="multipart/form-data">

                    @csrf
                    @method('PUT')

                    <h3 class="ft-section-title">Business Information</h3>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="ft-label">Registered Business Name *</label>
                            <input type="text" name="registered_name" class="ft-field" required
                                value="{{ old('registered_name', $company->registered_name) }}">
                        </div>
                        <div>
                            <label class="ft-label">Trade Name</label>
                            <input type="text" name="trade_name" class="ft-field"
                                value="{{ old('trade_name', $company->trade_name) }}">
                        </div>
                        <div>
                            <label class="ft-label">Business Type</label>
                            <select name="business_type" class="ft-field">
                                <option value="">Select Business Type</option>
                                @foreach (['Sole Proprietorship', 'Partnership', 'Corporation', 'One Person Corporation', 'Cooperative'] as $type)
                                    <option value="{{ $type }}" @selected(old('business_type', $company->business_type) == $type)>
                                        {{ $type }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ft-label">TIN</label>
                            <input type="text" name="tin" class="ft-field" value="{{ old('tin', $company->tin) }}"
                                placeholder="000-000-000-000">
                        </div>
                        <div>
                            <label class="ft-label">Registration Type</label>
                            <select name="registration_type" class="ft-field">
                                <option value="">Select Registration</option>
                                @foreach (['SEC', 'DTI', 'CDA', 'Other'] as $type)
                                    <option value="{{ $type }}" @selected(old('registration_type', $company->registration_type) == $type)>
                                        {{ $type }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ft-label">Registration Number</label>
                            <input type="text" name="registration_number" class="ft-field"
                                value="{{ old('registration_number', $company->registration_number) }}">
                        </div>
                        <div>
                            <label class="ft-label">VAT Classification</label>
                            <select name="vat_classification" class="ft-field">
                                <option value="">Select Classification</option>
                                @foreach (['VAT Registered', 'Non-VAT', 'VAT Exempt'] as $type)
                                    <option value="{{ $type }}" @selected(old('vat_classification', $company->vat_classification) == $type)>
                                        {{ $type }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="ft-divider my-7"></div>

                    <h3 class="ft-section-title">Registered Business Address</h3>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="ft-label">Address</label>
                            <input type="text" name="address_line" class="ft-field"
                                value="{{ old('address_line', $company->address_line) }}">
                        </div>
                        <div>
                            <label class="ft-label">Barangay</label>
                            <input type="text" name="barangay" class="ft-field"
                                value="{{ old('barangay', $company->barangay) }}">
                        </div>
                        <div>
                            <label class="ft-label">City / Municipality</label>
                            <input type="text" name="city" class="ft-field"
                                value="{{ old('city', $company->city) }}">
                        </div>
                        <div>
                            <label class="ft-label">Province</label>
                            <input type="text" name="province" class="ft-field"
                                value="{{ old('province', $company->province) }}">
                        </div>
                        <div>
                            <label class="ft-label">Postal Code</label>
                            <input type="text" name="postal_code" class="ft-field"
                                value="{{ old('postal_code', $company->postal_code) }}">
                        </div>
                        <div>
                            <label class="ft-label">Country *</label>
                            <input type="text" name="country" class="ft-field" required
                                value="{{ old('country', $company->country ?? 'Philippines') }}">
                        </div>
                    </div>

                    <div class="ft-divider my-7"></div>

                    <h3 class="ft-section-title">Contact Information</h3>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label class="ft-label">Telephone</label>
                            <input type="text" name="telephone" class="ft-field"
                                placeholder="e.g. 0917-123-4567 or (02) 8123-4567"
                                oninput="this.value = this.value.replace(/[^0-9+\-() ]/g, '')"
                                value="{{ old('telephone', $company->telephone) }}">
                        </div>
                        <div>
                            <label class="ft-label">Mobile Number</label>
                            <input type="text" name="mobile" class="ft-field" placeholder="e.g. 09171234567"
                                maxlength="11" inputmode="numeric" pattern="09[0-9]{9}"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)"
                                value="{{ old('mobile', $company->mobile) }}">
                        </div>
                        <div>
                            <label class="ft-label">Email Address</label>
                            <input type="email" name="email" class="ft-field"
                                value="{{ old('email', $company->email) }}">
                        </div>
                        <div>
                            <label class="ft-label">Website</label>
                            <input type="url" name="website" class="ft-field" placeholder="https://example.com"
                                value="{{ old('website', $company->website) }}">
                        </div>
                    </div>

                    <div class="ft-divider my-7"></div>

                    <h3 class="ft-section-title">Authorized Representative</h3>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label class="ft-label">Full Name</label>
                            <input type="text" name="authorized_representative" class="ft-field"
                                value="{{ old('authorized_representative', $company->authorized_representative) }}">
                        </div>
                        <div>
                            <label class="ft-label">Position</label>
                            <input type="text" name="representative_position" class="ft-field"
                                value="{{ old('representative_position', $company->representative_position) }}">
                        </div>
                        <div>
                            <label class="ft-label">Company Logo</label>
                            <input type="file" name="logo" class="ft-field" accept=".jpg,.jpeg,.png,.webp">
                            @if ($company->logo_path)
                                <img src="{{ asset('storage/' . $company->logo_path) }}" class="mt-3 h-20 object-contain"
                                    alt="Company Logo">
                            @endif
                        </div>
                    </div>

                    <div class="ft-divider mt-8 pt-5 flex justify-end gap-2">
                        <a href="{{ route('setup.index') }}" class="ft-btn ft-btn-ghost">Back</a>
                        <button type="submit" @if (!$canUpdate) disabled @endif
                            class="ft-btn ft-btn-primary {{ !$canUpdate ? 'cursor-not-allowed opacity-50' : '' }}">
                            Save Company Information
                        </button>
                    </div>
                </form>

                {{-- BUSINESS LICENSES AND PERMITS --}}
                <div class="ft-divider my-8"></div>

                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                    <div>
                        <h3 class="ft-section-title" style="margin:0">
                            Business Licenses & Permits
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">
                            Record and monitor the validity of your business documents.
                        </p>
                    </div>
                    <button type="button" @if (!$canCreate) disabled @endif onclick="openDocumentForm()"
                        class="ft-btn ft-btn-primary {{ !$canCreate ? 'cursor-not-allowed opacity-50' : '' }}">
                        <i class="bi bi-plus-lg"></i>
                        Add Document
                    </button>
                </div>

                {{-- Summary --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
                    @foreach ([['Total Documents', $summary['total'], 'bi-files'], ['Valid', $summary['valid'], 'bi-check-circle'], ['Expiring Soon', $summary['expiring'], 'bi-clock'], ['Expired', $summary['expired'], 'bi-exclamation-circle']] as [$label, $count, $icon])
                        <div class="rounded-xl border p-4"
                            style="border-color:var(--ft-border);background:var(--ft-mist)">
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-gray-500">{{ $label }}</span>
                                <i class="bi {{ $icon }} text-gray-500"></i>
                            </div>
                            <p class="text-2xl font-bold mt-2" style="color:var(--ft-ink)">
                                {{ $count }}
                            </p>
                        </div>
                    @endforeach
                </div>

                {{-- Add / Edit Document Form --}}
                @php
                    $isEdit = isset($editDocument) && $editDocument;
                @endphp

                <div id="documentForm" class="rounded-xl border p-5 mb-6 {{ $isEdit ? '' : 'hidden' }}"
                    style="border-color:var(--ft-border);background:var(--ft-mist)">
                    <h4 class="font-semibold mb-4" style="color:var(--ft-ink)">
                        {{ $isEdit ? 'Edit Business Document' : 'Add Business Document' }}
                    </h4>

                    <form
                        action="{{ $isEdit ? route('company.documents.update', $editDocument->id) : route('company.documents.store') }}"
                        method="POST" enctype="multipart/form-data">

                        @csrf
                        @if ($isEdit)
                            @method('PUT')
                        @endif

                        <div class="grid gap-4 md:grid-cols-2">

                            <div>
                                <label class="ft-label">Document Type *</label>
                                <select name="document_type" class="ft-field" required>
                                    <option value="">Select Document Type</option>
                                    @foreach (['SEC / DTI Registration', 'Mayor\'s Permit', 'Barangay Business Clearance', 'BIR Certificate of Registration', 'BIR Tax Clearance', 'Business License', 'Fire Safety Inspection Certificate', 'Sanitary Permit', 'Environmental Permit', 'Other'] as $type)
                                        <option value="{{ $type }}" @selected(old('document_type', $isEdit ? $editDocument->document_type : '') == $type)>
                                            {{ $type }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="ft-label">Document Name *</label>
                                <input type="text" name="document_name" class="ft-field" required
                                    value="{{ old('document_name', $isEdit ? $editDocument->document_name : '') }}">
                            </div>
                            <div>
                                <label class="ft-label">License / Permit Number</label>
                                <input type="text" name="document_number" class="ft-field"
                                    value="{{ old('document_number', $isEdit ? $editDocument->document_number : '') }}">
                            </div>
                            <div>
                                <label class="ft-label">Issuing Agency</label>
                                <input type="text" name="issuing_agency" class="ft-field"
                                    value="{{ old('issuing_agency', $isEdit ? $editDocument->issuing_agency : '') }}">
                            </div>
                            <div>
                                <label class="ft-label">Date Issued</label>
                                <input type="date" name="date_issued" class="ft-field"
                                    value="{{ old('date_issued', $isEdit && $editDocument->date_issued ? $editDocument->date_issued->format('Y-m-d') : '') }}">
                            </div>
                            <div>
                                <label class="ft-label">Expiry Date</label>
                                <input type="date" name="expiry_date" class="ft-field"
                                    value="{{ old('expiry_date', $isEdit && $editDocument->expiry_date ? $editDocument->expiry_date->format('Y-m-d') : '') }}">
                            </div>
                            <div class="md:col-span-2">
                                <label class="ft-label">Upload Document (PDF / Image)</label>
                                <input type="file" name="document_file" class="ft-field"
                                    accept=".pdf,.jpg,.jpeg,.png">
                                <p class="text-xs text-gray-500 mt-1">
                                    Maximum file size: 10 MB.
                                    @if ($isEdit && $editDocument->original_filename)
                                        <br>Current file:
                                        <a class="text-blue-600 hover:underline"
                                            href="{{ route('company.documents.download', $editDocument->id) }}">
                                            {{ $editDocument->original_filename }}
                                        </a>
                                        (leave blank to keep current file)
                                    @endif
                                </p>
                            </div>

                            <div>
                                <label class="ft-label">Notify Before Expiry (Days)</label>
                                <input type="number" name="notification_days" class="ft-field"
                                    value="{{ old('notification_days', $isEdit ? $editDocument->notification_days : 30) }}"
                                    min="1" max="365" required>
                            </div>
                            <div>
                                <label class="ft-label">Remarks</label>
                                <input type="text" name="remarks" class="ft-field"
                                    value="{{ old('remarks', $isEdit ? $editDocument->remarks : '') }}">
                            </div>
                            <div class="md:col-span-2">
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="notify_expiry" value="1"
                                        @checked(old('notify_expiry', $isEdit ? $editDocument->notify_expiry : true))>
                                    Enable expiry notification
                                </label>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 mt-5">
                            <a href="{{ route('company.index') }}" class="ft-btn ft-btn-ghost">
                                Cancel
                            </a>
                            <button type="submit" class="ft-btn ft-btn-primary">
                                {{ $isEdit ? 'Update Document' : 'Save Document' }}
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Document List --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="border-b" style="border-color:var(--ft-border)">
                                <th class="py-3 px-3">Document</th>
                                <th class="py-3 px-3">Document No.</th>
                                <th class="py-3 px-3">Issuing Agency</th>
                                <th class="py-3 px-3">Date Issued</th>
                                <th class="py-3 px-3">Expiry Date</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3 text-right">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($documents as $document)
                                @php
                                    $status = $document->expiry_status;

                                    $statusClass = match ($status) {
                                        'Valid' => 'bg-green-100 text-green-700',
                                        'Expiring Soon' => 'bg-yellow-100 text-yellow-700',
                                        'Expired', 'Expires Today' => 'bg-red-100 text-red-700',
                                        default => 'bg-gray-100 text-gray-600',
                                    };
                                @endphp

                                <tr class="border-b" style="border-color:var(--ft-border)">

                                    <td class="py-3 px-3">
                                        <div class="font-semibold">
                                            {{ $document->document_name }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            {{ $document->document_type }}
                                        </div>
                                    </td>

                                    <td class="py-3 px-3">
                                        {{ $document->document_number ?? '-' }}
                                    </td>

                                    <td class="py-3 px-3">
                                        {{ $document->issuing_agency ?? '-' }}
                                    </td>

                                    <td class="py-3 px-3 whitespace-nowrap">
                                        {{ $document->date_issued?->format('M d, Y') ?? '-' }}
                                    </td>

                                    <td class="py-3 px-3 whitespace-nowrap">
                                        {{ $document->expiry_date?->format('M d, Y') ?? 'No Expiry' }}
                                    </td>

                                    <td class="py-3 px-3">
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $statusClass }}">
                                            {{ $status }}
                                        </span>
                                    </td>

                                    <td class="py-3 px-3">
                                        <div class="flex justify-end items-center gap-2">
                                            @if ($document->file_path)
                                                <a href="{{ route('company.documents.download', $document->id) }}"
                                                    class="text-blue-600 hover:text-blue-800" title="Download">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            @endif
                                            <button type="button" onclick="editDocument({{ $document->id }})"
                                                class="text-gray-600 hover:text-blue-600" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <form action="{{ route('company.documents.destroy', $document->id) }}"
                                                method="POST" onsubmit="return confirm('Delete this document?')">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="text-red-600 hover:text-red-800"
                                                    title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-10 text-gray-500">
                                        No business licenses or permits recorded.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    <script>
        function openDocumentForm() {
            const form = document.getElementById('documentForm');
            form.classList.remove('hidden');
            form.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        }

        function closeDocumentForm() {
            document.getElementById('documentForm').classList.add('hidden');
        }

        function editDocument(id) {
            // Reload the page with the edit_document query param so the
            // server can pre-populate the form (avoids needing AJAX).
            window.location.href = "{{ route('company.index') }}?edit_document=" + id;
        }

        // Auto-open form if we're in edit mode
        @if (isset($editDocument) && $editDocument)
            document.addEventListener('DOMContentLoaded', function() {
                document.getElementById('documentForm')
                    .scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
            });
        @endif
    </script>
@endsection
