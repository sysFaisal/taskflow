<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory, HasUuids;
    protected $table = 'task';

    protected $fillable = ['id', 'user_id', 'category_id', 'title', 'description', 'created_at', 'updated_at', 'due_date', 'status', 'completed_at'];
}
