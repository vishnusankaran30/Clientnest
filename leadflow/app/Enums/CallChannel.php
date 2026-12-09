<?php

namespace App\Enums;

enum CallChannel: string
{
    case Phone = 'phone';
    case Whatsapp = 'whatsapp';
    case Video = 'video';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
