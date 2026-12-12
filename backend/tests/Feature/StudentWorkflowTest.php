<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class StudentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_submit_view_rejection_resubmit_and_receive_final_supervisor(): void
    {
        $student = $this->makeStudent('2026000021');
        $preferredLecturer = $this->makeLecturer('NIDN-TEST-21');
        $finalLecturer = $this->makeLecturer('NIDN-TEST-22');
        $studentToken = $this->loginAsStudent($student);

        $first = $this->withBearerToken($studentToken)->postJson('/api/mahasiswa/pengajuan', [
            'judul' => 'Sistem layanan akademik',
            'deskripsi' => 'Perancangan dan implementasi layanan akademik berbasis web.',
            'dosen_pilihan_id' => $preferredLecturer->id,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'menunggu');
        $firstId = $first->json('data.id');

        $this->withBearerToken($studentToken)->postJson('/api/mahasiswa/pengajuan', [
            'judul' => 'Pengajuan kedua',
            'deskripsi' => 'Pengajuan kedua saat pengajuan pertama masih menunggu.',
            'dosen_pilihan_id' => $preferredLecturer->id,
        ])->assertStatus(409);

        $kaprodi = $this->makeKaprodi('9900000021');
        $kaprodiToken = $this->loginAsKaprodi($kaprodi);
        $rejection = $this->withBearerToken($kaprodiToken)
            ->postJson("/api/kaprodi/pengajuan/{$firstId}/reject", [
                'alasan_penolakan' => 'Ruang lingkup topik perlu diperjelas.',
            ]);
        $this->assertSame(200, $rejection->getStatusCode(), $rejection->getContent());
        $rejection->assertJsonPath('data.status', 'ditolak')
            ->assertJsonPath('data.alasan_penolakan', 'Ruang lingkup topik perlu diperjelas.');

        $this->withBearerToken($studentToken)
            ->getJson('/api/mahasiswa/pengajuan')
            ->assertOk()
            ->assertJsonPath('data.0.id', $firstId)
            ->assertJsonPath('data.0.status', 'ditolak')
            ->assertJsonPath('data.0.alasan_penolakan', 'Ruang lingkup topik perlu diperjelas.');

        $second = $this->withBearerToken($studentToken)->postJson('/api/mahasiswa/pengajuan', [
            'judul' => 'Sistem layanan akademik revisi',
            'deskripsi' => 'Ruang lingkup revisi layanan akademik berbasis web.',
            'dosen_pilihan_id' => $preferredLecturer->id,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'menunggu');
        $secondId = $second->json('data.id');

        $this->withBearerToken($kaprodiToken)
            ->postJson("/api/kaprodi/pengajuan/{$secondId}/approve", [
                'dosen_id' => $finalLecturer->id,
                'catatan' => 'Pembimbing ditetapkan berdasarkan kapasitas.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'disetujui')
            ->assertJsonPath('data.pembimbing.dosen_id', $finalLecturer->id)
            ->assertJsonPath('data.pembimbing.status', 'aktif');

        $this->assertDatabaseHas('pengajuan', ['id' => $firstId, 'status' => 'ditolak']);
        $this->assertDatabaseHas('pengajuan', ['id' => $secondId, 'status' => 'disetujui']);
        $this->assertSame(1, Pembimbing::query()->where('mahasiswa_id', $student->id)->where('status', 'aktif')->count());

        $this->withBearerToken($studentToken)->postJson('/api/mahasiswa/pengajuan', [
            'judul' => 'Pengajuan setelah pembimbing ditetapkan',
            'deskripsi' => 'Pengajuan yang melanggar batas pembimbing aktif.',
            'dosen_pilihan_id' => $preferredLecturer->id,
        ])->assertStatus(409);

        $this->withBearerToken($studentToken)
            ->getJson("/api/mahasiswa/pengajuan/{$secondId}")
            ->assertOk()
            ->assertJsonPath('data.pembimbing.dosen.id', $finalLecturer->id);
    }

    private function makeStudent(string $nim): Mahasiswa
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'mahasiswa'])->save();

        return $user->mahasiswa()->create([
            'nim' => $nim,
            'nama' => 'Mahasiswa Alur Uji',
            'program_studi' => 'Informatika',
            'angkatan' => 2026,
        ]);
    }

    private function makeKaprodi(string $nip): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'kaprodi', 'nip' => $nip])->save();

        return $user;
    }

    private function makeLecturer(string $nidn): Dosen
    {
        return Dosen::query()->create([
            'nidn' => $nidn,
            'nama' => "Dosen {$nidn}",
            'email' => null,
            'bidang_keahlian' => 'Sistem Informasi',
            'status' => 'aktif',
        ]);
    }

    private function withBearerToken(string $token): self
    {
        Auth::forgetGuards();

        return $this->withToken($token);
    }

    private function loginAsStudent(Mahasiswa $student): string
    {
        return $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => $student->nim,
            'password' => 'password',
        ])->assertOk()->json('data.token');
    }

    private function loginAsKaprodi(User $kaprodi): string
    {
        return $this->postJson('/api/login', [
            'role' => 'kaprodi',
            'identifier' => $kaprodi->nip,
            'password' => 'password',
        ])->assertOk()->json('data.token');
    }
}
