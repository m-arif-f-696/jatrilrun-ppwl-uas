<?php

namespace App\Models;

use App\Enums\RegistrationAction;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationLog extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'registration_id',
        'action',
        'from_category_id',
        'to_category_id',
        'notes',
        'actor_by',
        'related_request_id',
        'reason',
    ];

    protected $casts = [
        'action' => RegistrationAction::class,
        'created_at' => 'datetime',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'registration_id', 'id');
    }

    public function fromCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'from_category_id', 'id');
    }

    public function toCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'to_category_id', 'id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_by', 'id');
    }

    public function relatedRequest(): BelongsTo
    {
        return $this->belongsTo(CategoryChangeRequest::class, 'related_request_id', 'id');
    }
}
