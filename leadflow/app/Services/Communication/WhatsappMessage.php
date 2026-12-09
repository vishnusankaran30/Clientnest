<?php

namespace App\Services\Communication;

use App\Models\User;

/** Fills the placeholders of a WhatsApp template. */
class WhatsappMessage
{
    public const PLACEHOLDERS = [
        '{name}' => 'the person being messaged',
        '{company}' => 'your company',
        '{user}' => 'your name',
    ];

    public static function render(string $body, string $name, User $sender): string
    {
        // strtr() replaces in one pass, so a name containing "{user}" is left alone.
        return strtr($body, ['{name}' => $name, '{company}' => $sender->company->name, '{user}' => $sender->name]);
    }
}
