<?php

namespace App\Models;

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
        'finish_time',
        'overall_rank',
        'category_rank',
    ];

    protected $casts = [
        'overall_rank'  => 'integer',
        'category_rank' => 'integer',
    ];

    /**
     * Relasi balik ke Registrations
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'registration_id', 'id');
    }
}