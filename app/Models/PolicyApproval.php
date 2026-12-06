<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PolicyApproval extends Model
{
    use HasFactory;

    protected $fillable = [
        'policy_version_id',
        'stage',
        'approver_id',
        'decision',
        'comments',
        'decided_at',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
    ];

    public function policyVersion()
    {
        return $this->belongsTo(PolicyVersion::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
