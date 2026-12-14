<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_touch_profile(): void
    {
        $this->patchJson('/api/v1/user/profile', ['username' => 'baru'])->assertUnauthorized();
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
}
