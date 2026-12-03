<?php

namespace App\Models;

use App\Enums\RefundStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RefundRequest extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false; // Menggunakan UUID sebagai primary key

    protected $keyType = 'string'; // Tipe primary key adalah string (UUID)

    public $timestamps = false; // Menggunakan requested_at, reviewed_at, refunded_at manual

    protected $fillable = [
        'registration_id',
        'category_change_request_id',
        'reason',
        'refund_terms',
        'status',
        'refund_percentage',
        'refund_amount',
        'rejection_reason',
        'no_rekening',
        'provider',
        'account_holder_name',
        'is_event_cancellation',
        'requested_at',
        'reviewed_by',
        'reviewed_at',
        'refunded_at',
        'proof_path',
    ];

    protected $casts = [
        'status' => RefundStatus::class,
        'is_event_cancellation' => 'boolean',
        'refund_percentage' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'requested_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'registration_id', 'id');
    }

    public function categoryChangeRequest(): BelongsTo
    {
        return $this->belongsTo(CategoryChangeRequest::class, 'category_change_request_id', 'id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'id');
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class, 'refund_request_id', 'id');
    }
}
