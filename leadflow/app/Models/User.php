<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/*
 * Mass assignment protection: only these columns can be filled via create()/fill().
 * company_id and role are deliberately NOT here; services set them explicitly
 * so a crafted request can never promote itself to admin.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens;
    use HasFactory;
    use Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'role' => UserRole::class,
            // No 'hashed' cast on purpose: passwords are hashed explicitly with
            // the Hash facade in the service layer, so it is obvious where it happens.

            // "encrypted" casts use APP_KEY: the DB only ever holds ciphertext.
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<LoginHistory, $this>
     */
    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    /** 2FA only counts as enabled once the user has confirmed a code. */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** URL of the avatar, or null. "v" changes with the file, so browsers refetch it. */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path === null
            ? null
            : route('users.avatar', ['user' => $this, 'v' => substr(md5($this->avatar_path), 0, 8)]);
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }
}
