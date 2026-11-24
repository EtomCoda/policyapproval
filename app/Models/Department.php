<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'icon', 'hod_id'];

    // Cast hod_id to an array
    protected $casts = [
        'hod_id' => 'array',
    ];
}
