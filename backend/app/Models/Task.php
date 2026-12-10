<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $table = 'task';

    protected $fillable = ['id', 'category_id', 'title', 'description', 'created_at', 'updated_at', 'due_date', 'status', 'completed_at'];
}
