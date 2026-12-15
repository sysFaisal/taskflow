<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskCategoryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/user', function (Request $request) {
            return $request->user();
        });

        Route::patch('/user/profile', [ProfileController::class, 'update']);

        Route::put('/user/password', [ProfileController::class, 'password']);

        Route::prefix('tasks')->group(function () {
            Route::get('/', function () {
                // TODO: tampilkan seluruh daftar task user
            });

            Route::post('/', function (Request $request) {
                $validated = $request->validate([
                    'title' => ['required', 'string', 'max:255'],
                    'description' => ['nullable', 'string'],
                    'status' => ['nullable', 'string', 'in:pending,in_progress,completed'],
                    'category_id' => ['nullable', 'exists:task_categories,id'],
                ]);

                $task = $request->user()->tasks()->create([
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'] ?? 'pending',
                    'category_id' => $validated['category_id'] ?? null,
                ]);

                return response()->json([
                    'message' => 'Task berhasil ditambahkan',
                    'data' => $task,
                ], 201);
            });

            Route::match(['put', 'patch'], '/{id}', function (Request $request, string $id) {
                $task = Task::where('id', $id)
                    ->where('user_id', $request->user()->id)
                    ->firstOrFail();

                $validated = $request->validate([
                    'title' => ['sometimes', 'required', 'string', 'max:255'],
                    'description' => ['nullable', 'string'],
                    'status' => ['nullable', 'string', 'in:pending,in_progress,completed'],
                    'category_id' => ['nullable', 'exists:task_categories,id'],
                ]);

                $task->update($validated);

                return response()->json([
                    'message' => 'Task berhasil diperbarui',
                    'data' => $task->fresh(),
                ]);
            });

            Route::delete('/{id}', function () {
                // TODO: hapus data task
            });
        });

        Route::get('/search', function () {
            // TODO: cari task dan Lists berdasarkan kata kunci
        });

        Route::prefix('category')->group(function () {
            Route::get('/', [TaskCategoryController::class, 'index']);

            Route::post('/', [TaskCategoryController::class, 'store']);

            Route::delete('/{id}', [TaskCategoryController::class, 'destroy']);
        });
    });
});
