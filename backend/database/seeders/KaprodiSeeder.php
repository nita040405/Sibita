<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class KaprodiSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('thesis.kaprodi.name');
        $email = config('thesis.kaprodi.email');
        $nip = config('thesis.kaprodi.nip');
        $password = config('thesis.kaprodi.password');

        if (! is_string($nip) || preg_match('/\A[0-9]{10}\z/', $nip) !== 1) {
            throw new RuntimeException('KAPRODI_NIP harus diisi dengan tepat 10 digit.');
        }

        foreach (['KAPRODI_NAME' => $name, 'KAPRODI_EMAIL' => $email, 'KAPRODI_PASSWORD' => $password] as $key => $value) {
            if (! is_string($value) || trim($value) === '') {
                throw new RuntimeException("{$key} wajib diisi sebelum membuat akun Kaprodi.");
            }
        }

        $user = User::query()->firstOrNew(['nip' => $nip]);

        if ($user->exists && $user->role !== 'kaprodi') {
            throw new RuntimeException('NIP tersebut sudah terhubung ke akun yang bukan Kaprodi.');
        }

        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('KAPRODI_EMAIL harus diisi dengan alamat email kontak yang valid.');
        }

        $existingEmail = User::query()->where('email', $email);

        if ($user->exists) {
            $existingEmail->where('id', '!=', $user->getKey());
        }

        if ($existingEmail->exists()) {
            throw new RuntimeException('Email kontak Kaprodi sudah digunakan oleh akun lain.');
        }

        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'nip' => $nip,
            'password' => $password,
            'role' => 'kaprodi',
        ])->save();
    }
}
