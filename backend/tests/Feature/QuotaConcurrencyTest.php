<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class QuotaConcurrencyTest extends TestCase
{
    public function test_only_one_of_three_simultaneous_approvals_can_use_the_last_active_slot(): void
    {
        $this->assertSame('thesis_guidance_system_test', DB::connection()->getDatabaseName());
        $tables = DB::select(
            "SELECT table_name, engine FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('dosen', 'pengajuan', 'pembimbing', 'mahasiswa', 'users')"
        );
        $this->assertCount(5, $tables);
        $this->assertSame(['InnoDB'], array_values(array_unique(array_column($tables, 'engine'))));

        $dosen = $this->makeDosen();
        $dosenId = $dosen->id;
        $kaprodiId = null;
        $studentIds = [];
        $processes = [];
        $barrierDirectory = storage_path('framework/testing/quota-approval-race-'.bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($barrierDirectory);

        try {
            $this->makeActiveAssignments($dosen, 4);
            $studentIds = DB::table('pembimbing')->where('dosen_id', $dosenId)->pluck('mahasiswa_id')->map(fn ($id) => (int) $id)->all();
            $kaprodi = $this->makeKaprodi(str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT));
            $kaprodiId = $kaprodi->id;
            $kaprodiToken = $this->loginAsKaprodi($kaprodi);
            $workers = [];
            for ($index = 0; $index < 3; $index++) {
                $submission = $this->makePendingSubmission($dosen, 'NIM-'.strtoupper(bin2hex(random_bytes(6))));
                $studentIds[] = $submission->mahasiswa_id;
                $workers[] = [
                    'submission_id' => $submission->id,
                    'index' => $index,
                ];
            }

            $pendingSubmissionIds = array_column($workers, 'submission_id');
            $pendingStudentIds = Pengajuan::query()->whereIn('id', $pendingSubmissionIds)->pluck('mahasiswa_id')->map(fn ($id) => (int) $id)->all();
            $this->assertCount(3, array_unique($pendingStudentIds), 'Each pending approval must represent a different student.');
            $this->assertSame(4, Pembimbing::query()->where('dosen_id', $dosenId)->where('status', 'aktif')->count());
            $this->assertSame(3, Pengajuan::query()->whereIn('id', $pendingSubmissionIds)->where('status', 'menunggu')->count());

            foreach ($workers as $worker) {
                $process = new Process([
                    PHP_BINARY,
                    base_path('tests/Support/approval_request.php'),
                    (string) $worker['submission_id'],
                    (string) $dosenId,
                    $barrierDirectory,
                    (string) $worker['index'],
                ], base_path(), $this->testEnvironment() + ['SIBITA_TEST_BEARER_TOKEN' => $kaprodiToken], null, 90);
                $process->start();
                $processes[] = $process;
            }

            $readyDeadline = microtime(true) + 30;
            do {
                $readyWorkers = glob($barrierDirectory.'/ready-*') ?: [];
                if (count($readyWorkers) === count($workers)) {
                    break;
                }
                usleep(20000);
            } while (microtime(true) < $readyDeadline);

            $this->assertCount(count($workers), glob($barrierDirectory.'/ready-*') ?: [], 'Concurrent approval workers did not reach the barrier.');
            touch($barrierDirectory.'/release');

            $results = [];
            foreach ($processes as $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), $process->getErrorOutput().$process->getOutput());
                $results[] = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            }

            $statuses = array_column($results, 'status');
            $this->assertSame(1, count(array_filter($statuses, fn (int $status) => $status === 200)), json_encode($statuses));
            $this->assertSame(2, count(array_filter($statuses, fn (int $status) => $status === 409)), json_encode($statuses));

            foreach (array_filter($results, fn (array $result) => $result['status'] === 409) as $result) {
                $error = json_decode($result['body'], true, flags: JSON_THROW_ON_ERROR);
                $this->assertSame('Kuota dosen telah penuh', $error['message'] ?? null);
            }

            $this->assertSame(1, Pengajuan::query()->whereIn('id', $pendingSubmissionIds)->where('status', 'disetujui')->count());
            $this->assertSame(2, Pengajuan::query()->whereIn('id', $pendingSubmissionIds)->where('status', 'ditolak')->count());
            $this->assertSame(0, Pengajuan::query()->whereIn('id', $pendingSubmissionIds)->where('status', 'menunggu')->count());
            $this->assertSame(3, Pengajuan::query()->whereIn('id', $pendingSubmissionIds)->count());
            $this->assertSame(5, Pembimbing::query()->where('dosen_id', $dosenId)->where('status', 'aktif')->distinct('mahasiswa_id')->count('mahasiswa_id'));
            $this->assertSame(2, Pengajuan::query()
                ->whereIn('id', $pendingSubmissionIds)
                ->where('status', 'ditolak')
                ->where('alasan_penolakan', 'Kuota dosen telah penuh')
                ->count());

            $quotaResponse = $this->withToken($kaprodiToken)->getJson('/api/dosen')->assertOk();
            $targetLecturer = collect($quotaResponse->json('data'))->firstWhere('id', $dosenId);
            $this->assertNotNull($targetLecturer, 'The test lecturer must be present in the quota response.');
            $this->assertSame(5, $targetLecturer['jumlah_aktif']);
            $this->assertSame(0, $targetLecturer['jumlah_menunggu']);
            $this->assertSame(5, $targetLecturer['jumlah_terpakai']);
            $this->assertSame(0, $targetLecturer['sisa_kuota']);
        } finally {
            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }
            $studentIds = array_values(array_unique(array_merge(
                $studentIds,
                DB::table('pembimbing')->where('dosen_id', $dosenId)->pluck('mahasiswa_id')->map(fn ($id) => (int) $id)->all(),
                DB::table('pengajuan')->where('dosen_pilihan_id', $dosenId)->pluck('mahasiswa_id')->all(),
            )));
            if ($studentIds !== []) {
                $userIds = DB::table('mahasiswa')->whereIn('id', $studentIds)->pluck('user_id')->all();
            } else {
                $userIds = [];
            }
            if ($kaprodiId !== null) {
                $userIds[] = $kaprodiId;
            }
            if ($userIds !== []) {
                DB::table('pembimbing')->whereIn('mahasiswa_id', $studentIds)->delete();
                DB::table('pengajuan')->whereIn('mahasiswa_id', $studentIds)->delete();
                DB::table('mahasiswa')->whereIn('id', $studentIds)->delete();
                DB::table('personal_access_tokens')->where('tokenable_type', User::class)->whereIn('tokenable_id', $userIds)->delete();
                DB::table('users')->whereIn('id', $userIds)->delete();
            }
            DB::table('dosen')->where('id', $dosenId)->delete();
            File::deleteDirectory($barrierDirectory);
        }
    }

    /** @return array<string, string> */
    private function testEnvironment(): array
    {
        $connection = config('database.connections.mysql');

        return [
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'false',
            'APP_KEY' => (string) config('app.key'),
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => 'thesis_guidance_system_test',
            'DB_URL' => '',
            'DB_HOST' => (string) $connection['host'],
            'DB_PORT' => (string) $connection['port'],
            'DB_USERNAME' => (string) $connection['username'],
            'DB_PASSWORD' => (string) $connection['password'],
            'DB_CHARSET' => (string) $connection['charset'],
            'DB_COLLATION' => (string) $connection['collation'],
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
        ];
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
            $mahasiswa = $this->makeMahasiswa('NIM-ACTIVE-'.strtoupper(bin2hex(random_bytes(6))));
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

    private function loginAsStudent(Mahasiswa $student): string
    {
        Auth::forgetGuards();

        return $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => $student->nim,
            'password' => 'password',
        ])->assertOk()->json('data.token');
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
