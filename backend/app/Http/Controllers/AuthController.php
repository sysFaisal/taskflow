<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $username = $request->validated('username');
        $email = $request->validated('email');
        $password = $request->validated('password');

        if (User::where('email', $email)->exists()) {
            return ApiResponse::make(422, 'Email sudah terdaftar');
        }

        if (User::where('username', $username)->exists()) {
            return ApiResponse::make(422, 'Username sudah dipakai');
        }

        $user = User::create([
            'username' => $username,
            'email' => $email,
            'password_hash' => Hash::make($password),
        ]);

        $user->categories()->createMany([
            ['name' => 'Welcome'],
            ['name' => 'Study'],
            ['name' => 'Work'],
        ]);

        $token = $user->createToken('auth')->plainTextToken;

        return ApiResponse::make(201, 'Registrasi berhasil', [
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $email = $request->validated('email');
        $password = $request->validated('password');

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password_hash)) {
            return ApiResponse::make(401, 'Email atau password salah');
        }

        $token = $user->createToken('auth')->plainTextToken;

        return ApiResponse::make(200, 'Login berhasil', [
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::make(200, 'Logout berhasil');
    }
}
