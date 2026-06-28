<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('driving_license_back_scan_path')->nullable()->after('driving_license_scan_path');
            $table->string('identity_document_back_scan_path')->nullable()->after('identity_document_scan_path');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn([
                'driving_license_back_scan_path',
                'identity_document_back_scan_path',
            ]);
        });
    }
};
