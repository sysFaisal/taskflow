<?php

namespace App\Http\Requests;

use App\Models\TaskCategory;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTask extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'icon_id' => ['nullable', 'uuid'],
            'status' => ['nullable', 'string', 'in:pending,in_progress,completed,trash'],
            'category_id' => ['required', Rule::exists(TaskCategory::class, 'id')],
            'due_date' => ['nullable', 'date', 'after_or_equal:now'],
        ];
    }
}
