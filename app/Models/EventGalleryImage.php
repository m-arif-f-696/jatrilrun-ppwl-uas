<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventGalleryImage extends Model
{
    use HasUuids;

    protected $table = 'gallery_images';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'gallery_id',
        'uploaded_by',
        'image_path',
        'caption',
    ];

    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
