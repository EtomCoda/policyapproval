<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PolicyStageTracker extends Model
{
    protected $fillable = [
        'policy_id',
        'stage_slug',
        'entered_at',
        'last_reminded_at',
        'reminder_count',
        'escalated_at',
        'resolved_at',
    ];

    protected $casts = [
        'entered_at' => 'datetime',
        'last_reminded_at' => 'datetime',
        'escalated_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }
}
