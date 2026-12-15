<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employee_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();

            // license | permit | training | certification
            $table->string('credential_type', 50);
            $table->string('name', 150);
            $table->string('reference_no', 100)->nullable();   // license / permit / certificate number
            $table->string('issuing_body', 150)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable();

            // Training only
            $table->date('training_date')->nullable();
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->decimal('training_amount', 12, 2)->nullable();
            $table->boolean('for_deduction')->default(true);   // push to ATD masterlist

            // Supporting document (kept apart from the ID uploads)
            $table->string('file_path', 500)->nullable();
            $table->string('file_name', 255)->nullable();

            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'credential_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_credentials');
    }
};
