<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task', function (Blueprint $table) {
            $table->foreignUuid('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        // Isi pemilik task lama dari kategori pemiliknya.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('
                UPDATE task
                JOIN `task-category` ON `task-category`.id = task.category_id
                SET task.user_id = `task-category`.user_id
                WHERE task.user_id IS NULL
            ');
        }

        Schema::table('task', function (Blueprint $table) {
            $table->uuid('user_id')->nullable(false)->change();
            $table->uuid('category_id')->nullable()->change();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE task MODIFY status ENUM('pending', 'in_progress', 'completed') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE task MODIFY status ENUM('pending', 'completed') NOT NULL DEFAULT 'pending'");
        }

        Schema::table('task', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
            $table->uuid('category_id')->nullable(false)->change();
        });
    }
};
