<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaskCategory extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'task-category';

    protected $fillable = ['id',
        'user_id',
        'name',
        'icon_id',
        'created_at',
        'updated_at',
    ];
}
