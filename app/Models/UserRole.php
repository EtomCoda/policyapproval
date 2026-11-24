<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserRole extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'is_admin'];
    protected $casts = [
        'is_admin' => 'boolean',
    ];
    public function users()
    {
        return $this->hasMany(User::class, 'user_role_id');
    }
    public function isAdmin()
    {
        return $this->is_admin;
    }
}
