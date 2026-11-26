<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\module;
use App\Models\sub_module;
use App\Models\access_right;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sub_modules', function (Blueprint $table) {
            //
        });
        $id = module::where('code', 'SET')->value('id');

        DB::table('sub_modules')->insert([
            'module_id' => $id,
            'code' => 'SET-16',
            'name' => 'Company Information',
            'description' => 'Manage company information and licenses',
            'group' => null,
            'icon' => 'bi bi-building',
            'img' => null,
            'src' => null,
            'sequence' => sub_module::where('module_id', $id)->count() + 1,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('sub_modules')->insert([
            'module_id' => $id,
            'code' => 'SET-17',
            'name' => 'Number Series',
            'description' => 'Manage forms series',
            'group' => null,
            'icon' => 'bi bi-hash',
            'img' => null,
            'src' => null,
            'sequence' => sub_module::where('module_id', $id)->count() + 1,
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
        Schema::table('sub_modules', function (Blueprint $table) {
            //
        });

        DB::transaction(function () {
            $ids = sub_module::whereIn('code', ['SET-16', 'SET-17'])
                ->pluck('id');

            access_right::whereIn('sub_module_id', $ids)->delete();

            sub_module::whereIn('id', $ids)->delete();
        });
    }
};
