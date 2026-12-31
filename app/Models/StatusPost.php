<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusPost extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'user_id',
        'whatsapp_session_id',
        'status_schedule_id',
        'status_schedule_rule_id',
        'status_content_id',
        'type',
        'scheduled_for',
        'published_at',
        'status',
        'gateway_status_id',
        'request_payload',
        'response_payload',
        'error',
        'attempts',
    ];

    protected $casts = [
        'scheduled_for' => 'datetime',
        'published_at' => 'datetime',
        'request_payload' => 'array',
        'response_payload' => 'array',
        'attempts' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function whatsappSession(): BelongsTo
    {
        return $this->belongsTo(WhatsappSession::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(StatusSchedule::class, 'status_schedule_id');
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(StatusScheduleRule::class, 'status_schedule_rule_id');
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(StatusContent::class, 'status_content_id');
    }
}
