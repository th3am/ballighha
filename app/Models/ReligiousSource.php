<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReligiousSource extends Model
{
    protected $fillable = [
        'kind', 'provider', 'source_id', 'title', 'text', 'grade',
        'attribution', 'reference', 'source_url', 'details', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'details' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function renderings(): HasMany
    {
        return $this->hasMany(StatusContent::class);
    }
}
