<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use App\Models\supplier as Supplier;
use App\Models\asset;
use App\Models\supplies;

class SupplierController extends Controller
{
    private const SET_SUPPLIER = 'SET-10';

    private function authorizeSupplierSetup(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::SET_SUPPLIER, $action),
            403,
            'You do not have permission in Supplier Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeSupplierSetup('read');
        $canCreate = Auth::user()->hasAccess(self::SET_SUPPLIER, 'create');
        $canUpdate = Auth::user()->hasAccess(self::SET_SUPPLIER, 'update');
        $canDelete = Auth::user()->hasAccess(self::SET_SUPPLIER, 'delete');

        $search = $request->input('search');
        $status = $request->input('status');
        $totalSuppliers = Supplier::count();
        $activeSuppliers = Supplier::where('is_active', 1)->count();
        $inactiveSuppliers = Supplier::where('is_active', 0)->count();

        $query = Supplier::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%");
                $q->orWhereLike('address', "%{$search}%");
                $q->orWhereLike('contact_person', "%{$search}%");
                $q->orWhereLike('email', "%{$search}%");
                $q->orWhereLike('contact_number', "%{$search}%");
            });
        }

        if ($status !== null) {
            $query = $query->orderBy('name', 'asc')->where('is_active', $status);
        }

        $suppliers = $query
            ->orderBy('updated_at', 'desc')
            ->paginate(config('app.paginate'));

        return view('setup.supplier.index', compact(
            'suppliers',
            'totalSuppliers',
            'activeSuppliers',
            'inactiveSuppliers',
            'canCreate',
            'canUpdate',
            'canDelete'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeSupplierSetup('create');

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                function ($attribute, $value, $fail) {
                    $exists = Supplier::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->exists();

                    if ($exists) {
                        $fail('The supplier name has already been taken.');
                    }
                }
            ],
            'address' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:50',
            'edit_contact_number' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^(\+63|0)[0-9\s\-()]{8,15}$|^\(0\d{1,2}\)[\s\-]?\d{3,4}[\s\-]?\d{4}$/',
                Rule::unique('suppliers', 'contact_number')
            ],
            'contact_email' => ['nullable', 'email', 'max:35', Rule::unique('suppliers', 'email')],
        ]);

        Supplier::create([
            'name' => $request->name,
            'contact_person' => $request->contact_person,
            'contact_number' => $request->contact_number,
            'email' => $request->contact_email,
            'address' => $request->address,
            'is_active' => $request->status,
            'created_by' => Auth::id(),
            'created_at' => Carbon::now(),
        ]);

        return redirect()->route('supplier.index')->with('success', 'Supplier created successfully.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeSupplierSetup('update');

        $supplier = Supplier::findOrFail($id);

        $isCodeLocked = supplies::where('supplier_id', $supplier->id)
            ->where('status', 1)->exists()
            || asset::where('supplier_id', $supplier->id)->exists();

        $request->validate([
            'edit_name' => [
                'required',
                'string',
                'max:150',
                function ($attribute, $value, $fail) use ($id) {
                    $exists = Supplier::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->where('id', '!=', $id)->exists();

                    if ($exists) {
                        $fail('The supplier name has already been taken.');
                    }
                }
            ],
            'edit_contact_person' => 'nullable|string|max:50',
            'edit_contact_number' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^(\+63|0)[0-9\s\-()]{8,15}$|^\(0\d{1,2}\)[\s\-]?\d{3,4}[\s\-]?\d{4}$/',
                Rule::unique('suppliers', 'contact_number')->ignore($supplier->id),
            ],
            'edit_contact_email' => ['nullable', 'email', 'max:35', Rule::unique('suppliers', 'email')->ignore($supplier->id)],
            'edit_address' => 'nullable|string|max:255',
            'edit_status' => [
                'required',
                function ($attribute, $value, $fail) use ($isCodeLocked, $supplier) {
                    if ($isCodeLocked && (int) $value === 0 && (int) $supplier->is_active === 1) {
                        $fail('This supplier cannot be deactivated because it is currently being used in supplies or asset.');
                    }
                },
            ],
        ]);
        // dd($request->all());

        $supplier->update([
            'name' => $request->edit_name,
            'contact_person' => $request->edit_contact_person,
            'contact_number' => $request->edit_contact_number,
            'email' => $request->edit_contact_email,
            'address' => $request->edit_address,
            'is_active' => $request->edit_status,
            'updated_by' => Auth::id(),
            'updated_at' => Carbon::now(),
        ]);

        return redirect()->route('supplier.index')->with('success', 'Supplier updated successfully.');
    }
}
