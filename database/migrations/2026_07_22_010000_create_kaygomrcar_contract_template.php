<?php

use Database\Seeders\KaygomrcarContractTemplateSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        (new KaygomrcarContractTemplateSeeder)->run();
    }

    public function down(): void
    {
        DB::table('document_templates')
            ->where('name', KaygomrcarContractTemplateSeeder::TEMPLATE_NAME)
            ->where('type', 'contract')
            ->delete();

        DB::table('document_templates')
            ->where('name', 'Contrat Professionnel')
            ->where('type', 'contract')
            ->update(['is_default' => true]);
    }
};
