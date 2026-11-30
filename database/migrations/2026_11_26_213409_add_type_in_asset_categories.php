<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\category;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumns('categories', ['asset_type'])) {
            Schema::table('categories', function (Blueprint $table) {
                $table->integer('asset_type')->default(0)->after('is_active'); //0 = General, 1 = Firearms, 2 = Vehicle
            });
        }

        DB::table('categories')
            ->where('asset_code', 'FA')
            ->update(['asset_type' => 1]);

        DB::table('categories')
            ->where('asset_code', 'VH')
            ->update(['asset_type' => 2]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            if (Schema::hasColumn('categories', 'asset_type')) {
                $table->dropColumn('asset_type');
            }
        });
    }
};
