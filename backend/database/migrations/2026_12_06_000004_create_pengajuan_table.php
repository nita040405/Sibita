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
        Schema::create('pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')
                ->constrained('mahasiswa')
                ->restrictOnDelete();
            $table->string('judul');
            $table->text('deskripsi');
            $table->foreignId('dosen_pilihan_id')
                ->constrained('dosen')
                ->restrictOnDelete();
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->text('alasan_penolakan')->nullable();
            $table->text('catatan_kaprodi')->nullable();
            $table->foreignId('diputuskan_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->timestamps();

            // Satu mahasiswa hanya boleh memiliki satu pengajuan berstatus menunggu.
            $table->unsignedBigInteger('mahasiswa_menunggu_id')
                ->storedAs("CASE WHEN status = 'menunggu' THEN mahasiswa_id ELSE NULL END")
                ->unique();

            // Dibutuhkan sebagai target composite foreign key dari tabel pembimbing.
            $table->unique(['id', 'mahasiswa_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan');
    }
};
