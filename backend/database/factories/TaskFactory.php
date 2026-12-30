<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        $category = TaskCategory::factory()->create();

        return [
            'id' => (string) Str::uuid(),
            'user_id' => $category->user_id,
            'category_id' => $category->id,
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'created_at' => now(),
            'updated_at' => null,
            'due_date' => fake()->dateTimeBetween('now', '+7 days'),
            'status' => fake()->randomElement(['pending', 'completed']),
            'completed_at' => null,
        ];
    }
}
