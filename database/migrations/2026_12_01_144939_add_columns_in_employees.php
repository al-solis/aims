<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\employee;
use App\Models\employee_status;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            //adding new columns for employee status and position, rehirable, social media links, and other details
            $table->unsignedBigInteger('position_id')->nullable()->after('id');
            $table->foreign('position_id')->references('id')->on('positions');
            $table->unsignedBigInteger('status_id')->nullable();
            $table->foreign('status_id')->references('id')->on('employee_statuses');
            $table->string('egovph_id')->nullable();
            $table->string('linked_in')->nullable();
            $table->string('facebook')->nullable();
            $table->string('twitter')->nullable();
            $table->string('instagram')->nullable();
            $table->boolean('rehirable')->default(true);
        });

        DB::table('employees')->update([
            'status_id' => DB::raw("
        CASE status
            WHEN 0 THEN 12
            WHEN 1 THEN 1
            WHEN 2 THEN 2
            WHEN 3 THEN 3
            WHEN 4 THEN 4
            WHEN 5 THEN 5
            WHEN 6 THEN 6
            WHEN 7 THEN 7
            WHEN 8 THEN 8
            WHEN 9 THEN 9
            WHEN 10 THEN 10
            WHEN 11 THEN 11
        END
    ")
        ]);

        // Get distinct employee positions
        $employeePositions = DB::table('employees')
            ->whereNotNull('position')
            ->whereRaw("TRIM(position) <> ''")
            ->select('position')
            ->distinct()
            ->get();

        foreach ($employeePositions as $item) {

            $positionName = trim($item->position);
            $normalizedName = strtolower($positionName);

            // Check if position already exists
            $position = DB::table('positions')
                ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName])
                ->first();

            // Insert if not existing
            if (!$position) {
                $positionId = DB::table('positions')->insertGetId([
                    'name' => $positionName,
                    'description' => Str::ucfirst($positionName),
                    'type' => 1,
                    'is_active' => 1,
                    'created_by' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $positionId = $position->id;
            }

            // Update employee position_id
            DB::table('employees')
                ->whereRaw('LOWER(TRIM(position)) = ?', [$normalizedName])
                ->update([
                    'position_id' => $positionId,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['position_id']);
            $table->dropColumn('position_id');
            $table->dropForeign(['status_id']);
            $table->dropColumn('status_id');
            $table->dropColumn('egovph_id');
            $table->dropColumn('linked_in');
            $table->dropColumn('facebook');
            $table->dropColumn('twitter');
            $table->dropColumn('instagram');
            $table->dropColumn('rehirable');
        });
    }
};
