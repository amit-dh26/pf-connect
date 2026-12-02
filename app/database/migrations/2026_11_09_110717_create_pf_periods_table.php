<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pf_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->date('month');
            $table->unsignedBigInteger('current_approval_id')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'month']);
        });
        Schema::create('pf_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pf_period_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('revision');
            $table->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $table->string('note', 1000);
            $table->json('snapshot');
            $table->timestamps();
            $table->unique(['pf_period_id', 'revision']);
        });
        Schema::table('pf_periods', function (Blueprint $table) {
            $table->foreign('current_approval_id')->references('id')->on('pf_approvals')->restrictOnDelete();
        });
        Schema::create('pf_period_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pf_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('pf_approval_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('action', 20);
            $table->string('reason', 1000);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pf_period_events');
        Schema::table('pf_periods', function (Blueprint $table) {
            $table->dropForeign(['current_approval_id']);
        });
        Schema::dropIfExists('pf_approvals');
        Schema::dropIfExists('pf_periods');
    }
};
