<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class Runner extends Model
{
    use HasFactory;

    protected $table = 'runners';

    // Konfigurasi Primary Key UUID Manual (mengikuti id milik user)
    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id', // ID disi nilai id dari User
        'gender',
        'date_of_birth',
        'id_card',
        'type_id_card',
        'blood_type',
    ];

    /**
     * Encrypt id_card saat diakses dan decrypt saat di-set
     */
    protected function idCard(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? Crypt::decryptString($value) : null,
            set: fn ($value) => $value ? Crypt::encryptString($value) : null,
        );
    }

    /**
     * Relasi balik ke User (1-to-1)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id', 'id');
    }

    /**
     * Relasi ke Emergency Contacts
     */
    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(EmergencyContact::class, 'runner_id', 'id');
    }
}
