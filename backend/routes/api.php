<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskCategoryController;
use App\Models\Task;
use App\Models\TaskCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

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

        Route::prefix('category')->group(function () {
            Route::get('/', [TaskCategoryController::class, 'index']);
            Route::get('/{id}', [TaskCategoryController::class, 'indexbyid']);
            Route::patch("/{id}", [TaskCategoryController::class, 'update']);
            Route::post('/', [TaskCategoryController::class, 'store']);
            Route::delete('/{id}', [TaskCategoryController::class, 'destroy']);
        });

        Route::prefix('tasks')->group(function () {
            Route::get('/', function (\Illuminate\Http\Request $request) {
                return \App\Http\Responses\ApiResponse::make(200, 'Daftar task', $request->user()->tasks()->latest()->get());
            });

            Route::post('/', function (Request $request) {
                $validated = $request->validate([
                    'title' => ['required', 'string', 'max:255'],
                    'description' => ['nullable', 'string'],
                    'status' => ['nullable', 'string', 'in:pending,in_progress,completed'],
                    'category_id' => ['nullable', Rule::exists(TaskCategory::class, 'id')],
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
                    'category_id' => ['nullable', Rule::exists(TaskCategory::class, 'id')],
                ]);

                $task->update($validated);

                return response()->json([
                    'message' => 'Task berhasil diperbarui',
                    'data' => $task->fresh(),
                ]);
            });

            Route::delete('/{id}', function (\Illuminate\Http\Request $request, string $id) {
                $request->user()->tasks()->findOrFail($id)->delete();

                return \App\Http\Responses\ApiResponse::make(200, 'Task dihapus');
                });

            });

            Route::get('/search', function (\Illuminate\Http\Request $request) {
                $keyword = trim((string) $request->query('q', ''));

                return \App\Http\Responses\ApiResponse::make(200, 'Hasil pencarian', [
                    'tasks' => $keyword === '' ? [] : $request->user()->tasks()->where(function ($query) use ($keyword) {
                        $query->where('title', 'like', "%{$keyword}%")
                            ->orWhere('description', 'like', "%{$keyword}%");
                    })->get(),
                    'lists' => $keyword === '' ? [] : $request->user()->categories()->where('name', 'like', "%{$keyword}%")->get(),
                ]);
            });
    });
});
