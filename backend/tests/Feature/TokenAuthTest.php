<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TokenAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_bearer_token_resolves_to_user_uuid_without_sending_it(): void
    {
        $user = User::factory()->create(['email' => 'sahaduka@example.com']);

        $token = $this->postJson('/api/v1/login', [
            'email' => 'sahaduka@example.com',
            'password' => 'password123',
        ])->assertOk()->json('data.token');

        // Bukan JWT: token opaque, uuid tidak ada di dalamnya.
        $this->assertSame(1, substr_count($token, '|'));
        $this->assertStringNotContainsString($user->id, $token);

        // Sanctum menyimpan hash token + uuid user di personal_access_tokens.
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);

        // Request hanya bawa token, server yang menyimpulkan uuid-nya.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);

        $this->assertSame($user->id, DB::table('personal_access_tokens')->value('tokenable_id'));
    }
}
