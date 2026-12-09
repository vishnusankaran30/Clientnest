<?php

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case Won = 'won';
    case Lost = 'lost';
    case Converted = 'converted'; // set only by converting a won lead into a customer

    /**
     * Statuses a person can choose. "Converted" is not one of them.
     *
     * @return list<self>
     */
    public static function selectable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status !== self::Converted));
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Tailwind classes for the status badge. */
    public function badgeClasses(): string
    {
        return match ($this) {
            // Text colours are chosen to pass WCAG AA on each background.
            self::New => 'bg-secondary text-text',
            self::Contacted => 'bg-primary-light text-primary-hover',
            self::Qualified => 'bg-primary text-white',
            self::Won => 'bg-success text-black',
            self::Lost => 'bg-danger text-black',
            self::Converted => 'bg-primary-hover text-white',
        };
    }
}
