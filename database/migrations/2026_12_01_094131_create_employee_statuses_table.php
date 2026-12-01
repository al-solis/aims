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
        Schema::create('employee_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by');
            $table->foreign('created_by')->references('id')->on('users');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->foreign('updated_by')->references('id')->on('users');
            $table->timestamps();
        });

        $defaults = [
            ['name' => 'Active', 'description' => 'Employee is currently active', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'On Leave', 'description' => 'Employee is currently on leave', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Resigned', 'description' => 'Employee has resigned', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Retired', 'description' => 'Employee has retired', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Terminated', 'description' => 'Employee has been terminated', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'AWOL', 'description' => 'Employee has gone AWOL', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Deceased', 'description' => 'Employee has passed away', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Dropped', 'description' => 'Employee has dropped out', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Labor', 'description' => 'Employee is a laborer', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Floating', 'description' => 'Employee is floating', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Rehired', 'description' => 'Employee has been rehired', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Inactive', 'description' => 'Employee is inactive', 'is_active' => true, 'created_by' => 1, 'updated_by' => null, 'created_at' => now(), 'updated_at' => now()],
        ];

        DB::table('employee_statuses')->insert($defaults);

        DB::table('sub_modules')->insert([
            'module_id' => '9',
            'code' => 'SET-19',
            'name' => 'Employee Status',
            'description' => 'Setup and manage employee statuses',
            'group' => null,
            'icon' => 'bi bi-person-check',
            'img' => null,
            'src' => null,
            'sequence' => '19',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $id = DB::table('sub_modules')->where('code', 'SET-19')->value('id');
        DB::table('access_rights')->where('sub_module_id', $id)->delete();
        DB::table('sub_modules')->where('id', $id)->delete();
        Schema::dropIfExists('employee_statuses');
    }
};
