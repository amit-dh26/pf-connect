<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->string('code', 20);
            $table->string('name', 80);
            $table->foreignId('state_id')->nullable()->constrained('master_records')->restrictOnDelete();
            $table->string('address', 1000)->nullable();
            $table->string('postal_code', 12)->nullable();
            $table->string('ifsc', 11)->nullable();
            $table->string('branch', 80)->nullable();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->decimal('minimum_wage', 12, 2)->nullable();
            $table->decimal('maximum_wage', 12, 2)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'type', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_records');
    }
};
