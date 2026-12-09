<?php

namespace App\Support;

use App\Models\Meeting;

/** A calendar file (RFC 5545) for one meeting. */
class IcsEvent
{
    public static function for(Meeting $meeting): string
    {
        $time = fn ($date) => $date->copy()->utc()->format('Ymd\THis\Z');
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//ClientNest//Meetings//EN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            "UID:meeting-{$meeting->id}@{$host}",
            'DTSTAMP:'.$time(now()),
            'DTSTART:'.$time($meeting->scheduled_at),
            'DTEND:'.$time($meeting->scheduled_at->copy()->addMinutes($meeting->duration_minutes)),
            'SUMMARY:'.self::text($meeting->title),
            'DESCRIPTION:'.self::text('Join: '.$meeting->meeting_link),
            'LOCATION:'.self::text($meeting->meeting_link),
            'URL:'.$meeting->meeting_link,
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    /** Escaping stops a title from adding its own calendar lines. */
    private static function text(string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\r", "\n"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], $value);
    }

    /** Lines longer than 75 bytes continue on the next line after a space. */
    private static function fold(string $line): string
    {
        $parts = [];

        while (strlen($line) > 73) {
            $part = mb_strcut($line, 0, 73, 'UTF-8');
            $parts[] = $part;
            $line = substr($line, strlen($part));
        }

        return implode("\r\n ", [...$parts, $line]);
    }
}
