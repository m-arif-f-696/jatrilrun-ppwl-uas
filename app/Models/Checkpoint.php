<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Checkpoint extends Model
{
    use HasUuids;

    protected $fillable = [
        'route_profile_id',
        'name',
        'km_location',
        'type',
        'cut_off_time',
        'notes',
        'elevation_m',
        'lat',
        'long',
    ];

    protected $casts = [
        'km_location' => 'decimal:2',
        'elevation_m' => 'integer',
        'lat' => 'decimal:8',
        'long' => 'decimal:8',
    ];

    public function routeProfile(): BelongsTo
    {
        return $this->belongsTo(RouteProfile::class);
    }
}
