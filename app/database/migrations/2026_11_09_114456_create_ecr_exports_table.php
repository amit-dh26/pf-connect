<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecr_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pf_approval_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('spec_version', 80);
            $table->string('mode', 10);
            $table->string('filename', 120);
            $table->char('checksum', 64);
            $table->unsignedInteger('member_count');
            $table->json('totals');
            $table->longText('contents');
            $table->timestamps();
            $table->unique(['pf_approval_id', 'spec_version', 'mode']);
        });
        Schema::create('ecr_export_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecr_export_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('action', 30);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecr_export_events');
        Schema::dropIfExists('ecr_exports');
    }
};
