<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Lead;

/** The numbers and email addresses that belong to a lead or customer. */
class SubjectContacts
{
    /**
     * @return array<string, string> E.164 number => person's name
     */
    public static function phones(Lead|Customer $subject): array
    {
        $phones = [];

        foreach (self::people($subject) as $person) {
            $number = PhoneNumber::e164($person->phone);

            if ($number !== null) {
                $phones[$number] ??= $person->name;
            }
        }

        return $phones;
    }

    /**
     * @return array<string, string> email => person's name
     */
    public static function emails(Lead|Customer $subject): array
    {
        $emails = [];

        foreach (self::people($subject) as $person) {
            if ($person->email) {
                $emails[$person->email] ??= $person->name;
            }
        }

        return $emails;
    }

    /** The record itself, then a customer's contacts. */
    private static function people(Lead|Customer $subject): array
    {
        return $subject instanceof Customer ? [$subject, ...$subject->contacts] : [$subject];
    }
}
