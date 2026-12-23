<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskCategoryController;
use App\Http\Controllers\TaskController;
use App\Http\Responses\ApiResponse;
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

        Route::prefix('category')->group(function () {
            Route::get('/', [TaskCategoryController::class, 'index']);
            Route::post('/', [TaskCategoryController::class, 'store']);

            Route::get('/{id}', [TaskCategoryController::class, 'indexbyid']);
            Route::patch('/{id}', [TaskCategoryController::class, 'update']);
            Route::delete('/{id}', [TaskCategoryController::class, 'destroy']);

            Route::get('/{id}/tasks', [TaskCategoryController::class, 'tasks']);
        });

        Route::prefix('tasks')->group(function () {
            Route::post('/', [TaskController::class, 'store']);
            Route::get('/', [TaskController::class, 'indexbytime']);

            Route::get('/{id}', [TaskController::class, 'indexbyid']);
            Route::patch('/{id}', [TaskController::class, 'update']);
            Route::delete('/{id}', [TaskController::class, 'destroy']);
        });

        Route::get('/search', function (Request $request) {
            $keyword = trim((string) $request->query('q', ''));

            return ApiResponse::make(200, 'Hasil pencarian', [
                'tasks' => $keyword === '' ? [] : $request->user()->tasks()->where(function ($query) use ($keyword) {
                    $query->where('title', 'like', "%{$keyword}%")
                        ->orWhere('description', 'like', "%{$keyword}%");
                })->get(),
                'lists' => $keyword === '' ? [] : $request->user()->categories()->where('name', 'like', "%{$keyword}%")->get(),
            ]);
        });
    });
});
