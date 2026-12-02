<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_records', function (Blueprint $table): void {
            $table->string('catalog_key', 60)->nullable();
            $table->unique(['company_id', 'catalog_key']);
        });
        Schema::table('companies', fn (Blueprint $table) => $table->string('geography_version', 40)->nullable());
    }

    public function down(): void
    {
        Schema::table('master_records', function (Blueprint $table): void {
            $table->dropUnique(['company_id', 'catalog_key']);
            $table->dropColumn('catalog_key');
        });
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn('geography_version'));
    }
};
