<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('company_information', function (Blueprint $table) {
            $table->id();

            // Enforce one company profile only
            $table->boolean('singleton_key')->default(true)->unique();

            $table->string('registered_name');
            $table->string('trade_name')->nullable();
            $table->string('business_type')->nullable();

            // Philippine business registration
            $table->string('tin', 20)->nullable();
            $table->string('registration_number')->nullable();
            $table->string('registration_type')->nullable();

            // Tax information
            $table->string('vat_classification')->nullable();
            $table->string('atc_code')->nullable();

            // Address
            $table->string('address_line')->nullable();
            $table->string('barangay')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('country')->default('Philippines');

            // Contact
            $table->string('telephone', 50)->nullable();
            $table->string('mobile', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();

            // Company representative
            $table->string('authorized_representative')->nullable();
            $table->string('representative_position')->nullable();

            // Company logo
            $table->string('logo_path')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('company_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_information_id')
                ->constrained('company_information')
                ->cascadeOnDelete();

            $table->string('document_type');
            $table->string('document_name');
            $table->string('document_number')->nullable();
            $table->string('issuing_agency')->nullable();

            $table->date('date_issued')->nullable();
            $table->date('expiry_date')->nullable();

            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime_type')->nullable();

            // Notification configuration
            $table->boolean('notify_expiry')->default(true);
            $table->unsignedSmallInteger('notification_days')
                ->default(30);

            $table->text('remarks')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['expiry_date', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_documents');
        Schema::dropIfExists('company_information');
    }
};
