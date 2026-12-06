<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PolicyCategory extends Model
{
    use HasFactory;

    protected $fillable = ['parent_id', 'name', 'slug'];

    public function parent()
    {
        return $this->belongsTo(PolicyCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(PolicyCategory::class, 'parent_id');
    }

    public function policies()
    {
        return $this->hasMany(Policy::class, 'category_id');
    }
}
