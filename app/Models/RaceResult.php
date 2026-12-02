<?php

namespace App\Models;

use App\Enums\RaceResultStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaceResult extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false; // Menggunakan UUID sebagai primary key

    protected $keyType = 'string'; // Tipe primary key adalah string (UUID)

    protected $fillable = [
        'registration_id',
        'status',
        'finish_time_seconds',
        'overall_rank',
        'category_rank',
    ];

    protected $casts = [
        'status' => RaceResultStatus::class,
        'finish_time_seconds' => 'integer',
        'overall_rank' => 'integer',
        'category_rank' => 'integer',
    ];

    /**
     * Waktu finish dalam format HH:MM:SS; jam bisa lebih dari 24 (mis. 31:05:12).
     *
     * @return Attribute<string|null, never>
     */
    protected function formattedFinishTime(): Attribute
    {
        return Attribute::get(function (): ?string {
            $seconds = $this->finish_time_seconds;

            if ($seconds === null) {
                return null;
            }

            return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
        });
    }

    /**
     * Relasi balik ke Registrations
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'registration_id', 'id');
    }
}
