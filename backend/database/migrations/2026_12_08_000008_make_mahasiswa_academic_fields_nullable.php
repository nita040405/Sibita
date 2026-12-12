<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table): void {
            $table->string('program_studi')->nullable()->change();
            $table->year('angkatan')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table): void {
            $table->string('program_studi')->nullable(false)->change();
            $table->year('angkatan')->nullable(false)->change();
        });
    }
};
