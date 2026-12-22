<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_create_category(): void
    {
        $this->postJson('/api/v1/category', ['name' => 'Kerja'])
            ->assertUnauthorized();
    }

    public function test_create_category_attaches_authenticated_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/category', ['name' => 'Kerja'])
            ->assertCreated()
            ->assertJsonPath('code', 201)
            ->assertJsonPath('message', 'Kategori berhasil dibuat')
            ->assertJsonPath('data.name', 'Kerja')
            ->assertJsonMissingPath('data.user_id')
            ->assertJsonPath('data.id', fn (string $id): bool => Str::isUuid($id));

        $this->assertDatabaseHas('task-category', [
            'name' => 'Kerja',
            'user_id' => $user->id,
        ]);
    }

    public function test_category_name_must_be_unique_per_user(): void
    {
        $user = User::factory()->create();
        TaskCategory::factory()->create(['user_id' => $user->id, 'name' => 'Kerja']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/category', ['name' => 'Kerja'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Kategori sudah ada');

        $this->assertSame(1, TaskCategory::where('user_id', $user->id)->count());
    }

    public function test_different_users_may_use_the_same_category_name(): void
    {
        TaskCategory::factory()->create(['name' => 'Kerja']);

        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/category', ['name' => 'Kerja'])
            ->assertCreated();
    }

    public function test_store_rejects_unknown_icon(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/category', [
            'name' => 'Kerja',
            'icon_id' => (string) Str::uuid(),
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Icon tidak ditemukan');
    }

    public function test_index_returns_only_own_categories(): void
    {
        $user = User::factory()->create();
        TaskCategory::factory()->create(['user_id' => $user->id, 'name' => 'Kerja']);
        TaskCategory::factory()->create(['name' => 'OrangLain']);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/category')
            ->assertOk()
            ->assertJsonPath('code', 200)
            ->assertJsonPath('message', 'Daftar kategori');

        $names = collect($response->json('data'))->pluck('name');

        $this->assertCount(1, $names);
        $this->assertSame('Kerja', $names->first());
    }

    public function test_guest_cannot_list_categories(): void
    {
        $this->getJson('/api/v1/category')->assertUnauthorized();
    }

    public function test_destroy_removes_own_category(): void
    {
        $user = User::factory()->create();
        $category = TaskCategory::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/category/{$category->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Kategori dihapus');

        $this->assertDatabaseMissing('task-category', ['id' => $category->id]);
    }

    public function test_destroy_refuses_other_users_category(): void
    {
        $category = TaskCategory::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson("/api/v1/category/{$category->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('task-category', ['id' => $category->id]);
    }

    public function test_tasks_returns_only_tasks_of_that_category(): void
    {
        $user = User::factory()->create();
        $category = TaskCategory::factory()->create(['user_id' => $user->id]);
        $otherCategory = TaskCategory::factory()->create(['user_id' => $user->id]);

        $task = Task::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
        ]);
        Task::factory()->create([
            'user_id' => $user->id,
            'category_id' => $otherCategory->id,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/v1/category/{$category->id}/tasks")
            ->assertOk()
            ->assertJsonPath('code', 200)
            ->assertJsonPath('message', 'Daftar task kategori');

        $this->assertCount(1, $response->json('data'));
        $this->assertSame($task->id, $response->json('data.0.id'));
    }

    public function test_tasks_returns_empty_array_for_category_without_tasks(): void
    {
        $user = User::factory()->create();
        $category = TaskCategory::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->getJson("/api/v1/category/{$category->id}/tasks")
            ->assertOk()
            ->assertJsonPath('message', 'Belum ada task di kategori ini')
            ->assertJsonPath('data', []);
    }

    public function test_tasks_refuses_other_users_category(): void
    {
        $category = TaskCategory::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/v1/category/{$category->id}/tasks")
            ->assertNotFound()
            ->assertJsonPath('code', 404)
            ->assertJsonPath('message', 'Kategori tidak ditemukan');
    }

    public function test_guest_cannot_list_category_tasks(): void
    {
        $category = TaskCategory::factory()->create();

        $this->getJson("/api/v1/category/{$category->id}/tasks")
            ->assertUnauthorized();
    }
}
