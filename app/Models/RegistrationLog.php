<?php

namespace App\Models;

use App\Enums\RegistrationAction;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationLog extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'registration_id',
        'action',
        'from_category_id',
        'to_category_id',
        'notes',
        'actor_by',
        'related_request_id',
        'reason',
    ];

    protected $casts = [
        'action' => RegistrationAction::class,
        'created_at' => 'datetime',
    ];

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            UserRole::SuperAdmin->value => $query,
            UserRole::Admin->value => $query->whereHas('registration', function (Builder $registrationQuery) use ($user): void {
                $registrationQuery->whereIn('event_id', EventAdmin::query()
                    ->select('event_id')
                    ->where('admin_id', $user->id));
            }),
            UserRole::Runner->value => $query->whereHas('registration', function (Builder $registrationQuery) use ($user): void {
                $registrationQuery->where('runner_id', $user->id);
            }),
            default => $query->where('registration_id', '__no_access__'),
        };
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'registration_id', 'id');
    }

    public function fromCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'from_category_id', 'id');
    }

    public function toCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'to_category_id', 'id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_by', 'id');
    }

    public function relatedRequest(): BelongsTo
    {
        return $this->belongsTo(CategoryChangeRequest::class, 'related_request_id', 'id');
    }
}
