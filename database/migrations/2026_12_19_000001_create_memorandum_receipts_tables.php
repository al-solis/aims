<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('memorandum_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('mr_number')->unique();
            $table->unsignedBigInteger('employee_id');
            $table->foreign('employee_id')->references('id')->on('employees');
            $table->date('issued_date');
            $table->text('remarks')->nullable();
            $table->unsignedTinyInteger('status')->default(1); // 1 = Active, 2 = Void

            $table->unsignedBigInteger('created_by');
            $table->foreign('created_by')->references('id')->on('users');
            $table->unsignedBigInteger('voided_by')->nullable();
            $table->foreign('voided_by')->references('id')->on('users');
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 250)->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });

        // The asset details are copied here so a reprint always matches what was signed.
        Schema::create('memorandum_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('memorandum_receipt_id');
            $table->foreign('memorandum_receipt_id')->references('id')->on('memorandum_receipts')->cascadeOnDelete();
            $table->unsignedBigInteger('asset_id');
            $table->foreign('asset_id')->references('id')->on('assets');
            $table->string('asset_code')->nullable();
            $table->string('name')->nullable();
            $table->string('category_name')->nullable();
            $table->text('description')->nullable();
            $table->string('serial')->nullable();
            $table->decimal('cost', 15, 2)->nullable();
            $table->timestamps();

            $table->index('asset_id');
        });

        if (!DB::table('number_sequences')->where('form_code', 'Memorandum Receipt')->exists()) {
            DB::table('number_sequences')->insert([
                'form_name' => 'Memorandum Receipt',
                'prefix' => 'PALU-FO-09-REV002',
                'format_mask' => 'MR-yyyy-XXXXX',
                'current_number' => 0,
                'padding' => 5,
                'form_code' => 'MEMORANDUM_RECEIPT',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('memorandum_receipt_items');
        Schema::dropIfExists('memorandum_receipts');
        DB::table('number_sequences')->where('form_code', 'MEMORANDUM_RECEIPT')->delete();
    }
};
