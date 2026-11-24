<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DocRoomRequest extends Model
{
    use HasFactory;

    protected $table = 'docroom_requests';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected $fillable = [
        'uuid',
        'user_id',
        'requester_name',
        'requester_email',
        'programme_title',
        'department_id',
        'department_other',
        'purpose',
        'job_types',
        'total_pages',
        'total_copies',
        'paper_type',
        'paper_output',
        'remark',
        'pickup_preference',
        'consent',
        'status_id',
        'assigned_staff_id',
        'reference',
    ];

    protected $casts = [
        'job_types' => 'array',
        'paper_output' => 'array',
        'consent' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedStaff()
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function status()
    {
        return $this->belongsTo(DocRoomStatus::class, 'status_id');
    }

    public function attachments()
    {
        return $this->hasMany(DocRoomAttachment::class, 'docroom_request_id');
    }
}
