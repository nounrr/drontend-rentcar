<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number')->unique();
            $table->string('brand');
            $table->string('model');
            $table->unsignedSmallInteger('year');
            $table->foreignId('vehicle_category_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('color');
            $table->unsignedTinyInteger('seats');
            $table->string('fuel_type');
            $table->string('transmission');
            $table->unsignedInteger('current_mileage')->default(0);
            $table->decimal('daily_rental_price', 10, 2);
            $table->decimal('deposit_amount', 10, 2);
            $table->string('status')->default('available');
            $table->json('photos')->nullable();
            $table->string('chassis_number')->unique();
            $table->date('insurance_expires_at');
            $table->date('technical_inspection_expires_at');
            $table->date('tax_vignette_expires_at');
            $table->string('registration_card_document_path')->nullable();
            $table->string('insurance_document_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
