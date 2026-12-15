<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('atd_masterlists', function (Blueprint $table) {
            $table->id();
            $table->string('atd_code');
            // No cascade on these FKs: SQL Server rejects multiple cascade paths,
            // and deductions should never vanish silently with an employee.
            $table->foreignId('employee_id')->constrained('employees');

            // training | lost_asset
            $table->string('source_type', 20);

            // "other" chargeables (paraphernalia, supplies, uniform, ...)
            $table->string('charge_category', 20)->nullable();   // paraphernalia | supplies | uniform | other
            $table->decimal('quantity', 10, 2)->nullable();
            $table->decimal('unit_cost', 12, 2)->nullable();

            $table->foreignId('employee_credential_id')->nullable()->constrained('employee_credentials');
            $table->unsignedBigInteger('asset_id')->nullable()->index();

            $table->string('description', 255);
            $table->date('reference_date')->nullable();        // training date / date lost

            // Lost asset: acquisition_cost is the default amount; amount is what is actually deducted.
            $table->decimal('acquisition_cost', 12, 2)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('adjustment_reason', 1000)->nullable();
            $table->string('reference_document_path', 500)->nullable();
            $table->string('reference_document_name', 255)->nullable();

            $table->decimal('additional_fee', 12, 2)->default(0);
            $table->string('additional_fee_remarks', 255)->nullable();
            $table->decimal('total_receivable', 12, 2)->default(0);   // amount + additional_fee

            // Settlement plan
            $table->string('deduction_frequency', 10)->nullable();    // once | twice (per month)
            $table->unsignedSmallInteger('duration_months')->nullable();
            $table->date('start_month')->nullable();                  // first month of deduction (day = 1)

            // Settlement tracking
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->dateTime('settled_at')->nullable();
            $table->string('settlement_remarks', 500)->nullable();    // set when settled outside payroll

            // pending | deducted | cancelled
            $table->string('status', 20)->default('pending');
            $table->dateTime('deducted_at')->nullable();

            // Cancelled charges (entered by mistake, waived, ...)
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancelled_remarks', 500)->nullable();

            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'source_type', 'status']);
        });

        DB::table('number_sequences')->insert(
            [
                'form_name' => 'Authority to Deduct',
                'prefix' => '',
                'format_mask' => 'ATD-XXXXXX',
                'padding' => 6,
                'form_code' => 'AUTHORITY_TO_DEDUCT',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('number_sequences')->where('form_code', 'authority_to_deduct')->delete();
        Schema::dropIfExists('atd_masterlists');
    }
};
