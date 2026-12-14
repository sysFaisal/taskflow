<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Icon;
use App\Models\TaskCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return ApiResponse::make(200, 'Daftar kategori', $request->user()->categories()->latest()->get());
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $data = $request->validated();

        $duplicate = TaskCategory::where('user_id', $request->user()->id)
            ->where('name', $data['name'])
            ->exists();

        if ($duplicate) {
            return ApiResponse::make(422, 'Kategori sudah ada');
        }

        if (! empty($data['icon_id']) && ! Icon::whereKey($data['icon_id'])->exists()) {
            return ApiResponse::make(422, 'Icon tidak ditemukan');
        }

        $category = $request->user()->categories()->create($data);

        return ApiResponse::make(201, 'Kategori berhasil dibuat', $category);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $request->user()->categories()->findOrFail($id)->delete();

        return ApiResponse::make(200, 'Kategori dihapus');
    }
}
