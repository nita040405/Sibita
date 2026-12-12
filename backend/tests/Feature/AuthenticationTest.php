<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_register_and_receive_a_sanctum_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Mahasiswa Baru',
            'email' => 'baru@example.test',
            'password' => 'StrongPassword!2026',
            'password_confirmation' => 'StrongPassword!2026',
            'nim' => '2026000099',
            'program_studi' => 'Informatika',
            'angkatan' => 2026,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.role', 'mahasiswa')
            ->assertJsonPath('data.user.identifier', '2026000099');

        $this->assertDatabaseHas('mahasiswa', [
            'nim' => '2026000099',
            'nama' => 'Mahasiswa Baru',
            'program_studi' => 'Informatika',
        ]);
        $this->assertNotSame('StrongPassword!2026', User::query()->where('email', 'baru@example.test')->value('password'));
        $this->withToken($response->json('data.token'))->getJson('/api/mahasiswa/profile')->assertOk();
    }

    public function test_student_can_login_with_nim_and_keep_leading_zeroes(): void
    {
        $student = $this->makeStudent('0012345678');

        $response = $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => '0012345678',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.role', 'mahasiswa')
            ->assertJsonPath('data.user.identifier', '0012345678');

        $token = $response->json('data.token');
        $this->assertIsString($token);
        $this->withToken($token)->getJson('/api/user')->assertOk();
    }

    public function test_kaprodi_can_login_with_a_ten_digit_nip(): void
    {
        $this->makeKaprodi('0012345678');

        $this->postJson('/api/login', [
            'role' => 'kaprodi',
            'identifier' => '0012345678',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.user.role', 'kaprodi')
            ->assertJsonPath('data.user.identifier', '0012345678');
    }

    public function test_kaprodi_login_rejects_nip_that_is_not_exactly_ten_digits(): void
    {
        $this->postJson('/api/login', [
            'role' => 'kaprodi',
            'identifier' => '123456789',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('identifier');
    }

    public function test_wrong_password_does_not_issue_a_token(): void
    {
        $this->makeStudent('2026000001');

        $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => '2026000001',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJsonMissingPath('data.token');
    }

    public function test_email_is_not_a_student_login_identifier(): void
    {
        $student = $this->makeStudent('2026000002');

        $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => $student->email,
            'password' => 'password',
        ])->assertUnauthorized()
            ->assertJsonMissingPath('data.token');
    }

    public function test_backend_rejects_an_account_whose_stored_role_does_not_match_selection(): void
    {
        $kaprodi = $this->makeKaprodi('0012345678');
        $kaprodi->mahasiswa()->create([
            'nim' => '0012345678',
            'nama' => 'Akun tidak konsisten',
            'program_studi' => 'Informatika',
            'angkatan' => 2026,
        ]);

        $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => '0012345678',
            'password' => 'password',
        ])->assertUnauthorized()
            ->assertJsonMissingPath('data.token');
    }

    public function test_dosen_role_is_not_a_login_role(): void
    {
        $this->postJson('/api/login', [
            'role' => 'dosen',
            'identifier' => '1234567890',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    public function test_logout_revokes_the_current_personal_access_token(): void
    {
        $this->makeStudent('2026000003');
        $login = $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => '2026000003',
            'password' => 'password',
        ])->assertOk();

        $token = $login->json('data.token');

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_profile_endpoints_enforce_the_selected_account_role(): void
    {
        $this->makeStudent('2026000004');
        $login = $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => '2026000004',
            'password' => 'password',
        ])->assertOk();

        $this->withToken($login->json('data.token'))
            ->getJson('/api/kaprodi/profile')
            ->assertForbidden();
    }

    private function makeStudent(string $nim): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'mahasiswa'])->save();
        $user->mahasiswa()->create([
            'nim' => $nim,
            'nama' => 'Mahasiswa Uji',
            'program_studi' => 'Informatika',
            'angkatan' => 2026,
        ]);

        return $user;
    }

    private function makeKaprodi(string $nip): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => 'kaprodi',
            'nip' => $nip,
        ])->save();

        return $user;
    }
}
