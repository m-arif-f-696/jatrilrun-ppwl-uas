<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Registration extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'runner_id',
        'event_id',
        'category_id',
        'bib_number',
        'status',
        'slot_reserved_until',
    ];

    protected $casts = [
        'slot_reserved_until' => 'datetime',
        'status' => RegistrationStatus::class,
    ];

    public function runner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'runner_id', 'id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id', 'id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function categoryChangeRequests(): HasMany
    {
        return $this->hasMany(CategoryChangeRequest::class, 'registration_id', 'id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(RegistrationLog::class, 'registration_id', 'id');
    }

    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class, 'registration_id', 'id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'registration_id', 'id');
    }

    public function refundRequests(): HasMany
    {
        return $this->hasMany(RefundRequest::class, 'registration_id', 'id');
    }

    public function raceResult(): HasOne
    {
        return $this->hasOne(RaceResult::class, 'registration_id', 'id');
    }
}
