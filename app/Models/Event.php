<?php

namespace App\Models;

use App\Enums\UserRole;
use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use HasFactory, HasUuids, Sluggable, SoftDeletes;

    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'name',
            ],
        ];
    }

    protected array $filterable = ['status', 'type', 'organizer_id'];

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $query->when($filters['search'] ?? null, fn ($q, $s) => $q->whereLike('name', "%{$s}%")
        );

        foreach ($this->filterable as $column) {
            if (! empty($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }

        // bulan pelaksanaan (1-12) dari tanggal mulai
        $query->when($filters['month'] ?? null, fn ($q, $month) => $q->whereMonth('start_date', $month));

        // fase pelaksanaan, dihitung dari tanggal
        $query->when($filters['phase'] ?? null, function ($q, $phase) {
            $q->whereIn('status', ['published', 'completed']);

            match ($phase) {
                'upcoming' => $q->where('start_date', '>', now()),
                'ongoing' => $q->where('start_date', '<=', now())->where('end_date', '>=', now()),
                'completed' => $q->where('end_date', '<', now()),
                default => null,
            };
        });

        return $query;
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user?->role === UserRole::SuperAdmin->value) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->whereIn('status', ['published', 'completed']);

            if ($user?->role === UserRole::Admin->value) {
                $q->orWhereHas('admins', function ($q) use ($user) {
                    $q->where('admin_id', $user->id);
                });
            }

            // Belum ada untuk registration

            if ($user?->role === UserRole::Runner->value) {
                $q->orWhere(fn ($c) => $c->where('status', 'cancelled')
                    ->whereHas('registrations', fn ($r) => $r->where('runner_id', $user->id)));
            }
        });
    }

    // ikut tampil di response, FE tidak perlu menghitung
    public function getPhaseAttribute(): string
    {
        if ($this->status === 'cancelled') {
            return 'cancelled';
        }
        if ($this->status === 'draft') {
            return 'draft';
        }

        if ($this->status === 'completed') {
            return 'completed';
        }

        // tanggal belum diisi (event parsial): anggap belum dimulai
        if ($this->start_date === null || $this->end_date === null) {
            return 'upcoming';
        }

        return match (true) {
            now()->lt($this->start_date) => 'upcoming',
            now()->lte($this->end_date) => 'ongoing',
            default => 'completed',
        };
    }

    public function getRegistrationPhaseAttribute(): string
    {
        // event yang tidak published (draft/cancelled) tidak menerima pendaftaran
        if ($this->status !== 'published') {
            return 'closed';
        }

        if (! $this->registration_open_at || ! $this->registration_close_at) {
            return 'not_open';
        }

        return match (true) {
            now()->lt($this->registration_open_at) => 'not_open',
            now()->lte($this->registration_close_at) => 'open',
            default => 'closed',
        };
    }

    protected $appends = ['phase', 'registration_phase'];

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'organizer_id',
        'name',
        'slug',
        'type',
        'start_date',
        'end_date',
        'start_location',
        'latitude',
        'longitude',
        'description',
        'banner_image',
        'refund_terms',
        'refund_percentage',
        'status',
        'created_by',
        'registration_open_at',
        'registration_close_at',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'refund_terms' => 'datetime',
        'refund_percentage' => 'decimal:2',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'registration_open_at' => 'datetime',
        'registration_close_at' => 'datetime',
    ];

    /**
     * Relasi ke Organizer
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class, 'organizer_id', 'id');
    }

    /**
     * Relasi ke User pembuat event
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Relasi ke EventAdmin
     */
    public function admins(): HasMany
    {
        return $this->hasMany(EventAdmin::class, 'event_id', 'id');
    }

    /**
     * Relasi ke Category
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'event_id', 'id');
    }

    public function mandatoryGears(): HasMany
    {
        return $this->hasMany(MandatoryGear::class, 'event_id', 'id');
    }

    public function gallery(): HasOne
    {
        return $this->hasOne(Gallery::class, 'event_id', 'id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'event_id', 'id');
    }
}
