<?php

namespace App\Enums;

enum CallDirection: string
{
    case Outgoing = 'outgoing';
    case Incoming = 'incoming';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
