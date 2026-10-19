<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organizer extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'logo',
        'description',
        'email',
        'phone_number',
    ];

    /**
     * Relasi ke OrganizerAdmin (1 Organizer bisa punya banyak Admin)
     */
    public function admins(): HasMany
    {
        return $this->hasMany(OrganizerAdmin::class, 'organizer_id', 'id');
    }

    /**
     * Relasi ke Event (1 organizer bisa membuat banyak event)
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'organizer_id', 'id');
    }
}
