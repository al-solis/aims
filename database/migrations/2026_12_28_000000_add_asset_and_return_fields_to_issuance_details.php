<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('issuance_details', function (Blueprint $table) {
            $table->foreignId('asset_id')->nullable()->constrained('assets');
            $table->decimal('unused_qty', 12, 2)->default(0);
            $table->decimal('return_qty', 12, 2)->default(0);
        });

        // Existing ammo lines on posted issuances start as fully unused
        $ammoSupplies = DB::table('supplies')
            ->join('supplies_categories', 'supplies_categories.id', '=', 'supplies.category_id')
            ->whereRaw('LOWER(supplies_categories.supplies_code) = ?', ['ammo'])
            ->select('supplies.id');

        DB::table('issuance_details')
            ->whereIn('supply_id', $ammoSupplies)
            ->whereIn('issuance_header_id', DB::table('issuance_headers')->where('status', 1)->select('id'))
            ->update(['unused_qty' => DB::raw('quantity')]);
    }

    public function down(): void
    {
        Schema::table('issuance_details', function (Blueprint $table) {
            $table->dropConstrainedForeignId('asset_id');
            $table->dropColumn(['unused_qty', 'return_qty']);
        });
    }
};
