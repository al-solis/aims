<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // A job order can now cover several assets.
        // maintenances.asset_id stays as the first asset so reports that read it keep working.
        Schema::create('maintenance_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('maintenance_id');
            $table->foreign('maintenance_id')->references('id')->on('maintenances')->cascadeOnDelete();
            $table->unsignedBigInteger('asset_id');
            $table->foreign('asset_id')->references('id')->on('assets');
            $table->text('problem')->nullable();          // nature of problem / defect
            $table->integer('previous_status')->nullable(); // asset status before the job order, restored when it ends
            $table->timestamps();

            $table->unique(['maintenance_id', 'asset_id']);
        });

        Schema::table('maintenances', function (Blueprint $table) {
            $table->string('requesting_unit_type', 20)->nullable(); // location | department | employee   
            $table->unsignedBigInteger('requesting_unit_id')->nullable();
            $table->date('date_requested')->nullable();
            $table->string('admin_remarks')->nullable(); // comma-separated keys, see Maintenance::ADMIN_REMARKS
            $table->date('date_received_admin')->nullable();
            $table->string('other_remarks', 100)->nullable();
        });

        // Existing maintenance records become one-asset job orders.
        foreach (DB::table('maintenances')->get() as $row) {
            DB::table('maintenance_items')->insert([
                'maintenance_id' => $row->id,
                'asset_id' => $row->asset_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('maintenances')->where('id', $row->id)->update([
                'date_requested' => $row->created_at ? substr((string) $row->created_at, 0, 10) : null,
            ]);
        }

        // Who signs "Checked by" and "Noted by" on the Job Order form.
        Schema::create('job_order_settings', function (Blueprint $table) {
            $table->id();
            $table->string('checked_by_name')->nullable();
            $table->string('checked_by_title')->nullable();
            $table->string('noted_by_name')->nullable();
            $table->string('noted_by_title')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->foreign('updated_by')->references('id')->on('users');
            $table->timestamps();
        });

        DB::table('job_order_settings')->insert([
            'checked_by_title' => 'I.T. Associate',
            'noted_by_title' => 'Admin Manager',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!DB::table('number_sequences')->whereRaw('LOWER(form_code) = ?', ['job_order'])->exists()) {
            DB::table('number_sequences')->insert([
                'form_name' => 'Job Order',
                'prefix' => 'PALU-FO-15-REV000', // form reference printed at the top right
                'format_mask' => 'JO-yyyy-XXXXX',
                'current_number' => 0,
                'padding' => 5,
                'form_code' => 'JOB_ORDER',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('number_sequences')->where('form_code', 'JOB_ORDER')->delete();
        Schema::dropIfExists('job_order_settings');

        Schema::table('maintenances', function (Blueprint $table) {
            $table->dropColumn(['requesting_unit_type', 'requesting_unit_id', 'date_requested', 'admin_remarks', 'other_remarks', 'date_received_admin']);
        });

        Schema::dropIfExists('maintenance_items');
    }
};
