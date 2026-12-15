<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {

        Schema::create('atd_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atd_masterlist_id');
            $table->unsignedSmallInteger('installment_no');
            $table->date('due_date');
            $table->decimal('amount', 12, 2);

            // pending | deducted | cancelled
            $table->string('status', 20)->default('pending');
            $table->dateTime('deducted_at')->nullable();
            $table->unsignedBigInteger('deducted_by')->nullable();
            $table->string('payroll_ref', 100)->nullable();
            $table->timestamps();

            $table->unique(['atd_masterlist_id', 'installment_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atd_schedules');
    }
};
