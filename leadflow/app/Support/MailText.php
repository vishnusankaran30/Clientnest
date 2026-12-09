<?php

namespace App\Support;

/**
 * Email lines are read as Markdown, and mail apps turn URLs into links. Any text
 * a person typed (names, company, browser string) goes through here first, so it
 * cannot place a phishing link inside an email sent by us.
 */
class MailText
{
    public static function plain(?string $text): string
    {
        $text = (string) preg_replace('/[\[\]()<>*_`#|!\\\\\r\n]+/', ' ', (string) $text);
        $text = str_ireplace(['://', 'www.'], [' ', 'www '], $text);

        return trim($text);
    }
}
