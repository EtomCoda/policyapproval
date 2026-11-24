<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Response extends Model
{
    use HasFactory;

    protected $fillable = ['ticket_id','user_id', 'content', 'files'];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

	public function user()
    {
        return $this->belongsTo(User::class);
    }

	protected $casts = [
   	 'files' => 'array',
	];
}
