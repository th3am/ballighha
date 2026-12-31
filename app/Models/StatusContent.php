<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusContent extends Model
{
    use HasFactory;

    public const TYPE_TEXT = 'text';
    public const TYPE_IMAGE = 'image';
    public const TYPE_VIDEO = 'video';
    public const TYPE_AUDIO = 'audio';

    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_PRIVATE = 'private';

    protected $fillable = [
        'user_id',
        'status_category_id',
        'visibility',
        'type',
        'title',
        'body',
        'caption',
        'file_path',
        'file_url',
        'mime_type',
        'size_bytes',
        'is_active',
        'metadata',
        'religious_source_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'metadata' => 'array',
        'size_bytes' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(StatusCategory::class, 'status_category_id');
    }

    public function religiousSource(): BelongsTo
    {
        return $this->belongsTo(ReligiousSource::class);
    }

    public function scopeAvailableForUser(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user) {
            $query->where('visibility', self::VISIBILITY_PUBLIC)
                ->orWhere('user_id', $user->id);
        });
    }
}
