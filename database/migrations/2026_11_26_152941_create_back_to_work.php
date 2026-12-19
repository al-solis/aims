<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\NumberSequence;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('back_to_works', function (Blueprint $table) {
            $table->id();
            $table->string('control_number')->unique();
            $table->unsignedBigInteger('employee_id');
            $table->foreign('employee_id')->references('id')->on('employees');
            $table->unsignedBigInteger('from_location_id')->nullable();
            $table->foreign('from_location_id')->references('id')->on('locations');
            $table->unsignedBigInteger('to_location_id')->nullable();
            $table->foreign('to_location_id')->references('id')->on('locations');
            $table->unsignedBigInteger('old_position_id')->nullable();
            $table->foreign('old_position_id')->references('id')->on('positions');
            $table->unsignedBigInteger('position_id')->nullable();
            $table->foreign('position_id')->references('id')->on('positions');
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
            'form_name' => 'Back to Work Order',
            'prefix' => 'POPU-FO-02-REV001',
            'format_mask' => 'RO-XXX',
            'current_number' => 0,
            'padding' => 3,
            'form_code' => 'BACK_TO_WORK',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        NumberSequence::where('form_code', 'BACK_TO_WORK')->delete();
        Schema::dropIfExists('back_to_works');
    }
};
