<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('awol_orders', function (Blueprint $table) {
            $table->id();
            $table->string('control_number')->unique();
            $table->unsignedBigInteger('employee_id');
            $table->foreign('employee_id')->references('id')->on('employees');
            $table->unsignedBigInteger('from_location_id')->nullable();
            $table->foreign('from_location_id')->references('id')->on('locations');
            $table->unsignedBigInteger('to_location_id')->nullable();
            $table->foreign('to_location_id')->references('id')->on('locations');
            $table->date('effectivity_date');
            $table->text('remarks')->nullable();
            $table->smallInteger('status')->default(1); //1 = Active 2 = Void
            $table->boolean('push_update')->default(1); // 0 = No, 1 = Yes

            $table->unsignedBigInteger('received_by')->nullable();
            $table->foreign('received_by')->references('id')->on('employees');
            $table->unsignedBigInteger('prepared_by')->nullable();
            $table->foreign('prepared_by')->references('id')->on('employees');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->foreign('approved_by')->references('id')->on('employees');

            $table->unsignedBigInteger('created_by');
            $table->foreign('created_by')->references('id')->on('users');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->foreign('updated_by')->references('id')->on('users');
            $table->timestamps();
        });

        DB::table('number_sequences')->insert([
            'form_name' => 'AWOL Order',
            'prefix' => 'POPU-FO-14-REV000',
            'format_mask' => 'AWOL-XXXXXX',
            'current_number' => 0,
            'padding' => 6,
            'form_code' => 'AWOL_ORDER',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('number_sequences')->where('form_code', 'AWOL_ORDER')->delete();
        Schema::dropIfExists('awol_orders');
    }
};
