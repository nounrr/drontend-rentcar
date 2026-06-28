<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->unsignedInteger('oil_change_interval_km')->default(10000)->after('current_mileage');
            $table->unsignedInteger('last_oil_change_km')->nullable()->after('oil_change_interval_km');
            $table->date('last_oil_change_at')->nullable()->after('last_oil_change_km');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['oil_change_interval_km', 'last_oil_change_km', 'last_oil_change_at']);
        });
    }
};
