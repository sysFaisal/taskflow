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
}
