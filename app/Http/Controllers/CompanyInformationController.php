<?php

namespace App\Http\Controllers;

use App\Models\CompanyInformation;
use App\Models\CompanyDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class CompanyInformationController extends Controller
{
    private const SET_COMPANY = 'SET-16';

    private function authorizeCompanySetup(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::SET_COMPANY, $action),
            403,
            'You do not have permission in Company Information Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeCompanySetup('read');
        $canCreate = Auth::user()->hasAccess(self::SET_COMPANY, 'create');
        $canUpdate = Auth::user()->hasAccess(self::SET_COMPANY, 'update');
        $canDelete = Auth::user()->hasAccess(self::SET_COMPANY, 'delete');

        $company = CompanyInformation::current();

        $documents = $company->documents()
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date')
            ->get();

        $summary = [
            'total' => $documents->count(),
            'valid' => $documents->filter(
                fn($d) => $d->expiry_status === 'Valid'
            )->count(),
            'expiring' => $documents->filter(
                fn($d) => $d->expiry_status === 'Expiring Soon'
            )->count(),
            'expired' => $documents->filter(
                fn($d) => $d->expiry_status === 'Expired'
                    || $d->expiry_status === 'Expires Today'
            )->count(),
        ];

        // Load the document being edited (if any)
        $editDocument = null;
        if ($request->filled('edit_document')) {
            $editDocument = $company->documents()
                ->find($request->integer('edit_document'));
        }

        return view('setup.company.company', compact(
            'company',
            'documents',
            'summary',
            'editDocument',
            'canCreate',
            'canUpdate',
            'canDelete',
        ));
    }

    public function update(Request $request)
    {
        $this->authorizeCompanySetup('update');

        $company = CompanyInformation::current();

        $data = $request->validate([
            'registered_name' => 'required|string|max:255',
            'trade_name' => 'nullable|string|max:255',
            'business_type' => 'nullable|string|max:100',
            'tin' => 'nullable|string|max:20',
            'registration_number' => 'nullable|string|max:100',
            'registration_type' => 'nullable|string|max:100',
            'vat_classification' => 'nullable|string|max:100',
            'atc_code' => 'nullable|string|max:50',

            'address_line' => 'nullable|string|max:255',
            'barangay' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:10',
            'country' => 'required|string|max:100',
            'telephone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^(\+63|0)[0-9\s\-()]{8,15}$|^\(0\d{1,2}\)[\s\-]?\d{3,4}[\s\-]?\d{4}$/',
            ],
            'mobile' => ['nullable', 'regex:/^09\d{9}$/'],
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',

            'authorized_representative' => 'nullable|string|max:255',
            'representative_position' => 'nullable|string|max:100',

            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }

            $data['logo_path'] = $request->file('logo')
                ->store('company/logo', 'public');
        }

        unset($data['logo']);

        $company->update($data);

        return back()->with(
            'success',
            'Company information successfully updated.'
        );
    }

    public function storeDocument(Request $request)
    {
        $this->authorizeCompanySetup('create');

        $company = CompanyInformation::current();

        $data = $request->validate([
            'document_type' => 'required|string|max:100',
            'document_name' => 'required|string|max:255',
            'document_number' => 'nullable|string|max:100',
            'issuing_agency' => 'nullable|string|max:255',
            'date_issued' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:date_issued',
            'document_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'notify_expiry' => 'nullable|boolean',
            'notification_days' => 'required|integer|min:1|max:365',
            'remarks' => 'nullable|string|max:2000',
        ]);

        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');

            $data['file_path'] = $file->store(
                'company/documents',
                'private'
            );

            $data['original_filename'] = $file->getClientOriginalName();
            $data['mime_type'] = $file->getMimeType();
        }

        unset($data['document_file']);

        $data['company_information_id'] = $company->id;
        $data['notify_expiry'] = $request->boolean('notify_expiry');
        $data['is_active'] = true;

        $company->documents()->create($data);

        return back()->with(
            'success',
            'Business document successfully added.'
        );
    }

    public function updateDocument(Request $request, $id)
    {
        $this->authorizeCompanySetup('update');

        $company = CompanyInformation::current();

        $document = $company->documents()->findOrFail($id);

        $data = $request->validate([
            'document_type' => 'required|string|max:100',
            'document_name' => 'required|string|max:255',
            'document_number' => 'nullable|string|max:100',
            'issuing_agency' => 'nullable|string|max:255',
            'date_issued' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:date_issued',
            'document_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'notify_expiry' => 'nullable|boolean',
            'notification_days' => 'required|integer|min:1|max:365',
            'remarks' => 'nullable|string|max:2000',
        ]);

        if ($request->hasFile('document_file')) {
            if ($document->file_path) {
                Storage::disk('private')->delete($document->file_path);
            }

            $file = $request->file('document_file');

            $data['file_path'] = $file->store(
                'company/documents',
                'private'
            );

            $data['original_filename'] = $file->getClientOriginalName();
            $data['mime_type'] = $file->getMimeType();
        }

        unset($data['document_file']);

        $data['notify_expiry'] = $request->boolean('notify_expiry');

        $document->update($data);

        return back()->with(
            'success',
            'Business document successfully updated.'
        );
    }

    public function destroyDocument($id)
    {
        $this->authorizeCompanySetup('delete');

        $company = CompanyInformation::current();

        $document = $company->documents()->findOrFail($id);

        if ($document->file_path) {
            Storage::disk('private')->delete($document->file_path);
        }

        $document->delete();

        return back()->with(
            'success',
            'Business document successfully deleted.'
        );
    }

    public function downloadDocument($id)
    {
        $this->authorizeCompanySetup('read');

        $company = CompanyInformation::current();

        $document = $company->documents()->findOrFail($id);

        abort_unless($document->file_path &&
            Storage::disk('private')->exists($document->file_path), 404);

        return Storage::disk('private')->download(
            $document->file_path,
            $document->original_filename
        );
    }
}
