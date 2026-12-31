<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatusScheduleRule extends Model
{
    use HasFactory;

    public const CONTENT_TYPE_AUTO = 'auto';
    public const CONTENT_TYPE_TEXT = 'text';
    public const CONTENT_TYPE_IMAGE = 'image';
    public const CONTENT_TYPE_VIDEO = 'video';
    public const CONTENT_TYPE_AUDIO = 'audio';

    public const SELECTION_RANDOM = 'random';
    public const SELECTION_MANUAL = 'manual';
    public const SELECTION_SEQUENCE = 'sequence';

    public const SOURCE_ADMIN = 'admin';
    public const SOURCE_USER = 'user';
    public const SOURCE_BOTH = 'both';

    public const DAYS = [
        'saturday',
        'sunday',
        'monday',
        'tuesday',
        'wednesday',
        'thursday',
        'friday',
    ];

    protected $fillable = [
        'status_schedule_id',
        'status_category_id',
        'name',
        'days',
        'time',
        'content_type',
        'selection_mode',
        'content_source',
        'content_ids',
        'allow_fallback',
        'prevent_repeat_days',
        'is_active',
        'last_content_id',
        'last_run_at',
    ];

    protected $casts = [
        'days' => 'array',
        'content_ids' => 'array',
        'allow_fallback' => 'boolean',
        'prevent_repeat_days' => 'integer',
        'is_active' => 'boolean',
        'last_run_at' => 'datetime',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(StatusSchedule::class, 'status_schedule_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(StatusCategory::class, 'status_category_id');
    }

    public function lastContent(): BelongsTo
    {
        return $this->belongsTo(StatusContent::class, 'last_content_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(StatusPost::class);
    }
}
