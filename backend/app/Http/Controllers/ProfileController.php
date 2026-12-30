<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = $request->user();

        if (isset($data['username']) && User::where('username', $data['username'])->where('id', '!=', $user->id)->exists()) {
            return ApiResponse::make(422, 'Username sudah dipakai');
        }

        if (isset($data['email']) && User::where('email', $data['email'])->where('id', '!=', $user->id)->exists()) {
            return ApiResponse::make(422, 'Email sudah terdaftar');
        }

        $user->update($data);

        return ApiResponse::make(200, 'Profil diperbarui', $user->fresh());
    }

    public function password(UpdatePasswordRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (! Hash::check($data['old_password'], $request->user()->password_hash)) {
            return ApiResponse::make(422, 'Kata sandi lama salah');
        }

        $request->user()->update([
            'password_hash' => Hash::make($data['password']),
        ]);

        return ApiResponse::make(200, 'Kata sandi diperbarui');
    }
}
