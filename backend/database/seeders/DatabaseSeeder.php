<?php

namespace Database\Seeders;

use App\Models\Icon;
use App\Models\Task;
use App\Models\TaskCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::create([
            'id' => (string) Str::uuid(),
            'username' => 'demo',
            'email' => 'demo@taskflow.test',
            'password_hash' => Hash::make('password123'),
        ]);

        $work = Icon::create([
            'id' => (string) Str::uuid(),
            'name' => 'work',
        ]);

        $personal = Icon::create([
            'id' => (string) Str::uuid(),
            'name' => 'personal',
        ]);

        $workCategory = TaskCategory::create([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Work',
            'icon_id' => $work->id,
        ]);

        TaskCategory::create([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Personal',
            'icon_id' => $personal->id,
        ]);

        Task::create([
            'id' => (string) Str::uuid(),
            'category_id' => $workCategory->id,
            'title' => 'Example task',
            'description' => 'Example description',
            'due_date' => now()->addDay(),
            'status' => 'pending',
            'completed_at' => null,
        ]);
    }
}
