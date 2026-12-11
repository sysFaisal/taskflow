<?php

use App\Http\Controllers\AuthController;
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

        Route::patch('/user/profile', function () {
            // TODO: perbarui data profil
        });

        Route::put('/user/password', function () {
            // TODO: perbarui kata sandi
        });

        Route::get('/tasks', function () {
            // TODO: tampilkan seluruh daftar task user
        });

        Route::post('/tasks', function () {
            // TODO: tambahkan data task baru
        });

        Route::match(['put', 'patch'], '/tasks/{id}', function () {
            // TODO: ubah detail atau status task
        });

        Route::delete('/tasks/{id}', function () {
            // TODO: hapus data task
        });

        Route::get('/search', function () {
            // TODO: cari task dan Lists berdasarkan kata kunci
        });

        Route::post('/category', function () {
            // TODO: tambahkan kategori baru
        });

        Route::get('/category', function () {
            // TODO: tampilkan seluruh kategori terdaftar
        });

        Route::delete('/category/{id}', function () {
            // TODO: hapus kategori
        });
    });
});
