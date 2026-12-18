<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\sub_module;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('approval_steps', function (Blueprint $table) {
            $table->id();
            $table->string('module', 50);
            $table->unsignedInteger('order');
            $table->string('approver_type', 20); // user | role | location | department
            $table->unsignedBigInteger('approver_id');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['module', 'order']);
        });

        // Carry over the existing routings
        foreach (['clearance' => 'clearance_routings', 'budget' => 'budget_routings'] as $module => $old) {
            foreach (DB::table($old)->orderBy('order')->orderBy('id')->get() as $i => $row) {
                DB::table('approval_steps')->insert([
                    'module' => $module,
                    'order' => $i + 1,
                    'approver_type' => 'location',
                    'approver_id' => $row->location_id,
                    'created_by' => $row->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        foreach (['clearance_headers', 'budget_headers'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('current_approver_type', 20)->nullable();
            });
            // Requests already in progress are waiting on a location
            DB::table($name)->where('status', 1)->where('current_approver', '>', 0)
                ->update(['current_approver_type' => 'location']);
        }

        // An approver may have no employee record, so no location
        foreach (['clearance_approvals', 'budget_approvals'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedBigInteger('location_id')->nullable()->change();
            });
        }

        //Add Approval Menu
        DB::table('sub_modules')->insert([
            'module_id' => 9,
            'code' => 'SET-21',
            'name' => 'Approval Workflow',
            'description' => 'Setup and manage various approval workflow',
            'group' => null,
            'icon' => 'bi bi-check-circle',
            'img' => null,
            'src' => null,
            'sequence' => 16,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('sub_modules')
            ->whereIn('code', ['SET-12', 'SET-13'])
            ->update(['is_active' => 0]);
    }

    public function down(): void
    {

        $id = sub_module::where('code', 'SET-21')->value('id');
        DB::table('access_rights')->where('sub_module_id', $id)->delete();

        DB::table('sub_modules')
            ->whereIn('code', ['SET-12', 'SET-13'])
            ->update(['is_active' => 1]);

        DB::table('sub_modules')->where('id', $id)->delete();

        foreach (['clearance_headers', 'budget_headers'] as $name) {
            Schema::table($name, fn(Blueprint $table) => $table->dropColumn('current_approver_type'));
        }
        Schema::dropIfExists('approval_steps');
    }
};
