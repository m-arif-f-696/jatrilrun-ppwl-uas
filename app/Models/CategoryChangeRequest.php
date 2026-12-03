<?php

namespace App\Models;

use App\Enums\CategoryChangeStatus;
use App\Enums\CategoryChangeType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CategoryChangeRequest extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'registration_id',
        'type',
        'from_category_id',
        'to_category_id',
        'status',
        'price_difference',
        'target_slot_reserved_until',
        'reviewed_by',
        'reviewed_at',
        'reason',
    ];

    protected $casts = [
        'status' => CategoryChangeStatus::class,
        'type' => CategoryChangeType::class,
        'price_difference' => 'decimal:2',
        'target_slot_reserved_until' => 'datetime',
        'created_at' => 'datetime',
        'reviewed_at' => 'datetime',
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'category_change_request_id', 'id');
    }

    public function refundRequest(): HasOne
    {
        return $this->hasOne(RefundRequest::class, 'category_change_request_id', 'id');
    }
}
