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
        Schema::create('pembimbing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->unique();
            $table->foreignId('mahasiswa_id')
                ->constrained('mahasiswa')
                ->restrictOnDelete();
            $table->foreignId('dosen_id')
                ->constrained('dosen')
                ->restrictOnDelete();
            $table->enum('status', ['aktif', 'selesai'])->default('aktif');
            $table->date('tanggal_penetapan');
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();

            // Satu mahasiswa hanya boleh memiliki satu pembimbing aktif.
            $table->unsignedBigInteger('mahasiswa_aktif_id')
                ->storedAs("CASE WHEN status = 'aktif' THEN mahasiswa_id ELSE NULL END")
                ->unique();

            $table->index(['pengajuan_id', 'mahasiswa_id'], 'pembimbing_pengajuan_mahasiswa_index');

            // Mencegah pembimbing terhubung ke pengajuan milik mahasiswa lain.
            $table->foreign(['pengajuan_id', 'mahasiswa_id'], 'pembimbing_pengajuan_mahasiswa_foreign')
                ->references(['id', 'mahasiswa_id'])
                ->on('pengajuan')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembimbing');
    }
};
