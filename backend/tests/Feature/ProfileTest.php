<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_touch_profile(): void
    {
        $this->patchJson('/api/v1/user/profile', ['username' => 'baru'])->assertUnauthorized();
        $this->putJson('/api/v1/user/password', [
            'old_password' => 'password123',
            'password' => 'passwordbaru',
            'password_confirmation' => 'passwordbaru',
        ])->assertUnauthorized();
    }

    public function test_profile_update_changes_username_and_email(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/user/profile', [
            'username' => 'namaBaru',
            'email' => 'baru@example.com',
        ])->assertOk()
            ->assertJsonPath('code', 200)
            ->assertJsonPath('data.username', 'namaBaru')
            ->assertJsonPath('data.email', 'baru@example.com')
            ->assertJsonMissingPath('data.password_hash');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'namaBaru',
            'email' => 'baru@example.com',
        ]);
    }

    public function test_profile_update_can_keep_own_username(): void
    {
        $user = User::factory()->create(['username' => 'tetap']);
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/user/profile', ['username' => 'tetap'])
            ->assertOk();
    }

    public function test_profile_update_rejects_username_taken_by_other(): void
    {
        User::factory()->create(['username' => 'dipakai']);
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson('/api/v1/user/profile', ['username' => 'dipakai'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Username sudah dipakai');
    }

    public function test_password_update_requires_correct_old_password(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/user/password', [
            'old_password' => 'salah',
            'password' => 'passwordbaru',
            'password_confirmation' => 'passwordbaru',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Kata sandi lama salah');

        $this->assertTrue(Hash::check('password123', $user->fresh()->password_hash));
    }

    public function test_password_update_saves_new_hash(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/user/password', [
            'old_password' => 'password123',
            'password' => 'passwordbaru',
            'password_confirmation' => 'passwordbaru',
        ])->assertOk()
            ->assertJsonPath('message', 'Kata sandi diperbarui');

        $this->assertTrue(Hash::check('passwordbaru', $user->fresh()->password_hash));
    }

    public function test_password_update_requires_confirmation(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/user/password', [
            'old_password' => 'password123',
            'password' => 'passwordbaru',
        ])->assertStatus(422);
    }
}
