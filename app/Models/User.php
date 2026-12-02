<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'profile_status',
        'avatar',
        'email_verified_at',
        'phone_number',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'profile_status' => 'boolean',
        ];
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new QueuedResetPassword($token));
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function runner(): HasOne
    {
        return $this->hasOne(Runner::class, 'id', 'id');
    }

    /**
     * Relasi ke OrganizerAdmin (1 User bisa jadi admin di banyak Organizer)
     */
    public function organizerAdmins(): HasMany
    {
        return $this->hasMany(OrganizerAdmin::class, 'admin_id', 'id');
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Relasi ke Event (1 User bisa membuat banyak Event)
     */
    public function createdEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'created_by', 'id');
    }

    /**
     * Relasi ke EventAdmin (1 User bisa menjadi admin di banyak Event)
     */
    public function eventAdmins(): HasMany
    {
        return $this->hasMany(EventAdmin::class, 'admin_id', 'id');
    }

    /**
     * Relasi ke Registrations (User sebagai Runner yang mendaftar)
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'runner_id', 'id');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id', 'id');
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class, 'user_id', 'id');
    }

    /**
     * Relasi ke CategoryChangeRequests (User sebagai Admin yang mereview pengajuan ganti kategori)
     */
    public function reviewedCategoryChanges(): HasMany
    {
        return $this->hasMany(CategoryChangeRequest::class, 'reviewed_by', 'id');
    }

    /**
     * Relasi ke RegistrationLogs (User sebagai Actor yang melakukan tindakan/aksi di log)
     */
    public function registrationLogs(): HasMany
    {
        return $this->hasMany(RegistrationLog::class, 'actor_by', 'id');
    }

    /**
     * Relasi ke Tickets (User sebagai Admin yang melakukan check-in tiket)
     */
    public function checkedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'checked_by', 'id');
    }

    public function verifiedTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'verified_by', 'id');
    }

    public function reviewedRefunds(): HasMany
    {
        return $this->hasMany(RefundRequest::class, 'reviewed_by', 'id');
    }

    public function receivedNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id', 'id');
    }
}
