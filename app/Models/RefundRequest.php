<?php

namespace App\Models;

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
        'reason',
        'status',
        'refund_percentage',
        'refund_amount',
        'no_rekening',
        'provider',
        'requested_at',
        'reviewed_by',
        'reviewed_at',
        'refunded_at',
    ];

    protected $casts = [
        'refund_percentage' => 'decimal:2',
        'refund_amount'     => 'decimal:2',
        'requested_at'      => 'datetime',
        'reviewed_at'       => 'datetime',
        'refunded_at'       => 'datetime',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'registration_id', 'id');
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