<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    protected $fillable = [
        'department_id',
        'parent_category_id',
        'category_name',
        'category_description',
    	'icon',
        'created_by',
    ];

    // Relationship with Department
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    // Relationship with Parent Category
    public function parentCategory()
    {
        return $this->belongsTo(Category::class, 'parent_category_id');
    }

    // Relationship with User (Created By)
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Relationship with Subcategories
    public function subcategories()
    {
        return $this->hasMany(Category::class, 'parent_category_id');
    }

    // Technicians assigned to this category
    public function users()
    {
        return $this->belongsToMany(User::class, 'category_user')->withTimestamps();
    }
}
