<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\NumberSequence;

return new class extends Migration {
    public function up(): void
    {
        // Only creates a row when the form_code doesn't exist yet, so existing sequences are untouched.
        $defaults = [
            ['form_code' => 'ASSIGNMENT_ORDER', 'form_name' => 'Assignment Order', 'prefix' => 'AO', 'format_mask' => 'AO-yyyy-XXXX'],
            ['form_code' => 'RELIEVED_ORDER', 'form_name' => 'Relieved Order', 'prefix' => 'RO', 'format_mask' => 'RO-yyyy-XXXX'],
            ['form_code' => 'LEAVE_FORM', 'form_name' => 'Leave Form', 'prefix' => 'LV', 'format_mask' => 'LV-yyyy-XXXX'],
        ];

        foreach ($defaults as $row) {
            NumberSequence::firstOrCreate(
                ['form_code' => $row['form_code']],
                $row + ['current_number' => 0, 'padding' => 4]
            );
        }
    }

    public function down(): void
    {
        //NumberSequence::whereIn('form_code', ['RELIEVED_ORDER'])->delete();
    }
};