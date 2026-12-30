<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\suppliescategory as SuppliesCategory;
use App\Models\supplies as Supplies;

class SuppliesCategoryController extends Controller
{
    private const SET_SUPCAT = 'SET-08';

    private function authorizeSupCatSetup(string $action): void
    {
        abort_unless(
            Auth::user()->hasAccess(self::SET_SUPCAT, $action),
            403,
            'You do not have permission in Supplies Category Management to perform this action.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeSupCatSetup('read');
        $canCreate = Auth::user()->hasAccess(self::SET_SUPCAT, 'create');
        $canUpdate = Auth::user()->hasAccess(self::SET_SUPCAT, 'update');
        $canDelete = Auth::user()->hasAccess(self::SET_SUPCAT, 'delete');

        $search = $request->input('search');
        $status = $request->input('status');
        $totalCategories = SuppliesCategory::count();
        $activeCategories = SuppliesCategory::where('is_active', 1)->count();
        $inactiveCategories = SuppliesCategory::where('is_active', 0)->count();

        $query = SuppliesCategory::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%");
                $q->orWhereLike('description', "%{$search}%");
                $q->orWhereLike('supplies_code', "%{$search}%");
            });
        }

        if ($status !== null) {
            $query = $query->where('is_active', $status);
        }

        $categories = $query->withCount('supplies')
            ->orderBy('updated_at', 'desc')
            ->paginate(config('app.paginate'));

        return view('setup.supplies-category.index', compact(
            'categories',
            'totalCategories',
            'activeCategories',
            'inactiveCategories',
            'canCreate',
            'canUpdate',
            'canDelete'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeSupCatSetup('create');

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) {
                    $exists = SuppliesCategory::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->exists();

                    if ($exists) {
                        $fail('The supplies category name has already been taken.');
                    }
                }
            ],
            'description' => 'nullable|string|max:150',
            'supplies_code' => [
                'nullable',
                'string',
                'max:15',
                function ($attribute, $value, $fail) {
                    $exists = SuppliesCategory::whereRaw(
                        'LOWER(supplies_code) = LOWER(?)',
                        [trim($value)]
                    )->exists();

                    if ($exists) {
                        $fail('The supplies category code has already been taken.');
                    }
                }
            ],
        ]);

        SuppliesCategory::create([
            'name' => $request->name,
            'description' => $request->description,
            'supplies_code' => $request->supplies_code,
            'is_active' => $request->status,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('supplies-category.index')->with('success', 'Category created successfully.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeSupCatSetup('update');

        $category = SuppliesCategory::findOrFail($id);

        //system category
        if (
            in_array(
                strtolower(trim($category->supplies_code)),
                ['ammo'],
                true
            )
        ) {
            return back()->withErrors([
                'error' => 'This is a system-managed supplies category and cannot be modified.'
            ]);
        }
        // A category that is already referenced by any supplies record
        // must not have its supplies_code changed.
        $isCodeLocked = Supplies::where('category_id', $category->id)->exists();

        $request->validate([
            'edit_name' => [
                'required',
                'string',
                'max:60',
                function ($attribute, $value, $fail) use ($id) {
                    $exists = SuppliesCategory::whereRaw(
                        'LOWER(name) = LOWER(?)',
                        [trim($value)]
                    )->where('id', '!=', $id)->exists();

                    if ($exists) {
                        $fail('The supplies category name has already been taken.');
                    }
                }
            ],
            'edit_description' => 'nullable|string|max:150',
            'edit_supplies_code' => [
                'required',
                'string',
                'max:10',
                Rule::unique('supplies_categories', 'supplies_code')->ignore($id),
                function ($attribute, $value, $fail) use ($category, $isCodeLocked) {
                    if ($isCodeLocked && $value !== $category->supplies_code) {
                        $fail('The supplies code cannot be changed because it is currently being used in supplies.');
                    }
                },
            ],
            'edit_status' => [
                'required',
                function ($attribute, $value, $fail) use ($isCodeLocked, $category) {
                    if ($isCodeLocked && (int) $value === 0 && (int) $category->is_active === 1) {
                        $fail('This supplies category cannot be deactivated because it is currently being used in supplies.');
                    }
                },
            ],
        ]);

        $category->update([
            'name' => $request->edit_name,
            'description' => $request->edit_description,
            'supplies_code' => $request->edit_supplies_code,
            'is_active' => $request->edit_status,
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('supplies-category.index')->with('success', 'Category updated successfully.');
    }
}