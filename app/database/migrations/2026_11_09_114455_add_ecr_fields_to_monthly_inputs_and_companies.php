<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthly_inputs', function (Blueprint $table) {
            $table->decimal('ecr_gross_wages', 12, 2)->nullable();
            $table->decimal('ecr_refund_advances', 12, 2)->nullable();
        });
        Schema::table('companies', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('monthly_inputs', function (Blueprint $table) {
            $table->dropColumn(['ecr_gross_wages', 'ecr_refund_advances']);
        });
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('is_demo');
        });
    }
};
