<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\sub_module;
use App\Models\access_right;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->boolean('is_active')->default('true');
            $table->unsignedBigInteger('created_by');
            $table->foreign('created_by')->references('id')->on('users');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->foreign('updated_by')->references('id')->on('users');
            $table->timestamps();
        });

        DB::table('sub_modules')->insert([
            'module_id' => 9,
            'code' => 'SET-20',
            'name' => 'Department',
            'description' => 'Setup and manage employee departments',
            'group' => null,
            'icon' => 'bi bi-diagram-3',
            'img' => null,
            'src' => null,
            'sequence' => 5,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'department_id')) {
                $table->unsignedBigInteger('department_id')->nullable()->after('location_id');
                $table->foreign('department_id')->references('id')->on('departments');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $id = sub_module::where('code', 'SET-20');
        DB::table('access_rights')->where('sub_module_id', $id)->delete();

        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'department_id')) {
                $table->dropForeign(['department_id']);
                $table->dropColumn('department_id');
            }
        });

        Schema::dropIfExists('departments');
    }
};
