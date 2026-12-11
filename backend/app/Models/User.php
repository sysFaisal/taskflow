<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class User extends Model
{
    use HasApiTokens, HasFactory, HasUuids;
    protected $table = 'users';
    protected $fillable = ['id','username', 'email', 'password_hash', 'created_at', 'updated_at'];
}
