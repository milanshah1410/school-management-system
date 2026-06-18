<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title', 'content', 'notice_number', 'publish_date', 'expiry_date',
        'target_audience', 'target_classes', 'is_pinned', 'created_by', 'status',
    ];

    protected function casts(): array
    {
        return [
            'publish_date' => 'date',
            'expiry_date' => 'date',
            'target_audience' => 'array',
            'target_classes' => 'array',
            'is_pinned' => 'boolean',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(NoticeAttachment::class);
    }
}
