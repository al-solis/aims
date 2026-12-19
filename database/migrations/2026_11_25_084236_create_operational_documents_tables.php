<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\sub_module;
use App\Models\module;
use App\Models\access_right;

return new class extends Migration {
    public function up(): void
    {
        // Table for Assignment Orders
        Schema::create('assignment_orders', function (Blueprint $table) {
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

        // Table for Relieved Orders
        Schema::create('relieved_orders', function (Blueprint $table) {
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

        // Table for Leave Forms
        Schema::create('leave_forms', function (Blueprint $table) {
            $table->id();
            $table->string('control_number')->unique();
            $table->unsignedBigInteger('employee_id');
            $table->foreign('employee_id')->references('id')->on('employees');
            $table->unsignedBigInteger('location_id')->nullable();
            $table->foreign('location_id')->references('id')->on('locations');
            $table->string('leave_type'); // Sick, Vacation, Maternity, etc.
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason')->nullable();
            $table->string('status')->default('Pending'); // Pending, Approved, Rejected

            $table->unsignedBigInteger('requested_by')->nullable();
            $table->foreign('requested_by')->references('id')->on('employees');
            $table->unsignedBigInteger('recommended_by')->nullable();
            $table->foreign('recommended_by')->references('id')->on('employees');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->foreign('approved_by')->references('id')->on('employees');
            $table->unsignedBigInteger('created_by');

            $table->foreign('created_by')->references('id')->on('users');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->foreign('updated_by')->references('id')->on('users');
            $table->timestamps();
        });

        $id = module::where('code', 'REP')->value('id');

        DB::table('sub_modules')->insert([
            'module_id' => $id,
            'code' => 'REP-11',
            'name' => 'Operational Reports',
            'description' => 'Generate Assignment Orders, Leave Forms, and other operational documents.',
            'group' => null,
            'icon' => null,
            'img' => null,
            'src' => null,
            'sequence' => sub_module::where('module_id', $id)->count() + 1,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    public function down(): void
    {
        $id = sub_module::where('code', 'REP-11')->value('id');

        access_right::where('sub_module_id', $id)->delete();
        sub_module::where('id', $id)->delete();

        Schema::dropIfExists('assignment_orders');
        Schema::dropIfExists('relieved_orders');
        Schema::dropIfExists('leave_forms');
    }
};