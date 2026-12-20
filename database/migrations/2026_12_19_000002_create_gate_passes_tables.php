<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gate_passes', function (Blueprint $table) {
            $table->id();
            $table->string('gatepass_number')->unique();
            $table->date('date_requested');
            $table->unsignedBigInteger('location_id'); // requesting unit
            $table->foreign('location_id')->references('id')->on('locations');
            $table->unsignedBigInteger('requested_by'); // the bearer
            $table->foreign('requested_by')->references('id')->on('employees');
            $table->string('destination');
            $table->text('purpose');
            $table->date('valid_from');
            $table->date('valid_to');
            $table->time('time_out')->nullable();
            $table->time('time_in')->nullable();
            $table->unsignedTinyInteger('status')->default(1); // 1 = Active, 2 = Void

            $table->unsignedBigInteger('created_by');
            $table->foreign('created_by')->references('id')->on('users');
            $table->unsignedBigInteger('voided_by')->nullable();
            $table->foreign('voided_by')->references('id')->on('users');
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 250)->nullable();
            $table->timestamps();

            $table->index('status');
        });

        // Item details are copied here so a reprint always matches what was approved.
        Schema::create('gate_pass_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('gate_pass_id');
            $table->foreign('gate_pass_id')->references('id')->on('gate_passes')->cascadeOnDelete();
            $table->string('item_type', 10); // asset | supply
            $table->unsignedBigInteger('asset_id')->nullable();
            $table->foreign('asset_id')->references('id')->on('assets');
            $table->unsignedBigInteger('supply_id')->nullable();
            $table->foreign('supply_id')->references('id')->on('supplies');
            $table->decimal('qty', 12, 2)->default(1);
            $table->string('unit', 30)->nullable();
            $table->string('classification')->nullable();
            $table->string('item_code')->nullable();
            $table->text('description')->nullable();
            $table->string('serial')->nullable();
            $table->timestamps();
        });

        Schema::create('gate_pass_settings', function (Blueprint $table) {
            $table->id();
            $table->string('endorsed_by_name')->nullable();
            $table->string('endorsed_by_title')->nullable();
            $table->string('noted_by_name')->nullable();
            $table->string('noted_by_title')->nullable();
            $table->string('approved_by_name')->nullable();
            $table->string('approved_by_title')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->foreign('updated_by')->references('id')->on('users');
            $table->timestamps();
        });

        DB::table('gate_pass_settings')->insert([
            'endorsed_by_name' => 'MARK JAY B. LOGAN',
            'endorsed_by_title' => 'Admin Manager',
            'noted_by_name' => '',
            'noted_by_title' => 'Department Manager',
            'approved_by_name' => 'ROWIE U. GUTIERREZ',
            'approved_by_title' => 'VP / Comptrollership',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!DB::table('number_sequences')->whereRaw('LOWER(form_code) = ?', ['gatepass'])->exists()) {
            DB::table('number_sequences')->insert([
                'form_name' => 'Property Gate Pass',
                'prefix' => 'PALU-FO-14-REV001',
                'format_mask' => 'GP-yyyy-XXXXX',
                'current_number' => 0,
                'padding' => 5,
                'form_code' => 'GATEPASS',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_pass_items');
        Schema::dropIfExists('gate_passes');
        Schema::dropIfExists('gate_pass_settings');
        DB::table('number_sequences')->where('form_code', 'GATEPASS')->delete();
    }
};
