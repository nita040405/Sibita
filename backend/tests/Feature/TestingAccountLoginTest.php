<?php

namespace Tests\Feature;

use Database\Seeders\TestingAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestingAccountLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_mahasiswa_logs_in_with_nim_and_opens_student_dashboard_api(): void
    {
        $this->seed(TestingAccountsSeeder::class);

        $response = $this->postJson('/api/login', [
            'role' => 'mahasiswa',
            'identifier' => TestingAccountsSeeder::MAHASISWA_NIM,
            'password' => TestingAccountsSeeder::MAHASISWA_PASSWORD,
        ])->assertOk()
            ->assertJsonPath('data.user.role', 'mahasiswa')
            ->assertJsonPath('data.user.identifier', TestingAccountsSeeder::MAHASISWA_NIM);

        $this->withToken($response->json('data.token'))
            ->getJson('/api/mahasiswa/profile')
            ->assertOk()
            ->assertJsonPath('data.nim', TestingAccountsSeeder::MAHASISWA_NIM);
    }

    public function test_seeded_kaprodi_logs_in_with_nip_and_opens_kaprodi_dashboard_api(): void
    {
        $this->seed(TestingAccountsSeeder::class);

        $response = $this->postJson('/api/login', [
            'role' => 'kaprodi',
            'identifier' => TestingAccountsSeeder::KAPRODI_NIP,
            'password' => TestingAccountsSeeder::KAPRODI_PASSWORD,
        ])->assertOk()
            ->assertJsonPath('data.user.role', 'kaprodi')
            ->assertJsonPath('data.user.identifier', TestingAccountsSeeder::KAPRODI_NIP);

        $this->withToken($response->json('data.token'))
            ->getJson('/api/kaprodi/dashboard')
            ->assertOk()
            ->assertJsonPath('data.jumlah_mahasiswa', 1);
    }
}
