<?php

namespace App\Models;

use App\Enums\MemberType;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A university member or an officer.
 *
 * `role` and `member_type` are deliberately NOT mass assignable: registration
 * sets them explicitly so a request can never promote itself to officer (FR-01).
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
            'role' => Role::class,
            'member_type' => MemberType::class,
        ];
    }

    /**
     * Reports submitted by this user.
     *
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Claims submitted by this user.
     *
     * @return HasMany<Claim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /**
     * In-app notifications addressed to this user.
     *
     * Named differently from Laravel's own `notifications()` relation, which
     * belongs to the Notifiable trait and uses a different table layout.
     *
     * @return HasMany<UserNotification, $this>
     */
    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }

    /**
     * Whether the user is an officer.
     */
    public function isOfficer(): bool
    {
        return $this->role === Role::Officer;
    }

    /**
     * Whether the user is a regular member (student, teacher or tutor).
     */
    public function isMember(): bool
    {
        return $this->role === Role::Member;
    }
}
