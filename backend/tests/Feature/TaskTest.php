<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_task_accepts_existing_category(): void
    {
        $user = User::factory()->create();
        $category = TaskCategory::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/tasks', [
            'title' => 'Tugas pertama',
            'category_id' => $category->id,
        ])->assertCreated()
            ->assertJsonPath('data.category_id', $category->id);

        $this->assertDatabaseHas('task', [
            'title' => 'Tugas pertama',
            'category_id' => $category->id,
        ]);
    }

    public function test_create_task_rejects_unknown_category(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/tasks', [
            'title' => 'Tugas pertama',
            'category_id' => (string) Str::uuid(),
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Validasi gagal')
            ->assertJsonStructure(['data' => ['category_id']]);
    }

    public function test_update_task_accepts_existing_category(): void
    {
        $user = User::factory()->create();
        $category = TaskCategory::factory()->create(['user_id' => $user->id]);
        $task = Task::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/v1/tasks/{$task->id}", [
            'category_id' => $category->id,
        ])->assertOk()
            ->assertJsonPath('data.category_id', $category->id);
    }

    public function test_index_includes_category_name(): void
    {
        $user = User::factory()->create();
        $category = TaskCategory::factory()->create(['user_id' => $user->id, 'name' => 'Welcome']);
        Task::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Tugas pertama',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/tasks')->assertOk()
            ->assertJsonPath('data.0.category.name', 'Welcome')
            ->assertJsonPath('data.0.category.id', $category->id);
    }

    public function test_index_filters_by_status(): void
    {
        $user = User::factory()->create();
        $category = TaskCategory::factory()->create(['user_id' => $user->id]);

        Task::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Aktif',
            'status' => 'pending',
        ]);
        Task::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Selesai',
            'status' => 'completed',
        ]);
        Task::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Sampah',
            'status' => 'trash',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/tasks?status=completed')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Selesai');

        $this->getJson('/api/v1/tasks?status=trash')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Sampah');

        $this->getJson('/api/v1/tasks?status=invalid')->assertStatus(422)
            ->assertJsonPath('message', 'Validasi gagal');
    }

    public function test_update_task_to_trash(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id, 'status' => 'pending']);
        Sanctum::actingAs($user);

        $this->patchJson("/api/v1/tasks/{$task->id}", [
            'status' => 'trash',
        ])->assertOk()
            ->assertJsonPath('data.status', 'trash');

        $this->assertDatabaseHas('task', ['id' => $task->id, 'status' => 'trash']);
    }
}
