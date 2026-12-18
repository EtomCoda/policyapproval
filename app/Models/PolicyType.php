<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PolicyType extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description'];

    public function policies()
    {
        return $this->hasMany(Policy::class, 'policy_type_id');
    }
}
