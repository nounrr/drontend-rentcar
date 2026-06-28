<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->unsignedInteger('start_mileage_km')->nullable()->after('return_location');
            $table->unsignedInteger('return_mileage_km')->nullable()->after('start_mileage_km');
            $table->unsignedInteger('driven_mileage_km')->nullable()->after('return_mileage_km');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['start_mileage_km', 'return_mileage_km', 'driven_mileage_km']);
        });
    }
};
