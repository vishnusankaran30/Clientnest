<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row per email address: the HASH of the latest reset token.
 * The table ships with Laravel's first migration.
 *
 * Nothing here is mass assignable; PasswordResetService sets each column itself.
 */
class PasswordResetToken extends Model
{
    public const UPDATED_AT = null;

    public $incrementing = false;

    // The primary key is the email string, not an auto-incrementing id.
    protected $primaryKey = 'email';

    protected $keyType = 'string';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
