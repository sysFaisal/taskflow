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
        Route::post('/logout', function () {
            // TODO: akhiri sesi & cabut token aktif
        });

        Route::get('/user', function (Request $request) {
            return $request->user();
        });

        Route::patch('/user/profile', [ProfileController::class, 'update']);

        Route::put('/user/password', function () {
            // TODO: perbarui kata sandi
        });

        Route::prefix('tasks')->group(function () {
            Route::get('/', function () {
                // TODO: tampilkan seluruh daftar task user
            });

            Route::post('/', function () {
                // TODO: tambahkan data task baru
            });

            Route::match(['put', 'patch'], '/{id}', function () {
                // TODO: ubah detail atau status task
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
