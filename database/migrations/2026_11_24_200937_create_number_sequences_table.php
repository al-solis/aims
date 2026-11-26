<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('form_name')->unique(); // e.g., 'DDO', 'Assignment Order'
            $table->string('prefix')->nullable();  // e.g., 'PALU-FO-14-REV001' (Form Series)
            $table->string('format_mask');         // e.g., 'MONTH_YEAR-XXX', 'RO-XXX'
            $table->integer('current_number')->default(0);
            $table->integer('padding')->default(3); // 3 means 001, 4 means 0001
            $table->string('form_code', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
    }
};