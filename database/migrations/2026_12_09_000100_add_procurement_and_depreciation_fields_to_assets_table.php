<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            // plain indexed column (no FK constraint) so it works with whatever id type suppliers.id uses
            $table->unsignedBigInteger('supplier_id')->nullable()->index()->after('category_id');
            $table->string('etr_no', 50)->nullable()->after('supplier_id');
            $table->date('placed_in_service_date')->nullable()->after('purchase_date');
            $table->unsignedSmallInteger('depreciation_start_months')->default(0)->after('placed_in_service_date');
            $table->unsignedSmallInteger('useful_life_months')->nullable()->after('depreciation_start_months');
            $table->decimal('salvage_value', 15, 2)->default(0)->after('useful_life_months');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn([
                'supplier_id',
                'etr_no',
                'placed_in_service_date',
                'depreciation_start_months',
                'useful_life_months',
                'salvage_value',
            ]);
        });
    }
};
