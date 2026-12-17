<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserRole extends Model
{
    use HasFactory;

    /**
     * Roles the approval workflow depends on by name. These are seeded
     * by UserRoleSeeder and must not be renamed or deleted.
     */
    public const SYSTEM_ROLES = ['user', 'sponsor', 'assurance', 'management', 'admin', 'super-admin'];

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

    public function isSystem(): bool
    {
        return in_array($this->name, self::SYSTEM_ROLES, true);
    }
}
