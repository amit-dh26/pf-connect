<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->json('profile')->nullable();
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->longText('profile')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('family_photo_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn('profile'));
        Schema::table('employees', fn (Blueprint $table) => $table->dropColumn(['profile', 'photo_path', 'family_photo_path']));
    }
};
