<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('phone', 20);
            $table->string('email')->unique();
            $table->text('address');
            $table->string('city');
            $table->string('nationality');
            $table->string('cin', 20)->nullable()->unique();
            $table->string('passport', 50)->nullable()->unique();
            $table->string('driving_license_number', 50)->unique();
            $table->date('driving_license_issued_at');
            $table->date('driving_license_expires_at');
            $table->string('driving_license_scan_path')->nullable();
            $table->string('identity_document_scan_path')->nullable();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
