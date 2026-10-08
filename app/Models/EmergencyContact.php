<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmergencyContact extends Model
{
    use HasFactory, HasUuids; // Trait ini otomatis membuat UUID baru untuk 'id' contact

    protected $table = 'emergency_contacts';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'runner_id',
        'contact_name',
        'relationship',
        'phone_number',
    ];

    public function runner(): BelongsTo
    {
        return $this->belongsTo(Runner::class, 'runner_id', 'id');
    }
}
