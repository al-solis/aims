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
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->nullable();
            $table->string('name', 60);
            $table->string('description')->nullable();
            $table->integer('type')->default(1); //1 = Internal, 2 = Guard
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by');
            $table->foreign('created_by')->references('id')->on('users');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->foreign('updated_by')->references('id')->on('users');
            $table->timestamps();
        });

        DB::table('sub_modules')->insert([
            'module_id' => '9',
            'code' => 'SET-18',
            'name' => 'Employee Position',
            'description' => 'Setup and manage employee positions',
            'group' => null,
            'icon' => 'bi bi-briefcase',
            'img' => null,
            'src' => null,
            'sequence' => '18',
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
        $id = sub_module::where('code', 'SET-18')->value('id');

        access_right::where('sub_module_id', $id)->delete();
        sub_module::where('id', $id)->delete();

        Schema::dropIfExists('positions');
    }
};
