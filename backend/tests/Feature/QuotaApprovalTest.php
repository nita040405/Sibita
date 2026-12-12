<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class QuotaApprovalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_student_dosen_list_shows_full_quota_but_disables_selection(): void
    {
        $student = $this->makeMahasiswa('2026000014');
        $dosen = $this->makeDosen();
        $this->makeActiveAssignments($dosen, 5);

        $login = $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => $student->nim,
            'password' => 'password',
        ])->assertOk();

        $this->withToken($login->json('data.token'))
            ->getJson('/api/mahasiswa/dosen')
            ->assertOk()
            ->assertJsonPath('data.0.id', $dosen->id)
            ->assertJsonPath('data.0.jumlah_terpakai', 5)
            ->assertJsonPath('data.0.sisa_kuota', 0)
            ->assertJsonPath('data.0.can_be_selected', false);
    }

    public function test_approval_with_one_remaining_slot_creates_one_active_advisor(): void
    {
        $kaprodi = $this->makeKaprodi('9000000001');
        $dosen = $this->makeDosen();
        $this->makeActiveAssignments($dosen, 4);
        $pengajuan = $this->makePendingSubmission($dosen, '2026000001');
        $token = $this->loginAsKaprodi($kaprodi);

        $this->withToken($token)
            ->postJson("/api/kaprodi/pengajuan/{$pengajuan->id}/approve", ['dosen_id' => $dosen->id])
            ->assertOk()
            ->assertJsonPath('data.status', 'disetujui')
            ->assertJsonPath('data.pembimbing.status', 'aktif');

        $this->assertSame(5, Pembimbing::query()->where('dosen_id', $dosen->id)->where('status', 'aktif')->count());
        $this->assertDatabaseHas('pembimbing', [
            'pengajuan_id' => $pengajuan->id,
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'dosen_id' => $dosen->id,
            'status' => 'aktif',
        ]);
    }

    public function test_filling_last_slot_rejects_other_pending_proposals_and_preserves_history(): void
    {
        $kaprodi = $this->makeKaprodi('9000000010');
        $dosen = $this->makeDosen();
        $this->makeActiveAssignments($dosen, 4);
        $winner = $this->makePendingSubmission($dosen, '2026000010');
        $otherOne = $this->makePendingSubmission($dosen, '2026000011');
        $otherTwo = $this->makePendingSubmission($dosen, '2026000012');
        $submissionIds = [$winner->id, $otherOne->id, $otherTwo->id];
        $token = $this->loginAsKaprodi($kaprodi);

        $this->withToken($token)
            ->postJson("/api/kaprodi/pengajuan/{$winner->id}/approve", ['dosen_id' => $dosen->id])
            ->assertOk()
            ->assertJsonPath('data.status', 'disetujui');

        $this->assertDatabaseHas('pengajuan', ['id' => $winner->id, 'status' => 'disetujui']);
        foreach ([$otherOne, $otherTwo] as $pending) {
            $this->assertDatabaseHas('pengajuan', [
                'id' => $pending->id,
                'status' => 'ditolak',
                'alasan_penolakan' => 'Kuota dosen telah penuh',
                'diputuskan_oleh' => $kaprodi->id,
            ]);
        }

        $this->assertSame(3, Pengajuan::query()->whereIn('id', $submissionIds)->count());
        $this->assertSame(1, Pengajuan::query()->whereIn('id', $submissionIds)->where('status', 'disetujui')->count());
        $this->assertSame(2, Pengajuan::query()->whereIn('id', $submissionIds)->where('status', 'ditolak')->count());
        $this->assertSame(5, Pembimbing::query()->where('dosen_id', $dosen->id)->where('status', 'aktif')->distinct('mahasiswa_id')->count('mahasiswa_id'));

        $quotaResponse = $this->withToken($token)->getJson('/api/dosen')->assertOk();
        $lecturerQuota = collect($quotaResponse->json('data'))->firstWhere('id', $dosen->id);
        $this->assertSame(5, $lecturerQuota['jumlah_aktif']);
        $this->assertSame(0, $lecturerQuota['jumlah_menunggu']);
        $this->assertSame(0, $lecturerQuota['sisa_kuota']);
    }

    public function test_approval_is_rejected_when_quota_is_full_without_creating_assignment(): void
    {
        $kaprodi = $this->makeKaprodi('9000000002');
        $dosen = $this->makeDosen();
        $this->makeActiveAssignments($dosen, 5);
        $pengajuan = $this->makePendingSubmission($dosen, '2026000002');
        $token = $this->loginAsKaprodi($kaprodi);

        $this->withToken($token)
            ->postJson("/api/kaprodi/pengajuan/{$pengajuan->id}/approve", ['dosen_id' => $dosen->id])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kuota dosen pembimbing sudah penuh. Persetujuan pengajuan tidak dapat diproses.');

        $this->assertSame(5, Pembimbing::query()->where('dosen_id', $dosen->id)->where('status', 'aktif')->count());
        $this->assertDatabaseHas('pengajuan', ['id' => $pengajuan->id, 'status' => 'menunggu']);
        $this->assertDatabaseMissing('pembimbing', ['pengajuan_id' => $pengajuan->id]);
    }

    public function test_assignment_insert_is_rolled_back_if_submission_update_fails(): void
    {
        $kaprodi = $this->makeKaprodi('9000000003');
        $dosen = $this->makeDosen();
        $this->makeActiveAssignments($dosen, 4);
        $pengajuan = $this->makePendingSubmission($dosen, '2026000003');
        $token = $this->loginAsKaprodi($kaprodi);

        Pengajuan::updating(function (Pengajuan $model) use ($pengajuan): void {
            if ($model->is($pengajuan)) {
                throw new RuntimeException('Injected failure to verify transaction rollback.');
            }
        });
        $this->withoutExceptionHandling();

        try {
            $this->withToken($token)
                ->postJson("/api/kaprodi/pengajuan/{$pengajuan->id}/approve", ['dosen_id' => $dosen->id]);
            $this->fail('The injected failure should escape the request and roll back the transaction.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Injected failure to verify transaction rollback.', $exception->getMessage());
        } finally {
            Event::forget('eloquent.updating: '.Pengajuan::class);
        }

        $this->assertDatabaseHas('pengajuan', ['id' => $pengajuan->id, 'status' => 'menunggu']);
        $this->assertDatabaseMissing('pembimbing', ['pengajuan_id' => $pengajuan->id]);
        $this->assertSame(4, Pembimbing::query()->where('dosen_id', $dosen->id)->where('status', 'aktif')->count());
    }

    private function makeKaprodi(string $nip): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'kaprodi', 'nip' => $nip])->save();

        return $user;
    }

    private function makeDosen(): Dosen
    {
        return Dosen::query()->create([
            'nidn' => 'NIDN-'.fake()->unique()->numerify('######'),
            'nama' => 'Dosen Uji',
            'email' => fake()->unique()->safeEmail(),
            'bidang_keahlian' => 'Sistem Informasi',
            'status' => 'aktif',
        ]);
    }

    private function makeActiveAssignments(Dosen $dosen, int $count): void
    {
        for ($index = 1; $index <= $count; $index++) {
            $mahasiswa = $this->makeMahasiswa('202610'.str_pad((string) $index, 4, '0', STR_PAD_LEFT));
            $pengajuan = Pengajuan::query()->create([
                'mahasiswa_id' => $mahasiswa->id,
                'judul' => "Judul aktif {$index}",
                'deskripsi' => 'Deskripsi judul tugas akhir untuk pengujian kuota.',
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

    private function makePendingSubmission(Dosen $dosen, string $nim): Pengajuan
    {
        $mahasiswa = $this->makeMahasiswa($nim);

        return Pengajuan::query()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Proposal sistem bimbingan',
            'deskripsi' => 'Deskripsi proposal yang cukup panjang untuk lolos validasi.',
            'dosen_pilihan_id' => $dosen->id,
            'status' => 'menunggu',
        ]);
    }

    private function makeMahasiswa(string $nim): Mahasiswa
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'mahasiswa'])->save();

        return $user->mahasiswa()->create([
            'nim' => $nim,
            'nama' => 'Mahasiswa Uji',
            'program_studi' => 'Informatika',
            'angkatan' => 2026,
        ]);
    }

    private function loginAsKaprodi(User $kaprodi): string
    {
        $response = $this->postJson('/api/login', [
            'role' => 'kaprodi',
            'identifier' => $kaprodi->nip,
            'password' => 'password',
        ])->assertOk();

        return $response->json('data.token');
    }
}
