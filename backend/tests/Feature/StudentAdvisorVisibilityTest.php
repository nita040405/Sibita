<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StudentAdvisorVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_kaprodi_student_list_reflects_the_existing_assignment_status(): void
    {
        $kaprodi = User::factory()->create();
        $kaprodi->forceFill([
            'role' => 'kaprodi',
            'nip' => str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT),
        ])->save();

        $studentUser = User::factory()->create();
        $studentUser->forceFill(['role' => 'mahasiswa'])->save();
        $student = $studentUser->mahasiswa()->create([
            'nim' => 'QA-'.strtoupper(bin2hex(random_bytes(6))),
            'nama' => 'Mahasiswa Status Pembimbing QA',
            'program_studi' => 'Informatika',
            'angkatan' => 2026,
        ]);
        $lecturer = Dosen::query()->create([
            'nidn' => 'QA-'.strtoupper(bin2hex(random_bytes(5))),
            'nama' => 'Dosen Status Pembimbing QA',
            'email' => null,
            'bidang_keahlian' => 'Sistem Informasi',
            'status' => 'aktif',
        ]);
        $submission = Pengajuan::query()->create([
            'mahasiswa_id' => $student->id,
            'judul' => 'Status pembimbing pada daftar mahasiswa',
            'deskripsi' => 'Memastikan response daftar mahasiswa membaca status relasi pembimbing.',
            'dosen_pilihan_id' => $lecturer->id,
            'status' => 'disetujui',
        ]);
        $assignment = Pembimbing::query()->create([
            'pengajuan_id' => $submission->id,
            'mahasiswa_id' => $student->id,
            'dosen_id' => $lecturer->id,
            'status' => 'selesai',
            'tanggal_penetapan' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
        ]);

        $login = $this->postJson('/api/login', [
            'role' => 'kaprodi',
            'identifier' => $kaprodi->nip,
            'password' => 'password',
        ])->assertOk();
        $token = $login->json('data.token');

        $finishedResponse = $this->withToken($token)
            ->getJson('/api/kaprodi/mahasiswa')
            ->assertOk();
        $finishedStudent = collect($finishedResponse->json('data'))->firstWhere('nim', $student->nim);
        $this->assertFalse($finishedStudent['memiliki_pembimbing_aktif']);

        $assignment->update([
            'status' => 'aktif',
            'tanggal_selesai' => null,
        ]);

        $activeResponse = $this->withToken($token)
            ->getJson('/api/kaprodi/mahasiswa')
            ->assertOk();
        $activeStudent = collect($activeResponse->json('data'))->firstWhere('nim', $student->nim);
        $this->assertTrue($activeStudent['memiliki_pembimbing_aktif']);
        $this->assertDatabaseHas('pembimbing', [
            'id' => $assignment->id,
            'pengajuan_id' => $submission->id,
            'mahasiswa_id' => $student->id,
            'dosen_id' => $lecturer->id,
            'status' => 'aktif',
            'tanggal_selesai' => null,
        ]);
    }
}
