<?php

namespace App\Http\Controllers;

use App\Models\job_order_setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JobOrderSettingController extends Controller
{
    private const CODE = 'MM-01';

    private function authorizeSetup(string $action): void
    {
        abort_unless(Auth::user()->hasAccess(self::CODE, $action), 403, 'You do not have permission in Job Order Settings.');
    }

    public function index()
    {
        $this->authorizeSetup('read');

        $setting = job_order_setting::current();
        $canUpdate = Auth::user()->hasAccess(self::CODE, 'update');

        return view('maintenance.job-order.index', compact('setting', 'canUpdate'));
    }

    public function update(Request $request)
    {
        $this->authorizeSetup('update');

        $data = $request->validate([
            'checked_by_name' => 'nullable|string|max:120',
            'checked_by_title' => 'required|string|max:120',
            'noted_by_name' => 'nullable|string|max:120',
            'noted_by_title' => 'required|string|max:120',
        ]);

        $setting = job_order_setting::first() ?? new job_order_setting();
        $setting->fill($data + ['updated_by' => Auth::id()])->save();

        return back()->with('success', 'Job order signatories saved.');
    }
}
