<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;
    protected $fillable = [
        'parent_location_id',
        'name',
        'description',
        'status',
        'created_by',
        'updated_by',
    ];
}
