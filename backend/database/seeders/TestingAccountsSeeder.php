<?php

namespace Database\Seeders;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class TestingAccountsSeeder extends Seeder
{
    public const MAHASISWA_NIM = '2026000001';

    public const MAHASISWA_PASSWORD = 'Testing!Mhs2026';

    public const KAPRODI_NIP = '9900000001';

    public const KAPRODI_PASSWORD = 'Testing!Kaprodi2026';

    public function run(): void
    {
        $database = DB::connection()->getDatabaseName();
        if (
            ! app()->environment('testing')
            || config('database.default') !== 'mysql'
            || $database !== 'thesis_guidance_system_test'
        ) {
            throw new RuntimeException(
                'TestingAccountsSeeder hanya boleh dijalankan pada mysql/thesis_guidance_system_test dengan APP_ENV=testing.'
            );
        }

        DB::transaction(function (): void {
            $mahasiswaUser = User::query()->firstOrNew(['email' => 'mahasiswa.test@example.test']);
            if ($mahasiswaUser->exists && $mahasiswaUser->role !== 'mahasiswa') {
                throw new RuntimeException('Email akun pengujian Mahasiswa sudah digunakan role lain.');
            }
            $mahasiswaUser->forceFill([
                'name' => 'Mahasiswa Pengujian',
                'email' => 'mahasiswa.test@example.test',
                'password' => Hash::make(self::MAHASISWA_PASSWORD),
                'role' => 'mahasiswa',
                'nip' => null,
            ])->save();

            $mahasiswa = Mahasiswa::query()->firstOrNew(['nim' => self::MAHASISWA_NIM]);
            if ($mahasiswa->exists && (int) $mahasiswa->user_id !== (int) $mahasiswaUser->getKey()) {
                throw new RuntimeException('NIM akun pengujian sudah terhubung ke user lain.');
            }
            $mahasiswa->forceFill([
                'user_id' => $mahasiswaUser->getKey(),
                'nim' => self::MAHASISWA_NIM,
                'nama' => 'Mahasiswa Pengujian',
                'program_studi' => 'Sistem Informasi',
                'angkatan' => 2026,
            ])->save();

            $kaprodi = User::query()->firstOrNew(['nip' => self::KAPRODI_NIP]);
            if ($kaprodi->exists && $kaprodi->role !== 'kaprodi') {
                throw new RuntimeException('NIP akun pengujian sudah digunakan role lain.');
            }
            $kaprodi->forceFill([
                'name' => 'Kaprodi Pengujian',
                'email' => 'kaprodi.test@example.test',
                'password' => Hash::make(self::KAPRODI_PASSWORD),
                'role' => 'kaprodi',
                'nip' => self::KAPRODI_NIP,
            ])->save();
        });
    }
}
