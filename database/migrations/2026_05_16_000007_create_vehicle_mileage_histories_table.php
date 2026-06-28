<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_mileage_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained('reservations')->nullOnDelete();
            $table->foreignId('oil_change_id')->nullable()->constrained('oil_changes')->nullOnDelete();
            $table->unsignedInteger('old_mileage_km');
            $table->unsignedInteger('new_mileage_km');
            $table->unsignedInteger('distance_km')->default(0);
            $table->string('source', 50)->default('manual');
            $table->text('notes')->nullable();
            $table->timestamp('recorded_at')->useCurrent();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['vehicle_id', 'recorded_at']);
            $table->index(['source', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_mileage_histories');
    }
};
