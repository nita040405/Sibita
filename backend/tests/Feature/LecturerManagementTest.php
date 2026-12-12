<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LecturerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_kaprodi_can_create_update_and_deactivate_lecturer_without_deleting_assignment_history(): void
    {
        $kaprodi = User::factory()->create();
        $kaprodi->forceFill(['role' => 'kaprodi', 'nip' => '9900000031'])->save();
        $login = $this->postJson('/api/login', [
            'role' => 'kaprodi',
            'identifier' => $kaprodi->nip,
            'password' => 'password',
        ])->assertOk();
        $kaprodiToken = $login->json('data.token');

        $created = $this->withBearerToken($kaprodiToken)->postJson('/api/dosen', [
            'nidn' => 'NIDN-TEST-31',
            'nama' => 'Dosen Awal',
            'email' => 'dosen31@example.test',
            'bidang_keahlian' => 'Rekayasa Perangkat Lunak',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'aktif')
            ->assertJsonPath('data.jumlah_aktif', 0)
            ->assertJsonPath('data.sisa_kuota', 5);
        $lecturerId = $created->json('data.id');

        $this->withBearerToken($kaprodiToken)->putJson("/api/dosen/{$lecturerId}", [
            'nidn' => 'NIDN-TEST-31',
            'nama' => 'Dosen Diperbarui',
            'email' => 'dosen31@example.test',
            'bidang_keahlian' => 'Sistem Informasi',
            'status' => 'aktif',
        ])->assertOk()
            ->assertJsonPath('data.nama', 'Dosen Diperbarui')
            ->assertJsonPath('data.bidang_keahlian', 'Sistem Informasi');

        $studentUser = User::factory()->create();
        $studentUser->forceFill(['role' => 'mahasiswa'])->save();
        $student = $studentUser->mahasiswa()->create([
            'nim' => '2026000031',
            'nama' => 'Mahasiswa Riwayat',
            'program_studi' => 'Informatika',
            'angkatan' => 2026,
        ]);
        $submission = Pengajuan::query()->create([
            'mahasiswa_id' => $student->id,
            'judul' => 'Sistem pengelolaan data',
            'deskripsi' => 'Perancangan sistem pengelolaan data untuk unit akademik.',
            'dosen_pilihan_id' => $lecturerId,
            'status' => 'disetujui',
        ]);
        Pembimbing::query()->create([
            'pengajuan_id' => $submission->id,
            'mahasiswa_id' => $student->id,
            'dosen_id' => $lecturerId,
            'status' => 'aktif',
            'tanggal_penetapan' => now()->toDateString(),
        ]);

        $this->withBearerToken($kaprodiToken)->deleteJson("/api/dosen/{$lecturerId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'nonaktif')
            ->assertJsonPath('data.jumlah_aktif', 1)
            ->assertJsonPath('data.can_be_selected', false);

        $this->assertDatabaseHas('dosen', [
            'id' => $lecturerId,
            'nama' => 'Dosen Diperbarui',
            'status' => 'nonaktif',
        ]);
        $this->assertDatabaseHas('pembimbing', [
            'pengajuan_id' => $submission->id,
            'dosen_id' => $lecturerId,
            'status' => 'aktif',
        ]);

        $studentLogin = $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => $student->nim,
            'password' => 'password',
        ])->assertOk();
        $this->withBearerToken($studentLogin->json('data.token'))
            ->getJson('/api/mahasiswa/dosen')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    private function withBearerToken(string $token): self
    {
        Auth::forgetGuards();

        return $this->withToken($token);
    }
}
