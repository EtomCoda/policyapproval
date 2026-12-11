<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PolicyVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'policy_id',
        'version_number',
        'title',
        'summary',
        'content',
        'change_summary',
        'review_type',
        'based_on_version_id',
        'submitted_by',
        'sponsor_id',
        'submitted_at',
        'published_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function policy()
    {
        return $this->belongsTo(Policy::class);
    }

    public function basedOnVersion()
    {
        return $this->belongsTo(self::class, 'based_on_version_id');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function sponsor()
    {
        return $this->belongsTo(User::class, 'sponsor_id');
    }

    public function approvals()
    {
        return $this->hasMany(PolicyApproval::class);
    }

    public function attachments()
    {
        return $this->hasMany(PolicyAttachment::class);
    }
}
