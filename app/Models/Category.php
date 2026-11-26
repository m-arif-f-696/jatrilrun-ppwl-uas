<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'event_id',
        'category_type_id',
        'price',
        'quota',
        'max_participant',
        'bib_last_number',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quota' => 'integer',
    ];

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $query->whereHas('event', fn ($q) => $q->visibleTo($user));
    }

    /**
     * Relasi ke Event
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id', 'id');
    }

    /**
     * Relasi ke CategoryType
     */
    public function categoryType(): BelongsTo
    {
        return $this->belongsTo(CategoryType::class, 'category_type_id', 'id');
    }

    /**
     * Relasi ke MandatoryGear
     */
    public function mandatoryGears(): HasMany
    {
        return $this->hasMany(MandatoryGear::class, 'category_id', 'id');
    }

    /**
     * Relasi ke RouteProfile
     */
    public function routeProfiles(): HasMany
    {
        return $this->hasMany(RouteProfile::class, 'category_id', 'id');
    }
}
