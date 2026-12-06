<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PolicyStatus extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];

    public function policies()
    {
        return $this->hasMany(Policy::class, 'status_id');
    }
}
