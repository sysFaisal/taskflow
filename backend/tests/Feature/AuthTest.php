<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_returns_universal_response(): void
    {
        $this->postJson('/api/v1/register', [
            'username' => 'sahaduka',
            'email' => 'sahaduka@example.com',
            'password' => 'rahasia123',
        ])->assertCreated()
            ->assertJsonPath('code', 201)
            ->assertJsonPath('message', 'Registrasi berhasil')
            ->assertJsonPath('data.user.username', 'sahaduka')
            ->assertJsonStructure(['data' => ['user', 'token']]);

        $this->assertDatabaseHas('users', ['email' => 'sahaduka@example.com']);
    }

    public function test_register_rejects_duplicate(): void
    {
        User::factory()->create(['email' => 'sahaduka@example.com']);

        $this->postJson('/api/v1/register', [
            'username' => 'lain',
            'email' => 'sahaduka@example.com',
            'password' => 'rahasia123',
        ])->assertStatus(422)
            ->assertJsonPath('code', 422)
            ->assertJsonPath('message', 'Email sudah terdaftar')
            ->assertJsonPath('data', null);
    }

    public function test_validation_error_uses_universal_shape(): void
    {
        $this->postJson('/api/v1/register', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 422)
            ->assertJsonPath('message', 'Validasi gagal')
            ->assertJsonStructure(['data' => ['username', 'email', 'password']]);
    }

    public function test_login_success_and_failure(): void
    {
        User::factory()->create(['email' => 'sahaduka@example.com']);

        $this->postJson('/api/v1/login', [
            'email' => 'sahaduka@example.com',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('code', 200)
            ->assertJsonStructure(['data' => ['user', 'token']]);

        $this->postJson('/api/v1/login', [
            'email' => 'sahaduka@example.com',
            'password' => 'salah',
        ])->assertStatus(401)
            ->assertJsonPath('message', 'Email atau password salah')
            ->assertJsonPath('data', null);
    }
}
