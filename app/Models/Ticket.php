<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'content',
        'department_id',
        'status_id',
        'files',
        'category_id',
        'title',
        'sub_categories', // Add sub_categories to fillable
        'assigned_admin_id', // Add assigned_admin_id to fillable
        'priority_id',
        'location_id',
    ];

    // Cast sub_categories to an array when retrieving from the database
    protected $casts = [
        'sub_categories' => 'array', // Automatically cast sub_categories to an array
    	'files' => 'array', // This is key for easy access later
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedAdmin()
    {
        return $this->belongsTo(User::class, 'assigned_admin_id');
    }

    public function responses()
    {
        return $this->hasMany(Response::class);
    }
    
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function priority()
    {
        return $this->belongsTo(Priority::class, 'priority_id');
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

	public function userRole()
	{
    	return $this->belongsTo(UserRole::class, 'user_role_id');
	}
}