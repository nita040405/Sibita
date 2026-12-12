<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

$basePath = dirname(__DIR__, 2);
$testDatabase = 'thesis_guidance_system_test';
$sourceDatabase = 'thesis_guidance_system';
$targetNames = ['Asmiyanti', 'Aisyah', 'Asri Satifah'];
$processes = [];
$barrierDirectory = null;
$testConnection = null;
$fixture = [
    'user_ids' => [],
    'student_ids' => [],
    'lecturer_ids' => [],
    'submission_ids' => [],
    'access_token_ids' => [],
];
$exitCode = 1;

function setProcessEnvironment(string $key, string $value): void
{
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

/** @return array<string, array{type:string, extra:string}> */
function readColumnMetadata(ConnectionInterface $connection, string $table): array
{
    $columns = $connection->select(
        'SELECT COLUMN_NAME, COLUMN_TYPE, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
        [$table],
    );

    $metadata = [];
    foreach ($columns as $column) {
        $metadata[$column->COLUMN_NAME] = [
            'type' => strtolower((string) $column->COLUMN_TYPE),
            'extra' => strtolower((string) $column->EXTRA),
        ];
    }

    return $metadata;
}

/** @param array<string, mixed> $sourceRow @param array<string, mixed> $overrides @param array<string, array{type:string, extra:string}> $metadata */
function insertCopiedRecord(ConnectionInterface $target, string $table, array $sourceRow, array $overrides, array $metadata): int
{
    $attributes = [];
    foreach ($metadata as $column => $details) {
        if (str_contains($details['extra'], 'auto_increment') || str_contains($details['extra'], 'generated')) {
            continue;
        }

        if (array_key_exists($column, $sourceRow)) {
            $attributes[$column] = $sourceRow[$column];
        }
    }

    foreach ($overrides as $column => $value) {
        if (! array_key_exists($column, $metadata)) {
            throw new RuntimeException("Kolom {$table}.{$column} tidak tersedia pada database testing.");
        }
        $attributes[$column] = $value;
    }

    if ($attributes === []) {
        throw new RuntimeException("Tidak ada kolom yang dapat disalin untuk tabel {$table}.");
    }

    return (int) $target->table($table)->insertGetId($attributes);
}

try {
    foreach ([
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'mysql',
        'DB_DATABASE' => $testDatabase,
        'DB_URL' => '',
    ] as $key => $value) {
        setProcessEnvironment($key, $value);
    }

    require $basePath.'/vendor/autoload.php';
    $app = require $basePath.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    if (app()->environment() !== 'testing' || config('database.default') !== 'mysql') {
        throw new RuntimeException('Konfigurasi aplikasi bukan APP_ENV=testing dan DB_CONNECTION=mysql.');
    }

    $testConnection = DB::connection('mysql');
    if ($testConnection->getDatabaseName() !== $testDatabase) {
        throw new RuntimeException('Database aktif bukan thesis_guidance_system_test; tidak ada data yang ditulis.');
    }

    $coreTables = ['users', 'mahasiswa', 'dosen', 'pengajuan', 'pembimbing'];
    $testEngines = $testConnection->select(
        'SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (?, ?, ?, ?, ?)',
        $coreTables,
    );
    if (count($testEngines) !== count($coreTables)
        || array_values(array_unique(array_map(fn ($row) => $row->ENGINE, $testEngines))) !== ['InnoDB']) {
        throw new RuntimeException('Tabel inti database testing belum lengkap atau bukan InnoDB.');
    }

    if (! $testConnection->getSchemaBuilder()->hasTable('personal_access_tokens')) {
        throw new RuntimeException('Tabel token Sanctum tidak tersedia pada database testing.');
    }

    $sourceEnv = Dotenv\Dotenv::createArrayBacked($basePath, '.env')->safeLoad();
    if (($sourceEnv['DB_CONNECTION'] ?? '') !== 'mysql'
        || ($sourceEnv['DB_DATABASE'] ?? '') !== $sourceDatabase
        || (($sourceEnv['DB_URL'] ?? '') !== '')) {
        throw new RuntimeException('Konfigurasi sumber utama tidak cocok dengan koneksi MySQL yang sudah diverifikasi; penyalinan dibatalkan.');
    }

    $sourceConfig = config('database.connections.mysql');
    $sourceConfig['url'] = null;
    $sourceConfig['host'] = $sourceEnv['DB_HOST'] ?? '127.0.0.1';
    $sourceConfig['port'] = $sourceEnv['DB_PORT'] ?? '3306';
    $sourceConfig['database'] = $sourceDatabase;
    $sourceConfig['username'] = $sourceEnv['DB_USERNAME'] ?? '';
    $sourceConfig['password'] = $sourceEnv['DB_PASSWORD'] ?? '';
    config(['database.connections.source_readonly' => $sourceConfig]);
    DB::purge('source_readonly');
    $source = DB::connection('source_readonly');
    if ($source->getDatabaseName() !== $sourceDatabase || $source->getDatabaseName() === $testDatabase) {
        throw new RuntimeException('Koneksi sumber tidak aman; penyalinan dibatalkan.');
    }

    $source->statement('SET TRANSACTION READ ONLY');
    $source->beginTransaction();

    try {
        $sourceEngines = $source->select(
            'SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (?, ?, ?, ?, ?)',
            $coreTables,
        );
        if (count($sourceEngines) !== count($coreTables)
            || array_values(array_unique(array_map(fn ($row) => $row->ENGINE, $sourceEngines))) !== ['InnoDB']) {
            throw new RuntimeException('Tabel inti sumber tidak lengkap atau bukan InnoDB.');
        }

        $tableMetadata = [];
        foreach ($coreTables as $table) {
            $sourceMetadata = readColumnMetadata($source, $table);
            $testMetadata = readColumnMetadata($testConnection, $table);
            if (array_keys($sourceMetadata) !== array_keys($testMetadata)) {
                throw new RuntimeException("Struktur kolom {$table} berbeda antara database utama dan testing.");
            }
            foreach ($sourceMetadata as $column => $details) {
                if ($details['type'] !== $testMetadata[$column]['type']) {
                    throw new RuntimeException("Tipe kolom {$table}.{$column} berbeda; penyalinan dibatalkan.");
                }
            }
            $tableMetadata[$table] = $testMetadata;
        }

        $students = $source->table('mahasiswa')
            ->whereIn('nama', $targetNames)
            ->orderBy('nama')
            ->get()
            ->keyBy('nama');
        if ($students->count() !== count($targetNames)) {
            throw new RuntimeException('Tidak semua nama mahasiswa ditemukan tepat satu kali di database sumber.');
        }
        foreach ($targetNames as $name) {
            if (! $students->has($name)) {
                throw new RuntimeException("Akun mahasiswa {$name} tidak ditemukan pada database sumber.");
            }
        }

        $targetStudentIds = $students->pluck('id')->map(fn ($id) => (int) $id)->all();
        $targetPendingSubmissions = collect();
        foreach ($targetStudentIds as $studentId) {
            if ($source->table('pembimbing')->where('mahasiswa_id', $studentId)->where('status', 'aktif')->exists()) {
                throw new RuntimeException('Mahasiswa sasaran sudah memiliki pembimbing aktif di sumber; persetujuan baru tidak aman.');
            }
            $pending = $source->table('pengajuan')
                ->where('mahasiswa_id', $studentId)
                ->where('status', 'menunggu')
                ->get();
            if ($pending->count() > 1) {
                throw new RuntimeException('Mahasiswa sasaran memiliki lebih dari satu pengajuan menunggu di sumber.');
            }
            if ($pending->count() === 1) {
                $targetPendingSubmissions->put($studentId, $pending->first());
            }
        }

        $kaprodis = $source->table('users')->where('role', 'kaprodi')->get();
        if ($kaprodis->count() !== 1 || ! $kaprodis->first()->nip) {
            throw new RuntimeException('Database sumber harus memiliki tepat satu akun Kaprodi dengan NIP.');
        }
        $sourceKaprodi = $kaprodis->first();

        $activeLecturers = $source->table('dosen')->where('status', 'aktif')->get();
        $eligibleLecturers = $activeLecturers->filter(
            fn ($lecturer) => $source->table('pembimbing')
                ->where('dosen_id', $lecturer->id)
                ->where('status', 'aktif')
                ->count() === 4,
        )->values();
        if ($eligibleLecturers->count() !== 1) {
            throw new RuntimeException('Dibutuhkan tepat satu dosen aktif dengan empat mahasiswa aktif sebagai baseline kuota.');
        }
        $sourceLecturer = $eligibleLecturers->first();

        $baselineAdvisors = $source->table('pembimbing')
            ->where('dosen_id', $sourceLecturer->id)
            ->where('status', 'aktif')
            ->orderBy('id')
            ->get();
        if ($baselineAdvisors->count() !== 4
            || $baselineAdvisors->pluck('mahasiswa_id')->map(fn ($id) => (int) $id)->unique()->count() !== 4
            || $baselineAdvisors->pluck('pengajuan_id')->map(fn ($id) => (int) $id)->unique()->count() !== 4) {
            throw new RuntimeException('Empat relasi baseline tidak mewakili empat mahasiswa/pengajuan yang berbeda.');
        }

        $baselineSubmissionIds = $baselineAdvisors->pluck('pengajuan_id')->map(fn ($id) => (int) $id)->all();
        $baselineSubmissions = $source->table('pengajuan')->whereIn('id', $baselineSubmissionIds)->get()->keyBy('id');
        if ($baselineSubmissions->count() !== 4
            || $baselineSubmissions->contains(fn ($submission) => $submission->status !== 'disetujui')) {
            throw new RuntimeException('Data pengajuan baseline tidak konsisten dengan status persetujuan aktif.');
        }
        foreach ($baselineSubmissions as $submission) {
            if ($submission->diputuskan_oleh !== null && (int) $submission->diputuskan_oleh !== (int) $sourceKaprodi->id) {
                throw new RuntimeException('Riwayat baseline merujuk ke pemutus lain; penyalinan terbatas dibatalkan.');
            }
        }

        $baselineStudentIds = $baselineAdvisors->pluck('mahasiswa_id')->map(fn ($id) => (int) $id)->all();
        if (array_intersect($targetStudentIds, $baselineStudentIds) !== []) {
            throw new RuntimeException('Mahasiswa sasaran tidak boleh menjadi bagian dari empat slot baseline.');
        }
        $allSourceStudentIds = array_values(array_unique(array_merge($targetStudentIds, $baselineStudentIds)));
        $sourceStudents = $source->table('mahasiswa')->whereIn('id', $allSourceStudentIds)->get()->keyBy('id');
        if ($sourceStudents->count() !== count($allSourceStudentIds)) {
            throw new RuntimeException('Sebagian profil baseline tidak ditemukan di database sumber.');
        }

        $sourceUserIds = $sourceStudents->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        $sourceUserIds[] = (int) $sourceKaprodi->id;
        $sourceUserIds = array_values(array_unique($sourceUserIds));
        $sourceUsers = $source->table('users')->whereIn('id', $sourceUserIds)->get()->keyBy('id');
        if ($sourceUsers->count() !== count($sourceUserIds)) {
            throw new RuntimeException('Akun pengguna untuk profil yang akan disalin tidak lengkap.');
        }
        foreach ($sourceStudents as $student) {
            if (($sourceUsers[(int) $student->user_id]->role ?? null) !== 'mahasiswa') {
                throw new RuntimeException('Profil mahasiswa sumber tidak terhubung ke akun ber-role mahasiswa.');
            }
        }

        $sourceLecturerRow = $source->table('dosen')->where('id', $sourceLecturer->id)->first();
        if (! $sourceLecturerRow) {
            throw new RuntimeException('Dosen baseline tidak ditemukan.');
        }

        $sourceLecturerIds = [(int) $sourceLecturer->id];
        foreach ($targetPendingSubmissions as $pendingSubmission) {
            if ($pendingSubmission->diputuskan_oleh !== null && (int) $pendingSubmission->diputuskan_oleh !== (int) $sourceKaprodi->id) {
                throw new RuntimeException('Pengajuan menunggu sasaran merujuk ke pemutus lain; penyalinan dibatalkan.');
            }
            $sourceLecturerIds[] = (int) $pendingSubmission->dosen_pilihan_id;
        }
        $sourceLecturerIds = array_values(array_unique($sourceLecturerIds));
        $sourceLecturerRows = $source->table('dosen')->whereIn('id', $sourceLecturerIds)->get()->keyBy('id');
        if ($sourceLecturerRows->count() !== count($sourceLecturerIds)) {
            throw new RuntimeException('Dosen yang dirujuk pengajuan sasaran tidak ditemukan.');
        }

        $source->commit();
    } catch (Throwable $exception) {
        if ($source->transactionLevel() > 0) {
            $source->rollBack();
        }
        throw $exception;
    }

    $targetStudentNims = $sourceStudents->pluck('nim')->all();
    if ($testConnection->table('mahasiswa')->whereIn('nim', $targetStudentNims)->exists()) {
        throw new RuntimeException('NIM mahasiswa yang hendak disalin sudah ada di testing; tidak ada baris yang ditimpa.');
    }
    foreach ($sourceLecturerRows as $sourceLecturerRow) {
        if ($testConnection->table('dosen')->where('nidn', $sourceLecturerRow->nidn)->exists()) {
            throw new RuntimeException('NIDN dosen sumber sudah ada di testing; tidak ada baris yang ditimpa.');
        }
    }
    if ($testConnection->table('users')->where('nip', $sourceKaprodi->nip)->exists()) {
        throw new RuntimeException('NIP Kaprodi sudah ada di testing; tidak ada baris yang ditimpa.');
    }
    $sourceEmails = $sourceUsers->pluck('email')->filter()->all();
    if ($sourceEmails !== [] && $testConnection->table('users')->whereIn('email', $sourceEmails)->exists()) {
        throw new RuntimeException('Email salah satu akun sumber sudah dipakai di testing; tidak ada data yang ditimpa.');
    }

    $barrierDirectory = storage_path('framework/testing/real-student-quota-race-'.bin2hex(random_bytes(8)));
    if (! is_dir($barrierDirectory) && ! mkdir($barrierDirectory, 0770, true) && ! is_dir($barrierDirectory)) {
        throw new RuntimeException('Direktori sinkronisasi worker tidak dapat dibuat.');
    }

    $userIdMap = [];
    $studentIdMap = [];
    $submissionIdMap = [];
    $lecturerIdMap = [];
    $testConnection->beginTransaction();
    try {
        foreach ($sourceUsers as $sourceUser) {
            $sourceUserData = (array) $sourceUser;
            $userIdMap[(int) $sourceUser->id] = insertCopiedRecord(
                $testConnection,
                'users',
                $sourceUserData,
                [],
                $tableMetadata['users'],
            );
            $fixture['user_ids'][] = $userIdMap[(int) $sourceUser->id];
        }

        foreach ($sourceStudents as $sourceStudent) {
            $sourceStudentId = (int) $sourceStudent->id;
            $studentIdMap[$sourceStudentId] = insertCopiedRecord(
                $testConnection,
                'mahasiswa',
                (array) $sourceStudent,
                ['user_id' => $userIdMap[(int) $sourceStudent->user_id]],
                $tableMetadata['mahasiswa'],
            );
            $fixture['student_ids'][] = $studentIdMap[$sourceStudentId];
        }

        foreach ($sourceLecturerRows as $sourceLecturerRow) {
            $sourceLecturerId = (int) $sourceLecturerRow->id;
            $lecturerIdMap[$sourceLecturerId] = insertCopiedRecord(
                $testConnection,
                'dosen',
                (array) $sourceLecturerRow,
                [],
                $tableMetadata['dosen'],
            );
            $fixture['lecturer_ids'][] = $lecturerIdMap[$sourceLecturerId];
        }
        $testApprovalLecturerId = $lecturerIdMap[(int) $sourceLecturer->id];

        foreach ($baselineSubmissions as $sourceSubmission) {
            $sourceSubmissionId = (int) $sourceSubmission->id;
            $submissionIdMap[$sourceSubmissionId] = insertCopiedRecord(
                $testConnection,
                'pengajuan',
                (array) $sourceSubmission,
                [
                    'mahasiswa_id' => $studentIdMap[(int) $sourceSubmission->mahasiswa_id],
                    'dosen_pilihan_id' => $lecturerIdMap[(int) $sourceSubmission->dosen_pilihan_id],
                    'diputuskan_oleh' => $sourceSubmission->diputuskan_oleh === null
                        ? null
                        : $userIdMap[(int) $sourceSubmission->diputuskan_oleh],
                ],
                $tableMetadata['pengajuan'],
            );
            $fixture['submission_ids'][] = $submissionIdMap[$sourceSubmissionId];
        }

        foreach ($baselineAdvisors as $sourceAdvisor) {
            $advisorId = insertCopiedRecord(
                $testConnection,
                'pembimbing',
                (array) $sourceAdvisor,
                [
                    'pengajuan_id' => $submissionIdMap[(int) $sourceAdvisor->pengajuan_id],
                    'mahasiswa_id' => $studentIdMap[(int) $sourceAdvisor->mahasiswa_id],
                    'dosen_id' => $lecturerIdMap[(int) $sourceAdvisor->dosen_id],
                ],
                $tableMetadata['pembimbing'],
            );
            $fixture['advisor_ids'][] = $advisorId;
        }

        $targetSubmissionByStudent = [];
        foreach ($targetNames as $name) {
            $sourceStudent = $students[$name];
            $sourceStudentId = (int) $sourceStudent->id;
            $testStudentId = $studentIdMap[$sourceStudentId];
            if ($targetPendingSubmissions->has($sourceStudentId)) {
                $sourcePending = $targetPendingSubmissions[$sourceStudentId];
                $submissionId = insertCopiedRecord(
                    $testConnection,
                    'pengajuan',
                    (array) $sourcePending,
                    [
                        'mahasiswa_id' => $testStudentId,
                        'dosen_pilihan_id' => $lecturerIdMap[(int) $sourcePending->dosen_pilihan_id],
                        'diputuskan_oleh' => $sourcePending->diputuskan_oleh === null
                            ? null
                            : $userIdMap[(int) $sourcePending->diputuskan_oleh],
                    ],
                    $tableMetadata['pengajuan'],
                );
            } else {
                $submissionId = (int) $testConnection->table('pengajuan')->insertGetId([
                    'mahasiswa_id' => $testStudentId,
                    'judul' => 'Uji persetujuan kuota untuk '.$name,
                    'deskripsi' => 'Pengajuan sementara khusus pengujian race condition pada database testing.',
                    'dosen_pilihan_id' => $testApprovalLecturerId,
                    'status' => 'menunggu',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $targetSubmissionByStudent[$name] = $submissionId;
            $fixture['submission_ids'][] = $submissionId;
        }

        $kaprodiTestId = $userIdMap[(int) $sourceKaprodi->id];
        $kaprodi = User::query()->findOrFail($kaprodiTestId);
        if ($kaprodi->role !== 'kaprodi' || $kaprodi->nip !== $sourceKaprodi->nip) {
            throw new RuntimeException('Akun Kaprodi hasil salinan tidak lolos verifikasi.');
        }
        $createdToken = $kaprodi->createToken('quota-race-test', ['kaprodi']);
        $fixture['access_token_ids'][] = (int) $createdToken->accessToken->getKey();
        $plainTextToken = $createdToken->plainTextToken;

        $testConnection->commit();
    } catch (Throwable $exception) {
        if ($testConnection->transactionLevel() > 0) {
            $testConnection->rollBack();
        }
        $fixture = [
            'user_ids' => [],
            'student_ids' => [],
            'lecturer_ids' => [],
            'submission_ids' => [],
            'access_token_ids' => [],
        ];
        throw $exception;
    }

    $targetRows = [];
    foreach ($targetNames as $name) {
        $sourceStudent = $students[$name];
        $testStudentId = $studentIdMap[(int) $sourceStudent->id];
        $targetRows[] = [
            'name' => $name,
            'nim' => (string) $sourceStudent->nim,
            'mahasiswa_id' => $testStudentId,
            'submission_id' => $targetSubmissionByStudent[$name],
        ];
    }

    $targetTestStudents = $testConnection->table('mahasiswa')
        ->join('users', 'users.id', '=', 'mahasiswa.user_id')
        ->whereIn('mahasiswa.id', array_column($targetRows, 'mahasiswa_id'))
        ->get(['mahasiswa.id', 'mahasiswa.nama', 'mahasiswa.nim', 'users.role']);
    if ($targetTestStudents->count() !== 3
        || $targetTestStudents->contains(fn ($student) => $student->role !== 'mahasiswa')) {
        throw new RuntimeException('Salinan akun mahasiswa belum lengkap/valid di database testing.');
    }

    $pendingCount = $testConnection->table('pengajuan')
        ->whereIn('id', array_column($targetRows, 'submission_id'))
        ->where('status', 'menunggu')
        ->count();
    $initialActiveCount = $testConnection->table('pembimbing')
        ->where('dosen_id', $testApprovalLecturerId)
        ->where('status', 'aktif')
        ->count();
    if ($pendingCount !== 3 || $initialActiveCount !== 4) {
        throw new RuntimeException('Precondition setelah penyalinan gagal: harus ada 3 pengajuan menunggu dan 4 mahasiswa aktif.');
    }

    fwrite(STDOUT, "Preflight lolos: database utama hanya dibaca; database testing InnoDB terverifikasi.\n");
    fwrite(STDOUT, "Salinan sementara: 3 akun sasaran, 4 akun baseline aktif, 1 akun Kaprodi, 1 dosen, 4 relasi aktif.\n");
    fwrite(STDOUT, "Melepas tiga worker persetujuan secara bersamaan...\n\n");

    $workerScript = $basePath.'/tests/Support/approval_request.php';
    $workerEnvironment = [
        'APP_ENV' => 'testing',
        'APP_DEBUG' => 'false',
        'APP_KEY' => (string) config('app.key'),
        'DB_CONNECTION' => 'mysql',
        'DB_DATABASE' => $testDatabase,
        'DB_URL' => '',
        'DB_HOST' => (string) config('database.connections.mysql.host'),
        'DB_PORT' => (string) config('database.connections.mysql.port'),
        'DB_USERNAME' => (string) config('database.connections.mysql.username'),
        'DB_PASSWORD' => (string) config('database.connections.mysql.password'),
        'CACHE_STORE' => 'array',
        'SESSION_DRIVER' => 'array',
        'SIBITA_TEST_BEARER_TOKEN' => $plainTextToken,
    ];

    foreach ($targetRows as $index => $student) {
        $process = new Process(
            [
                PHP_BINARY,
                $workerScript,
                (string) $student['submission_id'],
                (string) $testApprovalLecturerId,
                $barrierDirectory,
                (string) $index,
            ],
            $basePath,
            $workerEnvironment,
            null,
            90,
        );
        $process->start();
        $processes[$student['submission_id']] = $process;
    }

    $readyDeadline = microtime(true) + 30;
    do {
        $readyWorkers = glob($barrierDirectory.'/ready-*') ?: [];
        if (count($readyWorkers) === 3) {
            break;
        }
        usleep(20000);
    } while (microtime(true) < $readyDeadline);

    if (count(glob($barrierDirectory.'/ready-*') ?: []) !== 3) {
        throw new RuntimeException('Worker tidak mencapai barrier; tidak mengirim persetujuan parsial.');
    }
    touch($barrierDirectory.'/release');

    $workerResults = [];
    foreach ($processes as $submissionId => $process) {
        $process->wait();
        if (! $process->isSuccessful()) {
            throw new RuntimeException("Worker pengajuan {$submissionId} gagal dijalankan; lihat kode keluar proses.");
        }
        $workerResults[(int) $submissionId] = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }

    $resultRows = [];
    foreach ($targetRows as $student) {
        $result = $workerResults[$student['submission_id']] ?? ['status' => 0, 'body' => ''];
        $responseBody = json_decode((string) $result['body'], true);
        $currentStatus = $testConnection->table('pengajuan')->where('id', $student['submission_id'])->value('status');
        $httpStatus = (int) $result['status'];
        $reason = $httpStatus === 200
            ? '—'
            : (is_array($responseBody) ? (string) ($responseBody['message'] ?? 'Respons API tanpa alasan.') : 'Respons API tidak terbaca.');
        $resultRows[] = $student + [
            'http_status' => $httpStatus,
            'status' => (string) $currentStatus,
            'reason' => $reason,
        ];
    }

    fwrite(STDOUT, "Nama | NIM | ID Pengajuan | Status Persetujuan | Alasan Kegagalan\n");
    foreach ($resultRows as $row) {
        $approval = $row['http_status'] === 200
            ? 'Berhasil (HTTP 200; '.$row['status'].')'
            : 'Gagal (HTTP '.$row['http_status'].'; '.$row['status'].')';
        fwrite(STDOUT, implode(' | ', [
            $row['name'],
            $row['nim'],
            (string) $row['submission_id'],
            $approval,
            $row['reason'],
        ])."\n");
    }

    $successCount = count(array_filter($workerResults, fn (array $result) => (int) $result['status'] === 200));
    $conflictCount = count(array_filter($workerResults, fn (array $result) => (int) $result['status'] === 409));
    $approvedCount = $testConnection->table('pengajuan')
        ->whereIn('id', array_column($targetRows, 'submission_id'))
        ->where('status', 'disetujui')
        ->count();
    $remainingPendingCount = $testConnection->table('pengajuan')
        ->whereIn('id', array_column($targetRows, 'submission_id'))
        ->where('status', 'menunggu')
        ->count();
    $finalActiveCount = $testConnection->table('pembimbing')
        ->where('dosen_id', $testApprovalLecturerId)
        ->where('status', 'aktif')
        ->count();
    $remainingQuota = max(0, 5 - $finalActiveCount);

    fwrite(STDOUT, "\nRingkasan kuota: aktif={$finalActiveCount}; sisa kuota={$remainingQuota}; pengajuan disetujui={$approvedCount}; masih menunggu={$remainingPendingCount}.\n");

    $allConflictsAreQuota = count(array_filter($workerResults, function (array $result): bool {
        if ((int) $result['status'] !== 409) {
            return false;
        }
        $body = json_decode((string) $result['body'], true);
        return is_array($body) && str_contains(mb_strtolower((string) ($body['message'] ?? '')), 'kuota');
    })) === 2;

    $passed = $successCount === 1
        && $conflictCount === 2
        && $approvedCount === 1
        && $remainingPendingCount === 2
        && $finalActiveCount === 5
        && $remainingQuota === 0
        && $allConflictsAreQuota;

    fwrite(STDOUT, $passed
        ? "HASIL: LULUS — tepat satu dari tiga persetujuan menggunakan slot terakhir.\n"
        : "HASIL: GAGAL — hasil tidak memenuhi invariant satu slot tersisa.\n");
    $exitCode = $passed ? 0 : 1;
} catch (Throwable $exception) {
    fwrite(STDERR, "GAGAL: ".$exception->getMessage()."\n");
    $exitCode = 1;
} finally {
    foreach ($processes as $process) {
        if ($process->isRunning()) {
            $process->stop(1);
        }
    }

    if ($testConnection instanceof ConnectionInterface
        && $testConnection->getDatabaseName() === $testDatabase
        && array_filter($fixture, fn (array $ids) => $ids) !== []) {
        try {
            $testConnection->transaction(function () use ($testConnection, $fixture): void {
                if ($fixture['submission_ids'] !== []) {
                    $testConnection->table('pembimbing')->whereIn('pengajuan_id', $fixture['submission_ids'])->delete();
                    $testConnection->table('pengajuan')->whereIn('id', $fixture['submission_ids'])->delete();
                }
                if ($fixture['student_ids'] !== []) {
                    $testConnection->table('mahasiswa')->whereIn('id', $fixture['student_ids'])->delete();
                }
                if ($fixture['lecturer_ids'] !== []) {
                    $testConnection->table('dosen')->whereIn('id', $fixture['lecturer_ids'])->delete();
                }
                if ($fixture['access_token_ids'] !== [] && $fixture['user_ids'] !== []) {
                    $testConnection->table('personal_access_tokens')
                        ->whereIn('id', $fixture['access_token_ids'])
                        ->where('tokenable_type', User::class)
                        ->whereIn('tokenable_id', $fixture['user_ids'])
                        ->delete();
                }
                if ($fixture['user_ids'] !== []) {
                    $testConnection->table('users')->whereIn('id', $fixture['user_ids'])->delete();
                }
            });
            fwrite(STDOUT, "Fixture sementara di database testing dibersihkan; data sebelumnya dipertahankan.\n");
        } catch (Throwable $cleanupException) {
            fwrite(STDERR, "PEMBERSIHAN GAGAL: fixture hanya di database testing; cek ID fixture terakhir sebelum pengujian diulang.\n");
            $exitCode = 1;
        }
    }

    if (is_string($barrierDirectory) && is_dir($barrierDirectory)) {
        foreach (glob($barrierDirectory.'/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($barrierDirectory);
    }
}

exit($exitCode);
