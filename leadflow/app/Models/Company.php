<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

// public_key and webhook_secret are not fillable.
#[Fillable(['name'])]
#[Hidden(['webhook_secret'])]
class Company extends Model
{
    use HasFactory;

    /** Every new company gets a public key automatically. */
    protected static function booted(): void
    {
        static::creating(function (Company $company) {
            $company->public_key ??= Str::lower(Str::random(24));
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['webhook_secret' => 'encrypted'];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * @return HasMany<Customer, $this>
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function whatsappTemplates(): HasMany
    {
        return $this->hasMany(WhatsappTemplate::class);
    }

    /**
     * @return HasMany<Invitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }
}
