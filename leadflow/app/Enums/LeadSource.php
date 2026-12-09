<?php

namespace App\Enums;

enum LeadSource: string
{
    case Manual = 'manual';
    case Website = 'website';
    case Import = 'import';
    case Webhook = 'webhook';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
