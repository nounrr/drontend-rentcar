<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->boolean('is_subcontracted')->default(false)->after('status');
            $table->date('subcontract_start_date')->nullable()->after('is_subcontracted');
            $table->date('subcontract_end_date')->nullable()->after('subcontract_start_date');
            $table->decimal('subcontract_daily_cost', 10, 2)->nullable()->after('subcontract_end_date');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn([
                'is_subcontracted',
                'subcontract_start_date',
                'subcontract_end_date',
                'subcontract_daily_cost',
            ]);
        });
    }
};
