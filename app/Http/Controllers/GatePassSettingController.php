<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\gate_pass_setting;
use Illuminate\Support\Facades\Auth;

class GatePassSettingController extends Controller
{
    private const CODE = 'AM-01';

    private function authorizeSetup(string $action): void
    {
        abort_unless(Auth::user()->hasAccess(self::CODE, $action), 403, 'You do not have permission in Gate Pass Settings.');
    }

    public function index()
    {
        $this->authorizeSetup('read');

        $setting = gate_pass_setting::current();
        $canUpdate = Auth::user()->hasAccess(self::CODE, 'update');

        return view('asset.gatepass.settings.index', compact('setting', 'canUpdate'));
    }

    public function update(Request $request)
    {
        $this->authorizeSetup('update');

        $data = $request->validate([
            'endorsed_by_name' => 'nullable|string|max:120',
            'endorsed_by_title' => 'required|string|max:120',
            'noted_by_name' => 'nullable|string|max:120',
            'noted_by_title' => 'required|string|max:120',
            'approved_by_name' => 'nullable|string|max:120',
            'approved_by_title' => 'required|string|max:120',
        ]);

        $setting = gate_pass_setting::first() ?? new gate_pass_setting();
        $setting->fill($data + ['updated_by' => Auth::id()])->save();

        return back()->with('success', 'Gate pass signatories saved.');
    }
}
