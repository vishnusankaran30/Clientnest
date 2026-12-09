<?php

namespace App\Enums;

/**
 * Roles a user can have inside a company.
 *
 * A backed enum stores a plain string in the database ("admin"/"sales")
 * but gives us type-safe values in PHP.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Sales = 'sales';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
