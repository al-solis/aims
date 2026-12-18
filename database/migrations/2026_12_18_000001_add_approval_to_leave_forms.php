<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('leave_forms', function (Blueprint $table) {
            $table->unsignedInteger('approval_level')->default(0);
            $table->unsignedBigInteger('current_approver')->nullable();
            $table->string('current_approver_type', 20)->nullable();
            $table->unsignedTinyInteger('approval_status')->nullable(); // 1 approved, 2 rejected
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
        });

        Schema::create('leave_approvals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('leave_form_id')->index();
            $table->unsignedBigInteger('location_id')->nullable();
            $table->unsignedBigInteger('approver_id');
            $table->boolean('approved');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_approvals');
        Schema::table('leave_forms', function (Blueprint $table) {
            $table->dropColumn(['approval_level', 'current_approver', 'current_approver_type', 'approval_status', 'submitted_at', 'approved_at']);
        });
    }
};
