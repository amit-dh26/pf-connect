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
        Schema::create('monthly_inputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('month');
            $table->decimal('paid_days', 4, 2);
            $table->unsignedTinyInteger('ncp_days');
            $table->decimal('earned_basic', 12, 2);
            $table->decimal('earned_da', 12, 2)->default(0);
            $table->decimal('earned_other', 12, 2)->default(0);
            $table->string('remarks', 500)->nullable();
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->unique(['employee_id', 'month']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monthly_inputs');
    }
};
