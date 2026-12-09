<?php

namespace App\Support;

class Csv
{
    /**
     * "CSV injection": spreadsheets run cells starting with = + - @ as formulas,
     * and a website visitor chooses their own name. An apostrophe makes it text.
     */
    public static function safe(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
