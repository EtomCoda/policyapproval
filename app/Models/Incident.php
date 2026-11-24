<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    protected $fillable = [
        'user_id',
        'department_id',
        'unit',
        'location',
        'incident_date',
        'incident_time',
        'incident_details',
        'immediate_actions',
        'outcome',
        'recommendation',
        'files',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'files' => 'array',
        'incident_date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
