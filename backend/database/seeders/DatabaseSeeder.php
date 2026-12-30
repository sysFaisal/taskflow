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
        User::factory()->count(5)->create();
        Icon::factory()->count(5)->create();
        TaskCategory::factory()->count(5)->create();
        Task::factory()->count(10)->create();
    }
}
