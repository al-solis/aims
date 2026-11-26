<?php

namespace App\Http\Controllers;

use App\Models\NumberSequence;
use Illuminate\Http\Request;

class NumberSequenceController extends Controller
{
    public function index()
    {
        $sequences = NumberSequence::orderBy('form_name')->get();

        // Default seeds based on your image if table is empty
        if ($sequences->isEmpty()) {
            $defaults = [
                ['form_name' => 'DDO (Duty Detail Order)', 'format_mask' => 'MONTH yyyy-XXX', 'padding' => 3, 'form_code' => 'DDO'],
                ['form_name' => 'Assignment Order', 'format_mask' => 'AO-mm-yyyy-XXX', 'padding' => 3, 'form_code' => 'ASSIGNMENT_ORDER'],
                ['form_name' => 'Supplies Issuance Form', 'format_mask' => 'PSAI-yyyymm-XXX', 'padding' => 3, 'form_code' => 'SUPPLIES_ISSUANCE'],
                ['form_name' => 'Relieved Order', 'format_mask' => 'RO-XXX', 'padding' => 3, 'form_code' => 'RELIEVED_ORDER'],
                ['form_name' => 'Inventory', 'format_mask' => 'INV-XXXXX', 'padding' => 5, 'form_code' => 'INV'],
                ['form_name' => 'Leave Form', 'format_mask' => 'LV-YYYY-XXXX', 'current_number' => 1, 'padding' => 4, 'form_code' => 'LEAVE_FORM'],
            ];
            foreach ($defaults as $default) {
                NumberSequence::create($default);
            }
            $sequences = NumberSequence::orderBy('form_name')->get();
        }

        return view('setup.numseq.index', compact('sequences'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'prefix' => 'nullable|string|max:50',
            'format_mask' => 'required|string|max:50',
            'current_number' => 'required|integer|min:0',
        ]);

        $sequence = NumberSequence::findOrFail($id);

        // Auto-detect padding based on the mask (e.g., XXX = 3, XXXXX = 5)
        $padding = 3;
        if (preg_match('/(X+|N+)/', $request->format_mask, $matches)) {
            $padding = strlen($matches[0]);
        }

        $sequence->update([
            'prefix' => $request->prefix,
            'format_mask' => $request->format_mask,
            'current_number' => $request->current_number,
            'padding' => $padding,
        ]);

        return back()->with('success', 'Number sequence updated successfully.');
    }

}