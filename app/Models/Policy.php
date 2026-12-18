<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Policy extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'policy_code',
        'title',
        'summary',
        'content',
        'owner_id',
        'department_id',
        'category_id',
        'policy_type_id',
        'status_id',
        'effective_date',
        'review_date',
        'archived_at',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'review_date' => 'date',
        'archived_at' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Policy $policy) {
            $policy->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function category()
    {
        return $this->belongsTo(PolicyCategory::class, 'category_id');
    }

    public function policyType()
    {
        return $this->belongsTo(PolicyType::class, 'policy_type_id');
    }

    public function status()
    {
        return $this->belongsTo(PolicyStatus::class, 'status_id');
    }

    public function versions()
    {
        return $this->hasMany(PolicyVersion::class)->orderByDesc('version_number');
    }

    public function currentVersion()
    {
        return $this->hasOne(PolicyVersion::class)->latestOfMany('version_number');
    }

    public function publishedVersion()
    {
        return $this->hasOne(PolicyVersion::class)
            ->ofMany(['version_number' => 'MAX'], function ($query) {
                $query->whereNotNull('published_at');
            });
    }

    public function attachments()
    {
        return $this->hasMany(PolicyAttachment::class);
    }

    public function auditEvents()
    {
        return $this->hasMany(PolicyAuditEvent::class)->latest();
    }
}
