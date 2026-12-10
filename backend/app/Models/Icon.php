<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Icon extends Model
{
    use HasFactory, HasUuids;

    public $timestamps = false;

    protected $table = 'icon';

    protected $fillable = ['id', 'name'];
}
