<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'policy_name')) {
                $table->string('policy_name')->nullable();
                $table->string('policy_no')->nullable();
                $table->decimal('policy_coverage', 15, 2)->default(0);
                $table->date('policy_start')->nullable();
                $table->date('policy_end')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'policy_name')) {
                $table->dropColumn([
                    'policy_name',
                    'policy_no',
                    'policy_coverage',
                    'policy_start',
                    'policy_end'
                ]);
            }
        });
    }
};
