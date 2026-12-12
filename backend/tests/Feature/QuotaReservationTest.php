<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class QuotaReservationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pending_submissions_do_not_reduce_quota_or_block_other_pending_submissions(): void
    {
        $dosen = $this->makeDosen();
        $this->makeActiveAssignments($dosen, 4);
        $firstStudent = $this->makeMahasiswa();
        $secondStudent = $this->makeMahasiswa();

        $firstToken = $this->loginAsStudent($firstStudent);
        $this->withBearerToken($firstToken)
            ->postJson('/api/mahasiswa/pengajuan', [
                'judul' => 'Proposal kuota pertama',
                'deskripsi' => 'Pengajuan menunggu tidak menggunakan slot kuota aktif.',
                'dosen_pilihan_id' => $dosen->id,
            ])
            ->assertCreated();

        $this->withBearerToken($this->loginAsStudent($secondStudent))
            ->postJson('/api/mahasiswa/pengajuan', [
                'judul' => 'Pengajuan mahasiswa berikutnya',
                'deskripsi' => 'Pengajuan menunggu kedua tetap tidak menggunakan kuota aktif.',
                'dosen_pilihan_id' => $dosen->id,
            ])
            ->assertCreated();

        $quotaResponse = $this->withBearerToken($firstToken)->getJson('/api/mahasiswa/dosen')->assertOk();
        $lecturerQuota = collect($quotaResponse->json('data'))->firstWhere('id', $dosen->id);
        $this->assertNotNull($lecturerQuota);
        $this->assertSame(4, $lecturerQuota['jumlah_terpakai']);
        $this->assertSame(1, $lecturerQuota['sisa_kuota']);
        $this->assertTrue($lecturerQuota['can_be_selected']);
        $this->assertArrayNotHasKey('jumlah_aktif', $lecturerQuota);
        $this->assertArrayNotHasKey('jumlah_menunggu', $lecturerQuota);
    }

    public function test_student_quota_api_hides_counts_while_kaprodi_api_keeps_pending_count(): void
    {
        $dosen = $this->makeDosen();
        $studentToken = $this->loginAsStudent($this->makeMahasiswa());
        $this->submit($studentToken, $dosen);

        $studentQuota = $this->quotaFor($dosen, $studentToken);
        $this->assertSame(0, $studentQuota['jumlah_terpakai']);
        $this->assertSame(5, $studentQuota['kuota_maksimal']);
        $this->assertSame(5, $studentQuota['sisa_kuota']);
        $this->assertArrayNotHasKey('jumlah_aktif', $studentQuota);
        $this->assertArrayNotHasKey('jumlah_menunggu', $studentQuota);

        $kaprodiQuota = $this->quotaForAsKaprodi($dosen, $this->loginAsKaprodi());
        $this->assertSame(0, $kaprodiQuota['jumlah_aktif']);
        $this->assertSame(1, $kaprodiQuota['jumlah_menunggu']);
        $this->assertSame(0, $kaprodiQuota['jumlah_terpakai']);
        $this->assertSame(5, $kaprodiQuota['sisa_kuota']);
    }

    public function test_approval_activates_one_quota_slot(): void
    {
        $dosen = $this->makeDosen();
        $student = $this->makeMahasiswa();
        $studentToken = $this->loginAsStudent($student);
        $submission = $this->submit($studentToken, $dosen);
        $pendingQuota = $this->quotaFor($dosen, $studentToken);
        $this->assertSame(0, $pendingQuota['jumlah_terpakai']);
        $this->assertSame(5, $pendingQuota['sisa_kuota']);
        $this->assertArrayNotHasKey('jumlah_menunggu', $pendingQuota);

        $kaprodiToken = $this->loginAsKaprodi();
        $this->withBearerToken($kaprodiToken)
            ->postJson("/api/kaprodi/pengajuan/{$submission['id']}/approve", ['dosen_id' => $dosen->id])
            ->assertOk()
            ->assertJsonPath('data.pembimbing.status', 'aktif');

        $quota = $this->quotaForAsKaprodi($dosen, $kaprodiToken);
        $this->assertSame(1, $quota['jumlah_terpakai']);
        $this->assertSame(1, $quota['jumlah_aktif']);
        $this->assertSame(0, $quota['jumlah_menunggu']);
        $this->assertSame(4, $quota['sisa_kuota']);
    }

    public function test_only_one_of_two_pending_submissions_can_use_the_last_active_slot(): void
    {
        $dosen = $this->makeDosen();
        $this->makeActiveAssignments($dosen, 4);
        $firstStudentToken = $this->loginAsStudent($this->makeMahasiswa());
        $secondStudentToken = $this->loginAsStudent($this->makeMahasiswa());
        $firstSubmission = $this->submit($firstStudentToken, $dosen);
        $secondSubmission = $this->submit($secondStudentToken, $dosen);
        $kaprodiToken = $this->loginAsKaprodi();

        $this->withBearerToken($kaprodiToken)
            ->postJson("/api/kaprodi/pengajuan/{$firstSubmission['id']}/approve", ['dosen_id' => $dosen->id])
            ->assertOk();
        $this->withBearerToken($kaprodiToken)
            ->postJson("/api/kaprodi/pengajuan/{$secondSubmission['id']}/approve", ['dosen_id' => $dosen->id])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kuota dosen telah penuh');

        $quota = $this->quotaForAsKaprodi($dosen, $kaprodiToken);
        $this->assertSame(5, $quota['jumlah_aktif']);
        $this->assertSame(0, $quota['jumlah_menunggu']);
        $this->assertSame(5, $quota['jumlah_terpakai']);
        $this->assertSame(0, $quota['sisa_kuota']);
        $this->assertDatabaseHas('pengajuan', [
            'id' => $secondSubmission['id'],
            'status' => 'ditolak',
            'alasan_penolakan' => 'Kuota dosen telah penuh',
        ]);
    }

    public function test_students_auto_rejected_for_full_quota_can_resubmit_as_new_history_to_another_lecturer(): void
    {
        $fullLecturer = $this->makeDosen();
        $this->makeActiveAssignments($fullLecturer, 4);
        $alternateLecturer = $this->makeDosen();
        $students = [$this->makeMahasiswa(), $this->makeMahasiswa(), $this->makeMahasiswa()];
        $studentTokens = array_map(fn (Mahasiswa $student) => $this->loginAsStudent($student), $students);
        $originalSubmissions = [];
        foreach ($studentTokens as $token) {
            $originalSubmissions[] = $this->submit($token, $fullLecturer);
        }
        $kaprodiToken = $this->loginAsKaprodi();

        $this->withBearerToken($kaprodiToken)
            ->postJson("/api/kaprodi/pengajuan/{$originalSubmissions[0]['id']}/approve", ['dosen_id' => $fullLecturer->id])
            ->assertOk();

        $rejectedSubmissions = [$originalSubmissions[1], $originalSubmissions[2]];
        foreach ($rejectedSubmissions as $submission) {
            $this->assertDatabaseHas('pengajuan', [
                'id' => $submission['id'],
                'status' => 'ditolak',
                'alasan_penolakan' => 'Kuota dosen telah penuh',
            ]);
        }

        $studentCountBeforeResubmission = Mahasiswa::query()->count();
        $userCountBeforeResubmission = User::query()->count();
        foreach ($rejectedSubmissions as $index => $oldSubmission) {
            $newTitle = $index === 0
                ? $oldSubmission['judul']
                : 'Proposal reservasi kuota dengan judul diperbarui';
            $response = $this->withBearerToken($studentTokens[$index + 1])
                ->postJson('/api/mahasiswa/pengajuan', [
                    'judul' => $newTitle,
                    'deskripsi' => 'Pengajuan baru menggunakan dosen lain yang masih memiliki kuota.',
                    'dosen_pilihan_id' => $alternateLecturer->id,
                ])
                ->assertCreated()
                ->assertJsonPath('data.judul', $newTitle)
                ->assertJsonPath('data.dosen_pilihan_id', $alternateLecturer->id)
                ->assertJsonPath('data.status', 'menunggu');
            $newSubmission = $response->json('data');

            $this->assertNotSame($oldSubmission['id'], $newSubmission['id']);
            $this->assertDatabaseHas('pengajuan', [
                'id' => $oldSubmission['id'],
                'mahasiswa_id' => $oldSubmission['mahasiswa_id'],
                'judul' => $oldSubmission['judul'],
                'status' => 'ditolak',
                'alasan_penolakan' => 'Kuota dosen telah penuh',
            ]);
            $this->assertDatabaseHas('pengajuan', [
                'id' => $newSubmission['id'],
                'mahasiswa_id' => $oldSubmission['mahasiswa_id'],
                'judul' => $newTitle,
                'dosen_pilihan_id' => $alternateLecturer->id,
                'status' => 'menunggu',
            ]);
            $this->withBearerToken($studentTokens[$index + 1])
                ->putJson("/api/mahasiswa/pengajuan/{$oldSubmission['id']}", [
                    'status' => 'menunggu',
                    'judul' => $newTitle,
                    'deskripsi' => 'Percobaan mengubah riwayat lama tidak boleh berhasil.',
                    'dosen_pilihan_id' => $alternateLecturer->id,
                ])
                ->assertStatus(405);
            $this->assertDatabaseHas('pengajuan', [
                'id' => $oldSubmission['id'],
                'status' => 'ditolak',
                'alasan_penolakan' => 'Kuota dosen telah penuh',
            ]);
        }

        $this->assertSame($studentCountBeforeResubmission, Mahasiswa::query()->count());
        $this->assertSame($userCountBeforeResubmission, User::query()->count());
        $this->assertSame(5, Pengajuan::query()->whereIn('mahasiswa_id', array_map(fn (Mahasiswa $student) => $student->id, $students))->count());
        $alternateQuota = $this->quotaForAsKaprodi($alternateLecturer, $kaprodiToken);
        $this->assertSame(0, $alternateQuota['jumlah_aktif']);
        $this->assertSame(2, $alternateQuota['jumlah_menunggu']);
        $this->assertSame(5, $alternateQuota['sisa_kuota']);
    }

    public function test_approval_uses_the_final_lecturer_selected_by_kaprodi(): void
    {
        $preferredLecturer = $this->makeDosen();
        $finalLecturer = $this->makeDosen();
        $studentToken = $this->loginAsStudent($this->makeMahasiswa());
        $submission = $this->submit($studentToken, $preferredLecturer);
        $kaprodiToken = $this->loginAsKaprodi();

        $this->withBearerToken($kaprodiToken)
            ->postJson("/api/kaprodi/pengajuan/{$submission['id']}/approve", ['dosen_id' => $finalLecturer->id])
            ->assertOk();

        $this->assertSame(0, $this->quotaForAsKaprodi($preferredLecturer, $kaprodiToken)['jumlah_terpakai']);
        $finalQuota = $this->quotaForAsKaprodi($finalLecturer, $kaprodiToken);
        $this->assertSame(1, $finalQuota['jumlah_terpakai']);
        $this->assertSame(1, $finalQuota['jumlah_aktif']);
        $this->assertSame(0, $finalQuota['jumlah_menunggu']);
    }

    public function test_rejection_does_not_use_quota_and_history_remains_readable(): void
    {
        $dosen = $this->makeDosen();
        $student = $this->makeMahasiswa();
        $studentToken = $this->loginAsStudent($student);
        $submission = $this->submit($studentToken, $dosen);

        $this->withBearerToken($this->loginAsKaprodi())
            ->postJson("/api/kaprodi/pengajuan/{$submission['id']}/reject", [
                'alasan_penolakan' => 'Topik perlu diperjelas.',
            ])
            ->assertOk();
        $this->assertSame(0, $this->quotaFor($dosen, $studentToken)['jumlah_terpakai']);

        $history = $this->withBearerToken($studentToken)
            ->getJson('/api/mahasiswa/pengajuan')
            ->assertOk();
        $history->assertJsonFragment(['id' => $submission['id'], 'status' => 'ditolak']);
        $this->withBearerToken($studentToken)
            ->getJson("/api/mahasiswa/pengajuan/{$submission['id']}")
            ->assertOk()
            ->assertJsonPath('data.alasan_penolakan', 'Topik perlu diperjelas.');
    }

    public function test_student_cannot_cancel_or_edit_own_pending_submission_and_can_still_read_it(): void
    {
        $dosen = $this->makeDosen();
        $student = $this->makeMahasiswa();
        $studentToken = $this->loginAsStudent($student);
        $submission = $this->submit($studentToken, $dosen);

        $this->withBearerToken($studentToken)
            ->deleteJson("/api/mahasiswa/pengajuan/{$submission['id']}")
            ->assertStatus(405);
        $this->withBearerToken($studentToken)
            ->putJson("/api/mahasiswa/pengajuan/{$submission['id']}", [
                'judul' => 'Judul diubah oleh mahasiswa',
                'deskripsi' => 'Deskripsi yang tidak boleh dapat disimpan oleh mahasiswa.',
                'dosen_pilihan_id' => $dosen->id,
            ])
            ->assertStatus(405);

        $this->assertDatabaseHas('pengajuan', [
            'id' => $submission['id'],
            'mahasiswa_id' => $student->id,
            'judul' => 'Proposal reservasi kuota',
            'deskripsi' => 'Pengajuan ini langsung menahan satu slot kuota dosen.',
            'dosen_pilihan_id' => $dosen->id,
            'status' => 'menunggu',
        ]);
        $this->withBearerToken($studentToken)
            ->getJson('/api/mahasiswa/pengajuan')
            ->assertOk()
            ->assertJsonFragment(['id' => $submission['id'], 'status' => 'menunggu']);
        $this->withBearerToken($studentToken)
            ->getJson("/api/mahasiswa/pengajuan/{$submission['id']}")
            ->assertOk()
            ->assertJsonPath('data.judul', 'Proposal reservasi kuota')
            ->assertJsonPath('data.dosen_pilihan_id', $dosen->id);
        $this->assertSame(0, $this->quotaFor($dosen, $studentToken)['jumlah_terpakai']);
    }

    public function test_student_cannot_change_pending_title_description_or_lecturer(): void
    {
        $oldLecturer = $this->makeDosen();
        $newLecturer = $this->makeDosen();
        $student = $this->makeMahasiswa();
        $studentToken = $this->loginAsStudent($student);
        $submission = $this->submit($studentToken, $oldLecturer);

        $this->withBearerToken($studentToken)
            ->putJson("/api/mahasiswa/pengajuan/{$submission['id']}", [
                'judul' => 'Judul dan topik revisi',
                'deskripsi' => 'Deskripsi revisi yang diajukan oleh mahasiswa.',
                'dosen_pilihan_id' => $newLecturer->id,
            ])
            ->assertStatus(405);

        $this->assertDatabaseHas('pengajuan', [
            'id' => $submission['id'],
            'judul' => 'Proposal reservasi kuota',
            'deskripsi' => 'Pengajuan ini langsung menahan satu slot kuota dosen.',
            'dosen_pilihan_id' => $oldLecturer->id,
            'status' => 'menunggu',
        ]);
        $this->assertSame(0, $this->quotaFor($oldLecturer, $studentToken)['jumlah_terpakai']);
        $this->assertSame(0, $this->quotaFor($newLecturer, $studentToken)['jumlah_terpakai']);
    }

    public function test_official_cancellation_of_active_assignment_returns_capacity_and_keeps_history(): void
    {
        $dosen = $this->makeDosen();
        $student = $this->makeMahasiswa();
        $submission = Pengajuan::query()->create([
            'mahasiswa_id' => $student->id,
            'judul' => 'Penugasan yang dibatalkan resmi',
            'deskripsi' => 'Penugasan aktif diproses dalam pengujian kuota.',
            'dosen_pilihan_id' => $dosen->id,
            'status' => 'disetujui',
        ]);
        $assignment = Pembimbing::query()->create([
            'pengajuan_id' => $submission->id,
            'mahasiswa_id' => $student->id,
            'dosen_id' => $dosen->id,
            'status' => 'aktif',
            'tanggal_penetapan' => now()->toDateString(),
        ]);
        $token = $this->loginAsKaprodi();

        $this->withBearerToken($token)
            ->postJson("/api/kaprodi/pembimbing/{$assignment->id}/batalkan")
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        $this->assertDatabaseHas('pembimbing', ['id' => $assignment->id, 'status' => 'selesai']);
        $this->assertSame(0, $this->quotaForAsKaprodi($dosen, $token)['jumlah_terpakai']);
    }

    public function test_same_student_is_not_double_counted_for_active_and_pending_rows_with_same_lecturer(): void
    {
        $dosen = $this->makeDosen();
        $student = $this->makeMahasiswa();
        $activeSubmission = Pengajuan::query()->create([
            'mahasiswa_id' => $student->id,
            'judul' => 'Pengajuan aktif',
            'deskripsi' => 'Penugasan aktif untuk data lama.',
            'dosen_pilihan_id' => $dosen->id,
            'status' => 'disetujui',
        ]);
        Pembimbing::query()->create([
            'pengajuan_id' => $activeSubmission->id,
            'mahasiswa_id' => $student->id,
            'dosen_id' => $dosen->id,
            'status' => 'aktif',
            'tanggal_penetapan' => now()->toDateString(),
        ]);
        Pengajuan::query()->create([
            'mahasiswa_id' => $student->id,
            'judul' => 'Pengajuan pending lama',
            'deskripsi' => 'Baris pending lama tidak boleh menggandakan hitungan dosen yang sama.',
            'dosen_pilihan_id' => $dosen->id,
            'status' => 'menunggu',
        ]);
        $studentToken = $this->loginAsStudent($student);

        $quota = $this->quotaFor($dosen, $studentToken);
        $this->assertSame(1, $quota['jumlah_terpakai']);
        $this->assertArrayNotHasKey('jumlah_aktif', $quota);
        $this->assertArrayNotHasKey('jumlah_menunggu', $quota);
    }

    private function submit(string $token, Dosen $dosen): array
    {
        $response = $this->withBearerToken($token)->postJson('/api/mahasiswa/pengajuan', [
            'judul' => 'Proposal reservasi kuota',
            'deskripsi' => 'Pengajuan ini langsung menahan satu slot kuota dosen.',
            'dosen_pilihan_id' => $dosen->id,
        ])->assertCreated();

        return $response->json('data');
    }

    /** @return array<string, mixed> */
    private function quotaFor(Dosen $dosen, string $token): array
    {
        $response = $this->withBearerToken($token)->getJson('/api/mahasiswa/dosen')->assertOk();
        $lecturer = collect($response->json('data'))->firstWhere('id', $dosen->id);
        $this->assertNotNull($lecturer);

        return $lecturer;
    }

    /** @return array<string, mixed> */
    private function quotaForAsKaprodi(Dosen $dosen, string $token): array
    {
        $response = $this->withBearerToken($token)->getJson('/api/dosen')->assertOk();
        $lecturer = collect($response->json('data'))->firstWhere('id', $dosen->id);
        $this->assertNotNull($lecturer);

        return $lecturer;
    }

    private function withBearerToken(string $token): self
    {
        Auth::forgetGuards();

        return $this->withToken($token);
    }

    private function loginAsKaprodi(): string
    {
        $user = User::factory()->create();
        $nip = str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
        $user->forceFill(['role' => 'kaprodi', 'nip' => $nip])->save();

        Auth::forgetGuards();

        return $this->postJson('/api/login', [
            'role' => 'kaprodi',
            'identifier' => $nip,
            'password' => 'password',
        ])->assertOk()->json('data.token');
    }

    private function makeDosen(): Dosen
    {
        return Dosen::query()->create([
            'nidn' => 'NIDN-'.strtoupper(bin2hex(random_bytes(5))),
            'nama' => 'Dosen Reservasi Uji',
            'email' => null,
            'bidang_keahlian' => 'Sistem Informasi',
            'status' => 'aktif',
        ]);
    }

    private function makeActiveAssignments(Dosen $dosen, int $count): void
    {
        for ($index = 0; $index < $count; $index++) {
            $mahasiswa = $this->makeMahasiswa();
            $pengajuan = Pengajuan::query()->create([
                'mahasiswa_id' => $mahasiswa->id,
                'judul' => 'Topik aktif '.$index,
                'deskripsi' => 'Deskripsi penugasan aktif untuk pengujian reservasi.',
                'dosen_pilihan_id' => $dosen->id,
                'status' => 'disetujui',
            ]);
            Pembimbing::query()->create([
                'pengajuan_id' => $pengajuan->id,
                'mahasiswa_id' => $mahasiswa->id,
                'dosen_id' => $dosen->id,
                'status' => 'aktif',
                'tanggal_penetapan' => now()->toDateString(),
            ]);
        }
    }

    private function makeMahasiswa(): Mahasiswa
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'mahasiswa'])->save();

        return $user->mahasiswa()->create([
            'nim' => 'NIM-'.strtoupper(bin2hex(random_bytes(6))),
            'nama' => 'Mahasiswa Reservasi Uji',
            'program_studi' => 'Informatika',
            'angkatan' => 2026,
        ]);
    }

    private function loginAsStudent(Mahasiswa $mahasiswa): string
    {
        Auth::forgetGuards();

        return $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => $mahasiswa->nim,
            'password' => 'password',
        ])->assertOk()->json('data.token');
    }
}
