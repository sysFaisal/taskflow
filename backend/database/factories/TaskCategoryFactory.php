<?php

namespace Database\Factories;

use App\Models\Icon;
use App\Models\TaskCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TaskCategory>
 */
class TaskCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'user_id' => User::factory()->create()->id,
            'name' => fake()->unique()->word(),
            'icon_id' => Icon::factory()->create()->id,
        ];
    }
}
