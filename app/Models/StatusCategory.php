<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatusCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'user_id',
        'name',
        'slug',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function activeChildren(): HasMany
    {
        return $this->children()->where('is_active', true);
    }

    public function contents(): HasMany
    {
        return $this->hasMany(StatusContent::class, 'status_category_id');
    }

    public function scheduleRules(): HasMany
    {
        return $this->hasMany(StatusScheduleRule::class, 'status_category_id');
    }

    public function scopeAvailableForUser(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $query) => $query->whereNull('user_id')->orWhere('user_id', $user->id));
    }

    public function canManage(User $user): bool
    {
        return $this->user_id === $user->id || ($this->user_id === null && $user->isAdmin());
    }

    public function descendantsAndSelfIds(): array
    {
        $ids = [$this->id];

        $children = self::query()
            ->where('parent_id', $this->id)
            ->get(['id', 'parent_id']);

        foreach ($children as $child) {
            array_push($ids, ...$child->descendantsAndSelfIds());
        }

        return array_values(array_unique($ids));
    }
}
