<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventAdmin extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    public function scopeFilter(Builder $query, array $filter): Builder
    {
        $query->when(($filter['search'] ?? null), function ($query) use ($filter) {
            $query->whereHas('admin', function ($query) use ($filter) {
                $query->where('name', 'like', '%'.$filter['search'].'%');
                $query->orWhere('email', 'like', '%'.$filter['search'].'%');
            });
        });

        unset($filter['search'], $filter['page'], $filter['per_page']);

        foreach ($filter as $key => $value) {
            $query->where($key, $value);
        }

        return $query;
    }

    protected $fillable = [
        'event_id',
        'admin_id',
        'permission',
    ];

    /**
     * Relasi ke Event
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id', 'id');
    }

    /**
     * Relasi ke User
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id', 'id');
    }
}
