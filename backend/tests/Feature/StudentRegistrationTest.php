<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_student_can_register_with_all_six_fields(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Mahasiswa Uji Form Lengkap',
            'email' => 'form-lengkap@example.test',
            'password' => 'StrongPassword!2026',
            'nim' => '2099000001',
            'program_studi' => 'Informatika',
            'angkatan' => 2026,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.role', 'mahasiswa')
            ->assertJsonPath('data.user.identifier', '2099000001');

        $user = User::query()->where('email', 'form-lengkap@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('StrongPassword!2026', $user->password));
        $this->assertNotSame('StrongPassword!2026', $user->password);

        $this->assertDatabaseHas('mahasiswa', [
            'nim' => '2099000001',
            'nama' => 'Mahasiswa Uji Form Lengkap',
            'program_studi' => 'Informatika',
            'angkatan' => '2026',
        ]);

        $token = $response->json('data.token');
        $this->withToken($token)->getJson('/api/mahasiswa/profile')->assertOk()
            ->assertJsonPath('data.program_studi', 'Informatika')
            ->assertJsonPath('data.angkatan', '2026');
    }

    public function test_registration_requires_program_studi_and_angkatan(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Mahasiswa Tanpa Data Akademik',
            'email' => 'tanpa-akademik@example.test',
            'password' => 'StrongPassword!2026',
            'nim' => '2099000003',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['program_studi', 'angkatan']);

        $this->assertDatabaseMissing('users', ['email' => 'tanpa-akademik@example.test']);
    }

    public function test_registration_still_requires_a_strong_password_without_confirmation_input(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Mahasiswa Uji Kata Sandi',
            'email' => 'password-minimum@example.test',
            'password' => 'short',
            'nim' => '2099000002',
            'program_studi' => 'Informatika',
            'angkatan' => 2026,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }
}
