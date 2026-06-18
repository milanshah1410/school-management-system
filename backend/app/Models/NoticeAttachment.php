<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoticeAttachment extends Model
{
    protected $fillable = ['notice_id', 'file_name', 'file_path', 'file_type', 'file_size'];

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }
}
