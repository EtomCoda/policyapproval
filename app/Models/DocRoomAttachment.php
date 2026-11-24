<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocRoomAttachment extends Model
{
    use HasFactory;

    protected $table = 'docroom_attachments';

    protected $fillable = [
        'docroom_request_id',
        'path',
        'original_name',
        'mime',
        'size',
    ];

    public function docRoomRequest()
    {
        return $this->belongsTo(DocRoomRequest::class, 'docroom_request_id');
    }
}
