<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false; // Menggunakan UUID sebagai primary key

    protected $keyType = 'string'; // Tipe primary key adalah string (UUID)

    protected $fillable = [
        'registration_id',
        'refund_request_id',
        'category_change_request_id',
        'transaction_type',
        'direction',
        'amount',
        'payment_method',
        'payment_status',
        'expired',
        'proof_path',
        'verified_by',
        'verified_at',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expired' => 'datetime',
        'verified_at' => 'datetime',
        'transaction_type' => TransactionType::class,
        'direction' => TransactionDirection::class,
        'payment_status' => PaymentStatus::class,
        'payment_method' => PaymentMethod::class,
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'registration_id', 'id');
    }

    public function refundRequest(): BelongsTo
    {
        return $this->belongsTo(RefundRequest::class, 'refund_request_id', 'id');
    }

    public function categoryChangeRequest(): BelongsTo
    {
        return $this->belongsTo(CategoryChangeRequest::class, 'category_change_request_id', 'id');
    }

    public function verifiedByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by', 'id');
    }
}
