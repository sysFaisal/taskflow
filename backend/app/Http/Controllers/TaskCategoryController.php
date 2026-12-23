<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateTaskCategory;
use App\Http\Responses\ApiResponse;
use App\Models\Icon;
use App\Models\TaskCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = TaskCategory::where('user_id', $request->user()->id)->get()->makeHidden(['user_id']);

        if ($data->isEmpty()) {
            return ApiResponse::make(200, 'Belum ada kategori', $data);
        }

        return ApiResponse::make(200, 'Daftar kategori', $data);
    }

    public function indexbyid(Request $request, string $id): JsonResponse
    {
        $category = $request->user()->categories()->find($id);

        if ($category == null) {
            return ApiResponse::make(404, 'Kategori tidak ditemukan', null);
        }

        return ApiResponse::make(200, 'Detail kategori', $category->makeHidden(['user_id']));
    }

    public function tasks(Request $request, string $id): JsonResponse
    {
        $category = $request->user()->categories()->find($id);

        if ($category == null) {
            return ApiResponse::make(404, 'Kategori tidak ditemukan', null);
        }

        $tasks = $category->tasks()->latest()->get();

        // protected $fillable = ['id', 'user_id', 'category_id', 'title', 'description', 'created_at', 'updated_at', 'due_date', 'status', 'completed_at'];
        if ($tasks->isEmpty()) {
            return ApiResponse::make(200, 'Belum ada task di kategori ini', $tasks->makeHidden(['user_id', 'category_id', 'description']));
        }

        return ApiResponse::make(200, 'Daftar task kategori', $tasks->makeHidden(['user_id', 'category_id', 'description']));
    }

    public function update(UpdateTaskCategory $request, string $id): JsonResponse
    {
        $category = $request->user()->categories()->find($id);

        if ($category == null) {
            return ApiResponse::make(404, 'Kategori tidak ditemukan', null);
        }

        $data = $request->validated();

        if (isset($data['name'])) {
            $duplicate = TaskCategory::where('user_id', $request->user()->id)
                ->where('name', $data['name'])
                ->whereKeyNot($category->id)
                ->exists();

            if ($duplicate) {
                return ApiResponse::make(422, 'Kategori sudah ada');
            }
        }

        if (! empty($data['icon_id']) && ! Icon::whereKey($data['icon_id'])->exists()) {
            return ApiResponse::make(422, 'Icon tidak ditemukan');
        }

        $category->update($data);

        return ApiResponse::make(200, 'Kategori berhasil diperbarui', $category->makeHidden(['user_id']));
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

        return ApiResponse::make(201, 'Kategori berhasil dibuat', $category->makeHidden(['user_id']));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $category = $request->user()->categories()->find($id);

        if ($category == null) {
            return ApiResponse::make(404, 'Kategori tidak ditemukan', null);
        }

        $category->delete();

        return ApiResponse::make(200, 'Kategori dihapus');
    }
}
