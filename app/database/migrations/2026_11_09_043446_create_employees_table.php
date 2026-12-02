<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('code', 20);
            $table->string('name', 150);
            $table->string('designation', 80)->nullable();
            $table->string('uan', 12)->nullable();
            $table->date('joined_on');
            $table->date('left_on')->nullable();
            $table->decimal('basic_wage', 12, 2)->default(0);
            $table->boolean('pf_member')->default(true);
            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'name']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
