<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'department_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Department this user belongs to (null for super_admin).
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Check if user is the web manager with full access.
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    /**
     * Per-event registration access granted by Super Admin.
     */
    public function eventRegistrationAccess(): HasMany
    {
        return $this->hasMany(EventRegistrationAccess::class);
    }

    public function hasGrantedEventRegistrationAccess(): bool
    {
        return $this->eventRegistrationAccess()->exists();
    }

    /**
     * Whether this user may open the Event Registrations module in the sidebar.
     */
    public function canAccessEventRegistrationsModule(): bool
    {
        if ($this->isSuperAdmin() || $this->can('event_registrations.view')) {
            return true;
        }

        return $this->hasGrantedEventRegistrationAccess();
    }

    /**
     * View/export registrations: Super Admin or explicit grant on this event (not role-based).
     */
    public function canViewRegistrationsForEvent(Event $event): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return EventRegistrationAccess::query()
            ->where('event_id', $event->id)
            ->where('user_id', $this->id)
            ->exists();
    }
}
