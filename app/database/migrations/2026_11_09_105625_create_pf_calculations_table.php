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
        Schema::create('pf_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_input_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('rule_version', 80);
            $table->char('source_hash', 64);
            $table->json('source_snapshot');
            $table->json('review');
            $table->json('result');
            $table->index(['monthly_input_id', 'id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pf_calculations');
    }
};
