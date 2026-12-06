<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PolicyAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'policy_id',
        'policy_version_id',
        'uploaded_by',
        'name',
        'disk',
        'path',
        'mime_type',
        'size',
    ];

    public function policy()
    {
        return $this->belongsTo(Policy::class);
    }

    public function policyVersion()
    {
        return $this->belongsTo(PolicyVersion::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
