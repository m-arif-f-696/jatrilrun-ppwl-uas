<?php

namespace App\Models;

use App\Services\Event\RouteGeoJsonService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class RouteProfile extends Model
{
    use HasUuids;

    protected $appends = ['geojson_url'];

    protected $fillable = [
        'category_id',
        'distance_km',
        'elevation_gain_m',
        'elevation_loss_m',
        'highest_point_m',
        'gpx_file',
        'geojson_synced_at',
    ];

    protected $casts = [
        'distance_km' => 'decimal:2',
        'elevation_gain_m' => 'integer',
        'elevation_loss_m' => 'integer',
        'highest_point_m' => 'integer',
        'geojson_synced_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function checkpoints(): HasMany
    {
        return $this->hasMany(Checkpoint::class);
    }

    public function getGeojsonUrlAttribute(): ?string
    {
        if ($this->geojson_synced_at === null) {
            return null;
        }

        $path = app(RouteGeoJsonService::class)->path($this);

        return Storage::disk('public')->url($path).'?v='.$this->geojson_synced_at->timestamp;
    }
}
