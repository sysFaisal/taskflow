<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE task MODIFY status ENUM('pending', 'in_progress', 'completed', 'trash') NOT NULL DEFAULT 'pending'");

            return;
        }

        Schema::table('task', function (Blueprint $table) {
            $table->enum('status', ['pending', 'in_progress', 'completed', 'trash'])->default('pending')->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE task MODIFY status ENUM('pending', 'in_progress', 'completed') NOT NULL DEFAULT 'pending'");

            return;
        }

        Schema::table('task', function (Blueprint $table) {
            $table->enum('status', ['pending', 'in_progress', 'completed'])->default('pending')->change();
        });
    }
};
