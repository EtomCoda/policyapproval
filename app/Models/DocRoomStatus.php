<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocRoomStatus extends Model
{
    use HasFactory;

    protected $table = 'docroom_statuses';

    protected $fillable = ['name'];
}
