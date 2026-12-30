<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTask;
use App\Http\Requests\UpdateTask;
use App\Http\Responses\ApiResponse;
use App\Models\TaskCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:pending,in_progress,completed,trash'],
        ]);

        $query = $request->user()->tasks();

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $data = $query->with('category:id,name')->latest()->get()->makeHidden(['user_id']);

        return ApiResponse::make(200, 'Daftar semua task', $data);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $request->user()->tasks()->findOrFail($id)->delete();

        return ApiResponse::make(200, 'Task dihapus');
    }

    public function indexbytime(Request $request): JsonResponse
    {
        $data = $request->validate([
            'due' => ['required', 'in:today,week'],
        ]);

        $query = $request->user()->tasks();

        switch ($data['due']) {
            case 'today':
                $query->whereDate('due_date', now()->toDateString());
                break;

            case 'week':
                $query->whereBetween('due_date', [now(), now()->addDays(7)]);
                break;
        }

        return ApiResponse::make(200, 'Daftar task', $query->with('category:id,name')->latest()->get()->makeHidden(['category_id']));
    }


    public function indexbyid(Request $request, string $id): JsonResponse
    {

        $exits = $request->user()->tasks()->with('category:id,name')->find($id);

        if ($exits == null) {
            return ApiResponse::make(422, 'Task tidak ada');
        }

        return ApiResponse::make(200, 'Berhasil', $exits->makeHidden(['user_id']));
    }

    public function store(StoreTask $request): JsonResponse
    {

        $data = $request->validated();

        $exits = $request->user()->categories()->find($data['category_id']);

        if (!$exits) {
            return ApiResponse::make(422, 'Kategori tidak ada');
        }

        $data['user_id'] = $request->user()->id;
        $done = $exits->tasks()->create($data);
        $done->load('category:id,name');

        return ApiResponse::make(201, 'Task berhasil ditambahkan', $done->makeHidden(['user_id']));
    }

    public function update(UpdateTask $request, string $id): JsonResponse
    {
        $task = $request->user()->tasks()->findOrFail($id);

        $task->update($request->validated());
        $task = $task->fresh()->load('category:id,name');

        return ApiResponse::make(200, 'Task berhasil diperbarui', $task);
    }
}
