<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatusSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'whatsapp_session_id',
        'name',
        'timezone',
        'is_active',
        'starts_at',
        'ends_at',
        'max_posts_per_day',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'max_posts_per_day' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function whatsappSession(): BelongsTo
    {
        return $this->belongsTo(WhatsappSession::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(StatusScheduleRule::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(StatusPost::class);
    }
}
