<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsappSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'gateway_session_id',
        'whatsapp_number',
        'name',
        'status',
        'phone',
        'push_name',
        'connected_at',
        'last_active_at',
        'last_error',
    ];

    protected $casts = [
        'connected_at' => 'datetime',
        'last_active_at' => 'datetime',
    ];

    protected $hidden = [
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusSchedules(): HasMany
    {
        return $this->hasMany(StatusSchedule::class);
    }
}
